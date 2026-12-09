@extends('layouts.app')
@section('title', 'Payments')

@section('content')
    <ul class="nav nav-pills mb-3 gap-1">
        <li class="nav-item"><a class="nav-link {{ $view === 'history' ? 'active' : '' }}" href="{{ route('payments.index') }}">Payment history</a></li>
        <li class="nav-item"><a class="nav-link {{ $view === 'unpaid' ? 'active' : '' }}" href="{{ route('payments.index', ['view' => 'unpaid']) }}">Unpaid orders</a></li>
        <li class="nav-item ms-auto"><a class="btn btn-primary" href="{{ route('payments.create') }}"><i class="fa-solid fa-plus me-1"></i> Record payment</a></li>
    </ul>

    @if ($view === 'history')
        <div class="row g-3 mb-3">
            @foreach ([['Collected', $totalCollected, 'fa-peso-sign'], ['Cash', $cashTotal, 'fa-money-bill-wave'], ['GCash', $gcashTotal, 'fa-mobile-screen']] as [$label, $value, $icon])
                <div class="col-12 col-md-4">
                    <div class="ws-card ws-stat">
                        <span class="ws-stat-icon"><i class="fa-solid {{ $icon }}"></i></span>
                        <div><div class="ws-stat-value">₱{{ number_format($value, 2) }}</div><div class="ws-stat-label">{{ $label }} (matching filters)</div></div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="ws-card">
            <div class="ws-card-head">
                <form method="GET" action="{{ route('payments.index') }}" class="row g-2 flex-grow-1" role="search">
                    <div class="col-12 col-md-4">
                        <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Receipt, order, customer or GCash ref" aria-label="Search payments">
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="method" class="form-select" aria-label="Method">
                            <option value="">Any method</option>
                            <option value="cash" @selected(request('method') === 'cash')>Cash</option>
                            <option value="gcash" @selected(request('method') === 'gcash')>GCash</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control" aria-label="From date"></div>
                    <div class="col-6 col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control" aria-label="To date"></div>
                    <div class="col-6 col-md-2 d-flex gap-2">
                        <button class="btn btn-primary" type="submit">Filter</button>
                        @if (request()->hasAny(['q', 'method', 'from', 'to']))<a href="{{ route('payments.index') }}" class="btn btn-outline-secondary">Clear</a>@endif
                    </div>
                </form>
            </div>

            @if ($payments->isEmpty())
                <div class="ws-empty"><i class="fa-solid fa-peso-sign d-block"></i>No payments found.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Receipt</th><th>Order</th><th>Customer</th><th>Method</th><th class="text-end">Amount</th><th>Date</th><th>Taken by</th><th class="text-end">Receipt</th></tr></thead>
                        <tbody>
                        @foreach ($payments as $payment)
                            <tr>
                                <td class="fw-semibold">{{ $payment->receipt_number }}</td>
                                <td><a href="{{ route('orders.show', $payment->order) }}" class="text-decoration-none">{{ $payment->order->order_number }}</a></td>
                                <td>{{ $payment->order->customer->name }}</td>
                                <td>
                                    <span class="badge text-bg-{{ $payment->method === 'gcash' ? 'primary' : 'success' }}">{{ $payment->method === 'gcash' ? 'GCash' : 'Cash' }}</span>
                                    @if ($payment->reference_number)<div class="small text-secondary">Ref {{ $payment->reference_number }}</div>@endif
                                </td>
                                <td class="text-end">₱{{ number_format($payment->amount, 2) }}</td>
                                <td class="text-nowrap">{{ $payment->paid_at->format('M d, g:i A') }}</td>
                                <td>{{ $payment->user?->name ?? '-' }}</td>
                                <td class="text-end"><a href="{{ route('payments.show', $payment) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Print receipt"><i class="fa-solid fa-print"></i></a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($payments->hasPages())<div class="ws-card-body border-top">{{ $payments->links('pagination::bootstrap-5') }}</div>@endif
            @endif
        </div>
    @else
        <div class="row g-3 mb-3">
            <div class="col-12 col-md-6"><div class="ws-card ws-stat"><span class="ws-stat-icon"><i class="fa-solid fa-peso-sign"></i></span><div><div class="ws-stat-value">₱{{ number_format($outstanding, 2) }}</div><div class="ws-stat-label">Still to collect</div></div></div></div>
            <div class="col-12 col-md-6"><div class="ws-card ws-stat"><span class="ws-stat-icon"><i class="fa-solid fa-clipboard-list"></i></span><div><div class="ws-stat-value">{{ $orderCount }}</div><div class="ws-stat-label">Orders not fully paid</div></div></div></div>
        </div>

        <div class="ws-card">
            <div class="ws-card-head">
                <form method="GET" action="{{ route('payments.index') }}" class="d-flex gap-2 flex-grow-1" role="search">
                    <input type="hidden" name="view" value="unpaid">
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" style="max-width:320px" placeholder="Order no., customer or phone" aria-label="Search unpaid orders">
                    <button class="btn btn-primary" type="submit">Search</button>
                    @if (request('q'))<a href="{{ route('payments.index', ['view' => 'unpaid']) }}" class="btn btn-outline-secondary">Clear</a>@endif
                </form>
            </div>
            @if ($orders->isEmpty())
                <div class="ws-empty"><i class="fa-solid fa-circle-check d-block"></i>Nothing to collect. Every active order is paid.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th>Payment</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                        @foreach ($orders as $order)
                            @php $paid = (float) $order->payments_sum_amount; @endphp
                            <tr>
                                <td><a href="{{ route('orders.show', $order) }}" class="fw-semibold text-decoration-none">{{ $order->order_number }}</a></td>
                                <td>{{ $order->customer->name }}</td>
                                <td class="text-nowrap">{{ $order->created_at->format('M d, g:i A') }}</td>
                                <td class="text-end">₱{{ number_format($order->total_amount, 2) }}</td>
                                <td class="text-end">₱{{ number_format($paid, 2) }}</td>
                                <td class="text-end fw-semibold">₱{{ number_format(max(0, $order->total_amount - $paid), 2) }}</td>
                                <td><span class="badge text-bg-{{ $order->payment_badge }}">{{ $order->payment_label }}</span></td>
                                <td class="text-end"><a href="{{ route('payments.create', ['order' => $order->id]) }}" class="btn btn-sm btn-success">Record payment</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($orders->hasPages())<div class="ws-card-body border-top">{{ $orders->links('pagination::bootstrap-5') }}</div>@endif
            @endif
        </div>
    @endif
@endsection
