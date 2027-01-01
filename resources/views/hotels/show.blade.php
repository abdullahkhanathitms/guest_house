@extends('layouts.app')

@section('title', $hotel->name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('hotels.index') }}">Hotels</a></li>
@endsection

@section('content')
@php use App\Support\HotelFormat; $currency = HotelFormat::currency($appSettings['currency_symbol'] ?? 'SAR'); @endphp

<div class="gh-page-header">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h2 class="gh-page-title">{{ $hotel->name }}</h2>
            <span class="gh-badge gh-badge-{{ $hotel->status }}">{{ ucfirst($hotel->status) }}</span>
            @if($hotel->is_default)
                <span class="badge" style="background: var(--hotel-beige); color: var(--hotel-primary);">Default</span>
            @endif
        </div>
        <div class="text-muted small">{{ $hotel->hotel_code }} • {{ $hotel->address ?: 'No address recorded' }}</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('hotels.index') }}" class="btn btn-light border">All Hotels</a>
        @permission('rooms.manage')
        <a href="{{ route('rooms.create', ['hotel_id' => $hotel->id]) }}" class="btn btn-bronze"><i class="bi bi-plus-lg me-1"></i> Add Room</a>
        @endpermission
        @permission('bookings.create')
        <a href="{{ route('bookings.create', ['hotel_id' => $hotel->id]) }}" class="btn btn-hotel"><i class="bi bi-calendar-plus me-1"></i> New Booking</a>
        @endpermission
        @permission('hotels.manage')
        <a href="{{ route('hotels.edit', $hotel) }}" class="btn btn-outline-hotel">Edit Hotel</a>
        @if($hotel->canBeDeleted())
            <form action="{{ route('hotels.destroy', $hotel) }}" method="POST" data-confirm="Delete hotel {{ $hotel->name }}?">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">Delete</button>
            </form>
        @endif
        @endpermission
    </div>
</div>

<!-- Hotel Overview Row -->
<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="gh-card overflow-hidden h-100">
            <img src="{{ $hotel->image_url }}" alt="{{ $hotel->name }}" class="w-100" style="height: 200px; object-fit: cover;">
            <div class="p-3 small">
                <div class="mb-1"><strong>Contact Person:</strong> {{ $hotel->contact_person ?? '-' }}</div>
                <div class="mb-1"><strong>Phone:</strong> {{ $hotel->phone ?? '-' }}</div>
                <div class="mb-1"><strong>Email:</strong> {{ $hotel->email ?? '-' }}</div>
                <div class="mb-1"><strong>Description:</strong> {{ $hotel->description ?? '-' }}</div>
                <div><strong>Remarks:</strong> {{ $hotel->remarks ?? '-' }}</div>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3"><div class="gh-card p-3"><div class="small text-muted">Total Rooms</div><div class="fs-4 fw-bold">{{ $stats['total_rooms'] }}</div></div></div>
            <div class="col-6 col-md-3"><div class="gh-card p-3"><div class="small text-muted">Available</div><div class="fs-4 fw-bold text-success">{{ $stats['available_rooms'] }}</div></div></div>
            <div class="col-6 col-md-3"><div class="gh-card p-3"><div class="small text-muted">Occupied</div><div class="fs-4 fw-bold">{{ $stats['occupied_rooms'] }}</div></div></div>
            <div class="col-6 col-md-3"><div class="gh-card p-3"><div class="small text-muted">Total Bookings</div><div class="fs-4 fw-bold">{{ $stats['total_bookings'] }}</div></div></div>
            <div class="col-md-6"><div class="gh-card p-3"><div class="small text-muted">Total Receivable</div><div class="fs-5 fw-bold">{{ HotelFormat::money($stats['total_receivable'], $currency) }}</div></div></div>
            <div class="col-md-6"><div class="gh-card p-3"><div class="small text-muted">Total Amount Received</div><div class="fs-5 fw-bold text-success">{{ HotelFormat::money($stats['total_received'], $currency) }}</div></div></div>
        </div>

        <div class="gh-card">
            <div class="gh-card-header"><h6 class="gh-card-title">Rooms in {{ $hotel->name }}</h6></div>
            <div class="table-responsive">
                <table class="table gh-table table-sm">
                    <thead><tr><th>Room No.</th><th>Room Info / Name</th><th>Type</th><th>Capacity</th><th>Rate</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse($hotel->rooms as $rm)
                        <tr>
                            <td class="fw-bold">{{ $rm->room_number }}</td>
                            <td>{{ $rm->room_info ?: $rm->room_name }}</td>
                            <td>{{ $rm->roomType?->name ?? '-' }}</td>
                            <td>{{ $rm->capacity }}</td>
                            <td>{{ HotelFormat::money($rm->effective_price, $currency) }}</td>
                            <td><span class="gh-badge gh-badge-{{ $rm->status }}">{{ ucwords(str_replace('_', ' ', $rm->status)) }}</span></td>
                            <td class="text-end"><a href="{{ route('rooms.show', $rm) }}" class="btn btn-sm btn-outline-hotel py-0">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-3">No rooms assigned to this hotel yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Recent Bookings -->
<div class="gh-card">
    <div class="gh-card-header"><h6 class="gh-card-title">Hotel Bookings</h6></div>
    <div class="table-responsive">
        <table class="table gh-table table-sm">
            <thead><tr><th>Date</th><th>Voucher #</th><th>Haji / Guest</th><th>Room Info</th><th>Check-In</th><th>Check-Out</th><th>Persons</th><th>Nights</th><th>Receivable</th><th>Received</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($recentBookings as $b)
                <tr>
                    <td>{{ HotelFormat::date($b->booking_date) }}</td>
                    <td><a href="{{ route('bookings.show', $b) }}" class="fw-semibold text-decoration-none">{{ $b->voucher_number ?: $b->booking_number }}</a></td>
                    <td>{{ $b->haji_name_description ?: $b->guest?->full_name }}</td>
                    <td>{{ $b->room_info ?: ($b->room ? 'Room '.$b->room->room_number : '-') }}</td>
                    <td>{{ HotelFormat::date($b->check_in_date) }}</td>
                    <td>{{ HotelFormat::date($b->check_out_date) }}</td>
                    <td>{{ $b->persons }}</td>
                    <td>{{ $b->nights }}</td>
                    <td>{{ HotelFormat::money($b->total_amount, $currency) }}</td>
                    <td class="text-success">{{ HotelFormat::money($b->paid_amount, $currency) }}</td>
                    <td><span class="gh-badge gh-badge-{{ $b->status }}">{{ ucwords(str_replace('_', ' ', $b->status)) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="11" class="text-center text-muted py-4">No bookings for this hotel yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $recentBookings->links() }}</div>
</div>
@endsection
