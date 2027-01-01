@extends('layouts.app')

@section('title', 'Staff Attendance')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('staff.index') }}">Staff</a></li>
@endsection

@section('content')
<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-calendar-day" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Daily &amp; Monthly Staff Attendance</h2>
            <div class="gh-page-subtitle">Mark attendance for {{ $date }} and review monthly summary ({{ $month }})</div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <form method="GET" action="{{ route('staff.attendance') }}" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="date" name="date" value="{{ $date }}" class="form-control form-control-sm" style="width: auto;">
            <input type="month" name="month" value="{{ $month }}" class="form-control form-control-sm" style="width: auto;">
            <button type="submit" class="btn btn-sm btn-hotel"><i class="fa-solid fa-rotate" aria-hidden="true"></i> Load</button>
        </form>
        <a href="{{ route('staff.index') }}" class="btn btn-sm btn-light"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to Staff</a>
    </div>
</div>

<div class="gh-card p-3 p-md-4 mb-3">
    <form action="{{ route('staff.attendance.save') }}" method="POST">
        @csrf
        <input type="hidden" name="attendance_date" value="{{ $date }}">
        <div class="table-responsive">
            <table class="table gh-table">
                <thead><tr><th>Emp ID</th><th>Employee</th><th>Designation</th><th>Status</th><th>Check-In</th><th>Check-Out</th><th>Notes</th><th>Monthly P / A / H / L</th></tr></thead>
                <tbody>
                @foreach($staffList as $emp)
                    @php
                        $rec = $todayRecords->get($emp->id);
                        $mRecs = $monthlySummary->get($emp->id, collect());
                    @endphp
                    <tr>
                        <td class="fw-bold">{{ $emp->employee_code }}</td>
                        <td class="fw-semibold">{{ $emp->full_name }}</td>
                        <td>{{ $emp->designation }}</td>
                        <td>
                            <select name="records[{{ $emp->id }}][status]" class="form-select form-select-sm">
                                @foreach(['present' => 'Present', 'absent' => 'Absent', 'half_day' => 'Half Day', 'leave' => 'Leave'] as $k => $lbl)
                                    <option value="{{ $k }}" {{ ($rec?->status ?? 'present') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td><input type="time" name="records[{{ $emp->id }}][check_in_time]" value="{{ $rec?->check_in_time ? substr($rec->check_in_time, 0, 5) : '08:00' }}" class="form-control form-control-sm"></td>
                        <td><input type="time" name="records[{{ $emp->id }}][check_out_time]" value="{{ $rec?->check_out_time ? substr($rec->check_out_time, 0, 5) : '' }}" class="form-control form-control-sm"></td>
                        <td><input type="text" name="records[{{ $emp->id }}][notes]" value="{{ $rec?->notes }}" class="form-control form-control-sm"></td>
                        <td class="small">
                            <span class="text-success fw-bold">{{ $mRecs->where('status', 'present')->count() }}</span> /
                            <span class="text-danger fw-bold">{{ $mRecs->where('status', 'absent')->count() }}</span> /
                            <span class="text-warning fw-bold">{{ $mRecs->where('status', 'half_day')->count() }}</span> /
                            <span class="text-secondary fw-bold">{{ $mRecs->where('status', 'leave')->count() }}</span>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3 pt-3 border-top text-end">
            <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Save Attendance for {{ $date }}</button>
        </div>
    </form>
</div>
@endsection
