@extends('layouts.app')
@section('title', 'Add product')

@section('content')
    <div class="ws-card" style="max-width:820px">
        <div class="ws-card-head"><h2 class="h6 mb-0">Product details</h2></div>
        <form method="POST" action="{{ route('products.store') }}" class="ws-card-body">
            @csrf
            @include('products._form')
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary">Save product</button>
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
@endsection
