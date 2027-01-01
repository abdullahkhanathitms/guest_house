@extends('layouts.app')

@section('title', 'Booking ' . $booking->booking_number)

@section('content')
@php use App\Support\HotelFormat; $currency = HotelFormat::currency($appSettings['currency_symbol'] ?? 'SAR'); @endphp

<div class="gh-page-header">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h2 class="gh-page-title">{{ $booking->booking_number }}</h2>
            @if($booking->voucher_number)
                <span class="badge bg-light text-dark border">Voucher: {{ $booking->voucher_number }}</span>
            @endif
            <span class="gh-badge gh-badge-{{ $booking->status }}">{{ ucwords(str_replace('_', ' ', $booking->status)) }}</span>
        </div>
        <div class="text-muted small">Booked on {{ HotelFormat::date($booking->booking_date) }} • {{ ucwords(str_replace('_', ' ', $booking->booking_type)) }}{{ $booking->ledgerAccount ? ' • Ledger: '.$booking->ledgerAccount->name : '' }}</div>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('bookings.index') }}" class="btn btn-light border"><i class="bi bi-arrow-left me-1"></i> All Bookings</a>

        @if($booking->status === 'reserved')
            @permission('bookings.checkin_checkout')
            <form action="{{ route('bookings.check-in', $booking) }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-success"><i class="bi bi-box-arrow-in-right me-1"></i> Check In</button>
            </form>
            @endpermission
        @endif

        @if($booking->status === 'checked_in')
            @permission('bookings.checkin_checkout')
            <button class="btn btn-warning text-dark fw-semibold" data-bs-toggle="modal" data-bs-target="#checkOutModal">
                <i class="bi bi-box-arrow-right me-1"></i> Check Out
            </button>
            @endpermission
        @endif

        @if(in_array($booking->status, ['reserved', 'checked_in']))
            @permission('bookings.edit')
            <a href="{{ route('bookings.edit', $booking) }}" class="btn btn-outline-navy"><i class="bi bi-pencil me-1"></i> Edit</a>
            @endpermission
        @endif

        @permission('invoices.manage')
        <form action="{{ route('invoices.generate', $booking) }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-navy"><i class="bi bi-receipt me-1"></i> {{ $booking->invoice ? 'Refresh & View Invoice' : 'Generate Invoice' }}</button>
        </form>
        @endpermission
    </div>
</div>

