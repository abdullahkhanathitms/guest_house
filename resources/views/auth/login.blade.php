@extends('layouts.guest')

@section('title', 'Login')

@section('content')
<form method="POST" action="{{ route('login.attempt') }}">
    @csrf
    <div class="mb-3">
        <label for="login" class="form-label small">Username or Email</label>
        <div class="input-group">
            <span class="input-group-text"><i class="fa-solid fa-user" aria-hidden="true"></i></span>
            <input type="text" id="login" name="login" value="{{ old('login') }}" class="form-control @error('login') is-invalid @enderror" placeholder="admin or email@domain.com" required autofocus>
        </div>
    </div>

    <div class="mb-3">
        <label for="password" class="form-label small">Password</label>
        <div class="input-group">
            <span class="input-group-text"><i class="fa-solid fa-lock" aria-hidden="true"></i></span>
            <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
            <label class="form-check-label small" for="remember">Remember Me</label>
        </div>
        <a href="{{ route('password.request') }}" class="small fw-semibold text-decoration-none" style="color: var(--hotel-secondary);">Forgot Password?</a>
    </div>

    <button type="submit" class="btn btn-hotel btn-lg w-100">
        <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
        <span>Sign In</span>
    </button>
</form>
@endsection
