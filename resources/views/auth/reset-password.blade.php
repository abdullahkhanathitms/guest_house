@extends('layouts.guest')

@section('title', 'Reset Password')

@section('content')
<form method="POST" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="mb-3">
        <label for="email" class="form-label small">Email Address</label>
        <div class="input-group">
            <span class="input-group-text"><i class="fa-solid fa-envelope" aria-hidden="true"></i></span>
            <input type="email" id="email" name="email" value="{{ old('email', $email) }}" class="form-control" required>
        </div>
    </div>
    <div class="mb-3">
        <label for="password" class="form-label small">New Password</label>
        <div class="input-group">
            <span class="input-group-text"><i class="fa-solid fa-lock" aria-hidden="true"></i></span>
            <input type="password" id="password" name="password" class="form-control" required minlength="6">
        </div>
    </div>
    <div class="mb-4">
        <label for="password_confirmation" class="form-label small">Confirm Password</label>
        <div class="input-group">
            <span class="input-group-text"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span>
            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required minlength="6">
        </div>
    </div>

    <button type="submit" class="btn btn-hotel btn-lg w-100">
        <i class="fa-solid fa-check-double" aria-hidden="true"></i>
        <span>Update Password</span>
    </button>
</form>
@endsection
