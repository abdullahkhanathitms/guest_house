@extends('layouts.guest')

@section('title', 'Reset Password')

@section('content')
<form method="POST" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="mb-3">
        <label for="email" class="form-label fw-semibold small">Email Address</label>
        <input type="email" id="email" name="email" value="{{ old('email', $email) }}" class="form-control" required>
    </div>
    <div class="mb-3">
        <label for="password" class="form-label fw-semibold small">New Password</label>
        <input type="password" id="password" name="password" class="form-control" required minlength="6">
    </div>
    <div class="mb-3">
        <label for="password_confirmation" class="form-label fw-semibold small">Confirm Password</label>
        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required minlength="6">
    </div>

    <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold">Update Password</button>
</form>
@endsection
