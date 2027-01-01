@php $currency = $appSettings['currency_symbol'] ?? 'SAR'; @endphp

<div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
    <div>
        <h3 class="fw-bold mb-1" style="font-family: 'Inter', system-ui, sans-serif; color: #211812;">
            {{ $appSettings['guest_house_name'] ?? 'Hotel Management System' }}
        </h3>
        <div class="small text-muted">{{ $appSettings['guest_house_address'] ?? '' }}</div>
        <div class="small text-muted">
            Phone: {{ $appSettings['guest_house_phone'] ?? '' }} | Email: {{ $appSettings['guest_house_email'] ?? '' }}
        </div>
    </div>
    <div class="text-end">
        <h4 class="fw-bold text-uppercase mb-1" style="color: #30221B;">INVOICE</h4>
        @if(!empty($isDuplicate))
            <span class="badge bg-warning text-dark mb-1">DUPLICATE COPY</span>
        @endif
        <div class="small"><strong>Invoice No:</strong> {{ $invoice->invoice_number }}</div>
        <div class="small"><strong>Invoice Date:</strong> {{ $invoice->invoice_date?->format('d-m-Y') }}</div>
        <div class="small"><strong>Booking ID:</strong> {{ $invoice->booking?->booking_number }}</div>
    </div>
</div>

<div class="row g-3 mb-4 small">
    <div class="col-6">
        <div class="p-3 rounded bg-light border h-100">
            <div class="fw-bold text-uppercase text-muted mb-1">Billed To</div>
            <div class="fw-bold fs-6">{{ $invoice->guest?->full_name }}</div>
            <div>CNIC / ID: {{ $invoice->guest?->cnic ?? $invoice->guest?->passport_number ?? '-' }}</div>
            <div>Phone: {{ $invoice->guest?->phone }}</div>
            <div>Address: {{ $invoice->guest?->address ?? '-' }}</div>
        </div>
    </div>
    <div class="col-6">
        <div class="p-3 rounded bg-light border h-100">
            <div class="fw-bold text-uppercase text-muted mb-1">Stay Details</div>
            <div><strong>Property:</strong> {{ $invoice->booking?->hotel?->name ?? ($appSettings['guest_house_name'] ?? 'Hotel Management System') }}</div>
            <div><strong>Room / Info:</strong> {{ $invoice->booking?->room ? ('Room ' . $invoice->booking->room->room_number . ' (' . $invoice->booking->room->roomType?->name . ')') : ($invoice->booking?->room_info ?? '-') }}</div>
            <div><strong>Check-In:</strong> {{ $invoice->booking?->check_in_date?->format('d-m-Y') }}</div>
            <div><strong>Check-Out:</strong> {{ $invoice->booking?->check_out_date?->format('d-m-Y') }}</div>
            <div><strong>Total Nights:</strong> {{ $invoice->booking?->nights }} | <strong>Status:</strong> {{ strtoupper($invoice->payment_status) }}</div>
        </div>
    </div>
</div>

<table class="table table-bordered align-middle mb-4">
    <thead style="background: #30221B; color: #FFFFFF;">
    <tr>
        <th>#</th>
        <th>Description</th>
        <th class="text-center">Qty / Nights</th>
        <th class="text-end">Unit Rate</th>
        <th class="text-end">Amount</th>
    </tr>
    </thead>
    <tbody>
    @foreach($invoice->items as $idx => $item)
        <tr>
            <td>{{ $idx + 1 }}</td>
            <td>{{ $item->description }}</td>
            <td class="text-center">{{ $item->quantity }}</td>
            <td class="text-end">{{ $currency }} {{ number_format((float) $item->unit_price, 2) }}</td>
            <td class="text-end fw-semibold">{{ $currency }} {{ number_format((float) $item->total_price, 2) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<div class="row justify-content-end">
    <div class="col-md-6">
        <table class="table table-sm table-borderless">
            <tr><td>Room Charges</td><td class="text-end">{{ $currency }} {{ number_format((float) $invoice->room_charges, 2) }}</td></tr>
            <tr><td>Extra Charges</td><td class="text-end">{{ $currency }} {{ number_format((float) $invoice->extra_charges, 2) }}</td></tr>
            <tr><td>Additional Services</td><td class="text-end">{{ $currency }} {{ number_format((float) $invoice->services_charges, 2) }}</td></tr>
            <tr><td>Discount</td><td class="text-end text-danger">- {{ $currency }} {{ number_format((float) $invoice->discount_amount, 2) }}</td></tr>
            <tr><td>Tax / GST</td><td class="text-end">{{ $currency }} {{ number_format((float) $invoice->tax_amount, 2) }}</td></tr>
            <tr class="border-top fw-bold fs-6"><td>Total Amount</td><td class="text-end">{{ $currency }} {{ number_format((float) $invoice->total_amount, 2) }}</td></tr>
            <tr class="text-success"><td>Total Paid</td><td class="text-end">{{ $currency }} {{ number_format((float) $invoice->paid_amount, 2) }}</td></tr>
            <tr class="border-top text-danger fw-bold fs-6"><td>Remaining Balance</td><td class="text-end">{{ $currency }} {{ number_format((float) $invoice->balance_amount, 2) }}</td></tr>
        </table>
    </div>
</div>

<div class="border-top pt-3 mt-4 d-flex justify-content-between small text-muted">
    <div>{{ $appSettings['invoice_footer_note'] ?? 'Thank you for choosing us!' }}</div>
    <div class="text-end">Authorized Signature: ______________________</div>
</div>
