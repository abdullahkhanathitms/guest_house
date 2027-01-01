<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Expense Voucher {{ $expense->expense_number }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/inter/inter.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; }
    </style>
</head>
<body class="p-4" onload="window.print()">
@php $currency = $appSettings['currency_symbol'] ?? 'SAR'; @endphp
<div class="container" style="max-width: 700px;">
    <div class="d-flex justify-content-between border-bottom pb-3 mb-3">
        <div>
            <h4 class="fw-bold mb-0">{{ $appSettings['guest_house_name'] ?? 'Hotel Management System' }}</h4>
            <div class="small text-muted">{{ $appSettings['guest_house_address'] ?? '' }}</div>
        </div>
        <div class="text-end">
            <h5 class="fw-bold text-primary mb-0">EXPENSE VOUCHER</h5>
            <div class="small">{{ $expense->expense_number }} | {{ $expense->expense_date?->format('d-m-Y') }}</div>
        </div>
    </div>
    <table class="table table-bordered small">
        <tr><th>Category</th><td>{{ $expense->category?->name }}</td></tr>
        <tr><th>Title</th><td>{{ $expense->title }}</td></tr>
        <tr><th>Paid To</th><td>{{ $expense->paid_to ?? '-' }}</td></tr>
        <tr><th>Method</th><td>{{ ucwords(str_replace('_', ' ', $expense->payment_method)) }}</td></tr>
        <tr><th>Amount</th><td class="fw-bold fs-5">{{ $currency }} {{ number_format((float) $expense->amount, 2) }}</td></tr>
        <tr><th>Notes</th><td>{{ $expense->description ?? '-' }}</td></tr>
    </table>
    <div class="row mt-5 small">
        <div class="col-6">Prepared By: ___________________</div>
        <div class="col-6 text-end">Approved By: ___________________</div>
    </div>
</div>
</body>
</html>
