@extends('layouts.app')

@section('title', 'Guests & Groups')

@section('content')
@php use App\Support\HotelFormat; $currency = HotelFormat::currency($appSettings['currency_symbol'] ?? 'SAR'); @endphp

<div class="gh-page-header">
    <div>
        <h2 class="gh-page-title">Guest &amp; Group Management</h2>
        <div class="text-muted small">Maintain individual guests, Haji names, group labels, ID documents, and balances</div>
    </div>
    @permission('guests.manage')
    <a href="{{ route('guests.create') }}" class="btn btn-hotel"><i class="bi bi-person-plus me-1"></i> Register Guest / Group</a>
    @endpermission
</div>

<div class="gh-card p-3 mb-3">
    <form method="GET" action="{{ route('guests.index') }}" class="row g-2 align-items-end">
        <div class="col-md-6">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search Haji / Guest name, group description, code, phone, CNIC, passport...">
        </div>
        <div class="col-md-3">
            <select name="guest_type" class="form-select">
                <option value="">All Categories</option>
                @foreach(['local', 'foreign', 'corporate', 'vip', 'group'] as $t)
                    <option value="{{ $t }}" {{ request('guest_type') === $t ? 'selected' : '' }}>{{ strtoupper($t) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-hotel flex-grow-1">Search</button>
            <a href="{{ route('guests.index') }}" class="btn btn-light border">Clear</a>
        </div>
    </form>
</div>

<div class="gh-card">
    <div class="table-responsive">
        <table class="table gh-table">
            <thead>
            <tr>
                <th>Code</th>
                <th>Haji Name / Guest / Group</th>
                <th>Description / Remarks</th>
                <th>Contact</th>
                <th>ID / Passport</th>
                <th>Type</th>
                <th>Bookings</th>
                <th>Balance</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($guests as $guest)
                <tr>
                    <td class="fw-bold" style="color: var(--hotel-primary);">{{ $guest->guest_code }}</td>
                    <td>
                        <div class="fw-semibold">
                            {{ $guest->full_name }}
                            @if($guest->is_group)
                                <span class="badge ms-1" style="background: var(--hotel-beige); color: var(--hotel-primary);">Group</span>
                            @elseif($guest->bookings_count > 1)
                                <span class="badge bg-light text-dark border ms-1">Repeat</span>
                            @endif
                        </div>
                        @if($guest->father_husband_name)
                            <div class="text-muted small">{{ $guest->father_husband_name }}</div>
                        @endif
                    </td>
                    <td class="small">{{ $guest->group_description ?: ($guest->notes ? \Illuminate\Support\Str::limit($guest->notes, 45) : '-') }}</td>
                    <td>{{ $guest->phone ?: '-' }}</td>
                    <td>{{ $guest->cnic ?? $guest->passport_number ?? '-' }}</td>
                    <td><span class="badge bg-light text-dark border">{{ strtoupper($guest->guest_type) }}</span></td>
                    <td>{{ $guest->bookings_count }}</td>
                    <td class="{{ $guest->outstanding_balance > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                        {{ HotelFormat::money($guest->outstanding_balance, $currency) }}
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('guests.show', $guest) }}" class="btn btn-sm btn-outline-hotel" title="View"><i class="bi bi-eye"></i></a>
                        @permission('bookings.create')
                        <a href="{{ route('bookings.create', ['guest_id' => $guest->id]) }}" class="btn btn-sm btn-hotel" title="New Booking"><i class="bi bi-calendar-plus"></i></a>
                        @endpermission
                        @permission('guests.manage')
                        <a href="{{ route('guests.edit', $guest) }}" class="btn btn-sm btn-beige" title="Edit"><i class="bi bi-pencil"></i></a>
                        @endpermission
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9">
                        <div class="hotel-empty-state">
                            <i class="bi bi-people"></i>
                            <div class="fw-semibold">No guests or groups registered yet.</div>
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $guests->links() }}</div>
</div>
@endsection
