@extends('layouts.app')

@section('title', 'Receipt ' . $receipt->receipt_number)

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'SAR'; @endphp

<div class="gh-page-header no-print">
    <div>
        <h2 class="gh-page-title">Payment Receipt {{ $receipt->receipt_number }}</h2>
        <div class="text-muted small">Printed {{ $receipt->print_count }} time(s)</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('payments.index') }}" class="btn btn-light border">All Payments</a>
        <button onclick="window.print()" class="btn btn-outline-navy"><i class="bi bi-printer me-1"></i> Print Receipt</button>
        <a href="{{ route('payments.receipt.pdf', $receipt) }}" class="btn btn-navy"><i class="bi bi-file-pdf me-1"></i> Download PDF</a>
    </div>
</div>

<div class="gh-card p-4 mx-auto" style="max-width: 680px;">
    <div class="d-flex justify-content-between border-bottom pb-3 mb-3">
        <div>
            <h4 class="fw-bold mb-1" style="font-family: Georgia, serif; color: var(--gh-navy-dark);">
                {{ $appSettings['guest_house_name'] ?? 'Hotel Management System' }}
            </h4>
            <div class="small text-muted">{{ $appSettings['guest_house_address'] ?? '' }}</div>
            <div class="small text-muted">{{ $appSettings['guest_house_phone'] ?? '' }}</div>
        </div>
        <div class="text-end">
            <h5 class="fw-bold mb-1" style="color: var(--gh-navy);">PAYMENT RECEIPT</h5>
            @if($isDuplicate)<span class="badge bg-warning text-dark">DUPLICATE COPY</span>@endif
            <div class="small"><strong>Receipt No:</strong> {{ $receipt->receipt_number }}</div>
            <div class="small"><strong>Date:</strong> {{ $receipt->receipt_date?->format('d-m-Y h:i A') }}</div>
        </div>
    </div>

    <table class="table table-bordered small mb-4">
        <tr><th class="bg-light" style="width: 38%;">Booking ID</th><td>{{ $receipt->booking?->booking_number }} ({{ $receipt->booking?->room ? 'Room '.$receipt->booking->room->room_number : ($receipt->booking?->room_info ?? '-') }})</td></tr>
        <tr><th class="bg-light">Guest Name</th><td class="fw-semibold">{{ $receipt->guest?->full_name }} ({{ $receipt->guest?->phone }})</td></tr>
        <tr><th class="bg-light">Payment Method</th><td>{{ ucwords(str_replace('_', ' ', $receipt->payment_method)) }}</td></tr>
        <tr><th class="bg-light">Previous Balance</th><td>{{ $currency }} {{ number_format((float) $receipt->previous_balance, 2) }}</td></tr>
        <tr><th class="bg-light">Amount Received</th><td class="fw-bold fs-5 text-success">{{ $currency }} {{ number_format((float) $receipt->amount_received, 2) }}</td></tr>
        <tr><th class="bg-light">Remaining Balance</th><td class="fw-bold text-danger">{{ $currency }} {{ number_format((float) $receipt->remaining_balance, 2) }}</td></tr>
        <tr><th class="bg-light">Received By</th><td>{{ $receipt->receivedBy?->name ?? 'System' }}</td></tr>
    </table>

    <div class="row pt-4 mt-4 small text-muted">
        <div class="col-6">Guest Signature: ______________________</div>
        <div class="col-6 text-end">Cashier Signature: ______________________</div>
    </div>
</div>
@endsection
