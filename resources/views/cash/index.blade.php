@extends('layouts.app')

@section('title', 'Cash Management')

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'Rs.'; @endphp

<div class="gh-page-header">
    <div>
        <h2 class="gh-page-title">Daily Cash Opening &amp; Closing</h2>
        <div class="text-muted small">Track physical cash drawers, receipts, cash expenses, refunds, and daily reconciliation</div>
    </div>
    @if(!$activeSession)
        @permission('cash.manage')
        <button class="btn btn-navy" data-bs-toggle="modal" data-bs-target="#openCashModal"><i class="bi bi-safe me-1"></i> Open Daily Cash Session</button>
        @endpermission
    @endif
</div>

@if($activeSession)
<div class="gh-card p-4 mb-3 border-primary-subtle">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2 border-bottom gap-2">
        <div>
            <span class="gh-badge gh-badge-open me-2">OPEN SESSION</span>
            <strong class="fs-5" style="color: var(--gh-navy);">{{ $activeSession->session_number }}</strong>
            <div class="text-muted small">Cashier: {{ $activeSession->cashier?->name }} • Opened {{ $activeSession->opened_at?->format('d-m-Y h:i A') }}</div>
        </div>
        @permission('cash.manage')
        <div class="d-flex gap-2">
            <button class="btn btn-outline-navy btn-sm" data-bs-toggle="modal" data-bs-target="#cashTxModal">+ Cash Entry</button>
            <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#closeCashModal"><i class="bi bi-lock me-1"></i> Close Cash Session</button>
        </div>
        @endpermission
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md"><div class="p-2 rounded bg-light border"><div class="small text-muted">Opening Cash</div><div class="fw-bold">{{ $currency }} {{ number_format((float) $activeSession->opening_cash, 0) }}</div></div></div>
        <div class="col-6 col-md"><div class="p-2 rounded bg-light border"><div class="small text-muted">Cash Received</div><div class="fw-bold text-success">+ {{ $currency }} {{ number_format((float) $activeSession->total_cash_received, 0) }}</div></div></div>
        <div class="col-6 col-md"><div class="p-2 rounded bg-light border"><div class="small text-muted">Cash Expenses</div><div class="fw-bold text-danger">- {{ $currency }} {{ number_format((float) $activeSession->total_cash_expenses, 0) }}</div></div></div>
        <div class="col-6 col-md"><div class="p-2 rounded bg-light border"><div class="small text-muted">Cash Refunds</div><div class="fw-bold text-warning">- {{ $currency }} {{ number_format((float) $activeSession->total_cash_refunds, 0) }}</div></div></div>
        <div class="col-12 col-md"><div class="p-2 rounded bg-primary-subtle border border-primary"><div class="small text-primary fw-semibold">Expected Closing Cash</div><div class="fs-5 fw-bold" style="color: var(--gh-navy);">{{ $currency }} {{ number_format((float) $activeSession->expected_closing_cash, 0) }}</div></div></div>
    </div>

    <h6 class="fw-bold mb-2">Session Cash Ledger</h6>
    <div class="table-responsive">
        <table class="table gh-table table-sm">
            <thead><tr><th>Time</th><th>Type</th><th>Description</th><th>In / Out</th><th class="text-end">Amount</th></tr></thead>
            <tbody>
            @forelse($activeSession->transactions->sortByDesc('id') as $tx)
                <tr>
                    <td>{{ $tx->transaction_at?->format('h:i A') }}</td>
                    <td>{{ ucwords(str_replace('_', ' ', $tx->transaction_type)) }}</td>
                    <td>{{ $tx->description }}</td>
                    <td><span class="badge {{ $tx->direction === 'in' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ strtoupper($tx->direction) }}</span></td>
                    <td class="text-end fw-bold {{ $tx->direction === 'in' ? 'text-success' : 'text-danger' }}">
                        {{ $tx->direction === 'in' ? '+' : '-' }} {{ $currency }} {{ number_format((float) $tx->amount, 0) }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-3">No cash transactions yet in this session.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Close Cash Modal -->
<div class="modal fade" id="closeCashModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('cash.close', $activeSession) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Close Cash Session ({{ $activeSession->session_number }})</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="alert alert-info small">Expected Closing Cash: <strong>{{ $currency }} {{ number_format((float) $activeSession->expected_closing_cash, 2) }}</strong></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Actual Counted Closing Cash *</label><input type="number" step="0.01" name="actual_closing_cash" class="form-control" value="{{ $activeSession->expected_closing_cash }}" min="0" required></div>
                <div><label class="form-label small fw-semibold">Closing Notes</label><textarea name="closing_notes" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-danger">Confirm &amp; Close Session</button></div>
        </form>
    </div>
</div>

<!-- Cash Entry Modal -->
<div class="modal fade" id="cashTxModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('cash.transactions.store', $activeSession) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Record Cash Entry</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Transaction Type</label>
                    <select name="transaction_type" class="form-select">
                        <option value="other_receipt">Other Cash Receipt (Cash In)</option>
                        <option value="cash_expense">Petty Cash Expense (Cash Out)</option>
                        <option value="supplier_payment">Supplier Cash Payment (Cash Out)</option>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Amount *</label><input type="number" step="0.01" name="amount" class="form-control" min="0.01" required></div>
                <div><label class="form-label small fw-semibold">Description *</label><input type="text" name="description" class="form-control" required></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-navy">Save Entry</button></div>
        </form>
    </div>
</div>
@endif

<!-- Historical Cash Sessions -->
<div class="gh-card">
    <div class="gh-card-header"><h6 class="gh-card-title">Cash Closing History</h6></div>
    <div class="table-responsive">
        <table class="table gh-table">
            <thead><tr><th>Session No.</th><th>Date</th><th>Cashier</th><th>Opening</th><th>Received</th><th>Expenses</th><th>Refunds</th><th>Expected</th><th>Actual</th><th>Difference</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($sessions as $s)
                <tr>
                    <td class="fw-bold">{{ $s->session_number }}</td>
                    <td>{{ $s->session_date?->format('d-m-Y') }}</td>
                    <td>{{ $s->cashier?->name }}</td>
                    <td>{{ $currency }} {{ number_format((float) $s->opening_cash, 0) }}</td>
                    <td class="text-success">{{ $currency }} {{ number_format((float) $s->total_cash_received, 0) }}</td>
                    <td class="text-danger">{{ $currency }} {{ number_format((float) $s->total_cash_expenses, 0) }}</td>
                    <td class="text-warning">{{ $currency }} {{ number_format((float) $s->total_cash_refunds, 0) }}</td>
                    <td class="fw-semibold">{{ $currency }} {{ number_format((float) $s->expected_closing_cash, 0) }}</td>
                    <td>{{ $s->actual_closing_cash !== null ? $currency . ' ' . number_format((float) $s->actual_closing_cash, 0) : '-' }}</td>
                    <td class="{{ ($s->cash_difference ?? 0) != 0 ? 'text-danger fw-bold' : 'text-success' }}">
                        {{ $s->cash_difference !== null ? $currency . ' ' . number_format((float) $s->cash_difference, 0) : '-' }}
                    </td>
                    <td><span class="gh-badge gh-badge-{{ $s->status }}">{{ ucfirst($s->status) }}</span></td>
                    <td><a href="{{ route('cash.show', $s) }}" class="btn btn-sm btn-outline-navy"><i class="bi bi-eye"></i></a></td>
                </tr>
            @empty
                <tr><td colspan="12" class="text-center py-4 text-muted">No cash sessions found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $sessions->links() }}</div>
</div>

<!-- Open Cash Modal -->
<div class="modal fade" id="openCashModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('cash.open') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Open Daily Cash Session</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small fw-semibold">Session Date</label><input type="date" name="session_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Opening Cash Amount *</label><input type="number" step="0.01" name="opening_cash" class="form-control" value="0" min="0" required></div>
                <div><label class="form-label small fw-semibold">Opening Notes</label><textarea name="opening_notes" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-navy">Open Session</button></div>
        </form>
    </div>
</div>
@endsection
