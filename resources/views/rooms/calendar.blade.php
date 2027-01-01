@extends('layouts.app')

@section('title', 'Room Availability Calendar')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('rooms.index') }}">Rooms</a></li>
@endsection

@section('content')
<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Room Availability Calendar ({{ $start->format('F Y') }})</h2>
            <div class="gh-page-subtitle">Real-time reservation matrix calculated from active bookings</div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <form method="GET" action="{{ route('rooms.calendar') }}" class="d-flex flex-wrap gap-2 align-items-center">
            <select name="hotel_id" class="form-select form-select-sm" style="width: auto;">
                <option value="">All Hotels</option>
                @foreach($hotels as $ht)
                    <option value="{{ $ht->id }}" {{ ($hotelId ?? '') == $ht->id ? 'selected' : '' }}>{{ $ht->name }}</option>
                @endforeach
            </select>
            <input type="month" name="month" value="{{ $month }}" class="form-control form-control-sm" style="width: auto;">
            <button type="submit" class="btn btn-sm btn-hotel"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Go</button>
        </form>
        <a href="{{ route('rooms.index') }}" class="btn btn-sm btn-light"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to Rooms</a>
    </div>
</div>

<div class="gh-card p-3 mb-3 d-flex flex-wrap gap-3 small fw-semibold">
    <span><span class="badge bg-success">&nbsp;&nbsp;</span> Checked In</span>
    <span><span class="badge bg-warning text-dark">&nbsp;&nbsp;</span> Reserved</span>
    <span><span class="badge bg-secondary">&nbsp;&nbsp;</span> Checked Out</span>
    <span><span class="badge bg-light border text-dark">&nbsp;&nbsp;</span> Available</span>
</div>

<div class="gh-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-0 text-center" style="font-size: 0.75rem;">
            <thead>
            <tr>
                <th class="text-start bg-light" style="min-width: 120px;">Room</th>
                @for($d = 1; $d <= $daysInMonth; $d++)
                    <th class="bg-light">{{ $d }}</th>
                @endfor
            </tr>
            </thead>
            <tbody>
            @foreach($rooms as $room)
                <tr>
                    <td class="text-start fw-bold bg-light">
                        <a href="{{ route('rooms.show', $room) }}" class="text-decoration-none" style="color: var(--hotel-primary);">{{ $room->room_number }}</a>
                        <div class="text-muted fw-normal" style="font-size: 0.67rem;">{{ $room->roomType?->name }}</div>
                    </td>
                    @for($d = 1; $d <= $daysInMonth; $d++)
                        @php
                            $dayDate = $start->copy()->day($d)->toDateString();
                            $booking = $room->bookings->first(function ($b) use ($dayDate) {
                                return $b->check_in_date->toDateString() <= $dayDate && $b->check_out_date->toDateString() > $dayDate;
                            });
                        @endphp
                        @if($booking)
                            @php
                                $cls = match($booking->status) {
                                    'checked_in' => 'bg-success text-white',
                                    'reserved' => 'bg-warning text-dark',
                                    default => 'bg-secondary text-white',
                                };
                            @endphp
                            <td class="{{ $cls }}" title="{{ $booking->booking_number }} - {{ $booking->guest?->full_name }}">
                                <a href="{{ route('bookings.show', $booking) }}" class="text-reset text-decoration-none d-block fw-bold">B</a>
                            </td>
                        @else
                            <td class="text-muted">-</td>
                        @endif
                    @endfor
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
