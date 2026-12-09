@extends('layouts.app')
@section('title', 'Edit user')

@section('content')
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="ws-card">
                <div class="ws-card-head"><h2 class="h6 mb-0">{{ $user->name }}</h2></div>
                <form method="POST" action="{{ route('users.update', $user) }}" class="ws-card-body">
                    @csrf @method('PUT')
                    @include('users._form')
                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">Save changes</button>
                        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-lg-4">@include('users._permissions')</div>
    </div>
@endsection
