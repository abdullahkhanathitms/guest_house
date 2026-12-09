@extends('layouts.app')

@section('title', 'Bookings')

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'Rs.'; @endphp

<div class="gh-page-header">
    <div>
        <h2 class="gh-page-title">Booking &amp; Reservation Management</h2>
        <div class="text-muted small">Manage advance reservations, walk-ins, check-ins, and check-outs</div>
    </div>
    @permission('bookings.create')
    <a href="{{ route('bookings.create') }}" class="btn btn-navy">
        <i class="bi bi-calendar-plus me-1"></i> New Booking
    </a>
    @endpermission
</div>

<!-- Summary Strip -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="gh-card p-3">
            <div class="small text-muted">Reserved</div>
            <div class="fs-4 fw-bold text-warning">{{ $stats['reserved'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="gh-card p-3">
            <div class="small text-muted">Checked In</div>
            <div class="fs-4 fw-bold text-success">{{ $stats['checked_in'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="gh-card p-3">
            <div class="small text-muted">Checked Out</div>
            <div class="fs-4 fw-bold text-primary">{{ $stats['checked_out'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="gh-card p-3">
            <div class="small text-muted">Cancelled</div>
            <div class="fs-4 fw-bold text-danger">{{ $stats['cancelled'] }}</div>
        </div>
    </div>
</div>

<!-- Search & Filters -->
<div class="gh-card p-3 mb-3">
    <form method="GET" action="{{ route('bookings.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Booking ID, guest name, phone, CNIC, room...">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <option value="reserved" {{ request('status') === 'reserved' ? 'selected' : '' }}>Reserved</option>
                <option value="checked_in" {{ request('status') === 'checked_in' ? 'selected' : '' }}>Checked In</option>
                <option value="checked_out" {{ request('status') === 'checked_out' ? 'selected' : '' }}>Checked Out</option>
                <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Check-In From</label>
            <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Check-In To</label>
            <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-navy flex-grow-1"><i class="bi bi-search me-1"></i> Filter</button>
            <a href="{{ route('bookings.index') }}" class="btn btn-light border">Reset</a>
        </div>
    </form>
</div>

<!-- Bookings Table -->
<div class="gh-card">
    <div class="table-responsive">
        <table class="table gh-table">
            <thead>
            <tr>
                <th>Booking ID</th>
                <th>Guest</th>
                <th>Room</th>
                <th>Check-In</th>
                <th>Check-Out</th>
                <th>Nights</th>
                <th>Total</th>
                <th>Paid</th>
                <th>Balance</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($bookings as $booking)
                <tr>
                    <td class="fw-bold" style="color: var(--gh-navy);">
                        <a href="{{ route('bookings.show', $booking) }}" class="text-decoration-none">{{ $booking->booking_number }}</a>
                        <div class="text-muted fw-normal" style="font-size: 0.72rem;">{{ ucwords(str_replace('_', '-', $booking->booking_type)) }}</div>
                    </td>
                    <td>
                        <div class="fw-semibold">{{ $booking->guest?->full_name }}</div>
                        <div class="text-muted small">{{ $booking->guest?->phone }}</div>
                    </td>
                    <td>
                        <span class="fw-semibold">Room {{ $booking->room?->room_number }}</span>
                        <div class="text-muted small">{{ $booking->room?->roomType?->name }}</div>
                    </td>
                    <td>{{ $booking->check_in_date?->format('d-m-Y') }}</td>
                    <td>{{ $booking->check_out_date?->format('d-m-Y') }}</td>
                    <td>{{ $booking->nights }}</td>
                    <td class="fw-semibold">{{ $currency }} {{ number_format((float) $booking->total_amount, 0) }}</td>
                    <td class="text-success fw-semibold">{{ $currency }} {{ number_format((float) $booking->paid_amount, 0) }}</td>
                    <td class="{{ $booking->balance_amount > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                        {{ $currency }} {{ number_format((float) $booking->balance_amount, 0) }}
                    </td>
                    <td>
                        <span class="gh-badge gh-badge-{{ $booking->status }}">
                            {{ ucwords(str_replace('_', ' ', $booking->status)) }}
                        </span>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('bookings.show', $booking) }}" class="btn btn-sm btn-outline-navy" title="View Details">
                            <i class="bi bi-eye"></i>
                        </a>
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
                    <td colspan="11" class="text-center py-5 text-muted">
                        <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>
                        No bookings match your filters.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $bookings->links() }}</div>
</div>
@endsection
