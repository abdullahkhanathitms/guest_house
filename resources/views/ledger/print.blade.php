<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $statement['account']->name }} — Print Ledger Report</title>
    <link rel="stylesheet" href="{{ asset('vendor/inter/inter.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            font-size: 11px;
            color: #111111;
            background: #FFFFFF;
            padding: 16px;
        }
        .report-title {
            font-size: 15px;
            font-weight: 700;
            color: #1D4ED8;
            text-decoration: underline;
            margin-bottom: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        thead {
            display: table-header-group;
        }
        tr {
            page-break-inside: avoid;
        }
        th, td {
            border: 1px solid #333333;
            padding: 4px 6px;
            vertical-align: middle;
        }
        th {
            background: #FFFFFF;
            font-weight: 700;
            text-align: center;
            font-size: 10.5px;
        }
        .opening-row td {
            font-weight: 700;
            background: #F9FAFB;
        }
        .total-row td {
            font-weight: 700;
            background: #F3F4F6;
        }
        @media print {
            body { padding: 0; }
            .no-print { display: none !important; }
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

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <div>
        <strong>Print Preview — A4 Landscape</strong>
        <span class="text-muted small ms-2">({{ $account->name }})</span>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('ledger.index', request()->query()) }}" class="btn btn-sm btn-light border"><i class="fa-solid fa-arrow-left me-1"></i> Back to Ledger</a>
        <a href="{{ route('ledger.pdf', request()->query()) }}" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-file-pdf me-1"></i> Download PDF</a>
        <button onclick="window.print()" class="btn btn-sm btn-dark"><i class="fa-solid fa-print me-1"></i> Print Report</button>
    </div>
</div>

<div class="mb-2">
    <div class="report-title">{{ $account->name }}</div>
    <div class="text-muted small">Period: {{ $fromStr }} to {{ $toStr }}</div>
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
        <th class="text-end">Persons</th>
        <th class="text-end">Nights</th>
        <th class="text-end">Rate</th>
        <th class="text-end">Amount Received</th>
        <th class="text-end">Receivable</th>
        <th class="text-end">Net Balance<br>(Payable) / Receivable</th>
        <th>Remarks</th>
    </tr>
    </thead>
    <tbody>
    <tr class="opening-row">
        <td class="text-nowrap">{{ HotelFormat::date($statement['openingDate']) }}</td>
        <td>Opening Balance</td>
        <td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td>
        <td class="text-end text-nowrap">{{ HotelFormat::money(0, $currency) }}</td>
        <td class="text-end text-nowrap">{{ HotelFormat::money(0, $currency) }}</td>
        <td class="text-end text-nowrap">{{ HotelFormat::money($statement['openingBalance'], $currency) }}</td>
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
            <td class="text-end">{{ $entry->persons ?? '' }}</td>
            <td class="text-end">{{ $entry->nights !== null ? $entry->nights : '' }}</td>
            <td class="text-end">{{ $entry->rate !== null ? number_format((float) $entry->rate, 0) : '' }}</td>
            <td class="text-end text-nowrap">{{ $received > 0 ? HotelFormat::money($received, $currency) : '' }}</td>
            <td class="text-end text-nowrap">{{ ($receivable > 0 || $isPaymentOnly) ? HotelFormat::money($receivable, $currency) : '' }}</td>
            <td class="text-end text-nowrap">{{ HotelFormat::money($entry->computed_balance, $currency) }}</td>
            <td>{{ $entry->remarks ?? '' }}</td>
        </tr>
    @endforeach

    <tr class="total-row">
        <td>-</td>
        <td>Grand Total</td>
        <td>-</td><td>-</td><td>-</td><td>-</td><td>-</td>
        <td class="text-end">-</td>
        <td class="text-end">-</td>
        <td class="text-end">-</td>
        <td class="text-end text-nowrap">{{ HotelFormat::money($statement['totalReceived'], $currency) }}</td>
        <td class="text-end text-nowrap">{{ HotelFormat::money($statement['totalReceivable'], $currency) }}</td>
        <td class="text-end text-nowrap">{{ HotelFormat::money($statement['finalNetBalance'], $currency) }}</td>
        <td></td>
    </tr>
    </tbody>
</table>
</body>
</html>
