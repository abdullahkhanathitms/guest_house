@extends('layouts.app')

@section('title', $guest->full_name)

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'Rs.'; @endphp

<div class="gh-page-header">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h2 class="gh-page-title">{{ $guest->full_name }}</h2>
            <span class="badge bg-primary-subtle text-primary">{{ $guest->guest_code }}</span>
            @if($guest->is_repeat_guest)
                <span class="badge bg-info-subtle text-info">Repeat Guest</span>
            @endif
        </div>
        <div class="text-muted small">{{ $guest->phone }} • {{ $guest->cnic ?? $guest->passport_number ?? 'No ID' }} • {{ strtoupper($guest->guest_type) }}</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('guests.index') }}" class="btn btn-light border">All Guests</a>
        @permission('bookings.create')
        <a href="{{ route('bookings.create', ['guest_id' => $guest->id]) }}" class="btn btn-navy">+ New Booking</a>
        @endpermission
        @permission('guests.manage')
        <a href="{{ route('guests.edit', $guest) }}" class="btn btn-outline-navy">Edit Profile</a>
        @endpermission
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="gh-card p-3 mb-3">
            <h6 class="fw-bold mb-2">Guest Profile</h6>
            <div class="small"><strong>Father/Husband:</strong> {{ $guest->father_husband_name ?? '-' }}</div>
            <div class="small"><strong>CNIC:</strong> {{ $guest->cnic ?? '-' }}</div>
            <div class="small"><strong>Phone:</strong> {{ $guest->phone }} {{ $guest->alternate_phone ? '/ ' . $guest->alternate_phone : '' }}</div>
            <div class="small"><strong>Email:</strong> {{ $guest->email ?? '-' }}</div>
            <div class="small"><strong>Address:</strong> {{ $guest->address ?? '-' }} ({{ $guest->city }}, {{ $guest->country }})</div>
            <div class="small"><strong>Nationality:</strong> {{ $guest->nationality }}</div>
            @if($guest->passport_number)
                <div class="small"><strong>Passport:</strong> {{ $guest->passport_number }} | Visa: {{ $guest->visa_number ?? '-' }}</div>
            @endif
            <hr>
            <div class="d-flex justify-content-between">
                <span>Outstanding Balance</span>
                <strong class="{{ $guest->outstanding_balance > 0 ? 'text-danger' : 'text-success' }}">
                    {{ $currency }} {{ number_format($guest->outstanding_balance, 0) }}
                </strong>
            </div>
        </div>

        @permission('guests.documents.view')
        <div class="gh-card p-3">
            <h6 class="fw-bold mb-2">Protected ID Documents</h6>
            <div class="d-grid gap-2 mb-3">
                @if($guest->photo_path)
                    <a href="{{ route('guests.documents.view', [$guest, 'photo']) }}" target="_blank" class="btn btn-sm btn-outline-navy text-start"><i class="bi bi-person-square me-2"></i>View Guest Photograph</a>
                @endif
                @if($guest->cnic_front_path)
                    <a href="{{ route('guests.documents.view', [$guest, 'cnic_front']) }}" target="_blank" class="btn btn-sm btn-outline-navy text-start"><i class="bi bi-card-heading me-2"></i>View CNIC Front</a>
                @endif
                @if($guest->cnic_back_path)
                    <a href="{{ route('guests.documents.view', [$guest, 'cnic_back']) }}" target="_blank" class="btn btn-sm btn-outline-navy text-start"><i class="bi bi-card-text me-2"></i>View CNIC Back</a>
                @endif
                @foreach($guest->documents as $doc)
                    <a href="{{ route('guests.documents.view', [$guest, $doc->id]) }}" target="_blank" class="btn btn-sm btn-outline-secondary text-start">
                        <i class="bi bi-file-earmark-lock me-2"></i>{{ ucwords(str_replace('_', ' ', $doc->document_type)) }} — {{ $doc->original_name }}
                    </a>
                @endforeach
            </div>

            @permission('guests.manage')
            <form action="{{ route('guests.documents.store', $guest) }}" method="POST" enctype="multipart/form-data" class="border-top pt-2">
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
                    <button type="submit" class="btn btn-navy">Upload</button>
                </div>
            </form>
            @endpermission
        </div>
        @endpermission
    </div>

    <div class="col-lg-8">
        <!-- Bookings History -->
        <div class="gh-card p-3 mb-3">
            <h6 class="fw-bold mb-2">Guest Booking History</h6>
            <div class="table-responsive">
                <table class="table gh-table table-sm">
                    <thead><tr><th>Booking ID</th><th>Room</th><th>Check-In</th><th>Check-Out</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse($guest->bookings as $b)
                        <tr>
                            <td><a href="{{ route('bookings.show', $b) }}">{{ $b->booking_number }}</a></td>
                            <td>{{ $b->room?->room_number }}</td>
                            <td>{{ $b->check_in_date?->format('d-m-Y') }}</td>
                            <td>{{ $b->check_out_date?->format('d-m-Y') }}</td>
                            <td>{{ $currency }} {{ number_format((float) $b->total_amount, 0) }}</td>
                            <td class="text-success">{{ $currency }} {{ number_format((float) $b->paid_amount, 0) }}</td>
                            <td class="text-danger">{{ $currency }} {{ number_format((float) $b->balance_amount, 0) }}</td>
                            <td><span class="gh-badge gh-badge-{{ $b->status }}">{{ ucwords(str_replace('_', ' ', $b->status)) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-3">No bookings yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Guest Ledger / Payment History -->
        <div class="gh-card p-3">
            <h6 class="fw-bold mb-2">Guest Ledger &amp; Payment History</h6>
            <div class="table-responsive">
                <table class="table gh-table table-sm">
                    <thead><tr><th>Date</th><th>Payment No.</th><th>Type</th><th>Method</th><th>Amount</th><th>Receipt</th></tr></thead>
                    <tbody>
                    @forelse($guest->payments as $p)
                        <tr>
                            <td>{{ $p->payment_date?->format('d-m-Y h:i A') }}</td>
                            <td>{{ $p->payment_number }}</td>
                            <td>{{ ucfirst($p->payment_type) }}</td>
                            <td>{{ ucwords(str_replace('_', ' ', $p->payment_method)) }}</td>
                            <td class="text-success fw-bold">{{ $currency }} {{ number_format((float) $p->amount, 0) }}</td>
                            <td>
                                @if($p->receipt)
                                    <a href="{{ route('payments.receipt', $p->receipt) }}" class="btn btn-sm btn-outline-secondary py-0">{{ $p->receipt->receipt_number }}</a>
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
