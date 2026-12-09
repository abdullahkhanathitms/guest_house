@extends('layouts.app')

@section('title', $reportTitle)

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'Rs.'; @endphp

<div class="gh-page-header no-print">
    <div>
        <h2 class="gh-page-title">{{ $reportTitle }}</h2>
        <div class="text-muted small">Period: {{ $fromDate }} to {{ $toDate }}</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button onclick="window.print()" class="btn btn-outline-navy"><i class="bi bi-printer me-1"></i> Print</button>
        <a href="{{ route('reports.pdf', request()->query()) }}" class="btn btn-outline-danger"><i class="bi bi-file-pdf me-1"></i> Export PDF</a>
        <a href="{{ route('reports.excel', request()->query()) }}" class="btn btn-success"><i class="bi bi-file-earmark-excel me-1"></i> Export Excel</a>
    </div>
</div>

<!-- Financial Overview Strip -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-4 col-xl-2"><div class="gh-card p-3"><div class="small text-muted">Recognized Revenue</div><div class="fw-bold text-primary">{{ $currency }} {{ number_format($recognizedRevenue, 0) }}</div></div></div>
    <div class="col-6 col-md-4 col-xl-2"><div class="gh-card p-3"><div class="small text-muted">Actual Collections</div><div class="fw-bold text-success">{{ $currency }} {{ number_format($actualCollections, 0) }}</div></div></div>
    <div class="col-6 col-md-4 col-xl-2"><div class="gh-card p-3"><div class="small text-muted">Advance Payments</div><div class="fw-bold">{{ $currency }} {{ number_format($advanceTotal, 0) }}</div></div></div>
    <div class="col-6 col-md-4 col-xl-2"><div class="gh-card p-3"><div class="small text-muted">Total Expenses</div><div class="fw-bold text-danger">{{ $currency }} {{ number_format($totalExpenses, 0) }}</div></div></div>
    <div class="col-6 col-md-4 col-xl-2"><div class="gh-card p-3"><div class="small text-muted">Net Profit</div><div class="fw-bold {{ $netProfit >= 0 ? 'text-success' : 'text-danger' }}">{{ $currency }} {{ number_format($netProfit, 0) }}</div></div></div>
    <div class="col-6 col-md-4 col-xl-2"><div class="gh-card p-3"><div class="small text-muted">Outstanding Bal.</div><div class="fw-bold text-warning">{{ $currency }} {{ number_format($outstandingTotal, 0) }}</div></div></div>
</div>

<!-- Report Selector & Filters -->
<div class="gh-card p-3 mb-3 no-print">
    <form method="GET" action="{{ route('reports.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="small fw-semibold">Report Type</label>
            <select name="type" class="form-select form-select-sm">
                <option value="revenue_daily" {{ $reportType === 'revenue_daily' ? 'selected' : '' }}>Daily Revenue Report</option>
                <option value="revenue_weekly" {{ $reportType === 'revenue_weekly' ? 'selected' : '' }}>Weekly Revenue Report</option>
                <option value="revenue_monthly" {{ $reportType === 'revenue_monthly' ? 'selected' : '' }}>Monthly Revenue Report</option>
                <option value="revenue_yearly" {{ $reportType === 'revenue_yearly' ? 'selected' : '' }}>Yearly Revenue Report</option>
                <option value="room_wise" {{ $reportType === 'room_wise' ? 'selected' : '' }}>Room-Wise Revenue Report</option>
                <option value="bookings" {{ $reportType === 'bookings' ? 'selected' : '' }}>Booking Report</option>
                <option value="occupancy" {{ $reportType === 'occupancy' ? 'selected' : '' }}>Occupancy Report</option>
                <option value="checkin_register" {{ $reportType === 'checkin_register' ? 'selected' : '' }}>Check-In Register</option>
                <option value="checkout_register" {{ $reportType === 'checkout_register' ? 'selected' : '' }}>Check-Out Register</option>
                <option value="advance" {{ $reportType === 'advance' ? 'selected' : '' }}>Advance Payment Report</option>
                <option value="outstanding" {{ $reportType === 'outstanding' ? 'selected' : '' }}>Outstanding Balance Report</option>
                <option value="payment_methods" {{ $reportType === 'payment_methods' ? 'selected' : '' }}>Payment Method Report</option>
                <option value="expenses" {{ $reportType === 'expenses' ? 'selected' : '' }}>Expense Report</option>
                <option value="expense_categories" {{ $reportType === 'expense_categories' ? 'selected' : '' }}>Expense Category Report</option>
                <option value="cash" {{ $reportType === 'cash' ? 'selected' : '' }}>Cash Opening &amp; Closing Report</option>
                <option value="salary" {{ $reportType === 'salary' ? 'selected' : '' }}>Staff Salary Report</option>
                <option value="guest_history" {{ $reportType === 'guest_history' ? 'selected' : '' }}>Guest Booking History</option>
            </select>
        </div>
        <div class="col-md-2"><label class="small fw-semibold">From Date</label><input type="date" name="from_date" value="{{ $fromDate }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="small fw-semibold">To Date</label><input type="date" name="to_date" value="{{ $toDate }}" class="form-control form-control-sm"></div>
        <div class="col-md-2">
            <label class="small fw-semibold">Room</label>
            <select name="room_id" class="form-select form-select-sm">
                <option value="">All Rooms</option>
                @foreach($rooms as $r)
                    <option value="{{ $r->id }}" {{ request('room_id') == $r->id ? 'selected' : '' }}>Room {{ $r->room_number }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="small fw-semibold">Payment Method</label>
            <select name="payment_method" class="form-select form-select-sm">
                <option value="">All Methods</option>
                @foreach(['cash', 'bank_transfer', 'jazzcash', 'easypaisa'] as $m)
                    <option value="{{ $m }}" {{ request('payment_method') === $m ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $m)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-1">
            <button type="submit" class="btn btn-sm btn-navy w-100">Run</button>
        </div>
    </form>
</div>

<!-- Report Table -->
<div class="gh-card">
    <div class="gh-card-header">
        <h6 class="gh-card-title">{{ $reportTitle }} ({{ count($tableRows) }} rows)</h6>
    </div>
    <div class="table-responsive">
        <table class="table gh-table">
            <thead>
            <tr>
                @foreach($tableHeaders as $hdr)
                    <th>{{ $hdr }}</th>
                @endforeach
            </tr>
            </thead>
            <tbody>
            @forelse($tableRows as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ max(1, count($tableHeaders)) }}" class="text-center py-4 text-muted">No records found for this filter selection.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
