@extends('layouts.app')

@section('title', 'Expense ' . $expense->expense_number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('expenses.index') }}">Expenses</a></li>
@endsection

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'SAR'; @endphp

<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-receipt" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Expense {{ $expense->expense_number }}</h2>
            <div class="gh-page-subtitle">{{ $expense->title }} • {{ $expense->expense_date?->format('d-m-Y') }}</div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('expenses.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> All Expenses</a>
        <a href="{{ route('expenses.print', $expense) }}" target="_blank" class="btn btn-hotel"><i class="fa-solid fa-print" aria-hidden="true"></i> Print Voucher</a>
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
        <div><a href="{{ asset('storage/' . $expense->receipt_path) }}" target="_blank" class="btn btn-sm btn-outline-hotel"><i class="fa-solid fa-paperclip" aria-hidden="true"></i> View Attached Receipt</a></div>
    @endif
</div>
@endsection
