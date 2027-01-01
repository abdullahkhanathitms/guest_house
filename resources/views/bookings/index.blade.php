@extends('layouts.app')

@section('title', 'Bookings')

@section('content')
@php use App\Support\HotelFormat; $currency = HotelFormat::currency($appSettings['currency_symbol'] ?? 'SAR'); @endphp

<div class="gh-page-header">
    <div>
        <h2 class="gh-page-title">Booking &amp; Reservation Management</h2>
        <div class="text-muted small">Manage hotel reservations, group/PEX stays, check-ins, check-outs, and receivables</div>
    </div>
    @permission('bookings.create')
    <a href="{{ route('bookings.create') }}" class="btn btn-hotel">
        <i class="bi bi-calendar-plus me-1"></i> New Booking
    </a>
    @endpermission
</div>

<!-- Summary Strip -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="gh-card p-3"><div class="small text-muted">Reserved</div><div class="fs-4 fw-bold text-warning">{{ $stats['reserved'] }}</div></div></div>
    <div class="col-6 col-md-3"><div class="gh-card p-3"><div class="small text-muted">Checked In</div><div class="fs-4 fw-bold text-success">{{ $stats['checked_in'] }}</div></div></div>
    <div class="col-6 col-md-3"><div class="gh-card p-3"><div class="small text-muted">Checked Out</div><div class="fs-4 fw-bold" style="color: var(--hotel-primary);">{{ $stats['checked_out'] }}</div></div></div>
    <div class="col-6 col-md-3"><div class="gh-card p-3"><div class="small text-muted">Cancelled</div><div class="fs-4 fw-bold text-danger">{{ $stats['cancelled'] }}</div></div></div>
</div>

<!-- Search & Filters -->
<div class="gh-card p-3 mb-3">
    <form method="GET" action="{{ route('bookings.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Haji name, Voucher #, Booking ID, Room Info...">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Hotel</label>
            <select name="hotel_id" class="form-select form-select-sm">
                <option value="">All Hotels</option>
                @foreach($hotels as $ht)
                    <option value="{{ $ht->id }}" {{ request('hotel_id') == $ht->id ? 'selected' : '' }}>{{ $ht->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All Statuses</option>
                <option value="reserved" {{ request('status') === 'reserved' ? 'selected' : '' }}>Reserved</option>
                <option value="checked_in" {{ request('status') === 'checked_in' ? 'selected' : '' }}>Checked In</option>
                <option value="checked_out" {{ request('status') === 'checked_out' ? 'selected' : '' }}>Checked Out</option>
                <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>
        </div>
        <div class="col-md-1">
            <label class="form-label small fw-semibold">From</label>
            <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-1">
            <label class="form-label small fw-semibold">To</label>
            <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-1">
            <label class="form-label small fw-semibold">Sort</label>
            <select name="sort" class="form-select form-select-sm">
                <option value="latest" {{ request('sort', 'latest') === 'latest' ? 'selected' : '' }}>Latest</option>
                <option value="booking_date" {{ request('sort') === 'booking_date' ? 'selected' : '' }}>Date</option>
                <option value="check_in" {{ request('sort') === 'check_in' ? 'selected' : '' }}>Check-In</option>
                <option value="amount" {{ request('sort') === 'amount' ? 'selected' : '' }}>Amount</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-sm btn-hotel flex-grow-1"><i class="bi bi-search me-1"></i> Filter</button>
            <a href="{{ route('bookings.index') }}" class="btn btn-sm btn-light border">Clear</a>
        </div>
    </form>
</div>

<!-- Bookings Table -->
<div class="gh-card">
    <div class="table-responsive">
        <table class="table gh-table">
            <thead>
            <tr>
                <th>Date</th>
                <th>Voucher # / ID</th>
                <th>Haji Name / Description</th>
                <th>Hotel</th>
                <th>Check In</th>
                <th>Check Out</th>
                <th>Room Info</th>
                <th class="text-end">Persons</th>
                <th class="text-end">Nights</th>
                <th class="text-end">Rate</th>
                <th class="text-end">Received</th>
                <th class="text-end">Receivable</th>
                <th class="text-end">Net Balance</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($bookings as $booking)
                <tr>
                    <td class="text-nowrap">{{ HotelFormat::date($booking->booking_date) }}</td>
                    <td class="fw-bold text-nowrap">
                        <a href="{{ route('bookings.show', $booking) }}" class="text-decoration-none" style="color: var(--hotel-primary);">
                            {{ $booking->voucher_number ?: $booking->booking_number }}
                        </a>
                        @if($booking->voucher_number)
                            <div class="text-muted fw-normal" style="font-size: 0.7rem;">{{ $booking->booking_number }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="fw-semibold">{{ $booking->haji_name_description ?: $booking->guest?->full_name }}</div>
                        @if($booking->guest?->phone)
                            <div class="text-muted small">{{ $booking->guest->phone }}</div>
                        @endif
                    </td>
                    <td>{{ $booking->hotel?->name ?? '-' }}</td>
                    <td class="text-nowrap">{{ HotelFormat::date($booking->check_in_date) }}</td>
                    <td class="text-nowrap">{{ HotelFormat::date($booking->check_out_date) }}</td>
                    <td>
                        <span class="badge bg-light text-dark border">{{ $booking->room_info ?: ($booking->room ? 'Room '.$booking->room->room_number : '-') }}</span>
                    </td>
                    <td class="text-end">{{ $booking->persons ?: ($booking->adults + $booking->children) }}</td>
                    <td class="text-end">{{ $booking->nights }}</td>
                    <td class="text-end">{{ number_format((float) $booking->room_price_per_night, 2) }}</td>
                    <td class="text-end text-success fw-semibold">{{ HotelFormat::money($booking->paid_amount, $currency) }}</td>
                    <td class="text-end fw-semibold">{{ HotelFormat::money($booking->total_amount, $currency) }}</td>
                    <td class="text-end {{ $booking->balance_amount > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                        {{ HotelFormat::money($booking->balance_amount, $currency) }}
                    </td>
                    <td>
                        <span class="gh-badge gh-badge-{{ $booking->status }}">
                            {{ ucwords(str_replace('_', ' ', $booking->status)) }}
                        </span>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('bookings.show', $booking) }}" class="btn btn-sm btn-outline-hotel" title="View Details">
                            <i class="bi bi-eye"></i>
                        </a>
                        @if(in_array($booking->status, ['reserved', 'checked_in']))
                            @permission('bookings.edit')
                            <a href="{{ route('bookings.edit', $booking) }}" class="btn btn-sm btn-beige" title="Edit"><i class="bi bi-pencil"></i></a>
                            @endpermission
                        @endif
                        @if($booking->status === 'reserved')
                            @permission('bookings.checkin_checkout')
                            <form action="{{ route('bookings.check-in', $booking) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success" title="Check In"><i class="bi bi-box-arrow-in-right"></i></button>
                            </form>
                            @endpermission
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="15">
                        <div class="hotel-empty-state">
                            <i class="bi bi-calendar-x"></i>
                            <div class="fw-semibold">No bookings match your filters.</div>
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $bookings->links() }}</div>
</div>
@endsection
