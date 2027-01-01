@extends('layouts.app')

@section('title', 'Staff Salaries')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('staff.index') }}">Staff</a></li>
@endsection

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'SAR'; @endphp

<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-money-check-dollar" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Staff Salary &amp; Advance Management ({{ $month }})</h2>
            <div class="gh-page-subtitle">Salary payments automatically post to business expenses and active cash sessions</div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <form method="GET" action="{{ route('staff.salaries') }}" class="d-flex gap-2 align-items-center">
            <input type="month" name="month" value="{{ $month }}" class="form-control form-control-sm" style="width: auto;">
            <button type="submit" class="btn btn-sm btn-outline-hotel">Load Month</button>
        </form>
        <form method="POST" action="{{ route('staff.salaries.generate') }}">
            @csrf
            <input type="hidden" name="salary_month" value="{{ $month }}">
            <button type="submit" class="btn btn-sm btn-hotel"><i class="fa-solid fa-gears" aria-hidden="true"></i> Generate Payroll</button>
        </form>
        <button class="btn btn-sm btn-bronze" data-bs-toggle="modal" data-bs-target="#advanceSalaryModal"><i class="fa-solid fa-coins" aria-hidden="true"></i> Pay Advance</button>
    </div>
</div>

<div class="gh-card mb-3">
    <div class="gh-card-header">
        <h6 class="gh-card-title">
            <span class="gh-card-icon"><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i></span>
            <span>Monthly Payroll ({{ $month }})</span>
        </h6>
    </div>
    <div class="table-responsive">
        <table class="table gh-table">
            <thead><tr><th>Emp ID</th><th>Employee</th><th>Base Salary</th><th>Net Salary</th><th>Paid</th><th>Remaining</th><th>Status</th><th class="text-end">Pay</th></tr></thead>
            <tbody>
            @forelse($salaries as $sal)
                <tr>
                    <td class="fw-bold">{{ $sal->staff?->employee_code }}</td>
                    <td class="fw-semibold">{{ $sal->staff?->full_name }}</td>
                    <td>{{ $currency }} {{ number_format((float) $sal->base_salary, 0) }}</td>
                    <td class="fw-semibold">{{ $currency }} {{ number_format((float) $sal->net_salary, 0) }}</td>
                    <td class="text-success fw-semibold">{{ $currency }} {{ number_format((float) $sal->paid_amount, 0) }}</td>
                    <td class="text-danger fw-bold">{{ $currency }} {{ number_format((float) $sal->remaining_amount, 0) }}</td>
                    <td><span class="gh-badge gh-badge-{{ $sal->status }}">{{ ucfirst($sal->status) }}</span></td>
                    <td class="text-end">
                        @if($sal->remaining_amount > 0)
                            <button class="btn btn-sm btn-hotel" data-bs-toggle="modal" data-bs-target="#paySalModal{{ $sal->id }}">
                                <i class="fa-solid fa-coins" aria-hidden="true"></i> Pay Salary
                            </button>
                        @else
                            <span class="gh-badge gh-badge-paid">Paid</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center py-4 text-muted">Click "Generate Payroll" to prepare salaries for {{ $month }}.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@foreach($salaries as $sal)
    @if($sal->remaining_amount > 0)
    <div class="modal fade" id="paySalModal{{ $sal->id }}" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('staff.salaries.pay') }}" method="POST" class="modal-content">
                @csrf
                <input type="hidden" name="staff_id" value="{{ $sal->staff_id }}">
                <input type="hidden" name="salary_id" value="{{ $sal->id }}">
                <input type="hidden" name="payment_type" value="salary">
                <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-money-check-dollar" aria-hidden="true"></i>Pay Salary: {{ $sal->staff?->full_name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-2"><label class="form-label small">Payment Date</label><input type="date" name="payment_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                    <div class="mb-2"><label class="form-label small">Amount (Remaining: {{ $sal->remaining_amount }})</label><input type="number" step="0.01" name="amount" class="form-control" value="{{ $sal->remaining_amount }}" min="0.01" required></div>
                    <div class="mb-2">
                        <label class="form-label small">Method</label>
                        <select name="payment_method" class="form-select">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="jazzcash">JazzCash</option>
                            <option value="easypaisa">Easypaisa</option>
                        </select>
                    </div>
                    <div><label class="form-label small">Notes</label><input type="text" name="notes" class="form-control"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-check" aria-hidden="true"></i> Confirm Payment</button>
                </div>
            </form>
        </div>
    </div>
    @endif
@endforeach

<div class="gh-card">
    <div class="gh-card-header">
        <h6 class="gh-card-title">
            <span class="gh-card-icon"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span>
            <span>Recent Salary &amp; Advance Payments</span>
        </h6>
    </div>
    <div class="table-responsive">
        <table class="table gh-table table-sm">
            <thead><tr><th>Payment No.</th><th>Date</th><th>Employee</th><th>Type</th><th>Method</th><th class="text-end">Amount</th></tr></thead>
            <tbody>
            @forelse($recentPayments as $rp)
                <tr>
                    <td class="fw-semibold">{{ $rp->payment_number }}</td>
                    <td>{{ $rp->payment_date?->format('d-m-Y') }}</td>
                    <td>{{ $rp->staff?->full_name }}</td>
                    <td>{{ ucfirst($rp->payment_type) }}</td>
                    <td>{{ ucwords(str_replace('_', ' ', $rp->payment_method)) }}</td>
                    <td class="text-end fw-bold">{{ $currency }} {{ number_format((float) $rp->amount, 0) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-3">No salary payments yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="advanceSalaryModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('staff.salaries.pay') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="payment_type" value="advance">
            <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-coins" aria-hidden="true"></i>Pay Advance Salary</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small">Employee</label>
                    <select name="staff_id" class="form-select" required>
                        @foreach($staffList as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->full_name }} ({{ $emp->employee_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small">Date</label><input type="date" name="payment_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                    <div class="col-6"><label class="form-label small">Amount</label><input type="number" step="0.01" name="amount" class="form-control" min="0.01" required></div>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Method</label>
                    <select name="payment_method" class="form-select">
                        <option value="cash">Cash</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="jazzcash">JazzCash</option>
                        <option value="easypaisa">Easypaisa</option>
                    </select>
                </div>
                <div><label class="form-label small">Notes</label><input type="text" name="notes" class="form-control"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-check" aria-hidden="true"></i> Record Advance</button>
            </div>
        </form>
    </div>
</div>
@endsection
