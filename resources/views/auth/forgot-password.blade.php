@extends('layouts.guest')

@section('title', 'Forgot Password')

@section('content')
<p class="text-muted small mb-3">Enter your account email address to reset your password.</p>
<form method="POST" action="{{ route('password.email') }}">
    @csrf
    <div class="mb-3">
        <label for="email" class="form-label small">Email Address</label>
        <div class="input-group">
            <span class="input-group-text"><i class="fa-solid fa-envelope" aria-hidden="true"></i></span>
            <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus>
        </div>
    </div>

    <button type="submit" class="btn btn-hotel btn-lg w-100 mb-3">
        <i class="fa-solid fa-key" aria-hidden="true"></i>
        <span>Continue Reset</span>
    </button>
    <div class="text-center">
        <a href="{{ route('login') }}" class="small fw-semibold text-decoration-none" style="color: var(--hotel-secondary);">
            <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>Back to Login
        </a>
    </div>
</form>
@endsection
