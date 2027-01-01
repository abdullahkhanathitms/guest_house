<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1E293B; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 7px 8px; border: 1px solid #CBD5E1; }
        th { background: #30221B; color: #FFFFFF; text-align: left; }
        .no-border td { border: none; padding: 3px 4px; }
        .text-right { text-align: right; }
        .badge-dup { background: #FEF3C7; color: #92400E; padding: 2px 8px; font-weight: bold; font-size: 10px; }
    </style>
</head>
<body>
@php $currency = $appSettings['currency_symbol'] ?? 'SAR'; @endphp
<table class="no-border" style="margin-bottom: 14px; border-bottom: 2px solid #30221B; padding-bottom: 10px;">
    <tr>
        <td>
            <h2 style="margin:0; color:#211812;">{{ $appSettings['guest_house_name'] ?? 'Hotel Management System' }}</h2>
            <div style="color:#64748B; font-size:11px;">{{ $appSettings['guest_house_address'] ?? '' }}</div>
            <div style="color:#64748B; font-size:11px;">Phone: {{ $appSettings['guest_house_phone'] ?? '' }} | {{ $appSettings['guest_house_email'] ?? '' }}</div>
        </td>
        <td class="text-right">
            <h2 style="margin:0; color:#30221B;">INVOICE</h2>
            @if(!empty($isDuplicate))<span class="badge-dup">DUPLICATE COPY</span><br>@endif
            <div><strong>No:</strong> {{ $invoice->invoice_number }}</div>
            <div><strong>Date:</strong> {{ $invoice->invoice_date?->format('d-m-Y') }}</div>
            <div><strong>Booking:</strong> {{ $invoice->booking?->booking_number }}</div>
        </td>
    </tr>
</table>

<table class="no-border" style="margin-bottom: 14px;">
    <tr>
        <td style="width: 50%; vertical-align: top; background: #F8FAFC; padding: 8px;">
            <strong>Guest:</strong> {{ $invoice->guest?->full_name }}<br>
            <strong>CNIC:</strong> {{ $invoice->guest?->cnic ?? '-' }}<br>
            <strong>Phone:</strong> {{ $invoice->guest?->phone }}<br>
            <strong>Address:</strong> {{ $invoice->guest?->address ?? '-' }}
        </td>
        <td style="width: 50%; vertical-align: top; background: #F8FAFC; padding: 8px;">
            <strong>Hotel:</strong> {{ $invoice->booking?->hotel?->name ?? '-' }}<br>
            <strong>Room / Info:</strong> {{ $invoice->booking?->room ? 'Room '.$invoice->booking->room->room_number : ($invoice->booking?->room_info ?? '-') }}<br>
            <strong>Check-In:</strong> {{ $invoice->booking?->check_in_date?->format('d-m-Y') }}<br>
            <strong>Check-Out:</strong> {{ $invoice->booking?->check_out_date?->format('d-m-Y') }}<br>
            <strong>Nights:</strong> {{ $invoice->booking?->nights }} | <strong>Status:</strong> {{ strtoupper($invoice->payment_status) }}
        </td>
    </tr>
</table>

<table style="margin-bottom: 14px;">
    <thead>
    <tr>
        <th>#</th>
        <th>Description</th>
        <th>Qty</th>
        <th class="text-right">Rate</th>
        <th class="text-right">Amount</th>
    </tr>
    </thead>
    <tbody>
    @foreach($invoice->items as $idx => $item)
        <tr>
            <td>{{ $idx + 1 }}</td>
            <td>{{ $item->description }}</td>
            <td>{{ $item->quantity }}</td>
            <td class="text-right">{{ $currency }} {{ number_format((float) $item->unit_price, 2) }}</td>
            <td class="text-right">{{ $currency }} {{ number_format((float) $item->total_price, 2) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<table class="no-border" style="width: 50%; margin-left: auto;">
    <tr><td>Room Charges</td><td class="text-right">{{ $currency }} {{ number_format((float) $invoice->room_charges, 2) }}</td></tr>
    <tr><td>Extra Charges</td><td class="text-right">{{ $currency }} {{ number_format((float) $invoice->extra_charges, 2) }}</td></tr>
    <tr><td>Services</td><td class="text-right">{{ $currency }} {{ number_format((float) $invoice->services_charges, 2) }}</td></tr>
    <tr><td>Discount</td><td class="text-right">- {{ $currency }} {{ number_format((float) $invoice->discount_amount, 2) }}</td></tr>
    <tr><td>Tax</td><td class="text-right">{{ $currency }} {{ number_format((float) $invoice->tax_amount, 2) }}</td></tr>
    <tr><td><strong>Total Amount</strong></td><td class="text-right"><strong>{{ $currency }} {{ number_format((float) $invoice->total_amount, 2) }}</strong></td></tr>
    <tr><td>Total Paid</td><td class="text-right">{{ $currency }} {{ number_format((float) $invoice->paid_amount, 2) }}</td></tr>
    <tr><td><strong>Remaining Balance</strong></td><td class="text-right"><strong>{{ $currency }} {{ number_format((float) $invoice->balance_amount, 2) }}</strong></td></tr>
</table>

<div style="margin-top: 28px; border-top: 1px solid #CBD5E1; padding-top: 10px; font-size: 11px; color: #64748B;">
    {{ $appSettings['invoice_footer_note'] ?? 'Thank you for choosing us!' }}
</div>
</body>
</html>
