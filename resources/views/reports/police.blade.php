@extends('layouts.app')

@section('title', 'Police Guest Report')

@section('content')
<div class="gh-page-header no-print">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Police Guest Registration Report</h2>
            <div class="gh-page-subtitle">Submission Format for: <strong>{{ $policeStationName }}</strong> (Columns configurable in Settings)</div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button onclick="window.print()" class="btn btn-outline-hotel"><i class="fa-solid fa-print" aria-hidden="true"></i> Print Register</button>
        <a href="{{ route('reports.police.pdf', request()->query()) }}" class="btn btn-outline-danger"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i> Export PDF</a>
        <a href="{{ route('reports.police.excel', request()->query()) }}" class="btn btn-success"><i class="fa-solid fa-file-excel" aria-hidden="true"></i> Export Excel</a>
    </div>
</div>

<div class="gh-card p-3 mb-3 no-print">
    <form method="GET" action="{{ route('reports.police') }}" class="row g-2 align-items-end">
        <div class="col-md-2"><label class="form-label small">From Check-In</label><input type="date" name="from_date" value="{{ $fromDate }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small">To Check-In</label><input type="date" name="to_date" value="{{ $toDate }}" class="form-control form-control-sm"></div>
        <div class="col-md-3"><label class="form-label small">Guest Name / Phone</label><input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search guest..."></div>
        <div class="col-md-2"><label class="form-label small">CNIC</label><input type="text" name="cnic" value="{{ $cnic }}" class="form-control form-control-sm" placeholder="CNIC..."></div>
        <div class="col-md-1"><label class="form-label small">Room</label><input type="text" name="room_number" value="{{ $roomNumber }}" class="form-control form-control-sm" placeholder="101"></div>
        <div class="col-md-2 d-flex gap-1"><button type="submit" class="btn btn-sm btn-hotel flex-grow-1">Search</button><a href="{{ route('reports.police') }}" class="btn btn-sm btn-light">Reset</a></div>
    </form>
</div>

<div class="gh-card p-3">
    <div class="d-none d-print-block mb-3 border-bottom pb-2">
        <h4 class="fw-bold mb-0">{{ $appSettings['guest_house_name'] ?? 'Hotel Management System' }} — Police Guest Register</h4>
        <div class="small">Address: {{ $appSettings['guest_house_address'] ?? '' }} | Submitted to: {{ $policeStationName }} | Period: {{ $fromDate }} to {{ $toDate }}</div>
    </div>

    <div class="table-responsive">
        <table class="table gh-table table-bordered table-sm">
            <thead>
            <tr>
                <th>#</th>
                @foreach($activeColumns as $label)
                    <th>{{ $label }}</th>
                @endforeach
            </tr>
            </thead>
            <tbody>
            @forelse($records as $idx => $rec)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    @foreach(array_keys($activeColumns) as $colKey)
                        <td>{{ $rec[$colKey] ?? '-' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($activeColumns) + 1 }}" class="text-center py-4 text-muted">No guest records found for this date range.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
