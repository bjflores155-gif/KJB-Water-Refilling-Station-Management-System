@extends('layouts.app')
@section('title', $customer->name)

@section('content')
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="ws-card">
                <div class="ws-card-head">
                    <h2 class="h6 mb-0">Contact</h2>
                    <a href="{{ route('customers.edit', $customer) }}" class="btn btn-sm btn-outline-secondary ms-auto"><i class="fa-solid fa-pen me-1"></i> Edit</a>
                </div>
                <div class="ws-card-body">
                    <dl class="mb-0">
                        <dt class="small text-secondary fw-normal">Phone</dt>
                        <dd class="fw-semibold">{{ $customer->phone }}</dd>
                        <dt class="small text-secondary fw-normal">Email</dt>
                        <dd class="fw-semibold">{{ $customer->email ?: '-' }}</dd>
                        <dt class="small text-secondary fw-normal">Address</dt>
                        <dd class="fw-semibold mb-0">{{ $customer->address ?: '-' }}</dd>
                    </dl>
                </div>
            </div>
            <div class="ws-card ws-stat mt-3">
                <span class="ws-stat-icon"><i class="fa-solid fa-peso-sign"></i></span>
                <div>
                    <div class="ws-stat-value">₱{{ number_format($totalSpent, 2) }}</div>
                    <div class="ws-stat-label">Total ordered (cancelled orders excluded)</div>
                </div>
            </div>
            <a href="{{ route('orders.create', ['customer' => $customer->id]) }}" class="btn btn-primary w-100 mt-3"><i class="fa-solid fa-cart-plus me-1"></i> New order</a>
        </div>

        <div class="col-lg-8">
            <div class="ws-card">
                <div class="ws-card-head"><h2 class="h6 mb-0">Order history</h2></div>
                @if ($orders->isEmpty())
                    <div class="ws-empty"><i class="fa-solid fa-clipboard-list d-block"></i>No orders yet for this customer.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead><tr><th>Order</th><th>Date</th><th class="text-end">Total</th><th>Status</th><th>Payment</th></tr></thead>
                            <tbody>
                            @foreach ($orders as $order)
                                <tr>
                                    <td><a href="{{ route('orders.show', $order) }}" class="fw-semibold text-decoration-none">{{ $order->order_number }}</a></td>
                                    <td>{{ $order->created_at->format('M d, Y g:i A') }}</td>
                                    <td class="text-end">₱{{ number_format($order->total_amount, 2) }}</td>
                                    <td><span class="badge text-bg-{{ $order->status_badge }}">{{ $order->status_label }}</span></td>
                                    <td><span class="badge text-bg-{{ $order->payment_badge }}">{{ $order->payment_label }}</span></td>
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
        </div>
    </div>
@endsection
