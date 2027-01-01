@extends('layouts.app')

@section('title', 'Room ' . $room->room_number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('rooms.index') }}">Rooms</a></li>
@endsection

@section('content')
@php use App\Support\HotelFormat; $currency = HotelFormat::currency($appSettings['currency_symbol'] ?? 'SAR'); @endphp

<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-door-open" aria-hidden="true"></i></div>
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <h2 class="gh-page-title">Room {{ $room->room_number }} — {{ $room->room_name }}</h2>
                <span class="gh-badge gh-badge-{{ $room->status }}">{{ ucwords(str_replace('_', ' ', $room->status)) }}</span>
            </div>
            <div class="gh-page-subtitle">{{ $room->hotel?->name ? $room->hotel->name.' • ' : '' }}{{ $room->roomType?->name }}{{ $room->room_info ? ' • '.$room->room_info : '' }} • {{ $room->floor }} • Rate: <strong>{{ HotelFormat::money($room->effective_price, $currency) }}</strong></div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('rooms.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> All Rooms</a>
        @permission('rooms.manage')
        <a href="{{ route('rooms.edit', $room) }}" class="btn btn-outline-hotel"><i class="fa-solid fa-pen" aria-hidden="true"></i> Edit Room</a>
        @if($room->canBeDeleted())
        <form action="{{ route('rooms.destroy', $room) }}" method="POST" data-confirm="Delete Room {{ $room->room_number }}?">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-outline-danger"><i class="fa-solid fa-trash" aria-hidden="true"></i> Delete</button>
        </form>
        @endif
        @endpermission
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="gh-kpi-card accent-brown">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon brown"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value">{{ $totalBookings }}</div>
                    <div class="gh-kpi-label">Total Bookings</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="gh-kpi-card accent-green">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon green"><i class="fa-solid fa-coins" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value text-success">{{ $currency }} {{ number_format($totalRevenue, 0) }}</div>
                    <div class="gh-kpi-label">Room-Wise Revenue Collected</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="gh-card p-3 h-100 d-flex align-items-center">
            <form action="{{ route('rooms.status.update', $room) }}" method="POST" class="row g-2 align-items-end w-100">
                @csrf @method('PATCH')
                <div class="col-5">
                    <label class="form-label small">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        @foreach(['available', 'occupied', 'reserved', 'cleaning', 'maintenance', 'out_of_order'] as $st)
                            <option value="{{ $st }}" {{ $room->status === $st ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-5">
                    <label class="form-label small">Cleaning</label>
                    <select name="cleaning_status" class="form-select form-select-sm">
                        @foreach(['clean', 'dirty', 'cleaning_in_progress'] as $cs)
                            <option value="{{ $cs }}" {{ $room->cleaning_status === $cs ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $cs)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-2"><button type="submit" class="btn btn-sm btn-hotel w-100">Set</button></div>
            </form>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="gh-card p-3 mb-3">
            <div class="gh-section-heading mb-3">
                <i class="fa-solid fa-images" aria-hidden="true"></i>
                <span>Room Photos</span>
            </div>
            <div class="row g-2">
                <div class="col-4 col-md-3"><img src="{{ $room->primary_image_url }}" class="img-fluid rounded-3 border" style="height: 85px; width: 100%; object-fit: cover;"></div>
                @foreach($room->images as $img)
                    <div class="col-4 col-md-3"><img src="{{ asset('storage/'.$img->image_path) }}" class="img-fluid rounded-3 border" style="height: 85px; width: 100%; object-fit: cover;"></div>
                @endforeach
            </div>
        </div>

        <div class="gh-card">
            <div class="gh-card-header">
                <h6 class="gh-card-title">
                    <span class="gh-card-icon"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span>
                    <span>Room-Wise Booking History</span>
                </h6>
            </div>
            <div class="table-responsive">
                <table class="table gh-table table-sm">
                    <thead><tr><th>Booking ID</th><th>Guest</th><th>Check-In</th><th>Check-Out</th><th>Amount</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse($bookingHistory as $bh)
                        <tr>
                            <td class="fw-bold"><a href="{{ route('bookings.show', $bh) }}" class="text-decoration-none" style="color: var(--hotel-primary);">{{ $bh->booking_number }}</a></td>
                            <td>{{ $bh->guest?->full_name }}</td>
                            <td>{{ $bh->check_in_date?->format('d-m-Y') }}</td>
                            <td>{{ $bh->check_out_date?->format('d-m-Y') }}</td>
                            <td class="fw-semibold">{{ $currency }} {{ number_format((float) $bh->total_amount, 0) }}</td>
                            <td><span class="gh-badge gh-badge-{{ $bh->status }}">{{ ucwords(str_replace('_', ' ', $bh->status)) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">No booking history.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $bookingHistory->links() }}</div>
        </div>
    </div>

    <div class="col-lg-5">
        <!-- Maintenance Records -->
        <div class="gh-card p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h6 class="gh-card-title mb-0">
                    <span class="gh-card-icon"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i></span>
                    <span>Maintenance &amp; Repair History</span>
                </h6>
                @permission('rooms.manage')
                <button class="btn btn-sm btn-outline-hotel" data-bs-toggle="modal" data-bs-target="#maintModal">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i> Report Issue
                </button>
                @endpermission
            </div>
            @forelse($room->maintenances as $m)
                <div class="p-3 border rounded-3 mb-2 small d-flex justify-content-between align-items-center bg-light bg-opacity-50">
                    <div>
                        <strong>{{ $m->title }}</strong> ({{ $m->reported_date?->format('d-m-Y') }})
                        <div class="text-muted">Cost: {{ $currency }} {{ number_format((float) $m->cost, 0) }} | {{ $m->technician_name ?? 'Staff' }}</div>
                    </div>
                    <div>
                        @if($m->status !== 'completed')
                            <form action="{{ route('rooms.maintenance.resolve', [$room, $m]) }}" method="POST">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-success"><i class="fa-solid fa-check" aria-hidden="true"></i> Resolve</button>
                            </form>
                        @else
                            <span class="gh-badge gh-badge-active">Completed</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-muted small">No maintenance records.</div>
            @endforelse
        </div>

        <!-- Seasonal Pricing -->
        <div class="gh-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h6 class="gh-card-title mb-0">
                    <span class="gh-card-icon"><i class="fa-solid fa-tags" aria-hidden="true"></i></span>
                    <span>Seasonal Pricing Rules</span>
                </h6>
                @permission('rooms.manage')
                <button class="btn btn-sm btn-outline-hotel" data-bs-toggle="modal" data-bs-target="#seasonModal">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i> Add Season
                </button>
                @endpermission
            </div>
            @forelse($room->pricings as $sp)
                <div class="p-3 border rounded-3 mb-2 small d-flex justify-content-between align-items-center bg-light bg-opacity-50">
                    <span><strong>{{ $sp->season_name }}</strong> ({{ $sp->start_date->format('d-m-Y') }} to {{ $sp->end_date->format('d-m-Y') }})</span>
                    <strong class="tabular-nums">{{ $currency }} {{ number_format((float) $sp->price, 0) }}</strong>
                </div>
            @empty
                <div class="text-muted small">No seasonal price rules configured.</div>
            @endforelse
        </div>
    </div>
</div>

<div class="modal fade" id="maintModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('rooms.maintenance.store', $room) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i>Log Room Maintenance</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small">Issue Title</label><input type="text" name="title" class="form-control" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small">Reported Date</label><input type="date" name="reported_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                    <div class="col-6"><label class="form-label small">Estimated Cost</label><input type="number" step="0.01" name="cost" class="form-control" value="0"></div>
                </div>
                <div class="mb-2"><label class="form-label small">Technician</label><input type="text" name="technician_name" class="form-control"></div>
                <div class="mb-2"><label class="form-label small">Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="mark_room_maintenance" value="1" id="markMaint" checked><label class="form-check-label small" for="markMaint">Set room status to Maintenance</label></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-check" aria-hidden="true"></i> Save Record</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="seasonModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('rooms.pricing.store', $room) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-tags" aria-hidden="true"></i>Add Seasonal Pricing</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small">Season Name</label><input type="text" name="season_name" class="form-control" required placeholder="Eid Holiday / Winter Peak"></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small">Start Date</label><input type="date" name="start_date" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small">End Date</label><input type="date" name="end_date" class="form-control" required></div>
                </div>
                <div><label class="form-label small">Price Per Night</label><input type="number" step="0.01" name="price" class="form-control" required></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-check" aria-hidden="true"></i> Save Pricing</button>
            </div>
        </form>
    </div>
</div>
@endsection
