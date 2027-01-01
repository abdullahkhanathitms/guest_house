<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print {{ $invoice->invoice_number }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/inter/inter.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; background: #fff; font-size: 13px; padding: 24px; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body onload="window.print()">
    <div class="container" style="max-width: 820px;">
        <div class="no-print mb-3 text-end">
            <button onclick="window.print()" class="btn btn-primary btn-sm">Print A4</button>
        </div>
        @include('invoices.partials.a4-body', ['invoice' => $invoice, 'isDuplicate' => $isDuplicate])
    </div>
</body>
</html>
