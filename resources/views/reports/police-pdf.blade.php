<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1E293B; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #CBD5E1; padding: 5px; text-align: left; }
        th { background: #30221B; color: #FFFFFF; }
    </style>
</head>
<body>
    <h2 style="margin:0; color:#211812;">{{ $appSettings['guest_house_name'] ?? 'Hotel Management System' }} — Police Guest Register</h2>
    <div style="color:#475569; margin-bottom:4px;">{{ $appSettings['guest_house_address'] ?? '' }} | Phone: {{ $appSettings['guest_house_phone'] ?? '' }}</div>
    <div style="color:#475569;"><strong>Police Station:</strong> {{ $policeStationName }} | <strong>Period:</strong> {{ $fromDate }} to {{ $toDate }}</div>

    <table>
        <thead>
        <tr>
            <th>#</th>
            @foreach($activeColumns as $label)
                <th>{{ $label }}</th>
            @endforeach
        </tr>
        </thead>
        <tbody>
        @foreach($records as $idx => $rec)
            <tr>
                <td>{{ $idx + 1 }}</td>
                @foreach(array_keys($activeColumns) as $colKey)
                    <td>{{ $rec[$colKey] ?? '-' }}</td>
                @endforeach
            </tr>
        @endforeach
        </tbody>
    </table>

    <div style="margin-top: 30px;">
        Manager / Reception Signature &amp; Stamp: _______________________________
    </div>
</body>
</html>
