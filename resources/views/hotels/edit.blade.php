@extends('layouts.app')

@section('title', 'Edit ' . $hotel->name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('hotels.index') }}">Hotels</a></li>
    <li class="breadcrumb-item"><a href="{{ route('hotels.show', $hotel) }}">{{ $hotel->name }}</a></li>
@endsection

@section('content')
<div class="gh-page-header">
    <div>
        <h2 class="gh-page-title">Edit Hotel: {{ $hotel->name }}</h2>
        <div class="text-muted small">{{ $hotel->hotel_code }}</div>
    </div>
    <a href="{{ route('hotels.show', $hotel) }}" class="btn btn-light border"><i class="bi bi-arrow-left me-1"></i> Back to Hotel</a>
</div>

<div class="gh-card p-4">
    <form action="{{ route('hotels.update', $hotel) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Hotel Name *</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $hotel->name) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Status *</label>
                <select name="status" class="form-select" required>
                    @foreach(['active', 'maintenance', 'inactive'] as $st)
                        <option value="{{ $st }}" {{ old('status', $hotel->status) === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Contact Person</label>
                <input type="text" name="contact_person" class="form-control" value="{{ old('contact_person', $hotel->contact_person) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Contact Phone</label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone', $hotel->phone) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email', $hotel->email) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Replace Hotel Image</label>
                <input type="file" name="image" class="form-control" accept="image/*">
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Hotel Address</label>
                <input type="text" name="address" class="form-control" value="{{ old('address', $hotel->address) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Description</label>
                <textarea name="description" class="form-control" rows="3">{{ old('description', $hotel->description) }}</textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Remarks</label>
                <textarea name="remarks" class="form-control" rows="3">{{ old('remarks', $hotel->remarks) }}</textarea>
            </div>
            <div class="col-12 d-flex justify-content-between align-items-center">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_default" value="1" id="isDefaultHotel" {{ old('is_default', $hotel->is_default) ? 'checked' : '' }}>
                    <label class="form-check-label small" for="isDefaultHotel">Set as Default Hotel Property</label>
                </div>
                @if($hotel->image_path)
                    <img src="{{ $hotel->image_url }}" alt="{{ $hotel->name }}" class="rounded border" style="height: 54px; width: 82px; object-fit: cover;">
                @endif
            </div>
        </div>
        <div class="mt-3">
            <button type="submit" class="btn btn-hotel px-4"><i class="bi bi-save me-1"></i> Update Hotel</button>
        </div>
    </form>
</div>
@endsection
