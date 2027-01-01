@extends('layouts.app')

@section('title', 'Edit ' . $guest->full_name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('guests.index') }}">Guests &amp; Groups</a></li>
    <li class="breadcrumb-item"><a href="{{ route('guests.show', $guest) }}">{{ $guest->full_name }}</a></li>
@endsection

@section('content')
<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-user-pen" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Edit Guest / Group: {{ $guest->full_name }}</h2>
            <div class="gh-page-subtitle">{{ $guest->guest_code }}</div>
        </div>
    </div>
    <a href="{{ route('guests.show', $guest) }}" class="btn btn-light"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to Profile</a>
</div>

<div class="gh-card p-4">
    <form action="{{ route('guests.update', $guest) }}" method="POST" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="row g-3">
            <div class="col-md-5"><label class="form-label small">Haji Name / Guest Name / Group Label *</label><input type="text" name="full_name" class="form-control" value="{{ old('full_name', $guest->full_name) }}" required></div>
            <div class="col-md-4"><label class="form-label small">Guest / Group Description</label><input type="text" name="group_description" class="form-control" value="{{ old('group_description', $guest->group_description) }}"></div>
            <div class="col-md-3">
                <label class="form-label small">Category *</label>
                <select name="guest_type" class="form-select">
                    @foreach(['local', 'foreign', 'group', 'corporate', 'vip'] as $t)
                        <option value="{{ $t }}" {{ old('guest_type', $guest->guest_type) === $t ? 'selected' : '' }}>{{ strtoupper($t) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4"><label class="form-label small">Contact Number</label><input type="text" name="phone" class="form-control" value="{{ old('phone', $guest->phone) }}"></div>
            <div class="col-md-4"><label class="form-label small">Alternate Phone</label><input type="text" name="alternate_phone" class="form-control" value="{{ old('alternate_phone', $guest->alternate_phone) }}"></div>
            <div class="col-md-4"><label class="form-label small">CNIC / National ID</label><input type="text" name="cnic" class="form-control" value="{{ old('cnic', $guest->cnic) }}"></div>

            <div class="col-md-3"><label class="form-label small">Father / Husband Name</label><input type="text" name="father_husband_name" class="form-control" value="{{ old('father_husband_name', $guest->father_husband_name) }}"></div>
            <div class="col-md-3"><label class="form-label small">Email</label><input type="email" name="email" class="form-control" value="{{ old('email', $guest->email) }}"></div>
            <div class="col-md-2"><label class="form-label small">City</label><input type="text" name="city" class="form-control" value="{{ old('city', $guest->city) }}"></div>
            <div class="col-md-2"><label class="form-label small">Country</label><input type="text" name="country" class="form-control" value="{{ old('country', $guest->country) }}"></div>
            <div class="col-md-2"><label class="form-label small">Nationality</label><input type="text" name="nationality" class="form-control" value="{{ old('nationality', $guest->nationality) }}"></div>
            <div class="col-12"><label class="form-label small">Address</label><input type="text" name="address" class="form-control" value="{{ old('address', $guest->address) }}"></div>

            <div class="col-md-4"><label class="form-label small">Passport Number</label><input type="text" name="passport_number" class="form-control" value="{{ old('passport_number', $guest->passport_number) }}"></div>
            <div class="col-md-4"><label class="form-label small">Visa Number</label><input type="text" name="visa_number" class="form-control" value="{{ old('visa_number', $guest->visa_number) }}"></div>
            <div class="col-md-4"><label class="form-label small">Visa Expiry</label><input type="date" name="visa_expiry" class="form-control" value="{{ old('visa_expiry', $guest->visa_expiry?->toDateString()) }}"></div>

            <div class="col-md-4"><label class="form-label small">Replace Photo</label><input type="file" name="photo" class="form-control" accept="image/*"></div>
            <div class="col-md-4"><label class="form-label small">Replace ID Front</label><input type="file" name="cnic_front" class="form-control" accept="image/*,.pdf"></div>
            <div class="col-md-4"><label class="form-label small">Replace ID Back</label><input type="file" name="cnic_back" class="form-control" accept="image/*,.pdf"></div>
            <div class="col-12">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="is_group" value="1" id="isGroupChk" {{ old('is_group', $guest->is_group) ? 'checked' : '' }}>
                    <label class="form-check-label small" for="isGroupChk">Mark as Group / Batch Record</label>
                </div>
                <label class="form-label small">Remarks</label>
                <textarea name="notes" class="form-control" rows="2">{{ old('notes', $guest->notes) }}</textarea>
            </div>
        </div>
        <div class="mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-hotel btn-lg px-4"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Update Guest / Group</button>
        </div>
    </form>
</div>
@endsection
