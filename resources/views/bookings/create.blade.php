@extends('layouts.app')

@section('title', 'New Booking')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('bookings.index') }}">Bookings</a></li>
@endsection

@section('content')
@php use App\Support\HotelFormat; $currency = HotelFormat::currency($appSettings['currency_symbol'] ?? 'SAR'); @endphp

<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-calendar-plus" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Create New Booking</h2>
            <div class="gh-page-subtitle">Booking Reference: <strong>{{ $nextBookingNumber }}</strong> • Supports Hotel Group/PEX and Individual Room Bookings</div>
        </div>
    </div>
    <a href="{{ route('bookings.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to Bookings</a>
</div>

<form action="{{ route('bookings.store') }}" method="POST" id="bookingCreateForm">
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

    <div class="row g-3">
        <!-- Left Main Form -->
        <div class="col-12 col-lg-8">
            <!-- 1. Haji / Guest / Group & Ledger Account -->
            <div class="gh-card p-3 p-md-4 mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2 border-bottom gap-2">
                    <h5 class="gh-card-title mb-0">
                        <span class="gh-card-icon"><i class="fa-solid fa-user-check" aria-hidden="true"></i></span>
                        <span>1. Haji Name / Guest &amp; Ledger Account</span>
                    </h5>
                    <div class="btn-group btn-group-sm" role="group">
                        <input type="radio" class="btn-check" name="guest_mode" id="modeExisting" value="existing" {{ old('guest_mode', 'existing') === 'existing' ? 'checked' : '' }}>
                        <label class="btn btn-outline-hotel" for="modeExisting">Existing / Direct Label</label>
                        <input type="radio" class="btn-check" name="guest_mode" id="modeNew" value="new" {{ old('guest_mode') === 'new' ? 'checked' : '' }}>
                        <label class="btn btn-outline-hotel" for="modeNew">Register New Guest</label>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-7">
                        <label class="form-label small">Haji Name / Description *</label>
                        <input type="text" name="haji_name_description" id="hajiNameInput" class="form-control" value="{{ old('haji_name_description') }}" placeholder="e.g., ABUBAKAR, M HAMZA NST 45971, 4 QUAD CASH, 7 PEX">
                        <div class="form-text">Displayed directly on Financial Ledger &amp; PDF reports.</div>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small">Financial Ledger Account</label>
                        <select name="ledger_account_id" class="form-select">
                            @foreach($ledgerAccounts as $acc)
                                <option value="{{ $acc->id }}" {{ old('ledger_account_id', $defaultLedgerAccountId) == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->name }} ({{ $acc->account_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div id="existingGuestSection">
                    <label class="form-label small">Link Existing Guest / Group Profile <span class="text-muted fw-normal">(Optional if Haji Name / Description entered above)</span></label>
                    <select name="guest_id" id="guest_id" class="form-select">
                        <option value="">-- Auto-Link / Create Group Record from Haji Name --</option>
                        @foreach($guests as $g)
                            <option value="{{ $g->id }}" data-name="{{ $g->full_name }}" {{ old('guest_id', $selectedGuestId) == $g->id ? 'selected' : '' }}>
                                {{ $g->full_name }}{{ $g->phone ? ' ('.$g->phone.')' : '' }}{{ $g->cnic ? ' | '.$g->cnic : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="newGuestSection" style="display: none;">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small">Guest / Group Full Name *</label>
                            <input type="text" name="new_guest_name" class="form-control" value="{{ old('new_guest_name') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Contact Phone (Optional)</label>
                            <input type="text" name="new_guest_phone" class="form-control" value="{{ old('new_guest_phone') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Father / Husband Name</label>
                            <input type="text" name="new_guest_father" class="form-control" value="{{ old('new_guest_father') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">CNIC / Passport</label>
                            <input type="text" name="new_guest_cnic" class="form-control" value="{{ old('new_guest_cnic') }}">
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="new_guest_is_group" value="1" id="newGuestGroup">
                                <label class="form-check-label small" for="newGuestGroup">Group / Haji Batch</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small">Address</label>
                            <input type="text" name="new_guest_address" class="form-control" value="{{ old('new_guest_address') }}">
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Hotel, Dates, Room Info & Pricing -->
            <div class="gh-card p-3 p-md-4 mb-3">
                <div class="gh-section-heading mb-3">
                    <i class="fa-solid fa-hotel" aria-hidden="true"></i>
                    <span>2. Hotel, Stay Dates &amp; Room Information</span>
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small">Hotel Name</label>
                        <select name="hotel_id" id="hotelSelect" class="form-select">
                            <option value="">-- Select Hotel --</option>
                            @foreach($hotels as $ht)
                                <option value="{{ $ht->id }}" {{ old('hotel_id', $selectedHotelId) == $ht->id ? 'selected' : '' }}>{{ $ht->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Voucher #</label>
                        <input type="text" name="voucher_number" class="form-control" value="{{ old('voucher_number') }}" placeholder="e.g., 14307, ISL 56895">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Booking Date *</label>
                        <input type="date" name="booking_date" class="form-control" value="{{ old('booking_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Type</label>
                        <select name="booking_type" class="form-select" required>
                            <option value="advance" {{ old('booking_type') === 'advance' ? 'selected' : '' }}>Advance</option>
                            <option value="walk_in" {{ old('booking_type') === 'walk_in' ? 'selected' : '' }}>Walk-In</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small">Check-In Date *</label>
                        <input type="date" name="check_in_date" id="checkInDate" class="form-control" value="{{ old('check_in_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Check-Out Date *</label>
                        <input type="date" name="check_out_date" id="checkOutDate" class="form-control" value="{{ old('check_out_date', now()->addDays(6)->toDateString()) }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Room Info *</label>
                        <input type="text" name="room_info" id="roomInfoInput" list="roomInfoPresets" class="form-control" value="{{ old('room_info') }}" placeholder="e.g., 2 ROOM, 1 PEX, 7 PEX, 4 ROOM" required>
                        <datalist id="roomInfoPresets">
                            <option value="1 PEX">
                            <option value="2 ROOM">
                            <option value="3 PEX">
                            <option value="4 ROOM">
                            <option value="5 ROOM">
                            <option value="7 PEX">
                            <option value="9 PEX">
                        </datalist>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Assign Physical Room <span class="text-muted fw-normal">(Optional)</span></label>
                        <select name="room_id" id="roomSelect" class="form-select">
                            <option value="">-- Group / No Specific Room --</option>
                            @foreach($rooms as $room)
                                <option value="{{ $room->id }}"
                                        data-hotel="{{ $room->hotel_id }}"
                                        data-price="{{ $room->effective_price }}"
                                        data-extrabed="{{ $room->extra_bed_price }}"
                                        data-info="{{ $room->room_info ?: 'Room '.$room->room_number }}"
                                        {{ old('room_id', $selectedRoomId) == $room->id ? 'selected' : '' }}>
                                    {{ $room->hotel?->name ? $room->hotel->name.' — ' : '' }}Room {{ $room->room_number }} ({{ $room->room_info ?: $room->roomType?->name }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label small">Persons *</label>
                        <input type="number" name="persons" id="personsInput" class="form-control calc-field" value="{{ old('persons', 2) }}" min="1" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Nights</label>
                        <input type="number" id="nightsDisplay" class="form-control bg-light fw-bold" value="6" readonly>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Rate ({{ $currency }}) *</label>
                        <input type="number" step="0.01" name="room_price_per_night" id="roomPrice" class="form-control calc-field" value="{{ old('room_price_per_night', 60) }}" min="0" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small">Rate Calculation Mode</label>
                        <select name="pricing_mode" id="pricingMode" class="form-select calc-field">
                            <option value="per_person" {{ old('pricing_mode', 'per_person') === 'per_person' ? 'selected' : '' }}>Per Person (Persons × Nights × Rate)</option>
                            <option value="per_room" {{ old('pricing_mode') === 'per_room' ? 'selected' : '' }}>Per Room (Nights × Rate)</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small">Manual Receivable Override</label>
                        <input type="number" step="0.01" name="manual_receivable_override" id="manualOverride" class="form-control calc-field" value="{{ old('manual_receivable_override') }}" min="0" placeholder="Leave blank for auto">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Discount ({{ $currency }})</label>
                        <input type="number" step="0.01" name="discount_amount" id="discountAmount" class="form-control calc-field" value="{{ old('discount_amount', 0) }}" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Tax (%)</label>
                        <input type="number" step="0.01" name="tax_percentage" id="taxPercent" class="form-control calc-field" value="{{ old('tax_percentage', $defaultTax) }}" min="0" max="100">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Extra Beds</label>
                        <input type="number" name="extra_beds" id="extraBeds" class="form-control calc-field" value="{{ old('extra_beds', 0) }}" min="0">
                        <input type="hidden" name="extra_bed_charges" id="extraBedCharges" value="{{ old('extra_bed_charges', 0) }}">
                    </div>

                    <div class="col-12">
                        <label class="form-label small">Remarks</label>
                        <input type="text" name="remarks" class="form-control" value="{{ old('remarks') }}" placeholder="Ledger remarks, special arrangements, notes...">
                    </div>
                </div>
            </div>

            <!-- 3. Additional Services -->
            <div class="gh-card p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <h5 class="gh-card-title mb-0">
                        <span class="gh-card-icon"><i class="fa-solid fa-bell-concierge" aria-hidden="true"></i></span>
                        <span>3. Additional Services (Optional)</span>
                    </h5>
                    <button type="button" class="btn btn-sm btn-outline-hotel" id="addServiceRowBtn">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Add Service
                    </button>
                </div>
                <div id="servicesContainer"></div>
            </div>
        </div>

        <!-- Right Live Summary -->
        <div class="col-12 col-lg-4">
            <div class="gh-card p-3 p-md-4 sticky-top" style="top: 86px;">
                <div class="gh-section-heading mb-3">
                    <i class="fa-solid fa-calculator" aria-hidden="true"></i>
                    <span>Booking &amp; Financial Summary</span>
                </div>

                <div class="d-flex justify-content-between py-1 small">
                    <span class="text-muted">Formula</span>
                    <strong id="sumFormula">2 × 6 × 60</strong>
                </div>
                <div class="d-flex justify-content-between py-1 small">
                    <span class="text-muted">Accommodation Charge</span>
                    <strong id="sumRent" class="tabular-nums">{{ $currency }} 0.00</strong>
                </div>
                <div class="d-flex justify-content-between py-1 small">
                    <span class="text-muted">Additional Services</span>
                    <strong id="sumServices" class="tabular-nums">{{ $currency }} 0.00</strong>
                </div>
                <div class="d-flex justify-content-between py-1 small">
                    <span class="text-muted">Discount</span>
                    <strong class="text-danger tabular-nums" id="sumDiscount">- {{ $currency }} 0.00</strong>
                </div>
                <div class="d-flex justify-content-between py-1 small">
                    <span class="text-muted">Tax</span>
                    <strong id="sumTax" class="tabular-nums">{{ $currency }} 0.00</strong>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-bold fs-6">Receivable Amount</span>
                    <span class="fw-bold fs-5 tabular-nums" style="color: var(--hotel-primary);" id="sumTotal">{{ $currency }} 0.00</span>
                </div>

                <div class="p-3 rounded-3 border mb-3" style="background: var(--hotel-surface-soft);">
                    <div class="mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small mb-0">Amount Received ({{ $currency }})</label>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="settleFullBtn" style="color: var(--hotel-bronze-dark); font-size: 0.76rem; min-height: auto;">Match Receivable (Cash)</button>
                        </div>
                        <input type="number" step="0.01" name="advance_payment" id="advancePayment" class="form-control calc-field" value="{{ old('advance_payment', 0) }}" min="0">
                        <div class="form-text" style="font-size: 0.72rem;">Enter 0 for credit booking, or full amount for cash settlement (e.g. 4 QUAD CASH).</div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Payment Method</label>
                        <select name="payment_method" class="form-select">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="jazzcash">JazzCash</option>
                            <option value="easypaisa">Easypaisa</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small">Payment Reference</label>
                        <input type="text" name="payment_reference" class="form-control" placeholder="Optional">
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-semibold">Booking Net Balance</span>
                    <span class="fw-bold fs-5 text-danger tabular-nums" id="sumBalance">{{ $currency }} 0.00</span>
                </div>

                <button type="submit" class="btn btn-hotel btn-lg w-100">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                    <span>Save Booking &amp; Post to Ledger</span>
                </button>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const currency = @json($currency);
    const defaultExtraRate = {{ $defaultExtraBed }};
    let serviceIndex = 0;

    function toggleGuestMode() {
        const isNew = document.getElementById('modeNew').checked;
        document.getElementById('existingGuestSection').style.display = isNew ? 'none' : 'block';
        document.getElementById('newGuestSection').style.display = isNew ? 'block' : 'none';
    }
    document.getElementById('modeExisting').addEventListener('change', toggleGuestMode);
    document.getElementById('modeNew').addEventListener('change', toggleGuestMode);
    toggleGuestMode();

    const guestSelect = document.getElementById('guest_id');
    const hajiInput = document.getElementById('hajiNameInput');
    guestSelect.addEventListener('change', function () {
        const opt = guestSelect.options[guestSelect.selectedIndex];
        if (opt && opt.dataset.name && !hajiInput.value.trim()) {
            hajiInput.value = opt.dataset.name;
        }
    });

    function formatMoney(n) {
        return currency + ' ' + Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function calculateTotals() {
        const dIn = new Date(document.getElementById('checkInDate').value);
        const dOut = new Date(document.getElementById('checkOutDate').value);
        let nights = 1;
        if (!isNaN(dIn) && !isNaN(dOut) && dOut > dIn) {
            nights = Math.round((dOut - dIn) / (1000 * 60 * 60 * 24));
        }
        document.getElementById('nightsDisplay').value = nights;

        const persons = Math.max(1, parseInt(document.getElementById('personsInput').value) || 1);
        const rate = parseFloat(document.getElementById('roomPrice').value) || 0;
        const mode = document.getElementById('pricingMode').value;
        const rent = mode === 'per_person' ? (persons * nights * rate) : (nights * rate);

        document.getElementById('sumFormula').textContent = mode === 'per_person'
            ? (persons + ' Persons × ' + nights + ' Nights × ' + rate.toFixed(2))
            : (nights + ' Nights × ' + rate.toFixed(2));

        const extraBedCharges = parseFloat(document.getElementById('extraBedCharges').value) || 0;
        let servicesTotal = 0;
        document.querySelectorAll('.service-row').forEach(function (row) {
            const qty = parseFloat(row.querySelector('.srv-qty').value) || 0;
            const unit = parseFloat(row.querySelector('.srv-price').value) || 0;
            servicesTotal += qty * unit;
        });

        const discount = parseFloat(document.getElementById('discountAmount').value) || 0;
        const taxPct = parseFloat(document.getElementById('taxPercent').value) || 0;
        const taxable = Math.max(0, rent + extraBedCharges + servicesTotal - discount);
        const taxAmt = taxable * (taxPct / 100);
        const autoTotal = Math.max(0, taxable + taxAmt);

        const overrideRaw = document.getElementById('manualOverride').value;
        const total = overrideRaw !== '' ? Math.max(0, parseFloat(overrideRaw) || 0) : autoTotal;

        const received = parseFloat(document.getElementById('advancePayment').value) || 0;
        const balance = Math.max(0, total - received);

        document.getElementById('sumRent').textContent = formatMoney(rent);
        document.getElementById('sumServices').textContent = formatMoney(servicesTotal);
        document.getElementById('sumDiscount').textContent = '- ' + formatMoney(discount);
        document.getElementById('sumTax').textContent = formatMoney(taxAmt);
        document.getElementById('sumTotal').textContent = formatMoney(total);
        document.getElementById('sumBalance').textContent = formatMoney(balance);

        return total;
    }

    document.getElementById('settleFullBtn').addEventListener('click', function () {
        const total = calculateTotals();
        document.getElementById('advancePayment').value = total.toFixed(2);
        calculateTotals();
    });

    const roomSelect = document.getElementById('roomSelect');
    const hotelSelect = document.getElementById('hotelSelect');
    roomSelect.addEventListener('change', function () {
        const opt = roomSelect.options[roomSelect.selectedIndex];
        if (opt && opt.value) {
            if (opt.dataset.price) document.getElementById('roomPrice').value = opt.dataset.price;
            if (opt.dataset.info) document.getElementById('roomInfoInput').value = opt.dataset.info;
            if (opt.dataset.hotel && !hotelSelect.value) hotelSelect.value = opt.dataset.hotel;
        }
        calculateTotals();
    });

    function refreshAvailability() {
        const checkIn = document.getElementById('checkInDate').value;
        const checkOut = document.getElementById('checkOutDate').value;
        const hotelId = hotelSelect.value;
        if (!checkIn || !checkOut) return;

        fetch(@json(route('bookings.available-rooms')) + '?check_in_date=' + encodeURIComponent(checkIn) + '&check_out_date=' + encodeURIComponent(checkOut) + '&hotel_id=' + encodeURIComponent(hotelId))
            .then(r => r.json())
            .then(data => {
                const currentVal = roomSelect.value;
                roomSelect.innerHTML = '<option value="">-- Group / No Specific Room --</option>';
                (data.rooms || []).forEach(rm => {
                    const opt = document.createElement('option');
                    opt.value = rm.id;
                    opt.disabled = !rm.available;
                    opt.dataset.price = rm.price;
                    opt.dataset.extrabed = rm.extra_bed_price;
                    opt.dataset.info = rm.room_info;
                    opt.dataset.hotel = rm.hotel_id || '';
                    opt.textContent = (rm.hotel_name ? rm.hotel_name + ' — ' : '') + 'Room ' + rm.room_number + ' (' + rm.room_info + ')' + (rm.available ? '' : ' [BOOKED]');
                    if (String(rm.id) === String(currentVal)) opt.selected = true;
                    roomSelect.appendChild(opt);
                });
                calculateTotals();
            });
    }

    hotelSelect.addEventListener('change', refreshAvailability);
    document.getElementById('checkInDate').addEventListener('change', function () {
        calculateTotals();
        refreshAvailability();
    });
    document.getElementById('checkOutDate').addEventListener('change', function () {
        calculateTotals();
        refreshAvailability();
    });
    document.querySelectorAll('.calc-field').forEach(el => el.addEventListener('input', calculateTotals));
    document.getElementById('pricingMode').addEventListener('change', calculateTotals);

    document.getElementById('addServiceRowBtn').addEventListener('click', function () {
        const idx = serviceIndex++;
        const row = document.createElement('div');
        row.className = 'row g-2 mb-2 service-row align-items-center';
        row.innerHTML = `
            <div class="col-md-5"><input type="text" name="services[${idx}][service_name]" class="form-control form-control-sm" placeholder="Service name" required></div>
            <div class="col-md-2"><input type="number" name="services[${idx}][quantity]" class="form-control form-control-sm srv-qty" value="1" min="1" required></div>
            <div class="col-md-3"><input type="number" step="0.01" name="services[${idx}][unit_price]" class="form-control form-control-sm srv-price" value="0" min="0" required></div>
            <div class="col-md-2 text-end"><button type="button" class="btn btn-sm btn-outline-danger btn-icon-action remove-srv"><i class="fa-solid fa-trash" aria-hidden="true"></i></button></div>
        `;
        row.querySelector('.srv-qty').addEventListener('input', calculateTotals);
        row.querySelector('.srv-price').addEventListener('input', calculateTotals);
        row.querySelector('.remove-srv').addEventListener('click', function () {
            row.remove();
            calculateTotals();
        });
        document.getElementById('servicesContainer').appendChild(row);
    });

    calculateTotals();
});
</script>
@endpush
