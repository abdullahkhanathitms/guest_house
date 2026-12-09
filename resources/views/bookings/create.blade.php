@extends('layouts.app')

@section('title', 'New Booking')

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'Rs.'; @endphp

<div class="gh-page-header">
    <div>
        <h2 class="gh-page-title">Create New Booking</h2>
        <div class="text-muted small">Next Booking ID: <strong>{{ $nextBookingNumber }}</strong></div>
    </div>
    <a href="{{ route('bookings.index') }}" class="btn btn-light border"><i class="bi bi-arrow-left me-1"></i> Back to Bookings</a>
</div>

<form action="{{ route('bookings.store') }}" method="POST" id="bookingCreateForm">
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

    <div class="row g-3">
        <!-- Left Main Form -->
        <div class="col-12 col-lg-8">
            <!-- Guest Selection -->
            <div class="gh-card p-3 mb-3">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <h5 class="fw-bold mb-0" style="color: var(--gh-navy-dark);">1. Guest Information</h5>
                    <div class="btn-group btn-group-sm" role="group">
                        <input type="radio" class="btn-check" name="guest_mode" id="modeExisting" value="existing" {{ old('guest_mode', 'existing') === 'existing' ? 'checked' : '' }}>
                        <label class="btn btn-outline-navy" for="modeExisting">Existing Guest</label>
                        <input type="radio" class="btn-check" name="guest_mode" id="modeNew" value="new" {{ old('guest_mode') === 'new' ? 'checked' : '' }}>
                        <label class="btn btn-outline-navy" for="modeNew">Register New Guest</label>
                    </div>
                </div>

                <div id="existingGuestSection">
                    <label class="form-label small fw-semibold">Select Guest</label>
                    <select name="guest_id" id="guest_id" class="form-select">
                        <option value="">-- Choose Guest --</option>
                        @foreach($guests as $g)
                            <option value="{{ $g->id }}" {{ old('guest_id', $selectedGuestId) == $g->id ? 'selected' : '' }}>
                                {{ $g->full_name }} ({{ $g->phone }}{{ $g->cnic ? ' | CNIC: ' . $g->cnic : '' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="newGuestSection" style="display: none;">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Full Name *</label>
                            <input type="text" name="new_guest_name" class="form-control" value="{{ old('new_guest_name') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Father / Husband Name</label>
                            <input type="text" name="new_guest_father" class="form-control" value="{{ old('new_guest_father') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Phone Number *</label>
                            <input type="text" name="new_guest_phone" class="form-control" value="{{ old('new_guest_phone') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">CNIC / Passport</label>
                            <input type="text" name="new_guest_cnic" class="form-control" value="{{ old('new_guest_cnic') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Permanent Address</label>
                            <input type="text" name="new_guest_address" class="form-control" value="{{ old('new_guest_address') }}">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stay & Room Selection -->
            <div class="gh-card p-3 mb-3">
                <h5 class="fw-bold mb-3 pb-2 border-bottom" style="color: var(--gh-navy-dark);">2. Stay Dates &amp; Room Selection</h5>
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Booking Type</label>
                        <select name="booking_type" class="form-select" required>
                            <option value="advance" {{ old('booking_type') === 'advance' ? 'selected' : '' }}>Advance Reservation</option>
                            <option value="walk_in" {{ old('booking_type') === 'walk_in' ? 'selected' : '' }}>Walk-In (Direct Check-In)</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Booking Date</label>
                        <input type="date" name="booking_date" class="form-control" value="{{ old('booking_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Check-In Date *</label>
                        <input type="date" name="check_in_date" id="checkInDate" class="form-control" value="{{ old('check_in_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Check-Out Date *</label>
                        <input type="date" name="check_out_date" id="checkOutDate" class="form-control" value="{{ old('check_out_date', now()->addDay()->toDateString()) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Room * <span id="roomAvailabilityNote" class="text-muted fw-normal"></span></label>
                        <select name="room_id" id="roomSelect" class="form-select" required>
                            <option value="">-- Select Room --</option>
                            @foreach($rooms as $room)
                                <option value="{{ $room->id }}"
                                        data-price="{{ $room->effective_price }}"
                                        data-extrabed="{{ $room->extra_bed_price }}"
                                        {{ old('room_id', $selectedRoomId) == $room->id ? 'selected' : '' }}>
                                    Room {{ $room->room_number }} — {{ $room->room_name }} ({{ $room->roomType?->name }}) - {{ $currency }} {{ number_format($room->effective_price, 0) }}/night
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Nights</label>
                        <input type="number" id="nightsDisplay" class="form-control bg-light fw-bold" value="1" readonly>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Adults *</label>
                        <input type="number" name="adults" class="form-control" value="{{ old('adults', 1) }}" min="1" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Children</label>
                        <input type="number" name="children" class="form-control" value="{{ old('children', 0) }}" min="0">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Room Price / Night</label>
                        <input type="number" step="0.01" name="room_price_per_night" id="roomPrice" class="form-control calc-field" value="{{ old('room_price_per_night', 0) }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Extra Beds</label>
                        <input type="number" name="extra_beds" id="extraBeds" class="form-control calc-field" value="{{ old('extra_beds', 0) }}" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Extra Bed Total</label>
                        <input type="number" step="0.01" name="extra_bed_charges" id="extraBedCharges" class="form-control calc-field" value="{{ old('extra_bed_charges', 0) }}" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Discount</label>
                        <input type="number" step="0.01" name="discount_amount" id="discountAmount" class="form-control calc-field" value="{{ old('discount_amount', 0) }}" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Tax (%)</label>
                        <input type="number" step="0.01" name="tax_percentage" id="taxPercent" class="form-control calc-field" value="{{ old('tax_percentage', $defaultTax) }}" min="0" max="100">
                    </div>
                    <div class="col-md-9">
                        <label class="form-label small fw-semibold">Booking Notes</label>
                        <input type="text" name="notes" class="form-control" value="{{ old('notes') }}" placeholder="Special requests, arrival time, etc.">
                    </div>
                </div>
            </div>

            <!-- Additional Services -->
            <div class="gh-card p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="fw-bold mb-0" style="color: var(--gh-navy-dark);">3. Additional Services (Optional)</h5>
                    <button type="button" class="btn btn-sm btn-outline-navy" id="addServiceRowBtn">
                        <i class="bi bi-plus-lg me-1"></i> Add Service
                    </button>
                </div>
                <div id="servicesContainer"></div>
            </div>
        </div>

        <!-- Right Live Calculation & Advance Payment -->
        <div class="col-12 col-lg-4">
            <div class="gh-card p-3 sticky-top" style="top: 85px;">
                <h5 class="fw-bold mb-3 pb-2 border-bottom" style="color: var(--gh-navy-dark);">Booking Summary</h5>

                <div class="d-flex justify-content-between py-1 small">
                    <span class="text-muted">Room Rent (<span id="sumNights">1</span> nights)</span>
                    <strong id="sumRent">{{ $currency }} 0</strong>
                </div>
                <div class="d-flex justify-content-between py-1 small">
                    <span class="text-muted">Extra Bed Charges</span>
                    <strong id="sumExtraBed">{{ $currency }} 0</strong>
                </div>
                <div class="d-flex justify-content-between py-1 small">
                    <span class="text-muted">Additional Services</span>
                    <strong id="sumServices">{{ $currency }} 0</strong>
                </div>
                <div class="d-flex justify-content-between py-1 small">
                    <span class="text-muted">Discount</span>
                    <strong class="text-danger" id="sumDiscount">- {{ $currency }} 0</strong>
                </div>
                <div class="d-flex justify-content-between py-1 small">
                    <span class="text-muted">Tax</span>
                    <strong id="sumTax">{{ $currency }} 0</strong>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-bold fs-6">Total Booking Amount</span>
                    <span class="fw-bold fs-5" style="color: var(--gh-navy);" id="sumTotal">{{ $currency }} 0</span>
                </div>

                <div class="p-3 rounded bg-light border mb-3">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Advance Payment</label>
                        <input type="number" step="0.01" name="advance_payment" id="advancePayment" class="form-control calc-field" value="{{ old('advance_payment', 0) }}" min="0">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Payment Method</label>
                        <select name="payment_method" class="form-select">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="jazzcash">JazzCash</option>
                            <option value="easypaisa">Easypaisa</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Reference No. (if digital)</label>
                        <input type="text" name="payment_reference" class="form-control" placeholder="Optional">
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-semibold">Remaining Balance</span>
                    <span class="fw-bold fs-5 text-danger" id="sumBalance">{{ $currency }} 0</span>
                </div>

                <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold">
                    <i class="bi bi-check-circle me-1"></i> Confirm Booking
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

    // Guest mode toggle
    function toggleGuestMode() {
        const isNew = document.getElementById('modeNew').checked;
        document.getElementById('existingGuestSection').style.display = isNew ? 'none' : 'block';
        document.getElementById('newGuestSection').style.display = isNew ? 'block' : 'none';
    }
    document.getElementById('modeExisting').addEventListener('change', toggleGuestMode);
    document.getElementById('modeNew').addEventListener('change', toggleGuestMode);
    toggleGuestMode();

    // Calculate nights & totals
    function calculateTotals() {
        const dIn = new Date(document.getElementById('checkInDate').value);
        const dOut = new Date(document.getElementById('checkOutDate').value);
        let nights = 1;
        if (!isNaN(dIn) && !isNaN(dOut) && dOut > dIn) {
            nights = Math.round((dOut - dIn) / (1000 * 60 * 60 * 24));
        }
        document.getElementById('nightsDisplay').value = nights;
        document.getElementById('sumNights').textContent = nights;

        const price = parseFloat(document.getElementById('roomPrice').value) || 0;
        const rent = price * nights;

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
        const total = Math.max(0, taxable + taxAmt);
        const advance = parseFloat(document.getElementById('advancePayment').value) || 0;
        const balance = Math.max(0, total - advance);

        document.getElementById('sumRent').textContent = currency + ' ' + rent.toLocaleString(undefined, {maximumFractionDigits: 2});
        document.getElementById('sumExtraBed').textContent = currency + ' ' + extraBedCharges.toLocaleString(undefined, {maximumFractionDigits: 2});
        document.getElementById('sumServices').textContent = currency + ' ' + servicesTotal.toLocaleString(undefined, {maximumFractionDigits: 2});
        document.getElementById('sumDiscount').textContent = '- ' + currency + ' ' + discount.toLocaleString(undefined, {maximumFractionDigits: 2});
        document.getElementById('sumTax').textContent = currency + ' ' + taxAmt.toLocaleString(undefined, {maximumFractionDigits: 2});
        document.getElementById('sumTotal').textContent = currency + ' ' + total.toLocaleString(undefined, {maximumFractionDigits: 2});
        document.getElementById('sumBalance').textContent = currency + ' ' + balance.toLocaleString(undefined, {maximumFractionDigits: 2});
    }

    // Room selection populates price
    const roomSelect = document.getElementById('roomSelect');
    roomSelect.addEventListener('change', function () {
        const opt = roomSelect.options[roomSelect.selectedIndex];
        if (opt && opt.dataset.price) {
            document.getElementById('roomPrice').value = opt.dataset.price;
        }
        calculateExtraBed();
        calculateTotals();
    });

    function calculateExtraBed() {
        const opt = roomSelect.options[roomSelect.selectedIndex];
        const bedRate = opt && opt.dataset.extrabed ? parseFloat(opt.dataset.extrabed) : defaultExtraRate;
        const beds = parseInt(document.getElementById('extraBeds').value) || 0;
        const nights = parseInt(document.getElementById('nightsDisplay').value) || 1;
        document.getElementById('extraBedCharges').value = (beds * bedRate * nights).toFixed(2);
    }

    document.getElementById('extraBeds').addEventListener('input', function () {
        calculateExtraBed();
        calculateTotals();
    });

    // Check available rooms via AJAX when dates change
    function refreshAvailability() {
        const checkIn = document.getElementById('checkInDate').value;
        const checkOut = document.getElementById('checkOutDate').value;
        if (!checkIn || !checkOut) return;

        fetch(@json(route('bookings.available-rooms')) + '?check_in_date=' + checkIn + '&check_out_date=' + checkOut)
            .then(r => r.json())
            .then(data => {
                const currentVal = roomSelect.value;
                Array.from(roomSelect.options).forEach(opt => {
                    if (!opt.value) return;
                    const found = (data.rooms || []).find(rm => String(rm.id) === String(opt.value));
                    if (found) {
                        opt.disabled = !found.available;
                        opt.textContent = 'Room ' + found.room_number + ' — ' + found.room_name + ' (' + (found.room_type_name || '') + ') - ' + currency + ' ' + Number(found.price).toLocaleString() + (found.available ? '' : ' [BOOKED/UNAVAILABLE]');
                    }
                });
                if (currentVal) roomSelect.value = currentVal;
                calculateTotals();
            });
    }

    document.getElementById('checkInDate').addEventListener('change', function () {
        calculateTotals();
        refreshAvailability();
    });
    document.getElementById('checkOutDate').addEventListener('change', function () {
        calculateTotals();
        refreshAvailability();
    });

    document.querySelectorAll('.calc-field').forEach(el => el.addEventListener('input', calculateTotals));

    // Add service row
    document.getElementById('addServiceRowBtn').addEventListener('click', function () {
        const idx = serviceIndex++;
        const row = document.createElement('div');
        row.className = 'row g-2 mb-2 service-row align-items-center';
        row.innerHTML = `
            <div class="col-md-5"><input type="text" name="services[${idx}][service_name]" class="form-control form-control-sm" placeholder="Service name (e.g. Laundry, Breakfast)" required></div>
            <div class="col-md-2"><input type="number" name="services[${idx}][quantity]" class="form-control form-control-sm srv-qty" value="1" min="1" required></div>
            <div class="col-md-3"><input type="number" step="0.01" name="services[${idx}][unit_price]" class="form-control form-control-sm srv-price" value="0" min="0" required></div>
            <div class="col-md-2 text-end"><button type="button" class="btn btn-sm btn-outline-danger remove-srv"><i class="bi bi-trash"></i></button></div>
        `;
        row.querySelector('.srv-qty').addEventListener('input', calculateTotals);
        row.querySelector('.srv-price').addEventListener('input', calculateTotals);
        row.querySelector('.remove-srv').addEventListener('click', function () {
            row.remove();
            calculateTotals();
        });
        document.getElementById('servicesContainer').appendChild(row);
    });

    // Trigger initial room price load if preselected
    if (roomSelect.value) {
        const opt = roomSelect.options[roomSelect.selectedIndex];
        if (opt && opt.dataset.price && parseFloat(document.getElementById('roomPrice').value) === 0) {
            document.getElementById('roomPrice').value = opt.dataset.price;
        }
    }
    refreshAvailability();
    calculateTotals();
});
</script>
@endpush