<div class="row g-3">
    <!-- Left Column: Details, Services, Charges, Payments -->
    <div class="col-12 col-lg-8">
        <!-- Guest & Stay Summary -->
        <div class="gh-card p-3 mb-3">
            <div class="row g-3">
                <div class="col-md-6 border-end">
                    <div class="small text-muted text-uppercase fw-bold mb-1">Haji Name / Guest</div>
                    <h5 class="fw-bold mb-1">
                        <a href="{{ route('guests.show', $booking->guest) }}" class="text-decoration-none" style="color: var(--hotel-primary);">{{ $booking->haji_name_description ?: $booking->guest->full_name }}</a>
                    </h5>
                    <div class="small text-muted">Profile: {{ $booking->guest->full_name }} ({{ $booking->guest->guest_code }})</div>
                    <div class="small text-muted">Phone: {{ $booking->guest->phone ?? '-' }} | ID: {{ $booking->guest->cnic ?? $booking->guest->passport_number ?? 'N/A' }}</div>
                    <div class="small text-muted">Remarks: {{ $booking->remarks ?? $booking->notes ?? '-' }}</div>
                </div>
                <div class="col-md-6">
                    <div class="small text-muted text-uppercase fw-bold mb-1">Hotel &amp; Stay Details</div>
                    <h5 class="fw-bold mb-1">{{ $booking->hotel?->name ?? 'Unassigned Hotel' }} — {{ $booking->room_info ?: ($booking->room ? 'Room '.$booking->room->room_number : 'Group Stay') }}</h5>
                    <div class="small text-muted">
                        @if($booking->room)
                            Physical Room: {{ $booking->room->room_number }} ({{ $booking->room->roomType?->name }}) •
                        @endif
                        Persons: {{ $booking->persons ?: $booking->adults }} • Mode: {{ $booking->pricing_mode === 'per_person' ? 'Persons × Nights × Rate' : 'Nights × Rate' }}
                    </div>
                    <div class="small mt-1">
                        <strong>Check-In:</strong> {{ HotelFormat::date($booking->check_in_date) }}
                        <span class="mx-2">|</span>
                        <strong>Check-Out:</strong> {{ HotelFormat::date($booking->check_out_date) }}
                        <span class="badge bg-light text-dark border ms-1">{{ $booking->nights }} Nights</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Accompanying Guests -->
        <div class="gh-card p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold mb-0">Guests in This Booking ({{ $booking->guests->count() }})</h6>
                @if(in_array($booking->status, ['reserved', 'checked_in']))
                    <button class="btn btn-sm btn-outline-navy" data-bs-toggle="modal" data-bs-target="#addGuestModal">+ Link Guest</button>
                @endif
            </div>
            <div class="d-flex flex-wrap gap-2">
                @foreach($booking->guests as $bg)
                    <span class="badge bg-light text-dark border p-2">
                        {{ $bg->full_name }} ({{ $bg->pivot->relation ?? 'Guest' }}) — {{ $bg->cnic ?? $bg->phone }}
                    </span>
                @endforeach
            </div>
        </div>

        <!-- Services & Extra Charges -->
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="gh-card p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold mb-0">Additional Services</h6>
                        @if(in_array($booking->status, ['reserved', 'checked_in']))
                            <button class="btn btn-sm btn-outline-navy" data-bs-toggle="modal" data-bs-target="#addServiceModal">+ Service</button>
                        @endif
                    </div>
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Service</th><th>Qty</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                        @forelse($booking->services as $srv)
                            <tr>
                                <td>{{ $srv->service_name }}</td>
                                <td>{{ $srv->quantity }}</td>
                                <td class="text-end">{{ $currency }} {{ number_format((float) $srv->total_price, 0) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-muted small text-center py-2">No services added</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="col-md-6">
                <div class="gh-card p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold mb-0">Extra Charges</h6>
                        @if(in_array($booking->status, ['reserved', 'checked_in']))
                            <button class="btn btn-sm btn-outline-navy" data-bs-toggle="modal" data-bs-target="#addChargeModal">+ Charge</button>
                        @endif
                    </div>
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Description</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                        @forelse($booking->charges as $chg)
                            <tr>
                                <td>{{ $chg->description }}</td>
                                <td class="text-end">{{ $currency }} {{ number_format((float) $chg->amount, 0) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="text-muted small text-center py-2">No extra charges</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Payment History -->
        <div class="gh-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold mb-0">Payment History</h6>
                @if($booking->balance_amount > 0 && $booking->status !== 'cancelled')
                    @permission('payments.manage')
                    <button class="btn btn-sm btn-navy" data-bs-toggle="modal" data-bs-target="#recordPaymentModal">+ Receive Payment</button>
                    @endpermission
                @endif
            </div>
            <div class="table-responsive">
                <table class="table gh-table table-sm">
                    <thead>
                    <tr>
                        <th>Payment No.</th>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Method</th>
                        <th>Amount</th>
                        <th>Receipt</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($booking->payments as $pay)
                        <tr>
                            <td class="fw-semibold">{{ $pay->payment_number }}</td>
                            <td>{{ $pay->payment_date?->format('d-m-Y h:i A') }}</td>
                            <td>{{ ucfirst($pay->payment_type) }}</td>
                            <td>{{ ucwords(str_replace('_', ' ', $pay->payment_method)) }}</td>
                            <td class="text-success fw-bold">{{ $currency }} {{ number_format((float) $pay->amount, 0) }}</td>
                            <td>
                                @if($pay->receipt)
                                    <a href="{{ route('payments.receipt', $pay->receipt) }}" class="btn btn-sm btn-outline-secondary py-0">
                                        {{ $pay->receipt->receipt_number }}
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">No payments recorded yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Financial Breakdown & Operations -->
    <div class="col-12 col-lg-4">
        <div class="gh-card p-3 mb-3">
            <h5 class="fw-bold mb-3 pb-2 border-bottom" style="color: var(--hotel-primary);">Financial Breakdown</h5>
            <div class="d-flex justify-content-between py-1 small">
                <span>Accommodation ({{ $booking->pricing_mode === 'per_person' ? ($booking->persons.'P × ') : '' }}{{ $booking->nights }}N × {{ number_format((float) $booking->room_price_per_night, 2) }})</span>
                <strong>{{ HotelFormat::money($booking->room_rent_total, $currency) }}</strong>
            </div>
            <div class="d-flex justify-content-between py-1 small"><span>Extra Bed Charges</span><strong>{{ HotelFormat::money($booking->extra_bed_charges, $currency) }}</strong></div>
            <div class="d-flex justify-content-between py-1 small"><span>Additional Services</span><strong>{{ HotelFormat::money($booking->additional_services_total, $currency) }}</strong></div>
            <div class="d-flex justify-content-between py-1 small"><span>Extra Charges</span><strong>{{ HotelFormat::money($booking->extra_charges_total, $currency) }}</strong></div>
            <div class="d-flex justify-content-between py-1 small"><span>Discount</span><strong class="text-danger">- {{ HotelFormat::money($booking->discount_amount, $currency) }}</strong></div>
            <div class="d-flex justify-content-between py-1 small"><span>Tax ({{ $booking->tax_percentage }}%)</span><strong>{{ HotelFormat::money($booking->tax_amount, $currency) }}</strong></div>
            <hr>
            <div class="d-flex justify-content-between py-1"><strong>Receivable / Total</strong><strong class="fs-5">{{ HotelFormat::money($booking->total_amount, $currency) }}</strong></div>
            <div class="d-flex justify-content-between py-1 text-success"><span>Amount Received</span><strong>{{ HotelFormat::money($booking->paid_amount, $currency) }}</strong></div>
            @if($booking->refunded_amount > 0)
                <div class="d-flex justify-content-between py-1 text-warning"><span>Refunded</span><strong>{{ HotelFormat::money($booking->refunded_amount, $currency) }}</strong></div>
            @endif
            <div class="d-flex justify-content-between py-1 text-danger"><strong>Net Balance</strong><strong class="fs-5">{{ HotelFormat::money($booking->balance_amount, $currency) }}</strong></div>
            @if($booking->ledgerAccount && Route::has('ledger.index'))
                <div class="mt-3 pt-2 border-top">
                    <a href="{{ route('ledger.index', ['account_id' => $booking->ledger_account_id]) }}" class="btn btn-sm btn-outline-hotel w-100">
                        <i class="bi bi-journal-text me-1"></i> View in {{ $booking->ledgerAccount->name }} Ledger
                    </a>
                </div>
            @endif
        </div>

        @if(in_array($booking->status, ['reserved', 'checked_in']))
        <div class="gh-card p-3">
            <h6 class="fw-bold mb-3">Booking Operations</h6>
            <div class="d-grid gap-2">
                @permission('bookings.edit')
                <button class="btn btn-outline-navy btn-sm text-start" data-bs-toggle="modal" data-bs-target="#extendStayModal">
                    <i class="bi bi-calendar-range me-2"></i> Extend Stay
                </button>
                <button class="btn btn-outline-navy btn-sm text-start" data-bs-toggle="modal" data-bs-target="#changeRoomModal">
                    <i class="bi bi-arrow-left-right me-2"></i> Change Room
                </button>
                @endpermission
                @permission('bookings.cancel')
                <button class="btn btn-outline-danger btn-sm text-start" data-bs-toggle="modal" data-bs-target="#cancelBookingModal">
                    <i class="bi bi-x-circle me-2"></i> Cancel Booking &amp; Refund
                </button>
                @endpermission
            </div>
        </div>
        @endif
    </div>
</div>

<!-- Modals -->
<div class="modal fade" id="recordPaymentModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('payments.store') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="booking_id" value="{{ $booking->id }}">
            <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <div class="modal-header"><h5 class="modal-title">Receive Payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Amount (Balance: {{ $currency }} {{ number_format((float) $booking->balance_amount, 0) }})</label>
                    <input type="number" step="0.01" name="amount" class="form-control" value="{{ $booking->balance_amount }}" min="0.01" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Payment Type</label>
                        <select name="payment_type" class="form-select">
                            <option value="full">Full Payment</option>
                            <option value="partial">Partial Payment</option>
                            <option value="advance">Advance Payment</option>
                        </select>
                    </div>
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
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Reference Number</label>
                    <input type="text" name="reference_number" class="form-control">
                </div>
                <div>
                    <label class="form-label small fw-semibold">Notes</label>
                    <input type="text" name="notes" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-navy">Save Payment</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="checkOutModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('bookings.check-out', $booking) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Check Out Guest</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p class="small text-muted">Checking out <strong>{{ $booking->haji_name_description ?: $booking->guest->full_name }}</strong> ({{ $booking->room ? 'Room '.$booking->room->room_number : ($booking->room_info ?: 'Accommodation') }}). Outstanding balance: <strong class="text-danger">{{ HotelFormat::money($booking->balance_amount, $currency) }}</strong></p>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Late Check-Out Charge (Default: {{ $defaultLateCheckoutCharge }})</label>
                    <input type="number" step="0.01" name="late_checkout_charge" class="form-control" value="0" min="0">
                </div>
                <div>
                    <label class="form-label small fw-semibold">Check-Out Notes</label>
                    <textarea name="notes" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning fw-semibold">Confirm Check Out</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="extendStayModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('bookings.extend', $booking) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Extend Stay</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">New Check-Out Date (Current: {{ $booking->check_out_date?->format('d-m-Y') }})</label>
                    <input type="date" name="new_check_out_date" class="form-control" min="{{ $booking->check_out_date?->addDay()->toDateString() }}" required>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Optional Extra Stay Fee</label>
                    <input type="number" step="0.01" name="extra_stay_charge" class="form-control" value="0" min="0">
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-navy">Extend Stay</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="changeRoomModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('bookings.change-room', $booking) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Change Room</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Select Available Room</label>
                    <select name="new_room_id" class="form-select" required>
                        @foreach($availableRooms as $ar)
                            <option value="{{ $ar->id }}">Room {{ $ar->room_number }} — {{ $ar->room_name }} ({{ $currency }} {{ number_format($ar->effective_price, 0) }}/night)</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="adjust_rate" value="1" id="adjustRate" checked>
                    <label class="form-check-label small" for="adjustRate">Update nightly rate to new room price</label>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-navy">Change Room</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="addServiceModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('bookings.services.store', $booking) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Add Additional Service</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small fw-semibold">Service Name</label><input type="text" name="service_name" class="form-control" required placeholder="Breakfast, Laundry, Airport Pickup..."></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small fw-semibold">Quantity</label><input type="number" name="quantity" class="form-control" value="1" min="1" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Unit Price</label><input type="number" step="0.01" name="unit_price" class="form-control" required min="0"></div>
                </div>
                <div><label class="form-label small fw-semibold">Date</label><input type="date" name="service_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-navy">Add Service</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="addChargeModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('bookings.charges.store', $booking) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Add Extra Charge</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Charge Type</label>
                    <select name="charge_type" class="form-select">
                        <option value="extra_bed">Extra Bed</option>
                        <option value="late_checkout">Late Check-Out</option>
                        <option value="extra_stay">Extra Stay</option>
                        <option value="damage">Damage Fee</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Description</label><input type="text" name="description" class="form-control" required></div>
                <div class="row g-2">
                    <div class="col-6"><label class="form-label small fw-semibold">Amount</label><input type="number" step="0.01" name="amount" class="form-control" required min="0.01"></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Date</label><input type="date" name="charge_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-navy">Add Charge</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="addGuestModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('bookings.guests.store', $booking) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Link Accompanying Guest</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Select Guest</label>
                    <select name="guest_id" class="form-select" required>
                        @foreach($allGuests as $g)
                            <option value="{{ $g->id }}">{{ $g->full_name }} ({{ $g->cnic ?? $g->phone }})</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="form-label small fw-semibold">Relation</label><input type="text" name="relation" class="form-control" placeholder="Spouse, Colleague, Family..."></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-navy">Link Guest</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="cancelBookingModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('bookings.cancel', $booking) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title text-danger">Cancel Booking</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small fw-semibold">Cancellation Reason *</label><textarea name="cancellation_reason" class="form-control" rows="2" required></textarea></div>
                <div class="row g-2">
                    <div class="col-6"><label class="form-label small fw-semibold">Refund Amount (Max: {{ $booking->paid_amount - $booking->refunded_amount }})</label><input type="number" step="0.01" name="refund_amount" class="form-control" value="0" min="0" max="{{ $booking->paid_amount - $booking->refunded_amount }}"></div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Refund Method</label>
                        <select name="refund_method" class="form-select">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="jazzcash">JazzCash</option>
                            <option value="easypaisa">Easypaisa</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-danger">Confirm Cancellation</button></div>
        </form>
    </div>
</div>
@endsection
