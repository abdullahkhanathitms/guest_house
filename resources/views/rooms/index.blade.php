@extends('layouts.app')

@section('title', 'Rooms')

@section('content')
@php use App\Support\HotelFormat; $currency = HotelFormat::currency($appSettings['currency_symbol'] ?? 'SAR'); @endphp

<div class="gh-page-header">
    <div>
        <h2 class="gh-page-title">Room Management</h2>
        <div class="text-muted small">Manage hotel rooms, room info (e.g. 2 ROOM, 1 PEX, 7 PEX), categories, rates, and photos</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('rooms.calendar') }}" class="btn btn-outline-hotel"><i class="bi bi-calendar3 me-1"></i> Availability Calendar</a>
        @permission('rooms.manage')
        <button class="btn btn-beige" data-bs-toggle="modal" data-bs-target="#roomTypeModal"><i class="bi bi-tags me-1"></i> Room Types</button>
        <a href="{{ route('rooms.create') }}" class="btn btn-hotel"><i class="bi bi-plus-lg me-1"></i> Add Room</a>
        @endpermission
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md"><div class="gh-card p-3"><div class="small text-muted">Total Rooms</div><div class="fs-4 fw-bold">{{ $summary['total'] }}</div></div></div>
    <div class="col-6 col-md"><div class="gh-card p-3"><div class="small text-muted">Available</div><div class="fs-4 fw-bold text-success">{{ $summary['available'] }}</div></div></div>
    <div class="col-6 col-md"><div class="gh-card p-3"><div class="small text-muted">Occupied</div><div class="fs-4 fw-bold" style="color: var(--hotel-primary);">{{ $summary['occupied'] }}</div></div></div>
    <div class="col-6 col-md"><div class="gh-card p-3"><div class="small text-muted">Cleaning</div><div class="fs-4 fw-bold text-warning">{{ $summary['cleaning'] }}</div></div></div>
    <div class="col-6 col-md"><div class="gh-card p-3"><div class="small text-muted">Maintenance / OOO</div><div class="fs-4 fw-bold text-danger">{{ $summary['maintenance'] }}</div></div></div>
</div>

<!-- Filters -->
<div class="gh-card p-3 mb-3">
    <form method="GET" action="{{ route('rooms.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Room number, room info, hotel...">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Hotel</label>
            <select name="hotel_id" class="form-select">
                <option value="">All Hotels</option>
                @foreach($hotels as $ht)
                    <option value="{{ $ht->id }}" {{ request('hotel_id') == $ht->id ? 'selected' : '' }}>{{ $ht->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Room Type</label>
            <select name="room_type_id" class="form-select">
                <option value="">All Types</option>
                @foreach($roomTypes as $rt)
                    <option value="{{ $rt->id }}" {{ request('room_type_id') == $rt->id ? 'selected' : '' }}>{{ $rt->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                @foreach(['available', 'occupied', 'reserved', 'cleaning', 'maintenance', 'out_of_order'] as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-hotel flex-grow-1">Filter</button>
            <a href="{{ route('rooms.index') }}" class="btn btn-light border">Clear</a>
        </div>
    </form>
</div>

<div class="gh-card">
    <div class="table-responsive">
        <table class="table gh-table">
            <thead>
            <tr>
                <th>Room</th>
                <th>Hotel</th>
                <th>Room Info</th>
                <th>Type</th>
                <th>Capacity</th>
                <th>Rate</th>
                <th>Status</th>
                <th>Cleaning</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($rooms as $room)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <img src="{{ $room->primary_image_url }}" alt="{{ $room->room_name }}" class="rounded border" style="width: 46px; height: 34px; object-fit: cover;">
                            <div>
                                <div class="fw-bold" style="color: var(--hotel-primary);">{{ $room->room_number }}</div>
                                <div class="text-muted small">{{ $room->room_name }}</div>
                            </div>
                        </div>
                    </td>
                    <td>{{ $room->hotel?->name ?? '-' }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $room->room_info ?: '-' }}</span></td>
                    <td>{{ $room->roomType?->name }}</td>
                    <td>{{ $room->capacity }} Guests / {{ $room->num_beds }} Bed(s)</td>
                    <td class="fw-semibold">{{ HotelFormat::money($room->effective_price, $currency) }}</td>
                    <td><span class="gh-badge gh-badge-{{ $room->status }}">{{ ucwords(str_replace('_', ' ', $room->status)) }}</span></td>
                    <td><span class="gh-badge gh-badge-{{ $room->cleaning_status }}">{{ ucwords(str_replace('_', ' ', $room->cleaning_status)) }}</span></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('rooms.show', $room) }}" class="btn btn-sm btn-outline-hotel" title="View"><i class="bi bi-eye"></i></a>
                        @if($room->status === 'available')
                            @permission('bookings.create')
                            <a href="{{ route('bookings.create', ['room_id' => $room->id, 'hotel_id' => $room->hotel_id]) }}" class="btn btn-sm btn-hotel" title="Book Room"><i class="bi bi-calendar-plus"></i></a>
                            @endpermission
                        @endif
                        @permission('rooms.manage')
                        <a href="{{ route('rooms.edit', $room) }}" class="btn btn-sm btn-beige" title="Edit"><i class="bi bi-pencil"></i></a>
                        @endpermission
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9">
                        <div class="hotel-empty-state">
                            <i class="bi bi-door-open"></i>
                            <div class="fw-semibold">No rooms found matching your filters.</div>
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $rooms->links() }}</div>
</div>

<!-- Room Type Modal -->
<div class="modal fade" id="roomTypeModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('rooms.types.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Add Room Category / Type</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small fw-semibold">Type Name</label><input type="text" name="name" class="form-control" placeholder="e.g. Single, Double, Triple, Quad, PEX" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small fw-semibold">Base Rate (SAR)</label><input type="number" step="0.01" name="base_price" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Default Capacity</label><input type="number" name="default_capacity" class="form-control" value="2" min="1" required></div>
                </div>
                <div><label class="form-label small fw-semibold">Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-hotel">Save Category</button></div>
        </form>
    </div>
</div>
@endsection
