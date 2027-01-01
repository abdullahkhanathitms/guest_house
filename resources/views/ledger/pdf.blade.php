<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $statement['account']->name }} — Financial Ledger</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm 10mm 16mm 10mm;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 8.5px;
            color: #111111;
            background: #FFFFFF;
            margin: 0;
            padding: 0;
        }
        .report-header {
            margin-bottom: 8px;
        }
        .report-title {
            font-size: 12px;
            font-weight: bold;
            color: #1D4ED8;
            text-decoration: underline;
            margin: 0 0 3px 0;
        }
        .report-meta {
            font-size: 8.5px;
            color: #444444;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }
        thead {
            display: table-header-group;
        }
        tr {
            page-break-inside: avoid;
        }
        th, td {
            border: 1px solid #333333;
            padding: 3px 5px;
            vertical-align: middle;
        }
        th {
            background: #FFFFFF;
            color: #111111;
            font-weight: bold;
            text-align: center;
            font-size: 8px;
        }
        .text-right {
            text-align: right;
            white-space: nowrap;
        }
        .text-center {
            text-align: center;
        }
        .text-nowrap {
            white-space: nowrap;
        }
        .opening-row td {
            font-weight: bold;
            background: #F9FAFB;
        }
        .total-row td {
            font-weight: bold;
            background: #F3F4F6;
        }
    </style>
</head>
<body>
@php
    use App\Support\HotelFormat;
    $account = $statement['account'];
    $currency = $account->currency_code ?: 'SAR';
    $entries = $statement['entries'];
    $fromStr = ! empty($statement['filters']['from_date'])
        ? HotelFormat::date($statement['filters']['from_date'])
        : HotelFormat::date($statement['openingDate']);
    $toStr = ! empty($statement['filters']['to_date'])
        ? HotelFormat::date($statement['filters']['to_date'])
        : ($entries->isNotEmpty() ? HotelFormat::date($entries->last()->entry_date) : HotelFormat::date(now()));
@endphp

<div class="report-header">
    <div class="report-title">{{ $account->name }}</div>
    <div class="report-meta">
        Period: {{ $fromStr }} to {{ $toStr }}
        @if(! empty($statement['filters']['hotel_id']))
            | Filtered by Hotel
        @endif
    </div>
</div>

<table>
    <thead>
    <tr>
        <th>Date</th>
        <th>Haji Name / Description</th>
        <th>Voucher #</th>
        <th>Hotel Name</th>
        <th>Check In</th>
        <th>Check Out</th>
        <th>Room Info</th>
        <th>Persons</th>
        <th>Nights</th>
        <th>Rate</th>
        <th>Amount Received</th>
        <th>Receivable</th>
        <th>Net Balance<br>(Payable) / Receivable</th>
        <th>Remarks</th>
    </tr>
    </thead>
    <tbody>
    <tr class="opening-row">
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
        <td class="text-right">{{ HotelFormat::money(0, $currency) }}</td>
        <td class="text-right">{{ HotelFormat::money(0, $currency) }}</td>
        <td class="text-right">{{ HotelFormat::money($statement['openingBalance'], $currency) }}</td>
        <td></td>
    </tr>

    @foreach($entries as $entry)
        @php
            $received = (float) $entry->amount_received;
            $receivable = (float) $entry->receivable_amount;
            $isPaymentOnly = $entry->entry_type === 'payment';
        @endphp
        <tr>
            <td class="text-nowrap">{{ HotelFormat::date($entry->entry_date) }}</td>
            <td>{{ $entry->description }}</td>
            <td class="text-nowrap">{{ $entry->voucher_number ?? '' }}</td>
            <td class="text-nowrap">{{ $entry->hotel?->name ?? $entry->hotel_name ?? '' }}</td>
            <td class="text-nowrap">{{ $entry->check_in_date ? HotelFormat::date($entry->check_in_date) : '' }}</td>
            <td class="text-nowrap">{{ $entry->check_out_date ? HotelFormat::date($entry->check_out_date) : '' }}</td>
            <td class="text-nowrap">{{ $entry->room_info ?? '' }}</td>
            <td class="text-right">{{ $entry->persons ?? '' }}</td>
            <td class="text-right">{{ $entry->nights !== null ? $entry->nights : '' }}</td>
            <td class="text-right">{{ $entry->rate !== null ? number_format((float) $entry->rate, 0) : '' }}</td>
            <td class="text-right">{{ $received > 0 ? HotelFormat::money($received, $currency) : '' }}</td>
            <td class="text-right">{{ ($receivable > 0 || $isPaymentOnly) ? HotelFormat::money($receivable, $currency) : '' }}</td>
            <td class="text-right">{{ HotelFormat::money($entry->computed_balance, $currency) }}</td>
            <td>{{ $entry->remarks ?? '' }}</td>
        </tr>
    @endforeach

    <tr class="total-row">
        <td>-</td>
        <td>Grand Total</td>
        <td>-</td>
        <td>-</td>
        <td>-</td>
        <td>-</td>
        <td>-</td>
        <td class="text-right">-</td>
        <td class="text-right">-</td>
        <td class="text-right">-</td>
        <td class="text-right">{{ HotelFormat::money($statement['totalReceived'], $currency) }}</td>
        <td class="text-right">{{ HotelFormat::money($statement['totalReceivable'], $currency) }}</td>
        <td class="text-right">{{ HotelFormat::money($statement['finalNetBalance'], $currency) }}</td>
        <td></td>
    </tr>
    </tbody>
</table>
</body>
</html>
