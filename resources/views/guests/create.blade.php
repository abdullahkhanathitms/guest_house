@extends('layouts.app')

@section('title', 'Register Guest')

@section('content')
<div class="gh-page-header">
    <div>
        <h2 class="gh-page-title">Register New Guest</h2>
        <div class="text-muted small">Guest ID: <strong>{{ $nextGuestCode }}</strong></div>
    </div>
    <a href="{{ route('guests.index') }}" class="btn btn-light border">Back to Guests</a>
</div>

<div class="gh-card p-4">
    <form action="{{ route('guests.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="row g-3">
            <div class="col-md-4"><label class="form-label small fw-semibold">Full Name *</label><input type="text" name="full_name" class="form-control" value="{{ old('full_name') }}" required></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Father / Husband Name</label><input type="text" name="father_husband_name" class="form-control" value="{{ old('father_husband_name') }}"></div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Guest Type *</label>
                <select name="guest_type" class="form-select" id="guestTypeSelect">
                    <option value="local">Local</option>
                    <option value="foreign">Foreign</option>
                    <option value="corporate">Corporate</option>
                    <option value="vip">VIP</option>
                </select>
            </div>
            <div class="col-md-4"><label class="form-label small fw-semibold">CNIC Number</label><input type="text" name="cnic" class="form-control" value="{{ old('cnic') }}" placeholder="44103-1234567-1"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Phone Number *</label><input type="text" name="phone" class="form-control" value="{{ old('phone') }}" required></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Alternate Phone</label><input type="text" name="alternate_phone" class="form-control" value="{{ old('alternate_phone') }}"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" class="form-control" value="{{ old('email') }}"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">City</label><input type="text" name="city" class="form-control" value="{{ old('city') }}"></div>
            <div class="col-md-2"><label class="form-label small fw-semibold">Country *</label><input type="text" name="country" class="form-control" value="{{ old('country', 'Pakistan') }}" required></div>
            <div class="col-md-2"><label class="form-label small fw-semibold">Nationality *</label><input type="text" name="nationality" class="form-control" value="{{ old('nationality', 'Pakistani') }}" required></div>
            <div class="col-12"><label class="form-label small fw-semibold">Permanent Address</label><input type="text" name="address" class="form-control" value="{{ old('address') }}"></div>

            <!-- Foreign Guest Passport & Visa Fields -->
            <div class="col-12">
                <div class="p-3 rounded bg-light border">
                    <div class="fw-semibold small mb-2 text-muted">Foreign Guest Passport &amp; Visa Information (If Applicable)</div>
                    <div class="row g-2">
                        <div class="col-md-4"><label class="small">Passport Number</label><input type="text" name="passport_number" class="form-control" value="{{ old('passport_number') }}"></div>
                        <div class="col-md-4"><label class="small">Visa Number</label><input type="text" name="visa_number" class="form-control" value="{{ old('visa_number') }}"></div>
                        <div class="col-md-4"><label class="small">Visa Expiry Date</label><input type="date" name="visa_expiry" class="form-control" value="{{ old('visa_expiry') }}"></div>
                    </div>
                </div>
            </div>

            <!-- Secure Documents -->
            <div class="col-md-4"><label class="form-label small fw-semibold">Guest Photo</label><input type="file" name="photo" class="form-control" accept="image/*"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">CNIC Front Image / PDF</label><input type="file" name="cnic_front" class="form-control" accept="image/*,.pdf"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">CNIC Back Image / PDF</label><input type="file" name="cnic_back" class="form-control" accept="image/*,.pdf"></div>
            <div class="col-12"><label class="form-label small fw-semibold">Notes</label><textarea name="notes" class="form-control" rows="2">{{ old('notes') }}</textarea></div>
        </div>
        <div class="mt-3"><button type="submit" class="btn btn-navy">Save Guest</button></div>
    </form>
</div>
@endsection
