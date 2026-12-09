@extends('layouts.guest')

@section('title', 'Login')

@section('content')
<form method="POST" action="{{ route('login.attempt') }}">
    @csrf
    <div class="mb-3">
        <label for="login" class="form-label fw-semibold small">Username or Email</label>
        <div class="input-group">
            <span class="input-group-text bg-light"><i class="bi bi-person text-muted"></i></span>
            <input type="text" id="login" name="login" value="{{ old('login') }}" class="form-control @error('login') is-invalid @enderror" placeholder="admin or email@domain.com" required autofocus>
        </div>
    </div>

    <div class="mb-3">
        <label for="password" class="form-label fw-semibold small">Password</label>
        <div class="input-group">
            <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
            <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
            <label class="form-check-label small" for="remember">Remember Me</label>
        </div>
        <a href="{{ route('password.request') }}" class="small text-decoration-none" style="color: var(--gh-navy);">Forgot Password?</a>
    </div>

    <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold">
        <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
    </button>
</form>
@endsection
