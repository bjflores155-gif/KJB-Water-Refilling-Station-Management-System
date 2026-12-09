@extends('layouts.app')
@section('title', 'Customers')

@section('content')
    <div class="ws-card">
        <div class="ws-card-head">
            <form method="GET" action="{{ route('customers.index') }}" class="d-flex gap-2 flex-grow-1" role="search">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control" style="max-width:340px"
                       placeholder="Search name, phone, email or address" aria-label="Search customers">
                <button class="btn btn-primary" type="submit"><i class="fa-solid fa-magnifying-glass"></i><span class="visually-hidden">Search</span></button>
                @if (request('q'))
                    <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Clear</a>
                @endif
            </form>
            <a href="{{ route('customers.create') }}" class="btn btn-primary ms-auto"><i class="fa-solid fa-plus me-1"></i> Add customer</a>
        </div>

        @if ($customers->isEmpty())
            <div class="ws-empty">
                <i class="fa-solid fa-users d-block"></i>
                @if (request('q'))
                    No customers match "{{ request('q') }}".
                @else
                    No customers yet. Add your first customer to start taking orders.
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>Name</th><th>Phone</th><th>Address</th><th class="text-end">Orders</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($customers as $customer)
                        <tr>
                            <td><a href="{{ route('customers.show', $customer) }}" class="fw-semibold text-decoration-none">{{ $customer->name }}</a></td>
                            <td>{{ $customer->phone }}</td>
                            <td class="text-secondary">{{ \Illuminate\Support\Str::limit($customer->address, 50) ?: '-' }}</td>
                            <td class="text-end">{{ $customer->orders_count }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('orders.create', ['customer' => $customer->id]) }}" class="btn btn-sm btn-outline-primary" title="New order"><i class="fa-solid fa-cart-plus"></i></a>
                                <a href="{{ route('customers.edit', $customer) }}" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                @if (auth()->user()->isAdmin())
                                    <form method="POST" action="{{ route('customers.destroy', $customer) }}" class="d-inline"
                                          data-confirm="Delete {{ $customer->name }}? Their past orders are kept.">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if ($customers->hasPages())
                <div class="ws-card-body border-top">{{ $customers->links('pagination::bootstrap-5') }}</div>
            @endif
        @endif
    </div>
@endsection
