@extends('layouts.app')

@section('title', 'Invoices')

@section('content')
@php use App\Support\HotelFormat; $currency = HotelFormat::currency($appSettings['currency_symbol'] ?? 'SAR'); @endphp

<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Billing &amp; Invoice Management</h2>
            <div class="gh-page-subtitle">Generate booking-wise A4 invoices, print copies, and download PDFs</div>
        </div>
    </div>
    @if($bookingsWithoutInvoice->isNotEmpty())
        @permission('invoices.manage')
        <button class="btn btn-hotel" data-bs-toggle="modal" data-bs-target="#generateInvoiceModal">
            <i class="fa-solid fa-file-circle-plus" aria-hidden="true"></i>
            <span>Generate Invoice</span>
        </button>
        @endpermission
    @endif
</div>

<div class="gh-card p-3 mb-3">
    <form method="GET" action="{{ route('invoices.index') }}" class="row g-3 align-items-end">
        <div class="col-md-5"><label class="form-label small">Search</label><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search Invoice No, Booking ID, or Guest Name..."></div>
        <div class="col-md-3">
            <label class="form-label small">Payment Status</label>
            <select name="payment_status" class="form-select">
                <option value="">All Payment Statuses</option>
                @foreach(['unpaid', 'partial', 'paid', 'refunded'] as $ps)
                    <option value="{{ $ps }}" {{ request('payment_status') === $ps ? 'selected' : '' }}>{{ ucfirst($ps) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Filter</button>
            <a href="{{ route('invoices.index') }}" class="btn btn-light">Reset</a>
        </div>
    </form>
</div>

<div class="gh-card">
    <div class="gh-card-header">
        <h6 class="gh-card-title">
            <span class="gh-card-icon"><i class="fa-solid fa-receipt" aria-hidden="true"></i></span>
            <span>Invoices Register</span>
        </h6>
    </div>
    <div class="table-responsive">
        <table class="table gh-table">
            <thead>
            <tr>
                <th>Invoice No.</th>
                <th>Date</th>
                <th>Booking ID</th>
                <th>Guest</th>
                <th>Room</th>
                <th>Total</th>
                <th>Paid</th>
                <th>Balance</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($invoices as $inv)
                <tr>
                    <td class="fw-bold"><a href="{{ route('invoices.show', $inv) }}" class="text-decoration-none" style="color: var(--hotel-primary);">{{ $inv->invoice_number }}</a></td>
                    <td class="text-nowrap">{{ $inv->invoice_date?->format('d-m-Y') }}</td>
                    <td><a href="{{ route('bookings.show', $inv->booking) }}" class="text-decoration-none" style="color: var(--hotel-secondary);">{{ $inv->booking?->booking_number }}</a></td>
                    <td>{{ $inv->guest?->full_name }}</td>
                    <td>{{ $inv->booking?->room ? 'Room '.$inv->booking->room->room_number : ($inv->booking?->room_info ?? '-') }}</td>
                    <td class="fw-semibold">{{ HotelFormat::money($inv->total_amount, $currency) }}</td>
                    <td class="text-success fw-semibold">{{ HotelFormat::money($inv->paid_amount, $currency) }}</td>
                    <td class="{{ $inv->balance_amount > 0 ? 'text-danger fw-bold' : '' }}">{{ HotelFormat::money($inv->balance_amount, $currency) }}</td>
                    <td><span class="gh-badge gh-badge-{{ $inv->payment_status }}">{{ ucfirst($inv->payment_status) }}</span></td>
                    <td class="text-end text-nowrap">
                        <div class="d-inline-flex gap-1">
                            <a href="{{ route('invoices.show', $inv) }}" class="btn btn-sm btn-outline-hotel btn-icon-action" title="View"><i class="fa-solid fa-eye" aria-hidden="true"></i></a>
                            <a href="{{ route('invoices.print', $inv) }}" target="_blank" class="btn btn-sm btn-beige btn-icon-action" title="Print"><i class="fa-solid fa-print" aria-hidden="true"></i></a>
                            <a href="{{ route('invoices.pdf', $inv) }}" class="btn btn-sm btn-hotel btn-icon-action" title="Download PDF"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i></a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" class="text-center py-4 text-muted">No invoices generated yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $invoices->links() }}</div>
</div>

@if($bookingsWithoutInvoice->isNotEmpty())
<div class="modal fade" id="generateInvoiceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-file-circle-plus" aria-hidden="true"></i>Generate Booking Invoice</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="list-group">
                    @foreach($bookingsWithoutInvoice as $bk)
                        <form action="{{ route('invoices.generate', $bk) }}" method="POST" class="list-group-item d-flex justify-content-between align-items-center">
                            @csrf
                            <div>
                                <strong>{{ $bk->booking_number }}</strong> — {{ $bk->guest?->full_name }}
                                <div class="small text-muted">{{ $bk->room ? 'Room '.$bk->room->room_number : ($bk->room_info ?? '-') }} | {{ HotelFormat::money($bk->total_amount, $currency) }}</div>
                            </div>
                            <button type="submit" class="btn btn-sm btn-hotel">Generate</button>
                        </form>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endif
@endsection
