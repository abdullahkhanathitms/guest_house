@extends('layouts.app')

@section('title', 'Rooms')

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'Rs.'; @endphp

<div class="gh-page-header">
    <div>
        <h2 class="gh-page-title">Room &amp; Property Management</h2>
        <div class="text-muted small">Manage room categories, pricing, housekeeping status, and maintenance</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('rooms.calendar') }}" class="btn btn-outline-navy"><i class="bi bi-calendar3 me-1"></i> Availability Calendar</a>
        @permission('rooms.manage')
        <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#roomTypeModal"><i class="bi bi-tags me-1"></i> Room Types</button>
        <a href="{{ route('rooms.create') }}" class="btn btn-navy"><i class="bi bi-plus-lg me-1"></i> Add Room</a>
        @endpermission
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md"><div class="gh-card p-3"><div class="small text-muted">Total Rooms</div><div class="fs-4 fw-bold">{{ $summary['total'] }}</div></div></div>
    <div class="col-6 col-md"><div class="gh-card p-3"><div class="small text-muted">Available</div><div class="fs-4 fw-bold text-primary">{{ $summary['available'] }}</div></div></div>
    <div class="col-6 col-md"><div class="gh-card p-3"><div class="small text-muted">Occupied</div><div class="fs-4 fw-bold text-success">{{ $summary['occupied'] }}</div></div></div>
    <div class="col-6 col-md"><div class="gh-card p-3"><div class="small text-muted">Cleaning</div><div class="fs-4 fw-bold text-warning">{{ $summary['cleaning'] }}</div></div></div>
    <div class="col-6 col-md"><div class="gh-card p-3"><div class="small text-muted">Maintenance / OOO</div><div class="fs-4 fw-bold text-danger">{{ $summary['maintenance'] }}</div></div></div>
</div>

<!-- Filters -->
<div class="gh-card p-3 mb-3">
    <form method="GET" action="{{ route('rooms.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search room number, name, floor...">
        </div>
        <div class="col-md-3">
            <select name="room_type_id" class="form-select">
                <option value="">All Room Types</option>
                @foreach($roomTypes as $rt)
                    <option value="{{ $rt->id }}" {{ request('room_type_id') == $rt->id ? 'selected' : '' }}>{{ $rt->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                @foreach(['available', 'occupied', 'reserved', 'cleaning', 'maintenance', 'out_of_order'] as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-navy flex-grow-1">Filter</button>
            <a href="{{ route('rooms.index') }}" class="btn btn-light border">Reset</a>
        </div>
    </form>
</div>

<div class="gh-card">
    <div class="table-responsive">
        <table class="table gh-table">
            <thead>
            <tr>
                <th>Room No.</th>
                <th>Name</th>
                <th>Type</th>
                <th>Floor</th>
                <th>Capacity / Beds</th>
                <th>Effective Price</th>
                <th>Status</th>
                <th>Cleaning</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($rooms as $room)
                <tr>
                    <td class="fw-bold" style="color: var(--gh-navy);">{{ $room->room_number }}</td>
                    <td>{{ $room->room_name }}</td>
                    <td>{{ $room->roomType?->name }}</td>
                    <td>{{ $room->floor }}</td>
                    <td>{{ $room->capacity }} Guests / {{ $room->num_beds }} Bed(s)</td>
                    <td class="fw-semibold">{{ $currency }} {{ number_format($room->effective_price, 0) }}</td>
                    <td><span class="gh-badge gh-badge-{{ $room->status }}">{{ ucwords(str_replace('_', ' ', $room->status)) }}</span></td>
                    <td><span class="gh-badge gh-badge-{{ $room->cleaning_status }}">{{ ucwords(str_replace('_', ' ', $room->cleaning_status)) }}</span></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('rooms.show', $room) }}" class="btn btn-sm btn-outline-navy"><i class="bi bi-eye"></i></a>
                        @if($room->status === 'available')
                            @permission('bookings.create')
                            <a href="{{ route('bookings.create', ['room_id' => $room->id]) }}" class="btn btn-sm btn-navy" title="Book Room"><i class="bi bi-calendar-plus"></i></a>
                            @endpermission
                        @endif
                        @permission('rooms.manage')
                        <a href="{{ route('rooms.edit', $room) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                        @endpermission
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center py-4 text-muted">No rooms found.</td></tr>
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
                <div class="mb-2"><label class="form-label small fw-semibold">Type Name</label><input type="text" name="name" class="form-control" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small fw-semibold">Base Price</label><input type="number" step="0.01" name="base_price" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Default Capacity</label><input type="number" name="default_capacity" class="form-control" value="2" min="1" required></div>
                </div>
                <div><label class="form-label small fw-semibold">Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-navy">Save Category</button></div>
        </form>
    </div>
</div>
@endsection
