<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\InventoryService;
use App\Services\OrderService;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $orders = Order::query()
            ->with('customer')
            ->withCount('items')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('order_number', 'like', "%{$q}%")
                        ->orWhereHas('customer', function ($c) use ($q) {
                            $c->where(function ($x) use ($q) {
                                $x->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%");
                            });
                        });
                });
            })
            ->when(array_key_exists($request->query('status'), Order::STATUSES), fn ($x) => $x->where('status', $request->query('status')))
            ->when(in_array($request->query('type'), ['pickup', 'delivery'], true), fn ($x) => $x->where('fulfillment_type', $request->query('type')))
            ->when(array_key_exists($request->query('payment'), Order::PAYMENT_STATUSES), fn ($x) => $x->where('payment_status', $request->query('payment')))
            ->when($request->query('from'), fn ($x, $d) => $x->whereDate('created_at', '>=', $d))
            ->when($request->query('to'), fn ($x, $d) => $x->whereDate('created_at', '<=', $d))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('orders.index', compact('orders'));
    }

    public function create(): View
    {
        $products = Product::active()->with('stock')->orderBy('name')->get()->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'price' => (float) $p->price,
            'stock' => (int) ($p->stock?->quantity ?? 0),
        ])->values();

        return view('orders.create', [
            'customers' => Customer::orderBy('name')->get(['id', 'name', 'phone', 'address']),
            'products' => $products,
            'token' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request, InventoryService $inventory): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'fulfillment_type' => ['required', Rule::in(['pickup', 'delivery'])],
            'delivery_address' => ['nullable', 'required_if:fulfillment_type,delivery', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
            'submission_token' => ['required', 'string', 'max:64'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.product_id' => ['required', Rule::exists('products', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
        ], [
            'items.required' => 'Add at least one product.',
            'items.min' => 'Add at least one product.',
            'items.*.product_id.required' => 'Choose a product on every row.',
            'items.*.product_id.exists' => 'One of the chosen products is not available.',
            'items.*.quantity.min' => 'Quantity must be at least 1.',
            'items.*.quantity.integer' => 'Quantity must be a whole number.',
            'delivery_address.required_if' => 'Enter the delivery address.',
        ]);

        // Same form sent twice (double click, refresh): show the order that was already saved.
        if ($existing = Order::where('submission_token', $data['submission_token'])->first()) {
            return redirect()->route('orders.show', $existing)->with('success', 'This order was already saved.');
        }

        // If a product appears on two rows, add the quantities together.
        $lines = collect($data['items'])->groupBy('product_id')->map(fn ($g) => (int) $g->sum('quantity'));

        try {
            $order = DB::transaction(function () use ($data, $lines, $request, $inventory) {
                $products = Product::whereIn('id', $lines->keys())->get()->keyBy('id');

                $order = Order::create([
                    'order_number' => 'TMP-'.Str::uuid(),
                    'customer_id' => $data['customer_id'],
                    'user_id' => $request->user()->id,
                    'fulfillment_type' => $data['fulfillment_type'],
                    'status' => 'pending',
                    'payment_status' => 'unpaid',
                    'total_amount' => 0,
                    'notes' => $data['notes'] ?? null,
                    'submission_token' => $data['submission_token'],
                ]);

                $total = 0;

                foreach ($lines as $productId => $qty) {
                    $product = $products[$productId];

                    $stock = Inventory::where('product_id', $product->id)->where('type', 'filled')->first();
                    if (! $stock) {
                        throw new DomainException("{$product->name} has no stock record yet.");
                    }

                    $inventory->adjust($stock, -$qty, 'order_deduction', $request->user()->id, $order->id, 'Order placed');

                    $subtotal = round((float) $product->price * $qty, 2);
                    $total += $subtotal;

                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'quantity' => $qty,
                        'unit_price' => $product->price,
                        'subtotal' => $subtotal,
                    ]);
                }

                $order->update([
                    'order_number' => Order::numberFor($order->id, $order->created_at),
                    'total_amount' => round($total, 2),
                ]);

                if ($data['fulfillment_type'] === 'delivery') {
                    Delivery::create([
                        'order_id' => $order->id,
                        'address' => $data['delivery_address'],
                        'status' => 'pending',
                    ]);
                }

                return $order;
            });
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['items' => $e->getMessage()]);
        } catch (UniqueConstraintViolationException) {
            $existing = Order::where('submission_token', $data['submission_token'])->first();

            return $existing
                ? redirect()->route('orders.show', $existing)->with('success', 'This order was already saved.')
                : back()->withInput()->with('error', 'Could not save the order. Please try again.');
        }

        return redirect()->route('orders.show', $order)->with('success', "Order {$order->order_number} created.");
    }

    public function show(Order $order): View
    {
        $order->load(['customer', 'user', 'items.product', 'delivery', 'payments']);

        return view('orders.show', compact('order'));
    }

    public function receipt(Order $order): View
    {
        $order->load(['customer', 'user', 'items.product', 'delivery', 'payments']);

        return view('orders.receipt', compact('order'));
    }

    public function updateStatus(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        $request->validate(['status' => ['required', Rule::in(array_keys(Order::STATUSES))]]);
        $new = $request->input('status');

        try {
            $orders->transition($order, $new, $request->user()->id);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Order {$order->order_number} is now ".strtolower(Order::STATUSES[$new]).'.');
    }
}
