@extends('layouts.app')

@section('title', $hotel->name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('hotels.index') }}">Hotels</a></li>
@endsection

@section('content')
@php use App\Support\HotelFormat; $currency = HotelFormat::currency($appSettings['currency_symbol'] ?? 'SAR'); @endphp

<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-building" aria-hidden="true"></i></div>
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <h2 class="gh-page-title">{{ $hotel->name }}</h2>
                <span class="gh-badge gh-badge-{{ $hotel->status }}">{{ ucfirst($hotel->status) }}</span>
                @if($hotel->is_default)
                    <span class="badge px-2 py-1" style="background: var(--hotel-beige); color: var(--hotel-primary);">Default</span>
                @endif
            </div>
            <div class="gh-page-subtitle">{{ $hotel->hotel_code }} • {{ $hotel->address ?: 'No address recorded' }}</div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('hotels.index') }}" class="btn btn-light">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            <span>All Hotels</span>
        </a>
        @permission('rooms.manage')
        <a href="{{ route('rooms.create', ['hotel_id' => $hotel->id]) }}" class="btn btn-bronze">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
            <span>Add Room</span>
        </a>
        @endpermission
        @permission('bookings.create')
        <a href="{{ route('bookings.create', ['hotel_id' => $hotel->id]) }}" class="btn btn-hotel">
            <i class="fa-solid fa-calendar-plus" aria-hidden="true"></i>
            <span>New Booking</span>
        </a>
        @endpermission
        @permission('hotels.manage')
        <a href="{{ route('hotels.edit', $hotel) }}" class="btn btn-outline-hotel">
            <i class="fa-solid fa-pen" aria-hidden="true"></i>
            <span>Edit Hotel</span>
        </a>
        @if($hotel->canBeDeleted())
            <form action="{{ route('hotels.destroy', $hotel) }}" method="POST" data-confirm="Delete hotel {{ $hotel->name }}?">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">
                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                    <span>Delete</span>
                </button>
            </form>
        @endif
        @endpermission
    </div>
</div>

