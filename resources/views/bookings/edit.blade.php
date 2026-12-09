@extends('layouts.app')

@section('title', 'Edit Booking ' . $booking->booking_number)

@section('content')
<div class="gh-page-header">
    <h2 class="gh-page-title">Edit Booking {{ $booking->booking_number }}</h2>
    <a href="{{ route('bookings.show', $booking) }}" class="btn btn-light border">Back to Booking</a>
</div>

<div class="gh-card p-4">
    <form action="{{ route('bookings.update', $booking) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Adults</label>
                <input type="number" name="adults" class="form-control" value="{{ old('adults', $booking->adults) }}" min="1" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Children</label>
                <input type="number" name="children" class="form-control" value="{{ old('children', $booking->children) }}" min="0">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Room Price / Night</label>
                <input type="number" step="0.01" name="room_price_per_night" class="form-control" value="{{ old('room_price_per_night', $booking->room_price_per_night) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Extra Beds</label>
                <input type="number" name="extra_beds" class="form-control" value="{{ old('extra_beds', $booking->extra_beds) }}" min="0">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Extra Bed Charges</label>
                <input type="number" step="0.01" name="extra_bed_charges" class="form-control" value="{{ old('extra_bed_charges', $booking->extra_bed_charges) }}" min="0">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Discount Amount</label>
                <input type="number" step="0.01" name="discount_amount" class="form-control" value="{{ old('discount_amount', $booking->discount_amount) }}" min="0">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Tax (%)</label>
                <input type="number" step="0.01" name="tax_percentage" class="form-control" value="{{ old('tax_percentage', $booking->tax_percentage) }}" min="0" max="100">
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Notes</label>
                <textarea name="notes" class="form-control" rows="3">{{ old('notes', $booking->notes) }}</textarea>
            </div>
        </div>
        <div class="mt-3">
            <button type="submit" class="btn btn-navy">Save Changes</button>
        </div>
    </form>
</div>
@endsection
