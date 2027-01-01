@extends('layouts.app')

@section('title', 'Edit Booking ' . $booking->booking_number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('bookings.index') }}">Bookings</a></li>
    <li class="breadcrumb-item"><a href="{{ route('bookings.show', $booking) }}">{{ $booking->booking_number }}</a></li>
@endsection

@section('content')
<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Edit Booking {{ $booking->booking_number }}</h2>
            <div class="gh-page-subtitle">Changes automatically update the linked Financial Ledger entry and record an audit trail</div>
        </div>
    </div>
    <a href="{{ route('bookings.show', $booking) }}" class="btn btn-light"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to Booking</a>
</div>

<div class="gh-card p-4">
    <form action="{{ route('bookings.update', $booking) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label small">Booking Date *</label>
                <input type="date" name="booking_date" class="form-control" value="{{ old('booking_date', $booking->booking_date?->toDateString()) }}" required>
            </div>
            <div class="col-md-5">
                <label class="form-label small">Haji Name / Description *</label>
                <input type="text" name="haji_name_description" class="form-control" value="{{ old('haji_name_description', $booking->haji_name_description ?: $booking->guest?->full_name) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small">Voucher #</label>
                <input type="text" name="voucher_number" class="form-control" value="{{ old('voucher_number', $booking->voucher_number) }}">
            </div>

            <div class="col-md-4">
                <label class="form-label small">Hotel Name</label>
                <select name="hotel_id" class="form-select">
                    <option value="">-- None --</option>
                    @foreach($hotels as $ht)
                        <option value="{{ $ht->id }}" {{ old('hotel_id', $booking->hotel_id) == $ht->id ? 'selected' : '' }}>{{ $ht->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small">Ledger Account</label>
                <select name="ledger_account_id" class="form-select">
                    @foreach($ledgerAccounts as $acc)
                        <option value="{{ $acc->id }}" {{ old('ledger_account_id', $booking->ledger_account_id) == $acc->id ? 'selected' : '' }}>{{ $acc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small">Room Info *</label>
                <input type="text" name="room_info" class="form-control" value="{{ old('room_info', $booking->room_info) }}" placeholder="e.g., 2 ROOM, 7 PEX">
            </div>

            <div class="col-md-3">
                <label class="form-label small">Check-In Date *</label>
                <input type="date" name="check_in_date" class="form-control" value="{{ old('check_in_date', $booking->check_in_date?->toDateString()) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Check-Out Date *</label>
                <input type="date" name="check_out_date" class="form-control" value="{{ old('check_out_date', $booking->check_out_date?->toDateString()) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Assigned Physical Room</label>
                <select name="room_id" class="form-select">
                    <option value="">-- Group / No Specific Room --</option>
                    @foreach($rooms as $r)
                        <option value="{{ $r->id }}" {{ old('room_id', $booking->room_id) == $r->id ? 'selected' : '' }}>
                            {{ $r->hotel?->name ? $r->hotel->name.' — ' : '' }}Room {{ $r->room_number }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Pricing Mode</label>
                <select name="pricing_mode" class="form-select">
                    <option value="per_person" {{ old('pricing_mode', $booking->pricing_mode) === 'per_person' ? 'selected' : '' }}>Per Person (Persons × Nights × Rate)</option>
                    <option value="per_room" {{ old('pricing_mode', $booking->pricing_mode) === 'per_room' ? 'selected' : '' }}>Per Room (Nights × Rate)</option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small">Persons *</label>
                <input type="number" name="persons" class="form-control" value="{{ old('persons', $booking->persons ?: $booking->adults) }}" min="1" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Rate *</label>
                <input type="number" step="0.01" name="room_price_per_night" class="form-control" value="{{ old('room_price_per_night', $booking->room_price_per_night) }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Manual Override</label>
                <input type="number" step="0.01" name="manual_receivable_override" class="form-control" value="{{ old('manual_receivable_override', $booking->manual_receivable_override) }}" min="0">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Extra Beds</label>
                <input type="number" name="extra_beds" class="form-control" value="{{ old('extra_beds', $booking->extra_beds) }}" min="0">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Discount</label>
                <input type="number" step="0.01" name="discount_amount" class="form-control" value="{{ old('discount_amount', $booking->discount_amount) }}" min="0">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Tax (%)</label>
                <input type="number" step="0.01" name="tax_percentage" class="form-control" value="{{ old('tax_percentage', $booking->tax_percentage) }}" min="0" max="100">
            </div>

            <div class="col-md-6">
                <label class="form-label small">Remarks</label>
                <textarea name="remarks" class="form-control" rows="2">{{ old('remarks', $booking->remarks ?? $booking->notes) }}</textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label small">Audit Reason for Edit</label>
                <input type="text" name="change_reason" class="form-control" value="{{ old('change_reason') }}" placeholder="e.g., Adjusted nights or rate per client request">
            </div>
        </div>
        <div class="mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-hotel btn-lg px-4"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save Changes &amp; Sync Ledger</button>
        </div>
    </form>
</div>
@endsection