<!-- Hotel Overview Row -->
<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="gh-card overflow-hidden h-100">
            <img src="{{ $hotel->image_url }}" alt="{{ $hotel->name }}" class="w-100" style="height: 215px; object-fit: cover;">
            <div class="p-3 p-md-4 small">
                <div class="gh-section-heading mb-2">
                    <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                    <span>Property Information</span>
                </div>
                <div class="mb-2"><strong>Contact Person:</strong> {{ $hotel->contact_person ?? '-' }}</div>
                <div class="mb-2"><strong>Phone:</strong> {{ $hotel->phone ?? '-' }}</div>
                <div class="mb-2"><strong>Email:</strong> {{ $hotel->email ?? '-' }}</div>
                <div class="mb-2"><strong>Description:</strong> {{ $hotel->description ?? '-' }}</div>
                <div><strong>Remarks:</strong> {{ $hotel->remarks ?? '-' }}</div>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="gh-kpi-card accent-brown">
                    <div class="gh-kpi-top">
                        <div class="gh-kpi-icon brown"><i class="fa-solid fa-door-open" aria-hidden="true"></i></div>
                        <div>
                            <div class="gh-kpi-value">{{ $stats['total_rooms'] }}</div>
                            <div class="gh-kpi-label">Total Rooms</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="gh-kpi-card accent-green">
                    <div class="gh-kpi-top">
                        <div class="gh-kpi-icon green"><i class="fa-solid fa-bed" aria-hidden="true"></i></div>
                        <div>
                            <div class="gh-kpi-value text-success">{{ $stats['available_rooms'] }}</div>
                            <div class="gh-kpi-label">Available</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="gh-kpi-card accent-amber">
                    <div class="gh-kpi-top">
                        <div class="gh-kpi-icon amber"><i class="fa-solid fa-key" aria-hidden="true"></i></div>
                        <div>
                            <div class="gh-kpi-value">{{ $stats['occupied_rooms'] }}</div>
                            <div class="gh-kpi-label">Occupied</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="gh-kpi-card accent-purple">
                    <div class="gh-kpi-top">
                        <div class="gh-kpi-icon purple"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i></div>
                        <div>
                            <div class="gh-kpi-value">{{ $stats['total_bookings'] }}</div>
                            <div class="gh-kpi-label">Total Bookings</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="gh-kpi-card accent-bronze">
                    <div class="gh-kpi-top">
                        <div class="gh-kpi-icon bronze"><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i></div>
                        <div>
                            <div class="gh-kpi-value">{{ HotelFormat::money($stats['total_receivable'], $currency) }}</div>
                            <div class="gh-kpi-label">Total Receivable</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="gh-kpi-card accent-green">
                    <div class="gh-kpi-top">
                        <div class="gh-kpi-icon green"><i class="fa-solid fa-coins" aria-hidden="true"></i></div>
                        <div>
                            <div class="gh-kpi-value text-success">{{ HotelFormat::money($stats['total_received'], $currency) }}</div>
                            <div class="gh-kpi-label">Total Amount Received</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="gh-card">
            <div class="gh-card-header">
                <h6 class="gh-card-title">
                    <span class="gh-card-icon"><i class="fa-solid fa-door-open" aria-hidden="true"></i></span>
                    <span>Rooms in {{ $hotel->name }}</span>
                </h6>
            </div>
            <div class="table-responsive">
                <table class="table gh-table table-sm">
                    <thead><tr><th>Room No.</th><th>Room Info / Name</th><th>Type</th><th>Capacity</th><th>Rate</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    @forelse($hotel->rooms as $rm)
                        <tr>
                            <td class="fw-bold">{{ $rm->room_number }}</td>
                            <td>{{ $rm->room_info ?: $rm->room_name }}</td>
                            <td>{{ $rm->roomType?->name ?? '-' }}</td>
                            <td>{{ $rm->capacity }}</td>
                            <td class="fw-semibold">{{ HotelFormat::money($rm->effective_price, $currency) }}</td>
                            <td><span class="gh-badge gh-badge-{{ $rm->status }}">{{ ucwords(str_replace('_', ' ', $rm->status)) }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('rooms.show', $rm) }}" class="btn btn-sm btn-outline-hotel">
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i> View
                                </a>
                            </td>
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
    <div class="gh-card-header">
        <h6 class="gh-card-title">
            <span class="gh-card-icon"><i class="fa-solid fa-calendar-week" aria-hidden="true"></i></span>
            <span>Hotel Bookings</span>
        </h6>
    </div>
    <div class="table-responsive">
        <table class="table gh-table table-sm">
            <thead><tr><th>Date</th><th>Voucher #</th><th>Haji / Guest</th><th>Room Info</th><th>Check-In</th><th>Check-Out</th><th>Persons</th><th>Nights</th><th>Receivable</th><th>Received</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($recentBookings as $b)
                <tr>
                    <td class="text-nowrap">{{ HotelFormat::date($b->booking_date) }}</td>
                    <td><a href="{{ route('bookings.show', $b) }}" class="fw-bold text-decoration-none" style="color: var(--hotel-primary);">{{ $b->voucher_number ?: $b->booking_number }}</a></td>
                    <td class="fw-medium">{{ $b->haji_name_description ?: $b->guest?->full_name }}</td>
                    <td>{{ $b->room_info ?: ($b->room ? 'Room '.$b->room->room_number : '-') }}</td>
                    <td class="text-nowrap">{{ HotelFormat::date($b->check_in_date) }}</td>
                    <td class="text-nowrap">{{ HotelFormat::date($b->check_out_date) }}</td>
                    <td>{{ $b->persons }}</td>
                    <td>{{ $b->nights }}</td>
                    <td class="fw-semibold">{{ HotelFormat::money($b->total_amount, $currency) }}</td>
                    <td class="text-success fw-semibold">{{ HotelFormat::money($b->paid_amount, $currency) }}</td>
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
