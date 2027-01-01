@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-circle-user" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Profile &amp; Account Security</h2>
            <div class="gh-page-subtitle">Manage your profile information and password</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-6">
        <div class="gh-card p-4">
            <div class="gh-section-heading mb-3">
                <i class="fa-solid fa-id-card" aria-hidden="true"></i>
                <span>Profile Details</span>
            </div>
            <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label class="form-label small">Full Name</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small">Username</label>
                        <input type="text" name="username" class="form-control" value="{{ old('username', $user->username) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Phone</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Email Address</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Profile Photo</label>
                    <input type="file" name="avatar" class="form-control" accept="image/*">
                </div>
                <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save Profile</button>
            </form>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="gh-card p-4">
            <div class="gh-section-heading mb-3">
                <i class="fa-solid fa-key" aria-hidden="true"></i>
                <span>Change Password</span>
            </div>
            <form action="{{ route('profile.password') }}" method="POST">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label class="form-label small">Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small">New Password</label>
                    <input type="password" name="password" class="form-control" required minlength="6">
                </div>
                <div class="mb-3">
                    <label class="form-label small">Confirm New Password</label>
                    <input type="password" name="password_confirmation" class="form-control" required minlength="6">
                </div>
                <button type="submit" class="btn btn-outline-hotel"><i class="fa-solid fa-lock" aria-hidden="true"></i> Update Password</button>
            </form>
        </div>
    </div>
</div>
@endsection
