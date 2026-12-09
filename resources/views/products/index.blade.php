@extends('layouts.app')
@section('title', 'Products')

@section('content')
    @php $isAdmin = auth()->user()->isAdmin(); @endphp
    <div class="ws-card">
        <div class="ws-card-head">
            <form method="GET" action="{{ route('products.index') }}" class="d-flex gap-2 flex-grow-1 flex-wrap" role="search">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control" style="max-width:260px" placeholder="Search products" aria-label="Search products">
                <select name="status" class="form-select" style="max-width:170px" aria-label="Filter by status">
                    <option value="">All products</option>
                    <option value="active" @selected(request('status') === 'active')>Available</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Not available</option>
                </select>
                <button class="btn btn-primary" type="submit">Filter</button>
                @if (request('q') || request('status'))
                    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Clear</a>
                @endif
            </form>
            @if ($isAdmin)
                <a href="{{ route('products.create') }}" class="btn btn-primary ms-auto"><i class="fa-solid fa-plus me-1"></i> Add product</a>
            @endif
        </div>

        @if ($products->isEmpty())
            <div class="ws-empty"><i class="fa-solid fa-bottle-water d-block"></i>No products found.</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Product</th><th class="text-end">Price</th><th class="text-end">In stock</th><th>Status</th>@if ($isAdmin)<th class="text-end">Actions</th>@endif</tr>
                    </thead>
                    <tbody>
                    @foreach ($products as $product)
                        @php $stock = $product->stock; @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $product->name }}</div>
                                @if ($product->description)<div class="small text-secondary">{{ \Illuminate\Support\Str::limit($product->description, 70) }}</div>@endif
                            </td>
                            <td class="text-end">₱{{ number_format($product->price, 2) }}</td>
                            <td class="text-end">
                                @if ($stock)
                                    <span class="badge text-bg-{{ $stock->isLow() ? 'danger' : 'success' }}">{{ $stock->quantity }}</span>
                                    @if ($stock->isLow())<div class="small text-danger">Low stock</div>@endif
                                @else
                                    <span class="text-secondary">-</span>
                                @endif
                            </td>
                            <td><span class="badge text-bg-{{ $product->is_active ? 'success' : 'secondary' }}">{{ $product->is_active ? 'Available' : 'Not available' }}</span></td>
                            @if ($isAdmin)
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                    <form method="POST" action="{{ route('products.destroy', $product) }}" class="d-inline"
                                          data-confirm="Delete {{ $product->name }}? Past orders keep their record of it.">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if ($products->hasPages())
                <div class="ws-card-body border-top">{{ $products->links('pagination::bootstrap-5') }}</div>
            @endif
        @endif
    </div>
@endsection
