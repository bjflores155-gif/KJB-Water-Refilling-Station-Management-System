@extends('layouts.app')
@section('title', 'Edit customer')

@section('content')
    <div class="ws-card" style="max-width:820px">
        <div class="ws-card-head"><h2 class="h6 mb-0">{{ $customer->name }}</h2></div>
        <form method="POST" action="{{ route('customers.update', $customer) }}" class="ws-card-body">
            @csrf
            @method('PUT')
            @include('customers._form')
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary">Save changes</button>
                <a href="{{ route('customers.show', $customer) }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
@endsection
