<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $view = $request->query('view') === 'unpaid' ? 'unpaid' : 'history';

        if ($view === 'unpaid') {
            $base = Order::query()
                ->whereIn('payment_status', ['unpaid', 'partial'])
                ->where('status', '!=', 'cancelled')
                ->when($q !== '', fn ($x) => $this->orderSearch($x, $q));

            $orders = (clone $base)->with('customer')->withSum('payments', 'amount')->latest()->paginate(15)->withQueryString();
            $orderTotal = (clone $base)->sum('total_amount');
            $paidOnThem = Payment::whereIn('order_id', (clone $base)->select('orders.id'))->sum('amount');

            return view('payments.index', [
                'view' => $view,
                'orders' => $orders,
                'outstanding' => max(0, (float) $orderTotal - (float) $paidOnThem),
                'orderCount' => (clone $base)->count(),
            ]);
        }

        $base = Payment::query()
            ->when(in_array($request->query('method'), ['cash', 'gcash'], true), fn ($x) => $x->where('method', $request->query('method')))
            ->when($request->query('from'), fn ($x, $d) => $x->whereDate('paid_at', '>=', $d))
            ->when($request->query('to'), fn ($x, $d) => $x->whereDate('paid_at', '<=', $d))
            ->when($q !== '', function ($x) use ($q) {
                $x->where(function ($w) use ($q) {
                    $w->where('receipt_number', 'like', "%{$q}%")
                        ->orWhere('reference_number', 'like', "%{$q}%")
                        ->orWhereHas('order', fn ($o) => $this->orderSearch($o, $q));
                });
            });

        return view('payments.index', [
            'view' => $view,
            'payments' => (clone $base)->with(['order.customer', 'user'])->latest('paid_at')->latest('id')->paginate(15)->withQueryString(),
            'totalCollected' => (clone $base)->sum('amount'),
            'cashTotal' => (clone $base)->where('method', 'cash')->sum('amount'),
            'gcashTotal' => (clone $base)->where('method', 'gcash')->sum('amount'),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $orders = Order::query()
            ->with('customer')
            ->withSum('payments', 'amount')
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->where('status', '!=', 'cancelled')
            ->latest()
            ->limit(300)
            ->get();

        $selected = $request->query('order');
        if ($selected && ! $orders->contains('id', (int) $selected)) {
            $target = Order::find($selected);

            return $target
                ? redirect()->route('orders.show', $target)->with('error', 'This order has nothing left to pay, or it was cancelled.')
                : redirect()->route('payments.create');
        }

        return view('payments.create', [
            'orders' => $orders->map(fn ($o) => [
                'id' => $o->id,
                'number' => $o->order_number,
                'customer' => $o->customer->name,
                'total' => (float) $o->total_amount,
                'paid' => (float) $o->payments_sum_amount,
                'balance' => round((float) $o->total_amount - (float) $o->payments_sum_amount, 2),
            ])->values(),
            'selected' => $selected,
            'token' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'exists:orders,id'],
            'method' => ['required', Rule::in(['cash', 'gcash'])],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'amount_tendered' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'reference_number' => ['nullable', 'required_if:method,gcash', 'string', 'max:60'],
            'submission_token' => ['required', 'string', 'max:64'],
        ], [
            'order_id.required' => 'Choose the order being paid.',
            'reference_number.required_if' => 'Enter the GCash reference number.',
        ]);

        // Same form sent twice: show the payment that was already saved.
        if ($existing = Payment::where('submission_token', $data['submission_token'])->first()) {
            return redirect()->route('payments.show', $existing)->with('success', 'This payment was already saved.');
        }

        try {
            $payment = DB::transaction(function () use ($data, $request) {
                $order = Order::whereKey($data['order_id'])->lockForUpdate()->firstOrFail();

                if ($order->status === 'cancelled') {
                    throw new DomainException('This order was cancelled, so it cannot take payments.');
                }

                $balance = $this->cents($order->total_amount) - $this->cents($order->payments()->sum('amount'));
                if ($balance <= 0) {
                    throw new DomainException('This order is already fully paid.');
                }

                $amount = $this->cents($data['amount']);
                if ($amount > $balance) {
                    throw new DomainException('The amount is more than the balance of ₱'.number_format($balance / 100, 2).'.');
                }

                if ($data['method'] === 'cash') {
                    $tendered = isset($data['amount_tendered']) && $data['amount_tendered'] !== null
                        ? $this->cents($data['amount_tendered'])
                        : $amount;
                    if ($tendered < $amount) {
                        throw new DomainException('Cash received is less than the amount being paid.');
                    }
                } else {
                    $tendered = $amount;
                }

                $payment = Payment::create([
                    'order_id' => $order->id,
                    'user_id' => $request->user()->id,
                    'method' => $data['method'],
                    'amount' => $amount / 100,
                    'amount_tendered' => $tendered / 100,
                    'change_amount' => ($tendered - $amount) / 100,
                    'reference_number' => $data['method'] === 'gcash' ? trim($data['reference_number']) : null,
                    'receipt_number' => 'TMP-'.Str::uuid(),
                    'paid_at' => now(),
                    'submission_token' => $data['submission_token'],
                ]);

                $payment->update(['receipt_number' => 'RCT-'.now()->format('Ymd').'-'.str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT)]);

                $order->update(['payment_status' => ($balance - $amount) <= 0 ? 'paid' : 'partial']);

                return $payment;
            });
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        } catch (UniqueConstraintViolationException) {
            $existing = Payment::where('submission_token', $data['submission_token'])->first();

            return $existing
                ? redirect()->route('payments.show', $existing)->with('success', 'This payment was already saved.')
                : back()->withInput()->with('error', 'Could not save the payment. Please try again.');
        }

        return redirect()->route('payments.show', $payment)->with('success', "Payment {$payment->receipt_number} recorded.");
    }

    public function show(Payment $payment): View
    {
        $payment->load(['order.customer', 'user']);

        $paidSoFar = Payment::where('order_id', $payment->order_id)->where('id', '<=', $payment->id)->sum('amount');
        $balanceAfter = max(0, (float) $payment->order->total_amount - (float) $paidSoFar);

        return view('payments.receipt', compact('payment', 'balanceAfter'));
    }

    private function orderSearch($query, string $q)
    {
        return $query->where(function ($w) use ($q) {
            $w->where('order_number', 'like', "%{$q}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"));
        });
    }

    private function cents(mixed $value): int
    {
        return (int) round(((float) $value) * 100);
    }
}
