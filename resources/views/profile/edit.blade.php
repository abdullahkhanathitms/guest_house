@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
<div class="gh-page-header">
    <div>
        <h2 class="gh-page-title">Profile &amp; Account Security</h2>
        <div class="text-muted small">Manage your profile information and password</div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="gh-card p-4">
            <h5 class="fw-bold mb-3" style="color: var(--gh-navy-dark);">Profile Details</h5>
            <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Full Name</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Username</label>
                        <input type="text" name="username" class="form-control" value="{{ old('username', $user->username) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Phone</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Email Address</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Profile Photo</label>
                    <input type="file" name="avatar" class="form-control" accept="image/*">
                </div>
                <button type="submit" class="btn btn-navy">Save Profile</button>
            </form>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="gh-card p-4">
            <h5 class="fw-bold mb-3" style="color: var(--gh-navy-dark);">Change Password</h5>
            <form action="{{ route('profile.password') }}" method="POST">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">New Password</label>
                    <input type="password" name="password" class="form-control" required minlength="6">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Confirm New Password</label>
                    <input type="password" name="password_confirmation" class="form-control" required minlength="6">
                </div>
                <button type="submit" class="btn btn-outline-navy">Update Password</button>
            </form>
        </div>
    </div>
</div>
@endsection
