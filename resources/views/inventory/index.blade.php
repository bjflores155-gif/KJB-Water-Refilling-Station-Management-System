@extends('layouts.app')
@section('title', 'Inventory')

@section('content')
    @if ($lowItems->isNotEmpty())
        <div class="alert alert-danger d-flex gap-2 align-items-start" role="alert">
            <i class="fa-solid fa-triangle-exclamation mt-1"></i>
            <div>
                <div class="fw-semibold">Low stock: {{ $lowItems->count() }} {{ \Illuminate\Support\Str::plural('item', $lowItems->count()) }} need restocking</div>
                <div class="small">
                    @foreach ($lowItems as $low)
                        <a href="{{ route('inventory.adjust', $low) }}" class="alert-link">{{ $low->name }}</a> ({{ $low->quantity }} left)@if (! $loop->last), @endif
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3"><div class="ws-card ws-stat"><span class="ws-stat-icon"><i class="fa-solid fa-bottle-water"></i></span><div><div class="ws-stat-value">{{ number_format($filledTotal) }}</div><div class="ws-stat-label">Filled, ready to sell</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="ws-card ws-stat"><span class="ws-stat-icon"><i class="fa-regular fa-circle"></i></span><div><div class="ws-stat-value">{{ number_format($emptyTotal) }}</div><div class="ws-stat-label">Empty containers</div></div></div></div>
        <div class="col-12 col-xl-6 d-flex gap-2 align-items-center justify-content-xl-end flex-wrap">
            <a href="{{ route('inventory.returns') }}" class="btn btn-primary"><i class="fa-solid fa-rotate-left me-1"></i> Container returns</a>
            <a href="{{ route('inventory.transactions') }}" class="btn btn-outline-primary"><i class="fa-solid fa-clock-rotate-left me-1"></i> History</a>
        </div>
    </div>

    <div class="ws-card">
        <div class="ws-card-head">
            <form method="GET" action="{{ route('inventory.index') }}" class="d-flex gap-2 flex-grow-1 flex-wrap" role="search">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control" style="max-width:240px" placeholder="Search items" aria-label="Search items">
                <select name="type" class="form-select" style="max-width:170px" aria-label="Type">
                    <option value="">Filled and empty</option>
                    <option value="filled" @selected(request('type') === 'filled')>Filled stock</option>
                    <option value="empty" @selected(request('type') === 'empty')>Empty containers</option>
                </select>
                <div class="form-check d-flex align-items-center gap-2 mb-0 ms-1">
                    <input class="form-check-input mt-0" type="checkbox" name="low" value="1" id="low" @checked(request()->boolean('low'))>
                    <label class="form-check-label" for="low">Low stock only</label>
                </div>
                <button class="btn btn-primary" type="submit">Filter</button>
                @if (request()->hasAny(['q', 'type', 'low']))<a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary">Clear</a>@endif
            </form>
        </div>

        @if ($items->isEmpty())
            <div class="ws-empty"><i class="fa-solid fa-boxes-stacked d-block"></i>No stock items match.</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Item</th><th>Type</th><th class="text-end">On hand</th><th class="text-end">Warn at</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <td class="fw-semibold">{{ $item->name }}</td>
                            <td><span class="badge text-bg-{{ $item->type === 'filled' ? 'primary' : 'secondary' }}">{{ $item->type === 'filled' ? 'Filled' : 'Empty' }}</span></td>
                            <td class="text-end fw-semibold">{{ number_format($item->quantity) }}</td>
                            <td class="text-end">{{ number_format($item->low_stock_threshold) }}</td>
                            <td>
                                @if ($item->quantity === 0)<span class="badge text-bg-danger">Out of stock</span>
                                @elseif ($item->isLow())<span class="badge text-bg-warning">Low</span>
                                @else<span class="badge text-bg-success">OK</span>@endif
                            </td>
                            <td class="text-end"><a href="{{ route('inventory.adjust', $item) }}" class="btn btn-sm btn-outline-primary">Update stock</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if ($items->hasPages())<div class="ws-card-body border-top">{{ $items->links('pagination::bootstrap-5') }}</div>@endif
        @endif
    </div>
@endsection
