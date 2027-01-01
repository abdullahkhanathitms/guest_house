@extends('layouts.app')

@section('title', 'Hotels & Properties')

@section('content')
<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-hotel" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Hotels &amp; Properties</h2>
            <div class="gh-page-subtitle">Manage partner and owned hotel properties, contacts, images, and occupancy</div>
        </div>
    </div>
    @permission('hotels.manage')
    <a href="{{ route('hotels.create') }}" class="btn btn-hotel">
        <i class="fa-solid fa-circle-plus" aria-hidden="true"></i>
        <span>Add Hotel</span>
    </a>
    @endpermission
</div>

<!-- Summary Strip -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="gh-kpi-card accent-brown">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon brown"><i class="fa-solid fa-building" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value">{{ $summary['total'] }}</div>
                    <div class="gh-kpi-label">Total Hotels</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="gh-kpi-card accent-green">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon green"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value text-success">{{ $summary['active'] }}</div>
                    <div class="gh-kpi-label">Active</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="gh-kpi-card accent-amber">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon amber"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value text-warning">{{ $summary['maintenance'] }}</div>
                    <div class="gh-kpi-label">Maintenance</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="gh-kpi-card accent-danger">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon danger"><i class="fa-solid fa-ban" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value text-secondary">{{ $summary['inactive'] }}</div>
                    <div class="gh-kpi-label">Inactive</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Search & Filter -->
<div class="gh-card p-3 mb-3">
    <form method="GET" action="{{ route('hotels.index') }}" class="row g-3 align-items-end">
        <div class="col-md-5">
            <label class="form-label small">Search Hotels</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Hotel name, code, address, contact...">
        </div>
        <div class="col-md-2">
            <label class="form-label small">Status</label>
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="maintenance" {{ request('status') === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small">Sort By</label>
            <select name="sort" class="form-select">
                <option value="name" {{ request('sort', 'name') === 'name' ? 'selected' : '' }}>Name (A-Z)</option>
                <option value="latest" {{ request('sort') === 'latest' ? 'selected' : '' }}>Newest First</option>
                <option value="rooms" {{ request('sort') === 'rooms' ? 'selected' : '' }}>Most Rooms</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-hotel flex-grow-1">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <span>Filter</span>
            </button>
            <a href="{{ route('hotels.index') }}" class="btn btn-light">
                <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                <span>Clear</span>
            </a>
        </div>
    </form>
</div>

<!-- Hotel Cards Grid -->
<div class="row g-3 mb-3">
    @forelse($hotels as $hotel)
        <div class="col-12 col-md-6 col-xl-4">
            <div class="gh-card h-100 d-flex flex-column overflow-hidden">
                <div class="gh-hotel-cover">
                    <img src="{{ $hotel->image_url }}" alt="{{ $hotel->name }}">
                    <span class="gh-badge gh-badge-{{ $hotel->status }} position-absolute top-0 end-0 m-3 shadow-sm">
                        {{ ucfirst($hotel->status) }}
                    </span>
                    <span class="badge position-absolute bottom-0 start-0 m-3 px-3 py-2" style="background: rgba(29, 20, 15, 0.88); color: #FAF7F2; border-radius: 9px;">
                        {{ $hotel->hotel_code }}
                    </span>
                </div>
                <div class="p-3 p-md-4 flex-grow-1 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h5 class="fw-bold mb-0" style="color: var(--hotel-primary); letter-spacing: -0.015em;">{{ $hotel->name }}</h5>
                        @if($hotel->is_default)
                            <span class="badge px-2 py-1" style="background: var(--hotel-beige); color: var(--hotel-primary);">Default</span>
                        @endif
                    </div>
                    <div class="small text-muted mb-2">
                        <i class="fa-solid fa-location-dot me-2" style="color: var(--hotel-bronze-dark);" aria-hidden="true"></i>{{ $hotel->address ?: 'Address not specified' }}
                    </div>
                    @if($hotel->phone || $hotel->contact_person)
                        <div class="small text-muted mb-2">
                            <i class="fa-solid fa-phone me-2" style="color: var(--hotel-bronze-dark);" aria-hidden="true"></i>{{ $hotel->contact_person ? $hotel->contact_person.' • ' : '' }}{{ $hotel->phone ?: '-' }}
                        </div>
                    @endif
                    <div class="row g-2 text-center my-2 py-2 rounded-3" style="background: var(--hotel-surface-soft); border: 1px solid var(--hotel-border);">
                        <div class="col-4">
                            <div class="fw-bold fs-6 tabular-nums">{{ $hotel->total_rooms_count }}</div>
                            <div class="text-muted" style="font-size: 0.74rem;">Rooms</div>
                        </div>
                        <div class="col-4 border-start border-end">
                            <div class="fw-bold fs-6 text-success tabular-nums">{{ $hotel->available_rooms_count }}</div>
                            <div class="text-muted" style="font-size: 0.74rem;">Available</div>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold fs-6 tabular-nums">{{ $hotel->bookings_count }}</div>
                            <div class="text-muted" style="font-size: 0.74rem;">Bookings</div>
                        </div>
                    </div>
                    @if($hotel->remarks)
                        <div class="small text-muted mb-2">{{ \Illuminate\Support\Str::limit($hotel->remarks, 80) }}</div>
                    @endif
                    <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center gap-2">
                        <a href="{{ route('hotels.show', $hotel) }}" class="btn btn-sm btn-outline-hotel flex-grow-1">
                            <i class="fa-solid fa-eye" aria-hidden="true"></i>
                            <span>View Details</span>
                        </a>
                        @permission('hotels.manage')
                        <a href="{{ route('hotels.edit', $hotel) }}" class="btn btn-sm btn-beige btn-icon-action" title="Edit Hotel">
                            <i class="fa-solid fa-pen" aria-hidden="true"></i>
                        </a>
                        @if($hotel->canBeDeleted())
                            <form action="{{ route('hotels.destroy', $hotel) }}" method="POST" data-confirm="Delete hotel {{ $hotel->name }}?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger btn-icon-action" title="Delete Hotel">
                                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                </button>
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
                <i class="fa-solid fa-building" aria-hidden="true"></i>
                <h5 class="fw-bold mb-1">No Hotels Found</h5>
                <p class="small mb-3">Add your hotel properties (e.g., DAR AYESHA, MARKAZ QUBA, WASSAM MADINA, NUZUL HAMEED) to manage rooms and bookings.</p>
                @permission('hotels.manage')
                <a href="{{ route('hotels.create') }}" class="btn btn-hotel"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add First Hotel</a>
                @endpermission
            </div>
        </div>
    @endforelse
</div>

<div>{{ $hotels->links() }}</div>
@endsection
