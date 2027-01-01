@extends('layouts.app')

@section('title', 'Booking ' . $booking->booking_number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('bookings.index') }}">Bookings</a></li>
@endsection

@section('content')
@php use App\Support\HotelFormat; $currency = HotelFormat::currency($appSettings['currency_symbol'] ?? 'SAR'); @endphp

<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i></div>
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <h2 class="gh-page-title">{{ $booking->booking_number }}</h2>
                @if($booking->voucher_number)
                    <span class="badge bg-light text-dark border">Voucher: {{ $booking->voucher_number }}</span>
                @endif
                <span class="gh-badge gh-badge-{{ $booking->status }}">{{ ucwords(str_replace('_', ' ', $booking->status)) }}</span>
            </div>
            <div class="gh-page-subtitle">Booked on {{ HotelFormat::date($booking->booking_date) }} • {{ ucwords(str_replace('_', ' ', $booking->booking_type)) }}{{ $booking->ledgerAccount ? ' • Ledger: '.$booking->ledgerAccount->name : '' }}</div>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('bookings.index') }}" class="btn btn-light">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            <span>All Bookings</span>
        </a>

        @if($booking->status === 'reserved')
            @permission('bookings.checkin_checkout')
            <form action="{{ route('bookings.check-in', $booking) }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-success">
                    <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                    <span>Check In</span>
                </button>
            </form>
            @endpermission
        @endif

        @if($booking->status === 'checked_in')
            @permission('bookings.checkin_checkout')
            <button class="btn btn-warning fw-semibold" data-bs-toggle="modal" data-bs-target="#checkOutModal">
                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                <span>Check Out</span>
            </button>
            @endpermission
        @endif

        @if(in_array($booking->status, ['reserved', 'checked_in']))
            @permission('bookings.edit')
            <a href="{{ route('bookings.edit', $booking) }}" class="btn btn-outline-hotel">
                <i class="fa-solid fa-pen" aria-hidden="true"></i>
                <span>Edit</span>
            </a>
            @endpermission
        @endif

        @permission('invoices.manage')
        <form action="{{ route('invoices.generate', $booking) }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-hotel">
                <i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i>
                <span>{{ $booking->invoice ? 'Refresh & View Invoice' : 'Generate Invoice' }}</span>
            </button>
        </form>
        @endpermission
    </div>
</div>

