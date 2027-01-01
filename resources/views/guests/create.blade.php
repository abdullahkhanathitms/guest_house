@extends('layouts.app')

@section('title', 'Register Guest / Group')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('guests.index') }}">Guests &amp; Groups</a></li>
@endsection

@section('content')
<div class="gh-page-header">
    <div>
        <h2 class="gh-page-title">Register Guest / Group</h2>
        <div class="text-muted small">Guest Code: <strong>{{ $nextGuestCode }}</strong></div>
    </div>
    <a href="{{ route('guests.index') }}" class="btn btn-light border">Back to Guests</a>
</div>

<div class="gh-card p-4">
    <form action="{{ route('guests.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="row g-3">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Haji Name / Guest Name / Group Label *</label>
                <input type="text" name="full_name" class="form-control" value="{{ old('full_name') }}" placeholder="e.g., ABUBAKAR, M HAMZA, or Group Label" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Guest / Group Description</label>
                <input type="text" name="group_description" class="form-control" value="{{ old('group_description') }}" placeholder="e.g., NST Group, Family Package, Quad Cash">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Category *</label>
                <select name="guest_type" class="form-select" id="guestTypeSelect">
                    <option value="local" {{ old('guest_type') === 'local' ? 'selected' : '' }}>Local</option>
                    <option value="foreign" {{ old('guest_type') === 'foreign' ? 'selected' : '' }}>Foreign / Haji</option>
                    <option value="group" {{ old('guest_type') === 'group' ? 'selected' : '' }}>Group Booking</option>
                    <option value="corporate" {{ old('guest_type') === 'corporate' ? 'selected' : '' }}>Corporate / Agency</option>
                    <option value="vip" {{ old('guest_type') === 'vip' ? 'selected' : '' }}>VIP</option>
                </select>
            </div>

            <div class="col-md-4"><label class="form-label small fw-semibold">Contact Number</label><input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="Optional for group records"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Alternate Phone</label><input type="text" name="alternate_phone" class="form-control" value="{{ old('alternate_phone') }}"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">CNIC / National ID</label><input type="text" name="cnic" class="form-control" value="{{ old('cnic') }}"></div>

            <div class="col-md-3"><label class="form-label small fw-semibold">Father / Husband Name</label><input type="text" name="father_husband_name" class="form-control" value="{{ old('father_husband_name') }}"></div>
            <div class="col-md-3"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" class="form-control" value="{{ old('email') }}"></div>
            <div class="col-md-2"><label class="form-label small fw-semibold">City</label><input type="text" name="city" class="form-control" value="{{ old('city') }}"></div>
            <div class="col-md-2"><label class="form-label small fw-semibold">Country</label><input type="text" name="country" class="form-control" value="{{ old('country', 'Saudi Arabia') }}"></div>
            <div class="col-md-2"><label class="form-label small fw-semibold">Nationality</label><input type="text" name="nationality" class="form-control" value="{{ old('nationality', 'Pakistani') }}"></div>

            <div class="col-12"><label class="form-label small fw-semibold">Permanent Address</label><input type="text" name="address" class="form-control" value="{{ old('address') }}"></div>

            <div class="col-12">
                <div class="p-3 rounded border" style="background: var(--hotel-ivory);">
                    <div class="fw-semibold small mb-2" style="color: var(--hotel-primary);">Identification Details (Passport / Visa — Optional)</div>
                    <div class="row g-2">
                        <div class="col-md-4"><label class="small">Passport Number</label><input type="text" name="passport_number" class="form-control" value="{{ old('passport_number') }}"></div>
                        <div class="col-md-4"><label class="small">Visa Number</label><input type="text" name="visa_number" class="form-control" value="{{ old('visa_number') }}"></div>
                        <div class="col-md-4"><label class="small">Visa Expiry Date</label><input type="date" name="visa_expiry" class="form-control" value="{{ old('visa_expiry') }}"></div>
                    </div>
                </div>
            </div>

            <div class="col-md-4"><label class="form-label small fw-semibold">Guest Photo</label><input type="file" name="photo" class="form-control" accept="image/*"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">ID Front Image / PDF</label><input type="file" name="cnic_front" class="form-control" accept="image/*,.pdf"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">ID Back Image / PDF</label><input type="file" name="cnic_back" class="form-control" accept="image/*,.pdf"></div>

            <div class="col-12">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="is_group" value="1" id="isGroupChk" {{ old('is_group') ? 'checked' : '' }}>
                    <label class="form-check-label small" for="isGroupChk">Mark as Group / Batch Record</label>
                </div>
                <label class="form-label small fw-semibold">Remarks</label>
                <textarea name="notes" class="form-control" rows="2">{{ old('notes') }}</textarea>
            </div>
        </div>
        <div class="mt-3"><button type="submit" class="btn btn-hotel px-4">Save Guest / Group</button></div>
    </form>
</div>
@endsection
