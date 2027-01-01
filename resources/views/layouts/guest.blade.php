<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — {{ $appSettings['guest_house_name'] ?? 'Hotel Management System' }}</title>

    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app-theme.css') }}">
    <style>
        .auth-page {
            min-height: 100vh;
            background:
                linear-gradient(rgba(33, 24, 18, 0.82), rgba(48, 34, 27, 0.88)),
                url('{{ asset('images/hotel-lobby.jpg') }}') center/cover no-repeat;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .auth-card {
            background: #FFFFFF;
            border: 1px solid #E7DED4;
            border-radius: 16px;
            box-shadow: 0 24px 56px rgba(18, 12, 9, 0.42);
            width: 100%;
            max-width: 440px;
            overflow: hidden;
        }
    </style>
</head>
<body class="auth-page">
    <div class="auth-card p-4 p-md-5">
        <div class="text-center mb-4">
            @php
                $logoPath = !empty($appSettings['logo_path']) ? asset('storage/' . $appSettings['logo_path']) : asset('images/hotel-crest.svg');
            @endphp
            <img src="{{ $logoPath }}" alt="Logo" style="width: 72px; height: 72px; object-fit: contain; border-radius: 14px;" class="mb-2">
            <h3 class="fw-bold mb-1" style="font-family: Georgia, serif; color: var(--hotel-primary);">
                {{ $appSettings['guest_house_name'] ?? 'Hotel Management System' }}
            </h3>
            <div class="small" style="color: var(--hotel-muted);">{{ $appSettings['guest_house_subtitle'] ?? 'Hospitality & Financial Ledger' }}</div>
        </div>

        @include('components.flash')
        @yield('content')

        <div class="text-center mt-4 pt-3 border-top small" style="color: var(--hotel-muted); border-color: var(--hotel-border) !important;">
            <i class="bi bi-shield-lock me-1" style="color: var(--hotel-bronze);"></i>
            Hotel Operations &amp; Financial Suite
        </div>
    </div>

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
