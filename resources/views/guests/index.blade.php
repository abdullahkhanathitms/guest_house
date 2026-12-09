@extends('layouts.app')

@section('title', 'Guests')

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'Rs.'; @endphp

<div class="gh-page-header">
    <div>
        <h2 class="gh-page-title">Guest &amp; Customer Management</h2>
        <div class="text-muted small">Maintain guest profiles, ID documents, stay history, and balances</div>
    </div>
    @permission('guests.manage')
    <a href="{{ route('guests.create') }}" class="btn btn-navy"><i class="bi bi-person-plus me-1"></i> Register Guest</a>
    @endpermission
</div>

<div class="gh-card p-3 mb-3">
    <form method="GET" action="{{ route('guests.index') }}" class="row g-2 align-items-end">
        <div class="col-md-6">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search by name, guest code, CNIC, phone, passport...">
        </div>
        <div class="col-md-3">
            <select name="guest_type" class="form-select">
                <option value="">All Guest Types</option>
                @foreach(['local', 'foreign', 'corporate', 'vip'] as $t)
                    <option value="{{ $t }}" {{ request('guest_type') === $t ? 'selected' : '' }}>{{ strtoupper($t) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-navy flex-grow-1">Search</button>
            <a href="{{ route('guests.index') }}" class="btn btn-light border">Reset</a>
        </div>
    </form>
</div>

<div class="gh-card">
    <div class="table-responsive">
        <table class="table gh-table">
            <thead>
            <tr>
                <th>Guest ID</th>
                <th>Full Name</th>
                <th>CNIC / Passport</th>
                <th>Phone</th>
                <th>City / Nationality</th>
                <th>Type</th>
                <th>Visits</th>
                <th>Outstanding</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($guests as $guest)
                <tr>
                    <td class="fw-bold" style="color: var(--gh-navy);">{{ $guest->guest_code }}</td>
                    <td>
                        <div class="fw-semibold">
                            {{ $guest->full_name }}
                            @if($guest->bookings_count > 1)
                                <span class="badge bg-info-subtle text-info ms-1">Repeat</span>
                            @endif
                        </div>
                        <div class="text-muted small">{{ $guest->father_husband_name }}</div>
                    </td>
                    <td>{{ $guest->cnic ?? $guest->passport_number ?? '-' }}</td>
                    <td>{{ $guest->phone }}</td>
                    <td>{{ $guest->city ?? $guest->country }} ({{ $guest->nationality }})</td>
                    <td><span class="badge bg-light text-dark border">{{ strtoupper($guest->guest_type) }}</span></td>
                    <td>{{ $guest->bookings_count }}</td>
                    <td class="{{ $guest->outstanding_balance > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                        {{ $currency }} {{ number_format($guest->outstanding_balance, 0) }}
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('guests.show', $guest) }}" class="btn btn-sm btn-outline-navy"><i class="bi bi-eye"></i></a>
                        @permission('bookings.create')
                        <a href="{{ route('bookings.create', ['guest_id' => $guest->id]) }}" class="btn btn-sm btn-navy" title="New Booking"><i class="bi bi-calendar-plus"></i></a>
                        @endpermission
                        @permission('guests.manage')
                        <a href="{{ route('guests.edit', $guest) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                        @endpermission
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center py-4 text-muted">No guests registered.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $guests->links() }}</div>
</div>
@endsection
