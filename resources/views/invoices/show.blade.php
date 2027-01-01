@extends('layouts.app')

@section('title', 'Invoice ' . $invoice->invoice_number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('invoices.index') }}">Invoices</a></li>
@endsection

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'SAR'; @endphp

<div class="gh-page-header no-print">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Invoice {{ $invoice->invoice_number }}</h2>
            <div class="gh-page-subtitle">Booking: {{ $invoice->booking?->booking_number }} • Printed {{ $invoice->print_count }} time(s)</div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('invoices.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> All Invoices</a>
        <a href="{{ route('invoices.print', $invoice) }}" target="_blank" class="btn btn-outline-hotel"><i class="fa-solid fa-print" aria-hidden="true"></i> Print A4 ({{ $invoice->print_count > 0 ? 'Duplicate' : 'Original' }})</a>
        <a href="{{ route('invoices.pdf', $invoice) }}" class="btn btn-hotel"><i class="fa-solid fa-download" aria-hidden="true"></i> Download PDF</a>
    </div>
</div>

<div class="gh-card p-4 mx-auto" style="max-width: 850px;">
    @include('invoices.partials.a4-body', ['invoice' => $invoice, 'isDuplicate' => $invoice->print_count > 1])
</div>
@endsection
