@extends('layouts.app')
@section('title', 'Edit product')

@section('content')
    <div class="ws-card" style="max-width:820px">
        <div class="ws-card-head"><h2 class="h6 mb-0">{{ $product->name }}</h2></div>
        <form method="POST" action="{{ route('products.update', $product) }}" class="ws-card-body">
            @csrf
            @method('PUT')
            @include('products._form')
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary">Save changes</button>
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
@endsection
