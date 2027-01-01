@extends('layouts.app')

@section('title', 'Financial Ledger — ' . $account->name)

@section('content')
@php
    use App\Support\HotelFormat;
    $currency = $account->currency_code ?: HotelFormat::currency($appSettings['currency_symbol'] ?? 'SAR');
    $entries = $statement['entries'];
    $filters = $statement['filters'];
@endphp

<div class="gh-page-header no-print">
    <div>
        <h2 class="gh-page-title">Financial Ledger — {{ $account->name }}</h2>
        <div class="text-muted small">
            Account: <strong>{{ $account->account_code }}</strong> ({{ ucfirst($account->account_type) }}) •
            Opening Balance ({{ HotelFormat::date($account->opening_balance_date) }}): <strong>{{ HotelFormat::money($account->opening_balance, $currency) }}</strong>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @permission('ledger.manage')
        <button class="btn btn-bronze" data-bs-toggle="modal" data-bs-target="#recordReceiptModal">
            <i class="bi bi-cash-stack me-1"></i> Record Payment / Receipt
        </button>
        <button class="btn btn-hotel" data-bs-toggle="modal" data-bs-target="#addLedgerEntryModal">
            <i class="bi bi-plus-circle me-1"></i> Add Ledger Entry
        </button>
        <a href="{{ route('bookings.create') }}" class="btn btn-outline-hotel">
            <i class="bi bi-calendar-plus me-1"></i> New Booking
        </a>
        @endpermission
        @permission('ledger.export', 'ledger.view')
        <a href="{{ route('ledger.print', request()->query()) }}" target="_blank" class="btn btn-beige">
            <i class="bi bi-printer me-1"></i> Print
        </a>
        <a href="{{ route('ledger.pdf', request()->query()) }}" class="btn btn-outline-danger">
            <i class="bi bi-file-pdf me-1"></i> Download PDF
        </a>
        <a href="{{ route('ledger.excel', request()->query()) }}" class="btn btn-success">
            <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
        </a>
        @endpermission
    </div>
</div>

