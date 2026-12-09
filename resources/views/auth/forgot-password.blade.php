@extends('layouts.guest')
@section('title', 'Reset password')

@section('content')
    <h1 class="h3 mb-1">Reset your password</h1>
    <p class="text-secondary mb-4">Enter your account email and we will send you a reset link.</p>

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <div class="mb-4">
            <label for="email" class="form-label fw-semibold">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}"
                   class="form-control form-control-lg @error('email') is-invalid @enderror" autofocus required>
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100">Send reset link</button>
    </form>

    <p class="text-center mt-4 mb-0"><a href="{{ route('login') }}"><i class="fa-solid fa-arrow-left me-1"></i> Back to sign in</a></p>
@endsection
