@extends('layouts.app')
@section('title', $order->order_number)

@section('content')
@php
    $paid = (float) $order->payments->sum('amount');
    $balance = max(0, (float) $order->total_amount - $paid);
    $next = $order->allowedTransitions();
    $labels = [
        'processing' => ['Start processing', 'fa-gears', 'primary'],
        'ready_for_pickup' => ['Mark ready for pickup', 'fa-box-open', 'primary'],
        'out_for_delivery' => ['Send out for delivery', 'fa-truck-fast', 'primary'],
        'completed' => ['Mark completed', 'fa-circle-check', 'success'],
        'cancelled' => ['Cancel order', 'fa-ban', 'outline-danger'],
    ];
@endphp
<div class="row g-3">
    <div class="col-xl-8">
        <div class="ws-card mb-3">
            <div class="ws-card-head">
                <h2 class="h6 mb-0">Items</h2>
                <a href="{{ route('orders.receipt', $order) }}" target="_blank" class="btn btn-sm btn-outline-primary ms-auto"><i class="fa-solid fa-print me-1"></i> Print receipt</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Product</th><th class="text-end">Price</th><th class="text-end">Qty</th><th class="text-end">Subtotal</th></tr></thead>
                    <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>{{ $item->product->name }}</td>
                            <td class="text-end">₱{{ number_format($item->unit_price, 2) }}</td>
                            <td class="text-end">{{ $item->quantity }}</td>
                            <td class="text-end">₱{{ number_format($item->subtotal, 2) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                        <tr><th colspan="3" class="text-end">Total</th><th class="text-end">₱{{ number_format($order->total_amount, 2) }}</th></tr>
                        <tr><td colspan="3" class="text-end text-secondary">Paid</td><td class="text-end">₱{{ number_format($paid, 2) }}</td></tr>
                        <tr><td colspan="3" class="text-end fw-semibold">Balance</td><td class="text-end fw-semibold">₱{{ number_format($balance, 2) }}</td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        @if ($order->payments->isNotEmpty())
            <div class="ws-card">
                <div class="ws-card-head"><h2 class="h6 mb-0">Payments</h2></div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Receipt</th><th>Method</th><th class="text-end">Amount</th><th>Date</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($order->payments as $payment)
                            <tr>
                                <td>{{ $payment->receipt_number }}</td>
                                <td>{{ $payment->method === 'gcash' ? 'GCash' : 'Cash' }}</td>
                                <td class="text-end">₱{{ number_format($payment->amount, 2) }}</td>
                                <td>{{ $payment->paid_at->format('M d, Y g:i A') }}</td>
                                <td class="text-end"><a href="{{ route('payments.show', $payment) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Receipt"><i class="fa-solid fa-print"></i></a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    <div class="col-xl-4">
        <div class="ws-card mb-3">
            <div class="ws-card-head"><h2 class="h6 mb-0">Status</h2></div>
            <div class="ws-card-body">
                <div class="d-flex gap-2 flex-wrap mb-3">
                    <span class="badge fs-6 text-bg-{{ $order->status_badge }}">{{ $order->status_label }}</span>
                    <span class="badge fs-6 text-bg-{{ $order->payment_badge }}">{{ $order->payment_label }}</span>
                </div>
                @if (empty($next))
                    <p class="text-secondary mb-0">This order is {{ strtolower($order->status_label) }}. No further changes.</p>
                @else
                    <div class="d-grid gap-2">
                        @foreach ($next as $status)
                            <form method="POST" action="{{ route('orders.status', $order) }}"
                                  @if ($status === 'cancelled') data-confirm="Cancel {{ $order->order_number }}? The stock will go back to inventory." @endif>
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $status }}">
                                <button type="submit" class="btn btn-{{ $labels[$status][2] }} w-100">
                                    <i class="fa-solid {{ $labels[$status][1] }} me-1"></i> {{ $labels[$status][0] }}
                                </button>
                            </form>
                        @endforeach
                    </div>
                @endif
                @if ($balance > 0 && $order->status !== 'cancelled')
                    <a href="{{ route('payments.create', ['order' => $order->id]) }}" class="btn btn-success w-100 mt-3">
                        <i class="fa-solid fa-peso-sign me-1"></i> Record payment
                    </a>
                @endif
            </div>
        </div>

        <div class="ws-card">
            <div class="ws-card-head"><h2 class="h6 mb-0">Details</h2></div>
            <div class="ws-card-body">
                <dl class="mb-0">
                    <dt class="small text-secondary fw-normal">Customer</dt>
                    <dd class="fw-semibold"><a href="{{ route('customers.show', $order->customer) }}" class="text-decoration-none">{{ $order->customer->name }}</a><br><span class="fw-normal text-secondary">{{ $order->customer->phone }}</span></dd>
                    <dt class="small text-secondary fw-normal">{{ ucfirst($order->fulfillment_type) }}</dt>
                    <dd class="fw-semibold">{{ $order->fulfillment_type === 'delivery' ? ($order->delivery?->address ?? '-') : 'Customer picks up at the station' }}</dd>
                    <dt class="small text-secondary fw-normal">Created</dt>
                    <dd class="fw-semibold">{{ $order->created_at->format('M d, Y g:i A') }}@if ($order->user) by {{ $order->user->name }}@endif</dd>
                    @if ($order->notes)
                        <dt class="small text-secondary fw-normal">Notes</dt>
                        <dd class="fw-semibold mb-0">{{ $order->notes }}</dd>
                    @endif
                </dl>
            </div>
        </div>
    </div>
</div>
@endsection
