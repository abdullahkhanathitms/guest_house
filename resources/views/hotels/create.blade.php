@extends('layouts.app')

@section('title', 'Add Hotel')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('hotels.index') }}">Hotels</a></li>
@endsection

@section('content')
<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-circle-plus" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Add Hotel Property</h2>
            <div class="gh-page-subtitle">Property Code: <strong>{{ $nextHotelCode }}</strong></div>
        </div>
    </div>
    <a href="{{ route('hotels.index') }}" class="btn btn-light">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        <span>Back to Hotels</span>
    </a>
</div>

<div class="gh-card p-4">
    <form action="{{ route('hotels.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small">Hotel Name *</label>
                <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="e.g., DAR AYESHA, MARKAZ QUBA" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Status *</label>
                <select name="status" class="form-select" required>
                    <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="maintenance" {{ old('status') === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                    <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Contact Person</label>
                <input type="text" name="contact_person" class="form-control" value="{{ old('contact_person') }}" placeholder="Manager / Reception">
            </div>
            <div class="col-md-4">
                <label class="form-label small">Contact Phone</label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="+966 ...">
            </div>
            <div class="col-md-4">
                <label class="form-label small">Email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small">Hotel Image</label>
                <input type="file" name="image" class="form-control" accept="image/*">
            </div>
            <div class="col-12">
                <label class="form-label small">Hotel Address</label>
                <input type="text" name="address" class="form-control" value="{{ old('address') }}" placeholder="Street, District, City">
            </div>
            <div class="col-md-6">
                <label class="form-label small">Description</label>
                <textarea name="description" class="form-control" rows="3" placeholder="Property highlights, distance to Haram, room amenities...">{{ old('description') }}</textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label small">Remarks</label>
                <textarea name="remarks" class="form-control" rows="3" placeholder="Operational notes or supplier remarks...">{{ old('remarks') }}</textarea>
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_default" value="1" id="isDefaultHotel" {{ old('is_default') ? 'checked' : '' }}>
                    <label class="form-check-label small" for="isDefaultHotel">Set as Default Hotel Property</label>
                </div>
            </div>
        </div>
        <div class="mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-hotel btn-lg px-4">
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                <span>Save Hotel</span>
            </button>
        </div>
    </form>
</div>
@endsection
