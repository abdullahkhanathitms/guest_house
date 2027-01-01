@extends('layouts.app')

@section('title', $reportTitle)

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'SAR'; @endphp

<div class="gh-page-header no-print">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-chart-pie" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">{{ $reportTitle }}</h2>
            <div class="gh-page-subtitle">Period: {{ $fromDate }} to {{ $toDate }}</div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button onclick="window.print()" class="btn btn-outline-hotel"><i class="fa-solid fa-print" aria-hidden="true"></i> Print</button>
        <a href="{{ route('reports.pdf', request()->query()) }}" class="btn btn-outline-danger"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i> Export PDF</a>
        <a href="{{ route('reports.excel', request()->query()) }}" class="btn btn-success"><i class="fa-solid fa-file-excel" aria-hidden="true"></i> Export Excel</a>
    </div>
</div>

<!-- Financial Overview Strip -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="gh-kpi-card accent-blue">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon blue"><i class="fa-solid fa-chart-line" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value fs-6 text-primary">{{ $currency }} {{ number_format($recognizedRevenue, 0) }}</div>
                    <div class="gh-kpi-label">Recognized Revenue</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="gh-kpi-card accent-green">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon green"><i class="fa-solid fa-coins" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value fs-6 text-success">{{ $currency }} {{ number_format($actualCollections, 0) }}</div>
                    <div class="gh-kpi-label">Actual Collections</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="gh-kpi-card accent-bronze">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon bronze"><i class="fa-solid fa-sack-dollar" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value fs-6">{{ $currency }} {{ number_format($advanceTotal, 0) }}</div>
                    <div class="gh-kpi-label">Advance Payments</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="gh-kpi-card accent-danger">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon danger"><i class="fa-solid fa-money-bill-wave" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value fs-6 text-danger">{{ $currency }} {{ number_format($totalExpenses, 0) }}</div>
                    <div class="gh-kpi-label">Total Expenses</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="gh-kpi-card {{ $netProfit >= 0 ? 'accent-green' : 'accent-danger' }}">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon {{ $netProfit >= 0 ? 'green' : 'danger' }}"><i class="fa-solid fa-wallet" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value fs-6 {{ $netProfit >= 0 ? 'text-success' : 'text-danger' }}">{{ $currency }} {{ number_format($netProfit, 0) }}</div>
                    <div class="gh-kpi-label">Net Profit</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="gh-kpi-card accent-amber">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon amber"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value fs-6 text-warning">{{ $currency }} {{ number_format($outstandingTotal, 0) }}</div>
                    <div class="gh-kpi-label">Outstanding Bal.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Report Selector & Filters -->
<div class="gh-card p-3 mb-3 no-print">
    <form method="GET" action="{{ route('reports.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small">Report Type</label>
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
        <div class="col-md-2"><label class="form-label small">From Date</label><input type="date" name="from_date" value="{{ $fromDate }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small">To Date</label><input type="date" name="to_date" value="{{ $toDate }}" class="form-control form-control-sm"></div>
        <div class="col-md-2">
            <label class="form-label small">Room</label>
            <select name="room_id" class="form-select form-select-sm">
                <option value="">All Rooms</option>
                @foreach($rooms as $r)
                    <option value="{{ $r->id }}" {{ request('room_id') == $r->id ? 'selected' : '' }}>Room {{ $r->room_number }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small">Payment Method</label>
            <select name="payment_method" class="form-select form-select-sm">
                <option value="">All Methods</option>
                @foreach(['cash', 'bank_transfer', 'jazzcash', 'easypaisa'] as $m)
                    <option value="{{ $m }}" {{ request('payment_method') === $m ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $m)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-1">
            <button type="submit" class="btn btn-sm btn-hotel w-100">Run</button>
        </div>
    </form>
</div>

<!-- Report Table -->
<div class="gh-card">
    <div class="gh-card-header">
        <h6 class="gh-card-title">
            <span class="gh-card-icon"><i class="fa-solid fa-table-list" aria-hidden="true"></i></span>
            <span>{{ $reportTitle }} ({{ count($tableRows) }} rows)</span>
        </h6>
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
