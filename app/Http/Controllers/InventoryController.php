<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Services\InventoryService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $base = Inventory::query()->forActiveProducts();

        $items = (clone $base)
            ->with('product')
            ->when($q !== '', fn ($x) => $x->where('name', 'like', "%{$q}%"))
            ->when(in_array($request->query('type'), ['filled', 'empty'], true), fn ($x) => $x->where('type', $request->query('type')))
            ->when($request->boolean('low'), fn ($x) => $x->lowStock())
            ->orderBy('type')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('inventory.index', [
            'items' => $items,
            'lowItems' => Inventory::lowStock()->orderBy('name')->get(),
            'filledTotal' => (clone $base)->where('type', 'filled')->sum('quantity'),
            'emptyTotal' => (clone $base)->where('type', 'empty')->sum('quantity'),
        ]);
    }

    public function adjust(Inventory $inventory): View
    {
        return view('inventory.adjust', compact('inventory'));
    }

    public function storeAdjustment(Request $request, Inventory $inventory, InventoryService $service): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['add', 'remove', 'set'])],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'notes' => ['nullable', 'required_if:action,remove', 'required_if:action,set', 'string', 'max:255'],
        ], ['notes.required_if' => 'Add a short reason so the change can be traced later.']);

        if (in_array($data['action'], ['add', 'remove'], true) && $data['quantity'] < 1) {
            return back()->withInput()->withErrors(['quantity' => 'Quantity must be at least 1.']);
        }

        try {
            DB::transaction(function () use ($data, $inventory, $service, $request) {
                $row = Inventory::whereKey($inventory->id)->lockForUpdate()->firstOrFail();

                [$delta, $type] = match ($data['action']) {
                    'add' => [$data['quantity'], 'stock_in'],
                    'remove' => [-$data['quantity'], 'stock_out'],
                    'set' => [$data['quantity'] - $row->quantity, 'adjustment'],
                };

                if ($delta === 0) {
                    throw new DomainException("The count is already {$row->quantity}. Nothing to change.");
                }

                $service->adjust($row, $delta, $type, $request->user()->id, null, $data['notes'] ?? null);
            });
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['quantity' => $e->getMessage()]);
        }

        return redirect()->route('inventory.index')->with('success', "{$inventory->name} updated.");
    }

    public function updateThreshold(Request $request, Inventory $inventory): RedirectResponse
    {
        $data = $request->validate(['low_stock_threshold' => ['required', 'integer', 'min:0', 'max:1000000']]);
        $inventory->update($data);

        return back()->with('success', 'Low-stock limit saved.');
    }

    public function returns(): View
    {
        return view('inventory.returns', [
            'customers' => Customer::orderBy('name')->get(['id', 'name', 'phone']),
            'recent' => InventoryTransaction::with(['inventory', 'user'])->where('type', 'container_return')->latest()->limit(10)->get(),
            'empty' => Inventory::where('type', 'empty')->whereNull('product_id')->first(),
        ]);
    }

    public function storeReturn(Request $request, InventoryService $service): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'customer_id' => ['nullable', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'notes' => ['nullable', 'string', 'max:200'],
        ]);

        $customer = $data['customer_id'] ? Customer::find($data['customer_id']) : null;
        $note = trim(($customer ? 'Returned by '.$customer->name.'. ' : '').($data['notes'] ?? ''));

        DB::transaction(function () use ($data, $note, $service, $request) {
            $empty = Inventory::firstOrCreate(
                ['product_id' => null, 'type' => 'empty'],
                ['name' => 'Empty 5-gallon containers', 'quantity' => 0, 'low_stock_threshold' => 10]
            );

            $service->adjust($empty, (int) $data['quantity'], 'container_return', $request->user()->id, null, $note ?: null);
        });

        return redirect()->route('inventory.returns')->with('success', $data['quantity'].' empty container(s) recorded.');
    }

    public function transactions(Request $request): View
    {
        $transactions = InventoryTransaction::query()
            ->with(['inventory', 'user', 'order'])
            ->when(array_key_exists($request->query('type'), InventoryTransaction::TYPES), fn ($x) => $x->where('type', $request->query('type')))
            ->when($request->query('item'), fn ($x, $id) => $x->where('inventory_id', $id))
            ->when($request->query('from'), fn ($x, $d) => $x->whereDate('created_at', '>=', $d))
            ->when($request->query('to'), fn ($x, $d) => $x->whereDate('created_at', '<=', $d))
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('inventory.transactions', [
            'transactions' => $transactions,
            'items' => Inventory::forActiveProducts()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
