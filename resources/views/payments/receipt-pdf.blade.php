<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1E293B; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px; border: 1px solid #CBD5E1; text-align: left; }
        th { background: #F8FAFC; width: 38%; }
        .no-border td { border: none; padding: 2px; }
    </style>
</head>
<body>
@php $currency = $appSettings['currency_symbol'] ?? 'SAR'; @endphp
<table class="no-border" style="border-bottom: 2px solid #30221B; margin-bottom: 14px; padding-bottom: 8px;">
    <tr>
        <td>
            <h3 style="margin:0; color:#211812;">{{ $appSettings['guest_house_name'] ?? 'Hotel Management System' }}</h3>
            <div style="font-size:10px; color:#85786C;">{{ $appSettings['guest_house_address'] ?? '' }}</div>
        </td>
        <td style="text-align:right;">
            <h3 style="margin:0; color:#30221B;">PAYMENT RECEIPT</h3>
            @if(!empty($isDuplicate))<div style="font-size:10px; font-weight:bold; color:#B45309;">DUPLICATE COPY</div>@endif
            <div><strong>No:</strong> {{ $receipt->receipt_number }}</div>
            <div><strong>Date:</strong> {{ $receipt->receipt_date?->format('d-m-Y h:i A') }}</div>
        </td>
    </tr>
</table>

<table>
    <tr><th>Booking ID</th><td>{{ $receipt->booking?->booking_number }} ({{ $receipt->booking?->room ? 'Room '.$receipt->booking->room->room_number : ($receipt->booking?->room_info ?? '-') }})</td></tr>
    <tr><th>Guest Name</th><td>{{ $receipt->guest?->full_name }} ({{ $receipt->guest?->phone }})</td></tr>
    <tr><th>Payment Method</th><td>{{ ucwords(str_replace('_', ' ', $receipt->payment_method)) }}</td></tr>
    <tr><th>Previous Balance</th><td>{{ $currency }} {{ number_format((float) $receipt->previous_balance, 2) }}</td></tr>
    <tr><th>Amount Received</th><td><strong>{{ $currency }} {{ number_format((float) $receipt->amount_received, 2) }}</strong></td></tr>
    <tr><th>Remaining Balance</th><td>{{ $currency }} {{ number_format((float) $receipt->remaining_balance, 2) }}</td></tr>
    <tr><th>Received By</th><td>{{ $receipt->receivedBy?->name ?? 'System' }}</td></tr>
</table>

<table class="no-border" style="margin-top: 40px;">
    <tr>
        <td>Guest Signature: ______________________</td>
        <td style="text-align:right;">Cashier Signature: ______________________</td>
    </tr>
</table>
</body>
</html>
