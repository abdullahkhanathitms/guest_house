@extends('layouts.app')

@section('title', 'Hotels & Properties')

@section('content')
<div class="gh-page-header">
    <div>
        <h2 class="gh-page-title">Hotels &amp; Properties</h2>
        <div class="text-muted small">Manage partner and owned hotel properties, contacts, images, and occupancy</div>
    </div>
    @permission('hotels.manage')
    <a href="{{ route('hotels.create') }}" class="btn btn-hotel">
        <i class="bi bi-building-add me-1"></i> Add Hotel
    </a>
    @endpermission
</div>

<!-- Summary Strip -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="gh-card p-3"><div class="small text-muted">Total Hotels</div><div class="fs-4 fw-bold">{{ $summary['total'] }}</div></div></div>
    <div class="col-6 col-md-3"><div class="gh-card p-3"><div class="small text-muted">Active</div><div class="fs-4 fw-bold text-success">{{ $summary['active'] }}</div></div></div>
    <div class="col-6 col-md-3"><div class="gh-card p-3"><div class="small text-muted">Maintenance</div><div class="fs-4 fw-bold text-warning">{{ $summary['maintenance'] }}</div></div></div>
    <div class="col-6 col-md-3"><div class="gh-card p-3"><div class="small text-muted">Inactive</div><div class="fs-4 fw-bold text-secondary">{{ $summary['inactive'] }}</div></div></div>
</div>

<!-- Search & Filter -->
<div class="gh-card p-3 mb-3">
    <form method="GET" action="{{ route('hotels.index') }}" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold">Search Hotels</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Hotel name, code, address, contact...">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="maintenance" {{ request('status') === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Sort By</label>
            <select name="sort" class="form-select">
                <option value="name" {{ request('sort', 'name') === 'name' ? 'selected' : '' }}>Name (A-Z)</option>
                <option value="latest" {{ request('sort') === 'latest' ? 'selected' : '' }}>Newest First</option>
                <option value="rooms" {{ request('sort') === 'rooms' ? 'selected' : '' }}>Most Rooms</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-hotel flex-grow-1"><i class="bi bi-search me-1"></i> Filter</button>
            <a href="{{ route('hotels.index') }}" class="btn btn-light border">Clear</a>
        </div>
    </form>
</div>

<!-- Hotel Cards Grid -->
<div class="row g-3 mb-3">
    @forelse($hotels as $hotel)
        <div class="col-12 col-md-6 col-xl-4">
            <div class="gh-card h-100 d-flex flex-column overflow-hidden">
                <div style="height: 165px; overflow: hidden; position: relative; background: var(--hotel-espresso);">
                    <img src="{{ $hotel->image_url }}" alt="{{ $hotel->name }}" class="w-100 h-100" style="object-fit: cover;">
                    <span class="gh-badge gh-badge-{{ $hotel->status }} position-absolute top-0 end-0 m-2 shadow-sm">
                        {{ ucfirst($hotel->status) }}
                    </span>
                    <span class="badge position-absolute bottom-0 start-0 m-2" style="background: rgba(33, 24, 18, 0.85); color: #FAF7F2;">
                        {{ $hotel->hotel_code }}
                    </span>
                </div>
                <div class="p-3 flex-grow-1 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <h5 class="fw-bold mb-0 hotel-serif" style="color: var(--hotel-primary);">{{ $hotel->name }}</h5>
                        @if($hotel->is_default)
                            <span class="badge" style="background: var(--hotel-beige); color: var(--hotel-primary);">Default</span>
                        @endif
                    </div>
                    <div class="small text-muted mb-2">
                        <i class="bi bi-geo-alt me-1"></i>{{ $hotel->address ?: 'Address not specified' }}
                    </div>
                    @if($hotel->phone || $hotel->contact_person)
                        <div class="small text-muted mb-2">
                            <i class="bi bi-telephone me-1"></i>{{ $hotel->contact_person ? $hotel->contact_person.' • ' : '' }}{{ $hotel->phone ?: '-' }}
                        </div>
                    @endif
                    <div class="row g-2 text-center my-2 py-2 rounded" style="background: var(--hotel-ivory); border: 1px solid var(--hotel-border);">
                        <div class="col-4">
                            <div class="fw-bold">{{ $hotel->total_rooms_count }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">Rooms</div>
                        </div>
                        <div class="col-4 border-start border-end">
                            <div class="fw-bold text-success">{{ $hotel->available_rooms_count }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">Available</div>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold">{{ $hotel->bookings_count }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">Bookings</div>
                        </div>
                    </div>
                    @if($hotel->remarks)
                        <div class="small text-muted fst-italic mb-2">{{ \Illuminate\Support\Str::limit($hotel->remarks, 80) }}</div>
                    @endif
                    <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center gap-2">
                        <a href="{{ route('hotels.show', $hotel) }}" class="btn btn-sm btn-outline-hotel flex-grow-1">
                            <i class="bi bi-eye me-1"></i> View Details
                        </a>
                        @permission('hotels.manage')
                        <a href="{{ route('hotels.edit', $hotel) }}" class="btn btn-sm btn-beige" title="Edit Hotel">
                            <i class="bi bi-pencil"></i>
                        </a>
                        @if($hotel->canBeDeleted())
                            <form action="{{ route('hotels.destroy', $hotel) }}" method="POST" data-confirm="Delete hotel {{ $hotel->name }}?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Hotel"><i class="bi bi-trash"></i></button>
                            </form>
                        @endif
                        @endpermission
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="gh-card hotel-empty-state">
                <i class="bi bi-building"></i>
                <h5 class="fw-bold mb-1">No Hotels Found</h5>
                <p class="small mb-3">Add your hotel properties (e.g., DAR AYESHA, MARKAZ QUBA, WASSAM MADINA, NUZUL HAMEED) to manage rooms and bookings.</p>
                @permission('hotels.manage')
                <a href="{{ route('hotels.create') }}" class="btn btn-hotel btn-sm"><i class="bi bi-plus-lg me-1"></i> Add First Hotel</a>
                @endpermission
            </div>
        </div>
    @endforelse
</div>

<div>{{ $hotels->links() }}</div>
@endsection
