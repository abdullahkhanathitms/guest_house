@extends('layouts.guest')

@section('title', 'Forgot Password')

@section('content')
<p class="text-muted small mb-3">Enter your account email address to reset your password.</p>
<form method="POST" action="{{ route('password.email') }}">
    @csrf
    <div class="mb-3">
        <label for="email" class="form-label fw-semibold small">Email Address</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus>
    </div>

    <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold mb-3">
        Continue Reset
    </button>
    <div class="text-center">
        <a href="{{ route('login') }}" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to Login</a>
    </div>
</form>
@endsection