<!-- Account Switcher & Summary KPIs -->
<div class="row g-3 mb-3 no-print">
    <div class="col-12 col-lg-3">
        <div class="gh-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <label class="small fw-bold text-uppercase" style="color: var(--hotel-secondary);">Ledger Account</label>
                @permission('ledger.manage')
                <div class="d-flex gap-1">
                    <button class="btn btn-sm btn-outline-hotel py-0 px-2" data-bs-toggle="modal" data-bs-target="#editAccountModal" title="Edit Account & Opening Balance">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button class="btn btn-sm btn-hotel py-0 px-2" data-bs-toggle="modal" data-bs-target="#createAccountModal" title="New Ledger Account">
                        <i class="bi bi-plus"></i>
                    </button>
                </div>
                @endpermission
            </div>
            <form method="GET" action="{{ route('ledger.index') }}" id="accountSwitcherForm">
                <select name="account_id" class="form-select form-select-sm fw-semibold" onchange="this.form.submit()">
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}" {{ $acc->id === $account->id ? 'selected' : '' }}>
                            {{ $acc->name }} ({{ $acc->account_code }})
                        </option>
                    @endforeach
                </select>
            </form>
            <div class="small text-muted mt-2">
                Currency: <strong>{{ $currency }}</strong> • Entries: <strong>{{ $entries->count() }}</strong>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-lg-3">
        <div class="gh-card p-3 h-100">
            <div class="small text-muted">Opening Balance ({{ HotelFormat::date($statement['openingDate']) }})</div>
            <div class="fs-4 fw-bold mt-1" style="color: var(--hotel-primary);">{{ HotelFormat::money($statement['openingBalance'], $currency) }}</div>
            <div class="small text-muted mt-1">{{ $statement['isSubsetFiltered'] ? 'Subset filter active' : 'Brought forward / initial' }}</div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-lg-2">
        <div class="gh-card p-3 h-100">
            <div class="small text-muted">Total Amount Received</div>
            <div class="fs-5 fw-bold text-success mt-1">{{ HotelFormat::money($statement['totalReceived'], $currency) }}</div>
            <div class="small text-muted mt-1">Credits / Receipts</div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-lg-2">
        <div class="gh-card p-3 h-100">
            <div class="small text-muted">Total Receivable</div>
            <div class="fs-5 fw-bold mt-1" style="color: var(--hotel-bronze-dark);">{{ HotelFormat::money($statement['totalReceivable'], $currency) }}</div>
            <div class="small text-muted mt-1">Booking Charges</div>
        </div>
    </div>

    <div class="col-6 col-md-12 col-lg-2">
        <div class="gh-card p-3 h-100" style="background: var(--hotel-ivory);">
            <div class="small text-muted">Final Net Balance</div>
            <div class="fs-5 fw-bold mt-1 {{ $statement['finalNetBalance'] > 0 ? 'text-danger' : ($statement['finalNetBalance'] < 0 ? 'text-success' : '') }}">
                {{ HotelFormat::money($statement['finalNetBalance'], $currency) }}
            </div>
            <div class="small fw-semibold mt-1">
                {{ $statement['finalNetBalance'] > 0 ? 'Receivable' : ($statement['finalNetBalance'] < 0 ? 'Payable' : 'Settled') }}
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="gh-card p-3 mb-3 no-print">
    <form method="GET" action="{{ route('ledger.index') }}" class="row g-2 align-items-end">
        <input type="hidden" name="account_id" value="{{ $account->id }}">
        <div class="col-md-2">
            <label class="form-label small fw-semibold">From Date</label>
            <input type="date" name="from_date" value="{{ $filters['from_date'] }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">To Date</label>
            <input type="date" name="to_date" value="{{ $filters['to_date'] }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Hotel</label>
            <select name="hotel_id" class="form-select form-select-sm">
                <option value="">All Hotels</option>
                @foreach($hotels as $ht)
                    <option value="{{ $ht->id }}" {{ $filters['hotel_id'] == $ht->id ? 'selected' : '' }}>{{ $ht->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Haji / Guest / Search</label>
            <input type="text" name="search" value="{{ $filters['search'] }}" class="form-control form-control-sm" placeholder="Name, room, remarks...">
        </div>
        <div class="col-md-1">
            <label class="form-label small fw-semibold">Voucher #</label>
            <input type="text" name="voucher_number" value="{{ $filters['voucher_number'] }}" class="form-control form-control-sm" placeholder="Voucher">
        </div>
        <div class="col-md-1">
            <label class="form-label small fw-semibold">Type</label>
            <select name="entry_type" class="form-select form-select-sm">
                <option value="">All</option>
                <option value="booking" {{ $filters['entry_type'] === 'booking' ? 'selected' : '' }}>Booking</option>
                <option value="payment" {{ $filters['entry_type'] === 'payment' ? 'selected' : '' }}>Payment</option>
                <option value="adjustment" {{ $filters['entry_type'] === 'adjustment' ? 'selected' : '' }}>Adjustment</option>
                <option value="refund" {{ $filters['entry_type'] === 'refund' ? 'selected' : '' }}>Refund</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <select name="sort_mode" class="form-select form-select-sm" title="Row Ordering">
                <option value="sequence" {{ $statement['sortMode'] === 'sequence' ? 'selected' : '' }}>Posting Seq</option>
                <option value="date" {{ $statement['sortMode'] === 'date' ? 'selected' : '' }}>By Date</option>
            </select>
            <button type="submit" class="btn btn-sm btn-hotel">Go</button>
            <a href="{{ route('ledger.index', ['account_id' => $account->id]) }}" class="btn btn-sm btn-light border">Clear</a>
        </div>
    </form>
</div>

<!-- 14-Column Financial Ledger Table -->
<div class="gh-card mb-4">
    <div class="gh-card-header">
        <div>
            <h6 class="gh-card-title mb-0">{{ $account->name }} — Ledger Statement</h6>
            <div class="small text-muted">Formula: Running Net Balance = Previous Net Balance + Current Receivable - Current Amount Received</div>
        </div>
        @if($statement['isSubsetFiltered'])
            <span class="badge bg-warning-subtle text-warning border">Subset Filter Active — Showing Filtered Totals</span>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table table-bordered ledger-table align-middle mb-0">
            <thead>
            <tr>
                <th>Date</th>
                <th>Haji Name / Description</th>
                <th>Voucher #</th>
                <th>Hotel Name</th>
                <th>Check In</th>
                <th>Check Out</th>
                <th>Room Info</th>
                <th class="text-end">Persons</th>
                <th class="text-end">Nights</th>
                <th class="text-end">Rate</th>
                <th class="text-end">Amount Received</th>
                <th class="text-end">Receivable</th>
                <th class="text-end">Net Balance<br><span style="font-weight:400; font-size:0.68rem;">(Payable) / Receivable</span></th>
                <th>Remarks</th>
                @permission('ledger.manage')
                <th class="text-center no-print">Actions</th>
                @endpermission
            </tr>
            </thead>
            <tbody>
            <!-- Opening Balance First Row -->
            <tr class="ledger-opening-row">
                <td class="text-nowrap">{{ HotelFormat::date($statement['openingDate']) }}</td>
                <td>Opening Balance</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td class="text-end">{{ HotelFormat::money(0, $currency) }}</td>
                <td class="text-end">{{ HotelFormat::money(0, $currency) }}</td>
                <td class="text-end">{{ HotelFormat::money($statement['openingBalance'], $currency) }}</td>
                <td></td>
                @permission('ledger.manage')
                <td class="no-print text-center">
                    <button class="btn btn-sm btn-outline-hotel py-0 px-2" data-bs-toggle="modal" data-bs-target="#editAccountModal" title="Edit Opening Balance">
                        <i class="bi bi-pencil"></i>
                    </button>
                </td>
                @endpermission
            </tr>

            @forelse($entries as $entry)
                @php
                    $isPaymentOnly = $entry->entry_type === 'payment';
                    $received = (float) $entry->amount_received;
                    $receivable = (float) $entry->receivable_amount;
                    $entryPayload = $entry->only([
                        'id', 'entry_type', 'description', 'voucher_number', 'hotel_id', 'hotel_name',
                        'room_info', 'persons', 'nights', 'rate', 'amount_received', 'receivable_amount',
                        'remarks', 'payment_method', 'sort_order',
                    ]);
                @endphp
                <tr>
                    <td class="text-nowrap">{{ HotelFormat::date($entry->entry_date) }}</td>
                    <td class="fw-semibold">
                        @if($entry->booking_id)
                            <a href="{{ route('bookings.show', $entry->booking_id) }}" class="text-decoration-none" style="color: var(--hotel-primary);">
                                {{ $entry->description }}
                            </a>
                        @else
                            {{ $entry->description }}
                        @endif
                    </td>
                    <td class="text-nowrap">{{ $entry->voucher_number ?? '' }}</td>
                    <td class="text-nowrap">{{ $entry->hotel?->name ?? $entry->hotel_name ?? '' }}</td>
                    <td class="text-nowrap">{{ $entry->check_in_date ? HotelFormat::date($entry->check_in_date) : '' }}</td>
                    <td class="text-nowrap">{{ $entry->check_out_date ? HotelFormat::date($entry->check_out_date) : '' }}</td>
                    <td class="text-nowrap">{{ $entry->room_info ?? '' }}</td>
                    <td class="text-end">{{ $entry->persons ?? '' }}</td>
                    <td class="text-end">{{ $entry->nights !== null ? $entry->nights : '' }}</td>
                    <td class="text-end">{{ $entry->rate !== null ? number_format((float) $entry->rate, 0) : '' }}</td>
                    <td class="text-end text-success fw-semibold text-nowrap">
                        {{ $received > 0 ? HotelFormat::money($received, $currency) : '' }}
                    </td>
                    <td class="text-end fw-semibold text-nowrap">
                        {{ ($receivable > 0 || $isPaymentOnly) ? HotelFormat::money($receivable, $currency) : '' }}
                    </td>
                    <td class="text-end fw-bold text-nowrap {{ $entry->computed_balance < 0 ? 'text-success' : '' }}">
                        {{ HotelFormat::money($entry->computed_balance, $currency) }}
                    </td>
                    <td>{{ $entry->remarks ?? '' }}</td>
                    @permission('ledger.manage')
                    <td class="text-center text-nowrap no-print">
                        <div class="btn-group btn-group-sm">
                            @if($statement['sortMode'] === 'sequence')
                                <form action="{{ route('ledger.entries.move', $entry) }}" method="POST" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="direction" value="up">
                                    <button type="submit" class="btn btn-sm btn-light border py-0 px-1" title="Move Up"><i class="bi bi-arrow-up"></i></button>
                                </form>
                                <form action="{{ route('ledger.entries.move', $entry) }}" method="POST" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="direction" value="down">
                                    <button type="submit" class="btn btn-sm btn-light border py-0 px-1" title="Move Down"><i class="bi bi-arrow-down"></i></button>
                                </form>
                            @endif
                            <button type="button"
                                    class="btn btn-sm btn-beige py-0 px-2 edit-ledger-btn"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editLedgerEntryModal"
                                    data-entry="{{ json_encode($entryPayload) }}"
                                    data-entry-date="{{ $entry->entry_date?->toDateString() }}"
                                    data-check-in="{{ $entry->check_in_date?->toDateString() }}"
                                    data-check-out="{{ $entry->check_out_date?->toDateString() }}"
                                    title="Edit Entry">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form action="{{ route('ledger.entries.destroy', $entry) }}" method="POST" class="d-inline" data-confirm="Delete ledger entry '{{ $entry->description }}'?">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1" title="Delete Entry"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </td>
                    @endpermission
                </tr>
            @empty
                <tr>
                    <td colspan="15">
                        <div class="hotel-empty-state py-4">
                            <i class="bi bi-journal-text"></i>
                            <div class="fw-semibold">No ledger entries recorded yet for {{ $account->name }}.</div>
                            <div class="small">Create a booking, add a ledger entry, or record a payment receipt to begin.</div>
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
            <tfoot>
            <tr class="ledger-total-row">
                <td>-</td>
                <td>Grand Total</td>
                <td>-</td>
                <td>-</td>
                <td>-</td>
                <td>-</td>
                <td>-</td>
                <td class="text-end">-</td>
                <td class="text-end">-</td>
                <td class="text-end">-</td>
                <td class="text-end text-success text-nowrap">{{ HotelFormat::money($statement['totalReceived'], $currency) }}</td>
                <td class="text-end text-nowrap">{{ HotelFormat::money($statement['totalReceivable'], $currency) }}</td>
                <td class="text-end text-nowrap">{{ HotelFormat::money($statement['finalNetBalance'], $currency) }}</td>
                <td></td>
                @permission('ledger.manage')
                <td class="no-print"></td>
                @endpermission
            </tr>
            </tfoot>
        </table>
    </div>
</div>

<!-- Financial Audit & Modification History -->
<div class="gh-card no-print">
    <div class="gh-card-header">
        <h6 class="gh-card-title"><i class="bi bi-shield-check" style="color: var(--hotel-bronze);"></i> Financial Audit &amp; Transaction Change History</h6>
    </div>
    <div class="table-responsive">
        <table class="table gh-table table-sm">
            <thead><tr><th>Timestamp</th><th>User</th><th>Action</th><th>Reason</th><th>Previous</th><th>Updated</th></tr></thead>
            <tbody>
            @forelse($histories as $hist)
                <tr>
                    <td class="text-nowrap">{{ $hist->created_at?->format('d-M-y h:i A') }}</td>
                    <td>{{ $hist->changedByUser?->name ?? 'System' }}</td>
                    <td><span class="badge bg-light text-dark border">{{ ucwords(str_replace('_', ' ', $hist->action)) }}</span></td>
                    <td>{{ $hist->change_reason ?? '-' }}</td>
                    <td class="small text-muted">
                        @if($hist->previous_values)
                            Rec: {{ HotelFormat::money($hist->previous_values['receivable_amount'] ?? ($hist->previous_values['opening_balance'] ?? 0), $currency) }}
                            | Rcvd: {{ HotelFormat::money($hist->previous_values['amount_received'] ?? 0, $currency) }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="small">
                        @if($hist->new_values)
                            Rec: {{ HotelFormat::money($hist->new_values['receivable_amount'] ?? ($hist->new_values['opening_balance'] ?? 0), $currency) }}
                            | Rcvd: {{ HotelFormat::money($hist->new_values['amount_received'] ?? 0, $currency) }}
                        @else
                            Deleted
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-3">No ledger modifications logged yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@permission('ledger.manage')
<!-- Modal: Record Payment / Receipt -->
<div class="modal fade" id="recordReceiptModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('ledger.entries.store') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="ledger_account_id" value="{{ $account->id }}">
            <input type="hidden" name="entry_type" value="payment">
            <input type="hidden" name="receivable_amount" value="0">
            <input type="hidden" name="nights" value="0">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-cash-coin me-2"></i>Record Payment / Receipt</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Transaction Date *</label>
                        <input type="date" name="entry_date" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Amount Received ({{ $currency }}) *</label>
                        <input type="number" step="0.01" name="amount_received" class="form-control" min="0.01" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Guest / Group / Receipt Description *</label>
                    <input type="text" name="description" class="form-control" placeholder="e.g., REVEIVED IN ABDUL REHMAN MEEZAN" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Voucher / Reference #</label>
                        <input type="text" name="voucher_number" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Hotel Reference (Optional)</label>
                        <select name="hotel_id" class="form-select">
                            <option value="">-- None / General Account --</option>
                            @foreach($hotels as $ht)
                                <option value="{{ $ht->id }}">{{ $ht->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Payment Method</label>
                        <select name="payment_method" class="form-select">
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="cash">Cash</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Remarks</label>
                        <input type="text" name="remarks" class="form-control" placeholder="Optional">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-bronze">Post Payment Receipt</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Add Ledger Entry (Booking / Cash Settlement / Adjustment) -->
<div class="modal fade" id="addLedgerEntryModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('ledger.entries.store') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="ledger_account_id" value="{{ $account->id }}">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-journal-plus me-2"></i>Add Financial Ledger Entry</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Entry Type *</label>
                        <select name="entry_type" class="form-select">
                            <option value="booking">Booking Charge</option>
                            <option value="adjustment">Adjustment</option>
                            <option value="payment">Payment</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Date *</label>
                        <input type="date" name="entry_date" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Haji Name / Description *</label>
                        <input type="text" name="description" class="form-control" required placeholder="e.g., ABUBAKAR, 4 QUAD CASH">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Voucher #</label>
                        <input type="text" name="voucher_number" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Hotel</label>
                        <select name="hotel_id" class="form-select">
                            <option value="">-- Select Hotel --</option>
                            @foreach($hotels as $ht)
                                <option value="{{ $ht->id }}">{{ $ht->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Room Info</label>
                        <input type="text" name="room_info" class="form-control" placeholder="e.g., 2 ROOM, 7 PEX">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Check In</label>
                        <input type="date" name="check_in_date" id="addCheckIn" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Check Out</label>
                        <input type="date" name="check_out_date" id="addCheckOut" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Persons</label>
                        <input type="number" name="persons" id="addPersons" class="form-control" min="0">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Nights</label>
                        <input type="number" name="nights" id="addNights" class="form-control" min="0">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Rate</label>
                        <input type="number" step="0.01" name="rate" id="addRate" class="form-control" min="0">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Amount Received ({{ $currency }})</label>
                        <input type="number" step="0.01" name="amount_received" id="addReceived" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Receivable ({{ $currency }})</label>
                        <input type="number" step="0.01" name="receivable_amount" id="addReceivable" class="form-control" value="0" min="0">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="button" class="btn btn-sm btn-beige w-100" id="addCalcBtn">
                            <i class="bi bi-calculator me-1"></i> Calc (Persons × Nights × Rate)
                        </button>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Remarks</label>
                        <input type="text" name="remarks" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-hotel">Save Entry</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Ledger Entry -->
<div class="modal fade" id="editLedgerEntryModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form id="editLedgerForm" method="POST" class="modal-content">
            @csrf @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Ledger Entry</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Entry Type</label>
                        <select name="entry_type" id="editEntryType" class="form-select">
                            <option value="booking">Booking</option>
                            <option value="payment">Payment</option>
                            <option value="adjustment">Adjustment</option>
                            <option value="refund">Refund</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Date *</label>
                        <input type="date" name="entry_date" id="editEntryDate" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Haji Name / Description *</label>
                        <input type="text" name="description" id="editDescription" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Voucher #</label>
                        <input type="text" name="voucher_number" id="editVoucher" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Hotel</label>
                        <select name="hotel_id" id="editHotelId" class="form-select">
                            <option value="">-- None --</option>
                            @foreach($hotels as $ht)
                                <option value="{{ $ht->id }}">{{ $ht->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Room Info</label>
                        <input type="text" name="room_info" id="editRoomInfo" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Check In</label>
                        <input type="date" name="check_in_date" id="editCheckIn" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Check Out</label>
                        <input type="date" name="check_out_date" id="editCheckOut" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Persons</label>
                        <input type="number" name="persons" id="editPersons" class="form-control" min="0">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Nights</label>
                        <input type="number" name="nights" id="editNights" class="form-control" min="0">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Rate</label>
                        <input type="number" step="0.01" name="rate" id="editRate" class="form-control" min="0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Amount Received *</label>
                        <input type="number" step="0.01" name="amount_received" id="editReceived" class="form-control" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Receivable *</label>
                        <input type="number" step="0.01" name="receivable_amount" id="editReceivable" class="form-control" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Sequence Order</label>
                        <input type="number" name="sort_order" id="editSortOrder" class="form-control" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Remarks</label>
                        <input type="text" name="remarks" id="editRemarks" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Audit Change Reason</label>
                        <input type="text" name="change_reason" class="form-control" placeholder="Reason for modification">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-hotel">Update Entry</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Account / Opening Balance -->
<div class="modal fade" id="editAccountModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('ledger.accounts.update', $account) }}" method="POST" class="modal-content">
            @csrf @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title">Edit Ledger Account &amp; Opening Balance</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-2">
                    <div class="col-8">
                        <label class="form-label small fw-semibold">Account / Report Heading *</label>
                        <input type="text" name="name" class="form-control" value="{{ $account->name }}" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Currency *</label>
                        <input type="text" name="currency_code" class="form-control" value="{{ $account->currency_code }}" required>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Opening Balance Date *</label>
                        <input type="date" name="opening_balance_date" class="form-control" value="{{ $account->opening_balance_date?->toDateString() ?? '2026-07-01' }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Opening Balance *</label>
                        <input type="number" step="0.01" name="opening_balance" class="form-control" value="{{ $account->opening_balance }}" required>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Account Type</label>
                        <select name="account_type" class="form-select">
                            @foreach(['client', 'agent', 'corporate', 'general'] as $at)
                                <option value="{{ $at }}" {{ $account->account_type === $at ? 'selected' : '' }}>{{ ucfirst($at) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Phone</label>
                        <input type="text" name="phone" class="form-control" value="{{ $account->phone }}">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Notes</label>
                    <input type="text" name="notes" class="form-control" value="{{ $account->notes }}">
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_default" value="1" id="editAccDefault" {{ $account->is_default ? 'checked' : '' }}>
                    <label class="form-check-label small" for="editAccDefault">Default Ledger Account</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-hotel">Save Account &amp; Recalculate</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Create New Ledger Account -->
<div class="modal fade" id="createAccountModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('ledger.accounts.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Create New Ledger Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-2">
                    <div class="col-8">
                        <label class="form-label small fw-semibold">Account Name *</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g., AL ISLAM TR" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Currency *</label>
                        <input type="text" name="currency_code" class="form-control" value="SAR" required>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Opening Balance Date *</label>
                        <input type="date" name="opening_balance_date" class="form-control" value="{{ now()->startOfYear()->toDateString() }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Opening Balance *</label>
                        <input type="number" step="0.01" name="opening_balance" class="form-control" value="0.00" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Account Type</label>
                    <select name="account_type" class="form-select">
                        <option value="client">Client / Agency</option>
                        <option value="agent">Travel Agent</option>
                        <option value="corporate">Corporate</option>
                        <option value="general">General</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Notes</label>
                    <input type="text" name="notes" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-hotel">Create Account</button>
            </div>
        </form>
    </div>
</div>
@endpermission
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const addIn = document.getElementById('addCheckIn');
    const addOut = document.getElementById('addCheckOut');
    const addNights = document.getElementById('addNights');
    const addPersons = document.getElementById('addPersons');
    const addRate = document.getElementById('addRate');
    const addReceivable = document.getElementById('addReceivable');
    const addCalcBtn = document.getElementById('addCalcBtn');

    function syncAddNights() {
        if (addIn && addOut && addIn.value && addOut.value) {
            const d1 = new Date(addIn.value);
            const d2 = new Date(addOut.value);
            if (!isNaN(d1) && !isNaN(d2) && d2 >= d1) {
                addNights.value = Math.round((d2 - d1) / (1000 * 60 * 60 * 24));
            }
        }
    }
    if (addIn) addIn.addEventListener('change', syncAddNights);
    if (addOut) addOut.addEventListener('change', syncAddNights);

    if (addCalcBtn) {
        addCalcBtn.addEventListener('click', function () {
            const p = parseFloat(addPersons.value) || 0;
            const n = parseFloat(addNights.value) || 0;
            const r = parseFloat(addRate.value) || 0;
            addReceivable.value = (p * n * r).toFixed(2);
        });
    }

    document.querySelectorAll('.edit-ledger-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const entry = JSON.parse(btn.getAttribute('data-entry'));
            const form = document.getElementById('editLedgerForm');
            form.action = @json(url('/ledger/entries')) + '/' + entry.id;
            document.getElementById('editEntryType').value = entry.entry_type || 'booking';
            document.getElementById('editEntryDate').value = btn.getAttribute('data-entry-date') || '';
            document.getElementById('editDescription').value = entry.description || '';
            document.getElementById('editVoucher').value = entry.voucher_number || '';
            document.getElementById('editHotelId').value = entry.hotel_id || '';
            document.getElementById('editRoomInfo').value = entry.room_info || '';
            document.getElementById('editCheckIn').value = btn.getAttribute('data-check-in') || '';
            document.getElementById('editCheckOut').value = btn.getAttribute('data-check-out') || '';
            document.getElementById('editPersons').value = entry.persons !== null ? entry.persons : '';
            document.getElementById('editNights').value = entry.nights !== null ? entry.nights : '';
            document.getElementById('editRate').value = entry.rate !== null ? entry.rate : '';
            document.getElementById('editReceived').value = entry.amount_received || 0;
            document.getElementById('editReceivable').value = entry.receivable_amount || 0;
            document.getElementById('editSortOrder').value = entry.sort_order || 0;
            document.getElementById('editRemarks').value = entry.remarks || '';
        });
    });
});
</script>
@endpush
