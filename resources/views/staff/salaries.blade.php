@extends('layouts.app')

@section('title', 'Staff Salaries')

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'Rs.'; @endphp

<div class="gh-page-header">
    <div>
        <h2 class="gh-page-title">Staff Salary &amp; Advance Management ({{ $month }})</h2>
        <div class="text-muted small">Salary payments automatically post to business expenses and active cash sessions</div>
    </div>
    <div class="d-flex gap-2">
        <form method="GET" action="{{ route('staff.salaries') }}" class="d-flex gap-2">
            <input type="month" name="month" value="{{ $month }}" class="form-control form-control-sm">
            <button type="submit" class="btn btn-sm btn-outline-navy">Load Month</button>
        </form>
        <form method="POST" action="{{ route('staff.salaries.generate') }}">
            @csrf
            <input type="hidden" name="salary_month" value="{{ $month }}">
            <button type="submit" class="btn btn-sm btn-navy">Generate Payroll</button>
        </form>
        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#advanceSalaryModal">Pay Advance</button>
    </div>
</div>

<div class="gh-card mb-3">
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
                    <td class="text-success">{{ $currency }} {{ number_format((float) $sal->paid_amount, 0) }}</td>
                    <td class="text-danger fw-bold">{{ $currency }} {{ number_format((float) $sal->remaining_amount, 0) }}</td>
                    <td><span class="gh-badge gh-badge-{{ $sal->status }}">{{ ucfirst($sal->status) }}</span></td>
                    <td class="text-end">
                        @if($sal->remaining_amount > 0)
                            <button class="btn btn-sm btn-navy" data-bs-toggle="modal" data-bs-target="#paySalModal{{ $sal->id }}">Pay Salary</button>
                        @else
                            <span class="text-success small fw-semibold">Paid</span>
                        @endif
                    </td>
                </tr>

                <div class="modal fade" id="paySalModal{{ $sal->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <form action="{{ route('staff.salaries.pay') }}" method="POST" class="modal-content">
                            @csrf
                            <input type="hidden" name="staff_id" value="{{ $sal->staff_id }}">
                            <input type="hidden" name="salary_id" value="{{ $sal->id }}">
                            <input type="hidden" name="payment_type" value="salary">
                            <div class="modal-header"><h5 class="modal-title">Pay Salary: {{ $sal->staff?->full_name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="mb-2"><label class="small fw-semibold">Payment Date</label><input type="date" name="payment_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                                <div class="mb-2"><label class="small fw-semibold">Amount (Remaining: {{ $sal->remaining_amount }})</label><input type="number" step="0.01" name="amount" class="form-control" value="{{ $sal->remaining_amount }}" min="0.01" required></div>
                                <div class="mb-2">
                                    <label class="small fw-semibold">Method</label>
                                    <select name="payment_method" class="form-select">
                                        <option value="cash">Cash</option>
                                        <option value="bank_transfer">Bank Transfer</option>
                                        <option value="jazzcash">JazzCash</option>
                                        <option value="easypaisa">Easypaisa</option>
                                    </select>
                                </div>
                                <div><label class="small fw-semibold">Notes</label><input type="text" name="notes" class="form-control"></div>
                            </div>
                            <div class="modal-footer"><button type="submit" class="btn btn-navy">Confirm Payment</button></div>
                        </form>
                    </div>
                </div>
            @empty
                <tr><td colspan="8" class="text-center py-4 text-muted">Click "Generate Payroll" to prepare salaries for {{ $month }}.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="gh-card p-3">
    <h6 class="fw-bold mb-2">Recent Salary &amp; Advance Payments</h6>
    <table class="table gh-table table-sm">
        <thead><tr><th>Payment No.</th><th>Date</th><th>Employee</th><th>Type</th><th>Method</th><th class="text-end">Amount</th></tr></thead>
        <tbody>
        @forelse($recentPayments as $rp)
            <tr>
                <td>{{ $rp->payment_number }}</td>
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

<div class="modal fade" id="advanceSalaryModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('staff.salaries.pay') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="payment_type" value="advance">
            <div class="modal-header"><h5 class="modal-title">Pay Advance Salary</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="small fw-semibold">Employee</label>
                    <select name="staff_id" class="form-select" required>
                        @foreach($staffList as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->full_name }} ({{ $emp->employee_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="small fw-semibold">Date</label><input type="date" name="payment_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                    <div class="col-6"><label class="small fw-semibold">Amount</label><input type="number" step="0.01" name="amount" class="form-control" min="0.01" required></div>
                </div>
                <div class="mb-2">
                    <label class="small fw-semibold">Method</label>
                    <select name="payment_method" class="form-select">
                        <option value="cash">Cash</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="jazzcash">JazzCash</option>
                        <option value="easypaisa">Easypaisa</option>
                    </select>
                </div>
                <div><label class="small fw-semibold">Notes</label><input type="text" name="notes" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-navy">Record Advance</button></div>
        </form>
    </div>
</div>
@endsection
