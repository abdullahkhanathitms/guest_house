@extends('layouts.app')

@section('title', $staff->full_name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('staff.index') }}">Staff</a></li>
@endsection

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'SAR'; @endphp

<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-user-tie" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">{{ $staff->full_name }} ({{ $staff->employee_code }})</h2>
            <div class="gh-page-subtitle">{{ $staff->designation }} • {{ $staff->department ?? 'General' }} • Joined {{ $staff->joining_date?->format('d-m-Y') }}</div>
        </div>
    </div>
    <a href="{{ route('staff.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to Staff</a>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="gh-card p-3 p-md-4">
            <div class="gh-section-heading mb-3">
                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                <span>Update Employee Information</span>
            </div>
            <form action="{{ route('staff.update', $staff) }}" method="POST" enctype="multipart/form-data">
                @csrf @method('PUT')
                <div class="mb-2"><label class="form-label small">Full Name</label><input type="text" name="full_name" class="form-control form-control-sm" value="{{ $staff->full_name }}" required></div>
                <div class="mb-2"><label class="form-label small">Father Name</label><input type="text" name="father_name" class="form-control form-control-sm" value="{{ $staff->father_name }}"></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small">CNIC</label><input type="text" name="cnic" class="form-control form-control-sm" value="{{ $staff->cnic }}"></div>
                    <div class="col-6"><label class="form-label small">Phone</label><input type="text" name="phone" class="form-control form-control-sm" value="{{ $staff->phone }}" required></div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small">Designation</label><input type="text" name="designation" class="form-control form-control-sm" value="{{ $staff->designation }}" required></div>
                    <div class="col-6"><label class="form-label small">Department</label><input type="text" name="department" class="form-control form-control-sm" value="{{ $staff->department }}"></div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-4"><label class="form-label small">Base Salary</label><input type="number" step="0.01" name="base_salary" class="form-control form-control-sm" value="{{ $staff->base_salary }}" required></div>
                    <div class="col-4"><label class="form-label small">Joining Date</label><input type="date" name="joining_date" class="form-control form-control-sm" value="{{ $staff->joining_date?->toDateString() }}" required></div>
                    <div class="col-4">
                        <label class="form-label small">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            @foreach(['active', 'inactive', 'terminated'] as $st)
                                <option value="{{ $st }}" {{ $staff->status === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mb-3"><label class="form-label small">Address</label><input type="text" name="address" class="form-control form-control-sm" value="{{ $staff->address }}"></div>
                <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save Employee</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="gh-card mb-3">
            <div class="gh-card-header">
                <h6 class="gh-card-title">
                    <span class="gh-card-icon"><i class="fa-solid fa-money-check-dollar" aria-hidden="true"></i></span>
                    <span>Salary Payment History</span>
                </h6>
            </div>
            <div class="table-responsive">
                <table class="table gh-table table-sm">
                    <thead><tr><th>Date</th><th>Payment No.</th><th>Type</th><th>Method</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                    @forelse($staff->salaryPayments as $sp)
                        <tr>
                            <td>{{ $sp->payment_date?->format('d-m-Y') }}</td>
                            <td class="fw-semibold">{{ $sp->payment_number }}</td>
                            <td>{{ ucfirst($sp->payment_type) }}</td>
                            <td>{{ ucwords(str_replace('_', ' ', $sp->payment_method)) }}</td>
                            <td class="text-end fw-bold text-success">{{ $currency }} {{ number_format((float) $sp->amount, 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No salary payments recorded.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="gh-card">
            <div class="gh-card-header">
                <h6 class="gh-card-title">
                    <span class="gh-card-icon"><i class="fa-solid fa-calendar-day" aria-hidden="true"></i></span>
                    <span>Recent Attendance</span>
                </h6>
            </div>
            <div class="table-responsive">
                <table class="table gh-table table-sm">
                    <thead><tr><th>Date</th><th>Status</th><th>Check-In</th><th>Check-Out</th><th>Notes</th></tr></thead>
                    <tbody>
                    @forelse($staff->attendances as $att)
                        <tr>
                            <td>{{ $att->attendance_date?->format('d-m-Y') }}</td>
                            <td><span class="gh-badge gh-badge-{{ $att->status }}">{{ ucwords(str_replace('_', ' ', $att->status)) }}</span></td>
                            <td>{{ $att->check_in_time ?? '-' }}</td>
                            <td>{{ $att->check_out_time ?? '-' }}</td>
                            <td>{{ $att->notes ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No attendance logs yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
