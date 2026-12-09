@extends('layouts.app')
@section('title', 'Stock history')

@section('content')
    <div class="ws-card">
        <div class="ws-card-head">
            <form method="GET" action="{{ route('inventory.transactions') }}" class="row g-2 flex-grow-1">
                <div class="col-12 col-md-4">
                    <select name="item" class="form-select" aria-label="Item">
                        <option value="">All items</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}" @selected((string) request('item') === (string) $item->id)>{{ $item->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="type" class="form-select" aria-label="Type">
                        <option value="">Any type</option>
                        @foreach (\App\Models\InventoryTransaction::TYPES as $key => $label)
                            <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control" aria-label="From date"></div>
                <div class="col-6 col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control" aria-label="To date"></div>
                <div class="col-6 col-md-2 d-flex gap-2">
                    <button class="btn btn-primary" type="submit">Filter</button>
                    @if (request()->hasAny(['item', 'type', 'from', 'to']))<a href="{{ route('inventory.transactions') }}" class="btn btn-outline-secondary">Clear</a>@endif
                </div>
            </form>
            <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary ms-auto"><i class="fa-solid fa-arrow-left me-1"></i> Inventory</a>
        </div>

        @if ($transactions->isEmpty())
            <div class="ws-empty"><i class="fa-solid fa-clock-rotate-left d-block"></i>No stock movements found.</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Date</th><th>Item</th><th>Type</th><th class="text-end">Change</th><th class="text-end">Before to after</th><th>Order</th><th>By</th><th>Notes</th></tr></thead>
                    <tbody>
                    @foreach ($transactions as $t)
                        <tr>
                            <td class="text-nowrap">{{ $t->created_at->format('M d, g:i A') }}</td>
                            <td>{{ $t->inventory->name }}</td>
                            <td>{{ \App\Models\InventoryTransaction::TYPES[$t->type] ?? $t->type }}</td>
                            <td class="text-end fw-semibold {{ $t->quantity < 0 ? 'text-danger' : 'text-success' }}">{{ $t->quantity > 0 ? '+' : '' }}{{ $t->quantity }}</td>
                            <td class="text-end text-nowrap">{{ $t->quantity_before }} to {{ $t->quantity_after }}</td>
                            <td>@if ($t->order)<a href="{{ route('orders.show', $t->order) }}" class="text-decoration-none">{{ $t->order->order_number }}</a>@else - @endif</td>
                            <td>{{ $t->user?->name ?? '-' }}</td>
                            <td class="text-secondary">{{ $t->notes ?: '-' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if ($transactions->hasPages())<div class="ws-card-body border-top">{{ $transactions->links('pagination::bootstrap-5') }}</div>@endif
        @endif
    </div>
@endsection
