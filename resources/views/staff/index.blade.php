@extends('layouts.app')

@section('title', 'Staff Management')

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'Rs.'; @endphp

<div class="gh-page-header">
    <div>
        <h2 class="gh-page-title">Staff &amp; Employee Management</h2>
        <div class="text-muted small">Manage employees, daily attendance, and monthly salary payments</div>
    </div>
    <div class="d-flex gap-2">
        @permission('staff.manage')
        <a href="{{ route('staff.attendance') }}" class="btn btn-outline-navy"><i class="bi bi-calendar-check me-1"></i> Daily Attendance</a>
        @endpermission
        @permission('staff.salary')
        <a href="{{ route('staff.salaries') }}" class="btn btn-outline-navy"><i class="bi bi-cash-coin me-1"></i> Salaries</a>
        @endpermission
        @permission('staff.manage')
        <button class="btn btn-navy" data-bs-toggle="modal" data-bs-target="#addStaffModal"><i class="bi bi-person-plus me-1"></i> Add Employee</button>
        @endpermission
    </div>
</div>

<div class="gh-card p-3 mb-3">
    <form method="GET" action="{{ route('staff.index') }}" class="row g-2">
        <div class="col-md-6"><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search employee code, name, CNIC, designation..."></div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                <option value="terminated" {{ request('status') === 'terminated' ? 'selected' : '' }}>Terminated</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2"><button type="submit" class="btn btn-navy flex-grow-1">Search</button><a href="{{ route('staff.index') }}" class="btn btn-light border">Reset</a></div>
    </form>
</div>

<div class="gh-card">
    <div class="table-responsive">
        <table class="table gh-table">
            <thead><tr><th>Emp ID</th><th>Name</th><th>Designation</th><th>Department</th><th>Phone</th><th>CNIC</th><th>Salary</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            @forelse($staffList as $emp)
                <tr>
                    <td class="fw-bold" style="color: var(--gh-navy);">{{ $emp->employee_code }}</td>
                    <td class="fw-semibold">{{ $emp->full_name }}</td>
                    <td>{{ $emp->designation }}</td>
                    <td>{{ $emp->department ?? '-' }}</td>
                    <td>{{ $emp->phone }}</td>
                    <td>{{ $emp->cnic ?? '-' }}</td>
                    <td class="fw-semibold">{{ $currency }} {{ number_format((float) $emp->base_salary, 0) }}</td>
                    <td><span class="gh-badge gh-badge-{{ $emp->status }}">{{ ucfirst($emp->status) }}</span></td>
                    <td class="text-end"><a href="{{ route('staff.show', $emp) }}" class="btn btn-sm btn-outline-navy"><i class="bi bi-eye"></i> Profile</a></td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center py-4 text-muted">No staff records found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $staffList->links() }}</div>
</div>

<div class="modal fade" id="addStaffModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('staff.store') }}" method="POST" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Add New Employee</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-6"><label class="small fw-semibold">Full Name *</label><input type="text" name="full_name" class="form-control" required></div>
                    <div class="col-md-6"><label class="small fw-semibold">Father Name</label><input type="text" name="father_name" class="form-control"></div>
                    <div class="col-md-4"><label class="small fw-semibold">CNIC</label><input type="text" name="cnic" class="form-control"></div>
                    <div class="col-md-4"><label class="small fw-semibold">Phone *</label><input type="text" name="phone" class="form-control" required></div>
                    <div class="col-md-4"><label class="small fw-semibold">Joining Date *</label><input type="date" name="joining_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                    <div class="col-md-4"><label class="small fw-semibold">Designation *</label><input type="text" name="designation" class="form-control" required></div>
                    <div class="col-md-4"><label class="small fw-semibold">Department</label><input type="text" name="department" class="form-control"></div>
                    <div class="col-md-4"><label class="small fw-semibold">Monthly Salary *</label><input type="number" step="0.01" name="base_salary" class="form-control" required></div>
                    <div class="col-md-6"><label class="small fw-semibold">Address</label><input type="text" name="address" class="form-control"></div>
                    <div class="col-md-3">
                        <label class="small fw-semibold">Status</label>
                        <select name="status" class="form-select"><option value="active">Active</option><option value="inactive">Inactive</option></select>
                    </div>
                    <div class="col-md-3"><label class="small fw-semibold">Photo</label><input type="file" name="photo" class="form-control" accept="image/*"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-navy">Save Employee</button></div>
        </form>
    </div>
</div>
@endsection
