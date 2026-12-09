@extends('layouts.app')
@section('title', 'Add customer')

@section('content')
    <div class="ws-card" style="max-width:820px">
        <div class="ws-card-head"><h2 class="h6 mb-0">Customer details</h2></div>
        <form method="POST" action="{{ route('customers.store') }}" class="ws-card-body">
            @csrf
            @include('customers._form')
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary">Save customer</button>
                <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
@endsection
