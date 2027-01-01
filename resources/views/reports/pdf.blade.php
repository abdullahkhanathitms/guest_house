<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1E293B; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #CBD5E1; padding: 5px 6px; text-align: left; }
        th { background: #30221B; color: #FFFFFF; }
    </style>
</head>
<body>
    <h2 style="margin:0; color:#211812;">{{ $appSettings['guest_house_name'] ?? 'Hotel Management System' }} — {{ $reportTitle }}</h2>
    <div style="color:#64748B; margin-bottom: 8px;">Period: {{ $fromDate }} to {{ $toDate }} | Generated: {{ now()->format('d-m-Y h:i A') }}</div>

    <table>
        <thead>
        <tr>
            @foreach($tableHeaders as $hdr)
                <th>{{ $hdr }}</th>
            @endforeach
        </tr>
        </thead>
        <tbody>
        @foreach($tableRows as $row)
            <tr>
                @foreach($row as $cell)
                    <td>{{ $cell }}</td>
                @endforeach
            </tr>
        @endforeach
        </tbody>
    </table>
</body>
</html>
