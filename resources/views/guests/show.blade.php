@extends('layouts.app')

@section('title', $guest->full_name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('guests.index') }}">Guests &amp; Groups</a></li>
@endsection

@section('content')
@php use App\Support\HotelFormat; $currency = HotelFormat::currency($appSettings['currency_symbol'] ?? 'SAR'); @endphp

<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-user" aria-hidden="true"></i></div>
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <h2 class="gh-page-title">{{ $guest->full_name }}</h2>
                <span class="badge bg-light text-dark border">{{ $guest->guest_code }}</span>
                @if($guest->is_group)
                    <span class="badge" style="background: var(--hotel-beige); color: var(--hotel-primary);">Group</span>
                @elseif($guest->is_repeat_guest)
                    <span class="badge bg-info-subtle text-info">Repeat Guest</span>
                @endif
            </div>
            <div class="gh-page-subtitle">{{ $guest->phone ?: 'No phone' }} • {{ $guest->cnic ?? $guest->passport_number ?? 'No ID' }} • {{ strtoupper($guest->guest_type) }}</div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('guests.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> All Guests</a>
        @permission('bookings.create')
        <a href="{{ route('bookings.create', ['guest_id' => $guest->id]) }}" class="btn btn-hotel"><i class="fa-solid fa-calendar-plus" aria-hidden="true"></i> New Booking</a>
        @endpermission
        @permission('guests.manage')
        <a href="{{ route('guests.edit', $guest) }}" class="btn btn-outline-hotel"><i class="fa-solid fa-pen" aria-hidden="true"></i> Edit Profile</a>
        @if($guest->canBeDeleted())
            <form action="{{ route('guests.destroy', $guest) }}" method="POST" data-confirm="Delete {{ $guest->full_name }}?">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-outline-danger"><i class="fa-solid fa-trash" aria-hidden="true"></i> Delete</button>
            </form>
        @endif
        @endpermission
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="gh-card p-3 p-md-4 mb-3">
            <div class="gh-section-heading mb-3">
                <i class="fa-solid fa-id-card" aria-hidden="true"></i>
                <span>Guest Profile</span>
            </div>
            <div class="small mb-1"><strong>Description:</strong> {{ $guest->group_description ?? '-' }}</div>
            <div class="small mb-1"><strong>Father/Husband:</strong> {{ $guest->father_husband_name ?? '-' }}</div>
            <div class="small mb-1"><strong>CNIC:</strong> {{ $guest->cnic ?? '-' }}</div>
            <div class="small mb-1"><strong>Phone:</strong> {{ $guest->phone ?? '-' }} {{ $guest->alternate_phone ? '/ ' . $guest->alternate_phone : '' }}</div>
            <div class="small mb-1"><strong>Email:</strong> {{ $guest->email ?? '-' }}</div>
            <div class="small mb-1"><strong>Address:</strong> {{ $guest->address ?? '-' }} ({{ $guest->city }}, {{ $guest->country }})</div>
            <div class="small"><strong>Nationality:</strong> {{ $guest->nationality }}</div>
            @if($guest->passport_number)
                <div class="small mt-1"><strong>Passport:</strong> {{ $guest->passport_number }} | Visa: {{ $guest->visa_number ?? '-' }}</div>
            @endif
            <hr>
            <div class="d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Outstanding Balance</span>
                <strong class="fs-5 tabular-nums {{ $guest->outstanding_balance > 0 ? 'text-danger' : 'text-success' }}">
                    {{ $currency }} {{ number_format($guest->outstanding_balance, 0) }}
                </strong>
            </div>
        </div>

        @permission('guests.documents.view')
        <div class="gh-card p-3 p-md-4">
            <div class="gh-section-heading mb-3">
                <i class="fa-solid fa-file-shield" aria-hidden="true"></i>
                <span>Protected ID Documents</span>
            </div>
            <div class="d-grid gap-2 mb-3">
                @if($guest->photo_path)
                    <a href="{{ route('guests.documents.view', [$guest, 'photo']) }}" target="_blank" class="btn btn-sm btn-outline-hotel justify-content-start"><i class="fa-solid fa-image" aria-hidden="true"></i> View Guest Photograph</a>
                @endif
                @if($guest->cnic_front_path)
                    <a href="{{ route('guests.documents.view', [$guest, 'cnic_front']) }}" target="_blank" class="btn btn-sm btn-outline-hotel justify-content-start"><i class="fa-solid fa-id-card" aria-hidden="true"></i> View CNIC Front</a>
                @endif
                @if($guest->cnic_back_path)
                    <a href="{{ route('guests.documents.view', [$guest, 'cnic_back']) }}" target="_blank" class="btn btn-sm btn-outline-hotel justify-content-start"><i class="fa-solid fa-address-card" aria-hidden="true"></i> View CNIC Back</a>
                @endif
                @foreach($guest->documents as $doc)
                    <a href="{{ route('guests.documents.view', [$guest, $doc->id]) }}" target="_blank" class="btn btn-sm btn-outline-secondary justify-content-start">
                        <i class="fa-solid fa-file-lines" aria-hidden="true"></i> {{ ucwords(str_replace('_', ' ', $doc->document_type)) }} — {{ $doc->original_name }}
                    </a>
                @endforeach
            </div>

            @permission('guests.manage')
            <form action="{{ route('guests.documents.store', $guest) }}" method="POST" enctype="multipart/form-data" class="border-top pt-3">
                @csrf
                <div class="mb-2">
                    <select name="document_type" class="form-select form-select-sm">
                        <option value="passport">Passport Copy</option>
                        <option value="visa">Visa Copy</option>
                        <option value="cnic_front">CNIC Front</option>
                        <option value="cnic_back">CNIC Back</option>
                        <option value="other">Other Document</option>
                    </select>
                </div>
                <div class="input-group input-group-sm">
                    <input type="file" name="document" class="form-control" required>
                    <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-upload" aria-hidden="true"></i> Upload</button>
                </div>
            </form>
            @endpermission
        </div>
        @endpermission
    </div>

    <div class="col-lg-8">
        <!-- Bookings History -->
        <div class="gh-card mb-3">
            <div class="gh-card-header">
                <h6 class="gh-card-title mb-0">
                    <span class="gh-card-icon"><i class="fa-solid fa-calendar-week" aria-hidden="true"></i></span>
                    <span>Guest Booking History</span>
                </h6>
            </div>
            <div class="table-responsive">
                <table class="table gh-table table-sm">
                    <thead><tr><th>Voucher / Booking</th><th>Hotel</th><th>Room Info</th><th>Check-In</th><th>Check-Out</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse($guest->bookings as $b)
                        <tr>
                            <td class="fw-bold"><a href="{{ route('bookings.show', $b) }}" class="text-decoration-none" style="color: var(--hotel-primary);">{{ $b->voucher_number ?: $b->booking_number }}</a></td>
                            <td>{{ $b->hotel?->name ?? '-' }}</td>
                            <td>{{ $b->room_info ?: ($b->room?->room_number ?? '-') }}</td>
                            <td>{{ HotelFormat::date($b->check_in_date) }}</td>
                            <td>{{ HotelFormat::date($b->check_out_date) }}</td>
                            <td>{{ HotelFormat::money($b->total_amount, $currency) }}</td>
                            <td class="text-success fw-semibold">{{ HotelFormat::money($b->paid_amount, $currency) }}</td>
                            <td class="text-danger fw-semibold">{{ HotelFormat::money($b->balance_amount, $currency) }}</td>
                            <td><span class="gh-badge gh-badge-{{ $b->status }}">{{ ucwords(str_replace('_', ' ', $b->status)) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-3">No bookings yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Guest Ledger / Payment History -->
        <div class="gh-card">
            <div class="gh-card-header">
                <h6 class="gh-card-title mb-0">
                    <span class="gh-card-icon"><i class="fa-solid fa-credit-card" aria-hidden="true"></i></span>
                    <span>Guest Ledger &amp; Payment History</span>
                </h6>
            </div>
            <div class="table-responsive">
                <table class="table gh-table table-sm">
                    <thead><tr><th>Date</th><th>Payment No.</th><th>Type</th><th>Method</th><th>Amount</th><th>Receipt</th></tr></thead>
                    <tbody>
                    @forelse($guest->payments as $p)
                        <tr>
                            <td>{{ $p->payment_date?->format('d-m-Y h:i A') }}</td>
                            <td class="fw-semibold">{{ $p->payment_number }}</td>
                            <td>{{ ucfirst($p->payment_type) }}</td>
                            <td>{{ ucwords(str_replace('_', ' ', $p->payment_method)) }}</td>
                            <td class="text-success fw-bold">{{ $currency }} {{ number_format((float) $p->amount, 0) }}</td>
                            <td>
                                @if($p->receipt)
                                    <a href="{{ route('payments.receipt', $p->receipt) }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-receipt" aria-hidden="true"></i> {{ $p->receipt->receipt_number }}</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">No payment entries yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
