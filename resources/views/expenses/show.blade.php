@extends('layouts.app')

@section('title', 'Expense ' . $expense->expense_number)

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'Rs.'; @endphp

<div class="gh-page-header">
    <h2 class="gh-page-title">Expense {{ $expense->expense_number }}</h2>
    <div class="d-flex gap-2">
        <a href="{{ route('expenses.index') }}" class="btn btn-light border">All Expenses</a>
        <a href="{{ route('expenses.print', $expense) }}" target="_blank" class="btn btn-navy"><i class="bi bi-printer me-1"></i> Print Voucher</a>
    </div>
</div>

<div class="gh-card p-4" style="max-width: 720px;">
    <table class="table table-bordered small mb-3">
        <tr><th class="bg-light" style="width:35%;">Expense Number</th><td class="fw-bold">{{ $expense->expense_number }}</td></tr>
        <tr><th class="bg-light">Date</th><td>{{ $expense->expense_date?->format('d-m-Y') }}</td></tr>
        <tr><th class="bg-light">Category</th><td>{{ $expense->category?->name }}</td></tr>
        <tr><th class="bg-light">Title</th><td>{{ $expense->title }}</td></tr>
        <tr><th class="bg-light">Paid To</th><td>{{ $expense->paid_to ?? $expense->supplier?->name ?? '-' }}</td></tr>
        <tr><th class="bg-light">Payment Method</th><td>{{ ucwords(str_replace('_', ' ', $expense->payment_method)) }}</td></tr>
        <tr><th class="bg-light">Amount</th><td class="fs-5 fw-bold text-danger">{{ $currency }} {{ number_format((float) $expense->amount, 2) }}</td></tr>
        <tr><th class="bg-light">Description</th><td>{{ $expense->description ?? '-' }}</td></tr>
        <tr><th class="bg-light">Recorded By</th><td>{{ $expense->addedBy?->name ?? 'System' }}</td></tr>
    </table>
    @if($expense->receipt_path)
        <div><a href="{{ asset('storage/' . $expense->receipt_path) }}" target="_blank" class="btn btn-sm btn-outline-navy">View Attached Receipt</a></div>
    @endif
</div>
@endsection
