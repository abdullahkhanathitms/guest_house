@extends('layouts.app')

@section('title', 'Invoice ' . $invoice->invoice_number)

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'Rs.'; @endphp

<div class="gh-page-header no-print">
    <div>
        <h2 class="gh-page-title">Invoice {{ $invoice->invoice_number }}</h2>
        <div class="text-muted small">Booking: {{ $invoice->booking?->booking_number }} • Printed {{ $invoice->print_count }} time(s)</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('invoices.index') }}" class="btn btn-light border">All Invoices</a>
        <a href="{{ route('invoices.print', $invoice) }}" target="_blank" class="btn btn-outline-navy"><i class="bi bi-printer me-1"></i> Print A4 ({{ $invoice->print_count > 0 ? 'Duplicate' : 'Original' }})</a>
        <a href="{{ route('invoices.pdf', $invoice) }}" class="btn btn-navy"><i class="bi bi-download me-1"></i> Download PDF</a>
    </div>
</div>

<div class="gh-card p-4 mx-auto" style="max-width: 850px;">
    @include('invoices.partials.a4-body', ['invoice' => $invoice, 'isDuplicate' => $invoice->print_count > 1])
</div>
@endsection
