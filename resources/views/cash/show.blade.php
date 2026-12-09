@extends('layouts.app')

@section('title', 'Cash Session ' . $cashSession->session_number)

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'Rs.'; @endphp

<div class="gh-page-header">
    <div>
        <h2 class="gh-page-title">Cash Session {{ $cashSession->session_number }}</h2>
        <div class="text-muted small">Date: {{ $cashSession->session_date?->format('d-m-Y') }} • Cashier: {{ $cashSession->cashier?->name }}</div>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-outline-navy no-print"><i class="bi bi-printer me-1"></i> Print</button>
        <a href="{{ route('cash.index') }}" class="btn btn-light border no-print">Back to Cash Management</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-2"><div class="gh-card p-3"><div class="small text-muted">Opening Cash</div><div class="fw-bold">{{ $currency }} {{ number_format((float) $cashSession->opening_cash, 0) }}</div></div></div>
    <div class="col-md-2"><div class="gh-card p-3"><div class="small text-muted">Cash Received</div><div class="fw-bold text-success">{{ $currency }} {{ number_format((float) $cashSession->total_cash_received, 0) }}</div></div></div>
    <div class="col-md-2"><div class="gh-card p-3"><div class="small text-muted">Cash Expenses</div><div class="fw-bold text-danger">{{ $currency }} {{ number_format((float) $cashSession->total_cash_expenses, 0) }}</div></div></div>
    <div class="col-md-2"><div class="gh-card p-3"><div class="small text-muted">Cash Refunds</div><div class="fw-bold text-warning">{{ $currency }} {{ number_format((float) $cashSession->total_cash_refunds, 0) }}</div></div></div>
    <div class="col-md-2"><div class="gh-card p-3"><div class="small text-muted">Expected</div><div class="fw-bold">{{ $currency }} {{ number_format((float) $cashSession->expected_closing_cash, 0) }}</div></div></div>
    <div class="col-md-2"><div class="gh-card p-3"><div class="small text-muted">Actual / Diff</div><div class="fw-bold">{{ $cashSession->actual_closing_cash !== null ? $currency . ' ' . number_format((float) $cashSession->actual_closing_cash, 0) : 'Open' }}</div></div></div>
</div>

<div class="gh-card">
    <div class="gh-card-header"><h6 class="gh-card-title">Transactions</h6></div>
    <div class="table-responsive">
        <table class="table gh-table">
            <thead><tr><th>Time</th><th>Type</th><th>Description</th><th>Direction</th><th class="text-end">Amount</th></tr></thead>
            <tbody>
            @forelse($cashSession->transactions as $tx)
                <tr>
                    <td>{{ $tx->transaction_at?->format('d-m-Y h:i A') }}</td>
                    <td>{{ ucwords(str_replace('_', ' ', $tx->transaction_type)) }}</td>
                    <td>{{ $tx->description }}</td>
                    <td>{{ strtoupper($tx->direction) }}</td>
                    <td class="text-end fw-bold {{ $tx->direction === 'in' ? 'text-success' : 'text-danger' }}">{{ $currency }} {{ number_format((float) $tx->amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center py-3 text-muted">No transactions.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
