@extends('layouts.app')

@section('title', 'Cash Session ' . $cashSession->session_number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('cash.index') }}">Cash Management</a></li>
@endsection

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'SAR'; @endphp

<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-vault" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Cash Session {{ $cashSession->session_number }}</h2>
            <div class="gh-page-subtitle">Date: {{ $cashSession->session_date?->format('d-m-Y') }} • Cashier: {{ $cashSession->cashier?->name }}</div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button onclick="window.print()" class="btn btn-outline-hotel no-print"><i class="fa-solid fa-print" aria-hidden="true"></i> Print</button>
        <a href="{{ route('cash.index') }}" class="btn btn-light no-print"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to Cash Management</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-md-2">
        <div class="gh-kpi-card accent-brown">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon brown"><i class="fa-solid fa-cash-register" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value fs-6">{{ $currency }} {{ number_format((float) $cashSession->opening_cash, 0) }}</div>
                    <div class="gh-kpi-label">Opening Cash</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="gh-kpi-card accent-green">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon green"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value fs-6 text-success">{{ $currency }} {{ number_format((float) $cashSession->total_cash_received, 0) }}</div>
                    <div class="gh-kpi-label">Cash Received</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="gh-kpi-card accent-danger">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon danger"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value fs-6 text-danger">{{ $currency }} {{ number_format((float) $cashSession->total_cash_expenses, 0) }}</div>
                    <div class="gh-kpi-label">Cash Expenses</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="gh-kpi-card accent-amber">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon amber"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value fs-6 text-warning">{{ $currency }} {{ number_format((float) $cashSession->total_cash_refunds, 0) }}</div>
                    <div class="gh-kpi-label">Cash Refunds</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="gh-kpi-card accent-bronze">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon bronze"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value fs-6">{{ $currency }} {{ number_format((float) $cashSession->expected_closing_cash, 0) }}</div>
                    <div class="gh-kpi-label">Expected</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="gh-kpi-card accent-blue">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon blue"><i class="fa-solid fa-vault" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value fs-6">{{ $cashSession->actual_closing_cash !== null ? $currency . ' ' . number_format((float) $cashSession->actual_closing_cash, 0) : 'Open' }}</div>
                    <div class="gh-kpi-label">Actual / Diff</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="gh-card">
    <div class="gh-card-header">
        <h6 class="gh-card-title">
            <span class="gh-card-icon"><i class="fa-solid fa-list-check" aria-hidden="true"></i></span>
            <span>Transactions</span>
        </h6>
    </div>
    <div class="table-responsive">
        <table class="table gh-table">
            <thead><tr><th>Time</th><th>Type</th><th>Description</th><th>Direction</th><th class="text-end">Amount</th></tr></thead>
            <tbody>
            @forelse($cashSession->transactions as $tx)
                <tr>
                    <td>{{ $tx->transaction_at?->format('d-m-Y h:i A') }}</td>
                    <td>{{ ucwords(str_replace('_', ' ', $tx->transaction_type)) }}</td>
                    <td>{{ $tx->description }}</td>
                    <td><span class="badge {{ $tx->direction === 'in' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ strtoupper($tx->direction) }}</span></td>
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
