@extends('layouts.app')

@section('title', 'Payments')

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'SAR'; @endphp

<div class="gh-page-header">
    <div>
        <h2 class="gh-page-title">Payment &amp; Receipt Management</h2>
        <div class="text-muted small">Receive booking payments, issue receipts, track outstanding balances, and process refunds</div>
    </div>
    <div class="d-flex gap-2">
        @permission('payments.refund')
        <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#refundModal"><i class="bi bi-arrow-return-left me-1"></i> Record Refund</button>
        @endpermission
        @permission('payments.manage')
        <button class="btn btn-navy" data-bs-toggle="modal" data-bs-target="#receivePaymentModal"><i class="bi bi-plus-circle me-1"></i> Receive Payment</button>
        @endpermission
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="gh-card p-3"><div class="small text-muted">Total Collected</div><div class="fs-5 fw-bold text-success">{{ $currency }} {{ number_format($totals['all'], 0) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="gh-card p-3"><div class="small text-muted">Cash Payments</div><div class="fs-5 fw-bold">{{ $currency }} {{ number_format($totals['cash'], 0) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="gh-card p-3"><div class="small text-muted">Bank / JazzCash / Easypaisa</div><div class="fs-5 fw-bold text-primary">{{ $currency }} {{ number_format($totals['digital'], 0) }}</div></div></div>
    <div class="col-6 col-md-3"><div class="gh-card p-3"><div class="small text-muted">Outstanding Receivables</div><div class="fs-5 fw-bold text-danger">{{ $currency }} {{ number_format($totals['outstanding'], 0) }}</div></div></div>
</div>

<!-- Search & Filters -->
<div class="gh-card p-3 mb-3">
    <form method="GET" action="{{ route('payments.index') }}" class="row g-2 align-items-end">
        <div class="col-md-4"><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Payment No, Booking ID, Guest..."></div>
        <div class="col-md-2">
            <select name="payment_method" class="form-select">
                <option value="">All Methods</option>
                <option value="cash" {{ request('payment_method') === 'cash' ? 'selected' : '' }}>Cash</option>
                <option value="bank_transfer" {{ request('payment_method') === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                <option value="jazzcash" {{ request('payment_method') === 'jazzcash' ? 'selected' : '' }}>JazzCash</option>
                <option value="easypaisa" {{ request('payment_method') === 'easypaisa' ? 'selected' : '' }}>Easypaisa</option>
            </select>
        </div>
        <div class="col-md-2"><input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control"></div>
        <div class="col-md-2"><input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control"></div>
        <div class="col-md-2 d-flex gap-2"><button type="submit" class="btn btn-navy flex-grow-1">Filter</button><a href="{{ route('payments.index') }}" class="btn btn-light border">Reset</a></div>
    </form>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="gh-card">
            <div class="gh-card-header"><h6 class="gh-card-title">Payment History</h6></div>
            <div class="table-responsive">
                <table class="table gh-table">
                    <thead><tr><th>Payment No.</th><th>Date</th><th>Booking</th><th>Guest</th><th>Method</th><th>Type</th><th>Amount</th><th>Receipt</th></tr></thead>
                    <tbody>
                    @forelse($payments as $pay)
                        <tr>
                            <td class="fw-bold">{{ $pay->payment_number }}</td>
                            <td>{{ $pay->payment_date?->format('d-m-Y h:i A') }}</td>
                            <td><a href="{{ route('bookings.show', $pay->booking) }}">{{ $pay->booking?->booking_number }}</a></td>
                            <td>{{ $pay->guest?->full_name }}</td>
                            <td>{{ ucwords(str_replace('_', ' ', $pay->payment_method)) }}</td>
                            <td>{{ ucfirst($pay->payment_type) }}</td>
                            <td class="text-success fw-bold">{{ $currency }} {{ number_format((float) $pay->amount, 0) }}</td>
                            <td>
                                @if($pay->receipt)
                                    <a href="{{ route('payments.receipt', $pay->receipt) }}" class="btn btn-sm btn-outline-navy py-0">
                                        <i class="bi bi-printer me-1"></i>{{ $pay->receipt->receipt_number }}
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-4 text-muted">No payments recorded.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $payments->links() }}</div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="gh-card p-3 mb-3">
            <h6 class="fw-bold mb-2">Outstanding Bookings</h6>
            @forelse($outstandingBookings as $ob)
                <div class="p-2 border rounded mb-2 small d-flex justify-content-between align-items-center">
                    <div>
                        <strong>{{ $ob->booking_number }}</strong> — {{ $ob->guest?->full_name }}
                        <div class="text-muted">{{ $ob->room ? 'Room '.$ob->room->room_number : ($ob->room_info ?? '-') }}</div>
                    </div>
                    <strong class="text-danger">{{ $currency }} {{ number_format((float) $ob->balance_amount, 0) }}</strong>
                </div>
            @empty
                <div class="text-muted small">All active bookings are fully paid!</div>
            @endforelse
        </div>

        <div class="gh-card p-3">
            <h6 class="fw-bold mb-2">Recent Refunds</h6>
            @forelse($refunds as $rf)
                <div class="p-2 border rounded mb-2 small">
                    <div class="d-flex justify-content-between">
                        <strong>{{ $rf->refund_number }} ({{ $rf->booking?->booking_number }})</strong>
                        <strong class="text-danger">- {{ $currency }} {{ number_format((float) $rf->amount, 0) }}</strong>
                    </div>
                    <div class="text-muted">{{ $rf->reason }}</div>
                </div>
            @empty
                <div class="text-muted small">No refunds issued.</div>
            @endforelse
        </div>
    </div>
</div>

<!-- Receive Payment Modal -->
<div class="modal fade" id="receivePaymentModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('payments.store') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <div class="modal-header"><h5 class="modal-title">Receive Payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Booking *</label>
                    <select name="booking_id" class="form-select" required>
                        <option value="">-- Select Booking --</option>
                        @foreach($outstandingBookings as $ob)
                            <option value="{{ $ob->id }}">{{ $ob->booking_number }} — {{ $ob->guest?->full_name }} (Balance: {{ $currency }} {{ number_format((float) $ob->balance_amount, 0) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small fw-semibold">Amount *</label><input type="number" step="0.01" name="amount" class="form-control" min="0.01" required></div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Type</label>
                        <select name="payment_type" class="form-select">
                            <option value="partial">Partial</option>
                            <option value="full">Full</option>
                            <option value="advance">Advance</option>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Method</label>
                        <select name="payment_method" class="form-select">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="jazzcash">JazzCash</option>
                            <option value="easypaisa">Easypaisa</option>
                        </select>
                    </div>
                    <div class="col-6"><label class="form-label small fw-semibold">Reference No.</label><input type="text" name="reference_number" class="form-control"></div>
                </div>
                <div><label class="form-label small fw-semibold">Notes</label><input type="text" name="notes" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-navy">Record Payment</button></div>
        </form>
    </div>
</div>

<!-- Refund Modal -->
<div class="modal fade" id="refundModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('payments.refund') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title text-danger">Process Refund</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Booking *</label>
                    <select name="booking_id" class="form-select" required>
                        @foreach(\App\Models\Booking::with('guest')->where('paid_amount', '>', 0)->latest('id')->limit(30)->get() as $bk)
                            <option value="{{ $bk->id }}">{{ $bk->booking_number }} — {{ $bk->guest?->full_name }} (Paid: {{ $bk->paid_amount }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small fw-semibold">Refund Amount *</label><input type="number" step="0.01" name="amount" class="form-control" min="0.01" required></div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Method</label>
                        <select name="payment_method" class="form-select">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="jazzcash">JazzCash</option>
                            <option value="easypaisa">Easypaisa</option>
                        </select>
                    </div>
                </div>
                <div><label class="form-label small fw-semibold">Reason *</label><textarea name="reason" class="form-control" rows="2" required></textarea></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-danger">Record Refund</button></div>
        </form>
    </div>
</div>
@endsection
