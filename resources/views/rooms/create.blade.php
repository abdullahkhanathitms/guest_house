@extends('layouts.app')

@section('title', 'Add Room')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('rooms.index') }}">Rooms</a></li>
@endsection

@section('content')
<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-bed" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Add New Room</h2>
            <div class="gh-page-subtitle">Configure room number, hotel assignment, capacity, and nightly rate</div>
        </div>
    </div>
    <a href="{{ route('rooms.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to Rooms</a>
</div>

<div class="gh-card p-4">
    <form action="{{ route('rooms.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small">Hotel / Property</label>
                <select name="hotel_id" class="form-select">
                    <option value="">-- Select Hotel --</option>
                    @foreach($hotels as $ht)
                        <option value="{{ $ht->id }}" {{ old('hotel_id', $selectedHotelId) == $ht->id ? 'selected' : '' }}>{{ $ht->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Room Number / ID *</label>
                <input type="text" name="room_number" class="form-control" value="{{ old('room_number') }}" placeholder="101 or R-01" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Room Name *</label>
                <input type="text" name="room_name" class="form-control" value="{{ old('room_name') }}" placeholder="Deluxe Quad Suite" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Room Information</label>
                <input type="text" name="room_info" class="form-control" value="{{ old('room_info') }}" placeholder="e.g., 2 ROOM, 1 PEX, 4 ROOM, 7 PEX">
            </div>

            <div class="col-md-3">
                <label class="form-label small">Room Type *</label>
                <select name="room_type_id" class="form-select" required>
                    @foreach($roomTypes as $rt)
                        <option value="{{ $rt->id }}" {{ old('room_type_id') == $rt->id ? 'selected' : '' }}>{{ $rt->name }} (Base: {{ $rt->base_price }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Floor *</label>
                <input type="text" name="floor" class="form-control" value="{{ old('floor', '1st Floor') }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Capacity *</label>
                <input type="number" name="capacity" class="form-control" value="{{ old('capacity', 4) }}" min="1" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Beds *</label>
                <input type="number" name="num_beds" class="form-control" value="{{ old('num_beds', 2) }}" min="1" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Extra Bed Price *</label>
                <input type="number" step="0.01" name="extra_bed_price" class="form-control" value="{{ old('extra_bed_price', 0) }}" required>
            </div>

            <div class="col-md-3">
                <label class="form-label small">Room Rate *</label>
                <input type="number" step="0.01" name="regular_price" class="form-control" value="{{ old('regular_price', 120) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Seasonal Price</label>
                <input type="number" step="0.01" name="seasonal_price" class="form-control" value="{{ old('seasonal_price') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small">Availability Status *</label>
                <select name="status" class="form-select">
                    <option value="available">Available</option>
                    <option value="cleaning">Cleaning</option>
                    <option value="maintenance">Maintenance</option>
                    <option value="out_of_order">Out of Order</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Cleaning Status *</label>
                <select name="cleaning_status" class="form-select">
                    <option value="clean">Clean</option>
                    <option value="dirty">Dirty</option>
                    <option value="cleaning_in_progress">Cleaning in Progress</option>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label small">Facilities (comma-separated)</label>
                <input type="text" name="facilities" class="form-control" value="{{ old('facilities', 'AC, Wi-Fi, En-suite Bath, Housekeeping') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label small">Room Images</label>
                <input type="file" name="images[]" class="form-control" multiple accept="image/*">
            </div>
            <div class="col-12">
                <label class="form-label small">Description</label>
                <textarea name="description" class="form-control" rows="2">{{ old('description') }}</textarea>
            </div>
            <div class="col-12 d-flex gap-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="extra_bed_available" value="1" id="extraBedAvail" checked>
                    <label class="form-check-label" for="extraBedAvail">Extra Bed Available</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_seasonal_active" value="1" id="seasonalActive">
                    <label class="form-check-label" for="seasonalActive">Use Seasonal Price Currently</label>
                </div>
            </div>
        </div>
        <div class="mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-hotel btn-lg px-4"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Save Room</button>
        </div>
    </form>
</div>
@endsection