<div class="row g-3">
    <!-- Left Column: Details, Services, Charges, Payments -->
    <div class="col-12 col-lg-8">
        <!-- Guest & Stay Summary -->
        <div class="gh-card p-3 p-md-4 mb-3">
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
                    <div class="small mt-2">
                        <strong>Check-In:</strong> {{ HotelFormat::date($booking->check_in_date) }}
                        <span class="mx-2">|</span>
                        <strong>Check-Out:</strong> {{ HotelFormat::date($booking->check_out_date) }}
                        <span class="badge bg-light text-dark border ms-1">{{ $booking->nights }} Nights</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Accompanying Guests -->
        <div class="gh-card p-3 p-md-4 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="gh-card-title mb-0">
                    <span class="gh-card-icon"><i class="fa-solid fa-users" aria-hidden="true"></i></span>
                    <span>Guests in This Booking ({{ $booking->guests->count() }})</span>
                </h6>
                @if(in_array($booking->status, ['reserved', 'checked_in']))
                    <button class="btn btn-sm btn-outline-hotel" data-bs-toggle="modal" data-bs-target="#addGuestModal">
                        <i class="fa-solid fa-user-plus" aria-hidden="true"></i> Link Guest
                    </button>
                @endif
            </div>
            <div class="d-flex flex-wrap gap-2 mt-2">
                @foreach($booking->guests as $bg)
                    <span class="badge bg-light text-dark border px-3 py-2">
                        {{ $bg->full_name }} ({{ $bg->pivot->relation ?? 'Guest' }}) — {{ $bg->cnic ?? $bg->phone }}
                    </span>
                @endforeach
            </div>
        </div>

        <!-- Services & Extra Charges -->
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="gh-card p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <h6 class="gh-card-title mb-0">
                            <span class="gh-card-icon"><i class="fa-solid fa-bell-concierge" aria-hidden="true"></i></span>
                            <span>Additional Services</span>
                        </h6>
                        @if(in_array($booking->status, ['reserved', 'checked_in']))
                            <button class="btn btn-sm btn-outline-hotel" data-bs-toggle="modal" data-bs-target="#addServiceModal">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i> Service
                            </button>
                        @endif
                    </div>
                    <table class="table gh-table table-sm mb-0">
                        <thead><tr><th>Service</th><th>Qty</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                        @forelse($booking->services as $srv)
                            <tr>
                                <td>{{ $srv->service_name }}</td>
                                <td>{{ $srv->quantity }}</td>
                                <td class="text-end fw-semibold">{{ $currency }} {{ number_format((float) $srv->total_price, 0) }}</td>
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
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <h6 class="gh-card-title mb-0">
                            <span class="gh-card-icon"><i class="fa-solid fa-file-circle-plus" aria-hidden="true"></i></span>
                            <span>Extra Charges</span>
                        </h6>
                        @if(in_array($booking->status, ['reserved', 'checked_in']))
                            <button class="btn btn-sm btn-outline-hotel" data-bs-toggle="modal" data-bs-target="#addChargeModal">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i> Charge
                            </button>
                        @endif
                    </div>
                    <table class="table gh-table table-sm mb-0">
                        <thead><tr><th>Description</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                        @forelse($booking->charges as $chg)
                            <tr>
                                <td>{{ $chg->description }}</td>
                                <td class="text-end fw-semibold">{{ $currency }} {{ number_format((float) $chg->amount, 0) }}</td>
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
        <div class="gh-card">
            <div class="gh-card-header">
                <h6 class="gh-card-title mb-0">
                    <span class="gh-card-icon"><i class="fa-solid fa-credit-card" aria-hidden="true"></i></span>
                    <span>Payment History</span>
                </h6>
                @if($booking->balance_amount > 0 && $booking->status !== 'cancelled')
                    @permission('payments.manage')
                    <button class="btn btn-sm btn-hotel" data-bs-toggle="modal" data-bs-target="#recordPaymentModal">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Receive Payment
                    </button>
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
                                    <a href="{{ route('payments.receipt', $pay->receipt) }}" class="btn btn-sm btn-outline-secondary">
                                        <i class="fa-solid fa-receipt" aria-hidden="true"></i> {{ $pay->receipt->receipt_number }}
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
        <div class="gh-card p-3 p-md-4 mb-3">
            <div class="gh-section-heading mb-3">
                <i class="fa-solid fa-calculator" aria-hidden="true"></i>
                <span>Financial Breakdown</span>
            </div>
            <div class="d-flex justify-content-between py-1 small">
                <span>Accommodation ({{ $booking->pricing_mode === 'per_person' ? ($booking->persons.'P × ') : '' }}{{ $booking->nights }}N × {{ number_format((float) $booking->room_price_per_night, 2) }})</span>
                <strong class="tabular-nums">{{ HotelFormat::money($booking->room_rent_total, $currency) }}</strong>
            </div>
            <div class="d-flex justify-content-between py-1 small"><span>Extra Bed Charges</span><strong class="tabular-nums">{{ HotelFormat::money($booking->extra_bed_charges, $currency) }}</strong></div>
            <div class="d-flex justify-content-between py-1 small"><span>Additional Services</span><strong class="tabular-nums">{{ HotelFormat::money($booking->additional_services_total, $currency) }}</strong></div>
            <div class="d-flex justify-content-between py-1 small"><span>Extra Charges</span><strong class="tabular-nums">{{ HotelFormat::money($booking->extra_charges_total, $currency) }}</strong></div>
            <div class="d-flex justify-content-between py-1 small"><span>Discount</span><strong class="text-danger tabular-nums">- {{ HotelFormat::money($booking->discount_amount, $currency) }}</strong></div>
            <div class="d-flex justify-content-between py-1 small"><span>Tax ({{ $booking->tax_percentage }}%)</span><strong class="tabular-nums">{{ HotelFormat::money($booking->tax_amount, $currency) }}</strong></div>
            <hr>
            <div class="d-flex justify-content-between py-1"><strong>Receivable / Total</strong><strong class="fs-5 tabular-nums">{{ HotelFormat::money($booking->total_amount, $currency) }}</strong></div>
            <div class="d-flex justify-content-between py-1 text-success"><span>Amount Received</span><strong class="tabular-nums">{{ HotelFormat::money($booking->paid_amount, $currency) }}</strong></div>
            @if($booking->refunded_amount > 0)
                <div class="d-flex justify-content-between py-1 text-warning"><span>Refunded</span><strong class="tabular-nums">{{ HotelFormat::money($booking->refunded_amount, $currency) }}</strong></div>
            @endif
            <div class="d-flex justify-content-between py-1 text-danger"><strong>Net Balance</strong><strong class="fs-5 tabular-nums">{{ HotelFormat::money($booking->balance_amount, $currency) }}</strong></div>
            @if($booking->ledgerAccount && Route::has('ledger.index'))
                <div class="mt-3 pt-3 border-top">
                    <a href="{{ route('ledger.index', ['account_id' => $booking->ledger_account_id]) }}" class="btn btn-outline-hotel w-100">
                        <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                        <span>View in {{ $booking->ledgerAccount->name }} Ledger</span>
                    </a>
                </div>
            @endif
        </div>

        @if(in_array($booking->status, ['reserved', 'checked_in']))
        <div class="gh-card p-3 p-md-4">
            <div class="gh-section-heading mb-3">
                <i class="fa-solid fa-sliders" aria-hidden="true"></i>
                <span>Booking Operations</span>
            </div>
            <div class="d-grid gap-2">
                @permission('bookings.edit')
                <button class="btn btn-outline-hotel justify-content-start" data-bs-toggle="modal" data-bs-target="#extendStayModal">
                    <i class="fa-solid fa-calendar-plus" aria-hidden="true"></i>
                    <span>Extend Stay</span>
                </button>
                <button class="btn btn-outline-hotel justify-content-start" data-bs-toggle="modal" data-bs-target="#changeRoomModal">
                    <i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i>
                    <span>Change Room</span>
                </button>
                @endpermission
                @permission('bookings.cancel')
                <button class="btn btn-outline-danger justify-content-start" data-bs-toggle="modal" data-bs-target="#cancelBookingModal">
                    <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
                    <span>Cancel Booking &amp; Refund</span>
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
            <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-coins" aria-hidden="true"></i>Receive Payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small">Amount (Balance: {{ $currency }} {{ number_format((float) $booking->balance_amount, 0) }})</label>
                    <input type="number" step="0.01" name="amount" class="form-control" value="{{ $booking->balance_amount }}" min="0.01" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small">Payment Type</label>
                        <select name="payment_type" class="form-select">
                            <option value="full">Full Payment</option>
                            <option value="partial">Partial Payment</option>
                            <option value="advance">Advance Payment</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small">Method</label>
                        <select name="payment_method" class="form-select">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="jazzcash">JazzCash</option>
                            <option value="easypaisa">Easypaisa</option>
                        </select>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Reference Number</label>
                    <input type="text" name="reference_number" class="form-control">
                </div>
                <div>
                    <label class="form-label small">Notes</label>
                    <input type="text" name="notes" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-check" aria-hidden="true"></i> Save Payment</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="checkOutModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('bookings.check-out', $booking) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>Check Out Guest</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p class="small text-muted">Checking out <strong>{{ $booking->haji_name_description ?: $booking->guest->full_name }}</strong> ({{ $booking->room ? 'Room '.$booking->room->room_number : ($booking->room_info ?: 'Accommodation') }}). Outstanding balance: <strong class="text-danger">{{ HotelFormat::money($booking->balance_amount, $currency) }}</strong></p>
                <div class="mb-2">
                    <label class="form-label small">Late Check-Out Charge (Default: {{ $defaultLateCheckoutCharge }})</label>
                    <input type="number" step="0.01" name="late_checkout_charge" class="form-control" value="0" min="0">
                </div>
                <div>
                    <label class="form-label small">Check-Out Notes</label>
                    <textarea name="notes" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning fw-semibold"><i class="fa-solid fa-check" aria-hidden="true"></i> Confirm Check Out</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="extendStayModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('bookings.extend', $booking) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-calendar-plus" aria-hidden="true"></i>Extend Stay</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small">New Check-Out Date (Current: {{ $booking->check_out_date?->format('d-m-Y') }})</label>
                    <input type="date" name="new_check_out_date" class="form-control" min="{{ $booking->check_out_date?->addDay()->toDateString() }}" required>
                </div>
                <div>
                    <label class="form-label small">Optional Extra Stay Fee</label>
                    <input type="number" step="0.01" name="extra_stay_charge" class="form-control" value="0" min="0">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-check" aria-hidden="true"></i> Extend Stay</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="changeRoomModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('bookings.change-room', $booking) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i>Change Room</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small">Select Available Room</label>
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
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-check" aria-hidden="true"></i> Change Room</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="addServiceModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('bookings.services.store', $booking) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-bell-concierge" aria-hidden="true"></i>Add Additional Service</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small">Service Name</label><input type="text" name="service_name" class="form-control" required placeholder="Breakfast, Laundry, Airport Pickup..."></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small">Quantity</label><input type="number" name="quantity" class="form-control" value="1" min="1" required></div>
                    <div class="col-6"><label class="form-label small">Unit Price</label><input type="number" step="0.01" name="unit_price" class="form-control" required min="0"></div>
                </div>
                <div><label class="form-label small">Date</label><input type="date" name="service_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-check" aria-hidden="true"></i> Add Service</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="addChargeModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('bookings.charges.store', $booking) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-file-circle-plus" aria-hidden="true"></i>Add Extra Charge</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small">Charge Type</label>
                    <select name="charge_type" class="form-select">
                        <option value="extra_bed">Extra Bed</option>
                        <option value="late_checkout">Late Check-Out</option>
                        <option value="extra_stay">Extra Stay</option>
                        <option value="damage">Damage Fee</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small">Description</label><input type="text" name="description" class="form-control" required></div>
                <div class="row g-2">
                    <div class="col-6"><label class="form-label small">Amount</label><input type="number" step="0.01" name="amount" class="form-control" required min="0.01"></div>
                    <div class="col-6"><label class="form-label small">Date</label><input type="date" name="charge_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-check" aria-hidden="true"></i> Add Charge</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="addGuestModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('bookings.guests.store', $booking) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-user-plus" aria-hidden="true"></i>Link Accompanying Guest</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small">Select Guest</label>
                    <select name="guest_id" class="form-select" required>
                        @foreach($allGuests as $g)
                            <option value="{{ $g->id }}">{{ $g->full_name }} ({{ $g->cnic ?? $g->phone }})</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="form-label small">Relation</label><input type="text" name="relation" class="form-control" placeholder="Spouse, Colleague, Family..."></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-link" aria-hidden="true"></i> Link Guest</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="cancelBookingModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('bookings.cancel', $booking) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title text-danger"><i class="fa-solid fa-circle-xmark text-danger" aria-hidden="true"></i>Cancel Booking</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small">Cancellation Reason *</label><textarea name="cancellation_reason" class="form-control" rows="2" required></textarea></div>
                <div class="row g-2">
                    <div class="col-6"><label class="form-label small">Refund Amount (Max: {{ $booking->paid_amount - $booking->refunded_amount }})</label><input type="number" step="0.01" name="refund_amount" class="form-control" value="0" min="0" max="{{ $booking->paid_amount - $booking->refunded_amount }}"></div>
                    <div class="col-6">
                        <label class="form-label small">Refund Method</label>
                        <select name="refund_method" class="form-select">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="jazzcash">JazzCash</option>
                            <option value="easypaisa">Easypaisa</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger"><i class="fa-solid fa-check" aria-hidden="true"></i> Confirm Cancellation</button>
            </div>
        </form>
    </div>
</div>
@endsection
