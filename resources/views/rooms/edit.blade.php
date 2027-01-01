@extends('layouts.app')

@section('title', 'Edit Room ' . $room->room_number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('rooms.index') }}">Rooms</a></li>
    <li class="breadcrumb-item"><a href="{{ route('rooms.show', $room) }}">{{ $room->room_number }}</a></li>
@endsection

@section('content')
<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Edit Room {{ $room->room_number }}</h2>
            <div class="gh-page-subtitle">{{ $room->room_name }} • {{ $room->hotel?->name ?? 'Unassigned Hotel' }}</div>
        </div>
    </div>
    <a href="{{ route('rooms.show', $room) }}" class="btn btn-light"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to Room</a>
</div>

<div class="gh-card p-4 mb-3">
    <form action="{{ route('rooms.update', $room) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small">Hotel / Property</label>
                <select name="hotel_id" class="form-select">
                    <option value="">-- Select Hotel --</option>
                    @foreach($hotels as $ht)
                        <option value="{{ $ht->id }}" {{ old('hotel_id', $room->hotel_id) == $ht->id ? 'selected' : '' }}>{{ $ht->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Room Number *</label>
                <input type="text" name="room_number" class="form-control" value="{{ old('room_number', $room->room_number) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Room Name *</label>
                <input type="text" name="room_name" class="form-control" value="{{ old('room_name', $room->room_name) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Room Information</label>
                <input type="text" name="room_info" class="form-control" value="{{ old('room_info', $room->room_info) }}" placeholder="e.g. 2 ROOM, 7 PEX">
            </div>

            <div class="col-md-3">
                <label class="form-label small">Room Type *</label>
                <select name="room_type_id" class="form-select" required>
                    @foreach($roomTypes as $rt)
                        <option value="{{ $rt->id }}" {{ $room->room_type_id == $rt->id ? 'selected' : '' }}>{{ $rt->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Floor *</label>
                <input type="text" name="floor" class="form-control" value="{{ old('floor', $room->floor) }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Capacity *</label>
                <input type="number" name="capacity" class="form-control" value="{{ old('capacity', $room->capacity) }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Beds *</label>
                <input type="number" name="num_beds" class="form-control" value="{{ old('num_beds', $room->num_beds) }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Extra Bed Price *</label>
                <input type="number" step="0.01" name="extra_bed_price" class="form-control" value="{{ old('extra_bed_price', $room->extra_bed_price) }}" required>
            </div>

            <div class="col-md-3">
                <label class="form-label small">Regular Rate *</label>
                <input type="number" step="0.01" name="regular_price" class="form-control" value="{{ old('regular_price', $room->regular_price) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Seasonal Price</label>
                <input type="number" step="0.01" name="seasonal_price" class="form-control" value="{{ old('seasonal_price', $room->seasonal_price) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small">Status *</label>
                <select name="status" class="form-select">
                    @foreach(['available', 'occupied', 'reserved', 'cleaning', 'maintenance', 'out_of_order'] as $st)
                        <option value="{{ $st }}" {{ $room->status === $st ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Cleaning Status *</label>
                <select name="cleaning_status" class="form-select">
                    @foreach(['clean', 'dirty', 'cleaning_in_progress'] as $cs)
                        <option value="{{ $cs }}" {{ $room->cleaning_status === $cs ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $cs)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small">Facilities (comma-separated)</label>
                <input type="text" name="facilities" class="form-control" value="{{ old('facilities', implode(', ', $room->facilities ?? [])) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label small">Upload Additional Photos</label>
                <input type="file" name="images[]" class="form-control" multiple accept="image/*">
            </div>
            <div class="col-12">
                <label class="form-label small">Description</label>
                <textarea name="description" class="form-control" rows="2">{{ old('description', $room->description) }}</textarea>
            </div>
            <div class="col-12 d-flex gap-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="extra_bed_available" value="1" id="extraBedAvail" {{ $room->extra_bed_available ? 'checked' : '' }}>
                    <label class="form-check-label" for="extraBedAvail">Extra Bed Available</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_seasonal_active" value="1" id="seasonalActive" {{ $room->is_seasonal_active ? 'checked' : '' }}>
                    <label class="form-check-label" for="seasonalActive">Use Seasonal Price Currently</label>
                </div>
            </div>
        </div>
        <div class="mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-hotel btn-lg px-4"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Update Room</button>
        </div>
    </form>
</div>

@if($room->images->isNotEmpty())
<div class="gh-card p-3">
    <div class="gh-section-heading mb-3">
        <i class="fa-solid fa-images" aria-hidden="true"></i>
        <span>Uploaded Room Photos</span>
    </div>
    <div class="row g-2">
        @foreach($room->images as $img)
            <div class="col-6 col-md-3">
                <div class="border rounded-3 p-2 text-center bg-light">
                    <img src="{{ asset('storage/'.$img->image_path) }}" alt="Room Photo" class="img-fluid rounded mb-2" style="height: 110px; width: 100%; object-fit: cover;">
                    <form action="{{ route('rooms.images.destroy', [$room, $img]) }}" method="POST" data-confirm="Delete this room image?">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger w-100"><i class="fa-solid fa-trash" aria-hidden="true"></i> Remove</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif
@endsection
