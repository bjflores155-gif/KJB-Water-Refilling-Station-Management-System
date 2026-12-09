@extends('layouts.app')
@section('title', 'Orders')

@section('content')
    <div class="ws-card">
        <div class="ws-card-head">
            <form method="GET" action="{{ route('orders.index') }}" class="row g-2 flex-grow-1" role="search">
                <div class="col-12 col-md-4 col-xl-3">
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Order no., customer or phone" aria-label="Search orders">
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <select name="status" class="form-select" aria-label="Filter by status">
                        <option value="">Any status</option>
                        @foreach (\App\Models\Order::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <select name="type" class="form-select" aria-label="Filter by pickup or delivery">
                        <option value="">Pickup or delivery</option>
                        <option value="pickup" @selected(request('type') === 'pickup')>Pickup</option>
                        <option value="delivery" @selected(request('type') === 'delivery')>Delivery</option>
                    </select>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <select name="payment" class="form-select" aria-label="Filter by payment">
                        <option value="">Any payment</option>
                        @foreach (\App\Models\Order::PAYMENT_STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(request('payment') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <input type="date" name="from" value="{{ request('from') }}" class="form-control" aria-label="From date">
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <input type="date" name="to" value="{{ request('to') }}" class="form-control" aria-label="To date">
                </div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-primary" type="submit">Filter</button>
                    @if (request()->hasAny(['q', 'status', 'type', 'payment', 'from', 'to']))
                        <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">Clear</a>
                    @endif
                    <a href="{{ route('orders.create') }}" class="btn btn-primary ms-auto"><i class="fa-solid fa-plus me-1"></i> New order</a>
                </div>
            </form>
        </div>

        @if ($orders->isEmpty())
            <div class="ws-empty">
                <i class="fa-solid fa-clipboard-list d-block"></i>
                @if (request()->hasAny(['q', 'status', 'type', 'payment', 'from', 'to']))
                    No orders match these filters.
                @else
                    No orders yet. Create the first one.
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Order</th><th>Customer</th><th class="text-end">Items</th><th class="text-end">Total</th><th>Type</th><th>Status</th><th>Payment</th><th>Date</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td><a href="{{ route('orders.show', $order) }}" class="fw-semibold text-decoration-none">{{ $order->order_number }}</a></td>
                            <td>{{ $order->customer->name }}</td>
                            <td class="text-end">{{ $order->items_count }}</td>
                            <td class="text-end">₱{{ number_format($order->total_amount, 2) }}</td>
                            <td>{{ ucfirst($order->fulfillment_type) }}</td>
                            <td><span class="badge text-bg-{{ $order->status_badge }}">{{ $order->status_label }}</span></td>
                            <td><span class="badge text-bg-{{ $order->payment_badge }}">{{ $order->payment_label }}</span></td>
                            <td class="text-nowrap">{{ $order->created_at->format('M d, g:i A') }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-outline-primary" title="View"><i class="fa-solid fa-eye"></i></a>
                                <a href="{{ route('orders.receipt', $order) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Print receipt"><i class="fa-solid fa-print"></i></a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if ($orders->hasPages())
                <div class="ws-card-body border-top">{{ $orders->links('pagination::bootstrap-5') }}</div>
            @endif
        @endif
    </div>
@endsection
