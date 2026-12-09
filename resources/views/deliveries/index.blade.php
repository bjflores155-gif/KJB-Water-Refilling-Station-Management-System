@extends('layouts.app')
@section('title', 'Deliveries')

@section('content')
    <div class="row g-3 mb-3">
        @foreach ([
            ['Waiting to go out', $counts['waiting'], 'fa-hourglass-half'],
            ['Out for delivery', $counts['out'], 'fa-truck-fast'],
            ['Delivered today', $counts['today'], 'fa-circle-check'],
            ['Failed, needs action', $counts['failed'], 'fa-triangle-exclamation'],
        ] as [$label, $value, $icon])
            <div class="col-6 col-xl-3">
                <div class="ws-card ws-stat">
                    <span class="ws-stat-icon"><i class="fa-solid {{ $icon }}"></i></span>
                    <div><div class="ws-stat-value">{{ $value }}</div><div class="ws-stat-label">{{ $label }}</div></div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="ws-card">
        <div class="ws-card-head">
            <form method="GET" action="{{ route('deliveries.index') }}" class="row g-2 flex-grow-1" role="search">
                <div class="col-12 col-md-4 col-xl-3">
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Order no., customer or phone" aria-label="Search deliveries">
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <select name="status" class="form-select" aria-label="Filter by status">
                        <option value="open" @selected(request('status', 'open') === 'open')>Open deliveries</option>
                        <option value="all" @selected(request('status') === 'all')>Everything</option>
                        @foreach (\App\Models\Delivery::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <select name="staff" class="form-select" aria-label="Filter by staff">
                        <option value="">Any staff</option>
                        <option value="none" @selected(request('staff') === 'none')>Not assigned</option>
                        @foreach ($staff as $person)
                            <option value="{{ $person->id }}" @selected((string) request('staff') === (string) $person->id)>{{ $person->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <input type="date" name="date" value="{{ request('date') }}" class="form-control" aria-label="Scheduled date">
                </div>
                <div class="col-6 col-md-4 col-xl-3 d-flex gap-2">
                    <button class="btn btn-primary" type="submit">Filter</button>
                    @if (request()->hasAny(['q', 'status', 'staff', 'date']))
                        <a href="{{ route('deliveries.index') }}" class="btn btn-outline-secondary">Clear</a>
                    @endif
                </div>
            </form>
        </div>

        @if ($deliveries->isEmpty())
            <div class="ws-empty"><i class="fa-solid fa-truck-fast d-block"></i>No deliveries match. Delivery orders show up here automatically.</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Order</th><th>Customer and address</th><th>Staff</th><th>Scheduled</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($deliveries as $delivery)
                        @php $cancelled = $delivery->order->status === 'cancelled'; @endphp
                        <tr>
                            <td>
                                <a href="{{ route('orders.show', $delivery->order) }}" class="fw-semibold text-decoration-none">{{ $delivery->order->order_number }}</a>
                                <div class="small text-secondary">₱{{ number_format($delivery->order->total_amount, 2) }}</div>
                            </td>
                            <td style="min-width:220px">
                                <div class="fw-semibold">{{ $delivery->order->customer->name }}</div>
                                <div class="small text-secondary">{{ $delivery->order->customer->phone }}</div>
                                <div class="small">{{ \Illuminate\Support\Str::limit($delivery->address, 70) }}</div>
                            </td>
                            <td>{{ $delivery->deliveryPerson?->name ?? '-' }}</td>
                            <td class="text-nowrap">{{ $delivery->scheduled_at?->format('M d, g:i A') ?? '-' }}</td>
                            <td>
                                @if ($cancelled)
                                    <span class="badge text-bg-secondary">Order cancelled</span>
                                @else
                                    <span class="badge text-bg-{{ $delivery->status_badge }}">{{ $delivery->status_label }}</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                @unless ($cancelled || $delivery->status === 'delivered')
                                    @if (in_array($delivery->status, ['assigned', 'failed'], true))
                                        <form method="POST" action="{{ route('deliveries.status', $delivery) }}" class="d-inline">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="action" value="dispatch">
                                            <button class="btn btn-sm btn-primary" type="submit"><i class="fa-solid fa-truck-fast me-1"></i>{{ $delivery->status === 'failed' ? 'Retry' : 'Send out' }}</button>
                                        </form>
                                    @endif
                                    @if ($delivery->status === 'out_for_delivery')
                                        <form method="POST" action="{{ route('deliveries.status', $delivery) }}" class="d-inline" data-confirm="Mark {{ $delivery->order->order_number }} as delivered? The order will be completed.">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="action" value="deliver">
                                            <button class="btn btn-sm btn-success" type="submit"><i class="fa-solid fa-circle-check me-1"></i>Delivered</button>
                                        </form>
                                        <form method="POST" action="{{ route('deliveries.status', $delivery) }}" class="d-inline" id="fail-{{ $delivery->id }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="action" value="fail">
                                            <input type="hidden" name="reason" value="">
                                            <button class="btn btn-sm btn-outline-danger" type="button" onclick="var r = prompt('Why did it fail? (optional)'); if (r !== null) { var f = document.getElementById('fail-{{ $delivery->id }}'); f.querySelector('[name=reason]').value = r; f.submit(); }">Failed</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('deliveries.edit', $delivery) }}" class="btn btn-sm btn-outline-secondary" title="Assign or edit"><i class="fa-solid fa-pen"></i></a>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if ($deliveries->hasPages())
                <div class="ws-card-body border-top">{{ $deliveries->links('pagination::bootstrap-5') }}</div>
            @endif
        @endif
    </div>
@endsection
