<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — {{ $appSettings['guest_house_name'] ?? 'Hotel Management System' }}</title>

    <link rel="stylesheet" href="{{ asset('vendor/inter/inter.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app-theme.css') }}">
    <style>
        .auth-page {
            min-height: 100vh;
            background:
                linear-gradient(rgba(29, 20, 15, 0.84), rgba(46, 32, 25, 0.90)),
                url('{{ asset('images/hotel-lobby.jpg') }}') center/cover no-repeat;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            font-family: var(--gh-font-sans);
        }
        .auth-card {
            background: #FFFFFF;
            border: 1px solid var(--hotel-border);
            border-radius: 20px;
            box-shadow: 0 26px 64px rgba(15, 10, 7, 0.45);
            width: 100%;
            max-width: 460px;
            overflow: hidden;
        }
        .auth-logo-wrap {
            width: 78px;
            height: 78px;
            margin: 0 auto 12px;
            border-radius: 18px;
            background: var(--hotel-surface-soft);
            border: 1.5px solid var(--hotel-border);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 8px;
            box-shadow: 0 6px 16px rgba(33, 24, 18, 0.08);
        }
    </style>
</head>
<body class="auth-page">
    <div class="auth-card p-4 p-md-5">
        <div class="text-center mb-4">
            @php
                $logoPath = !empty($appSettings['logo_path']) ? asset('storage/' . $appSettings['logo_path']) : asset('images/hotel-crest.svg');
            @endphp
            <div class="auth-logo-wrap">
                <img src="{{ $logoPath }}" alt="Logo" style="width: 100%; height: 100%; object-fit: contain; border-radius: 12px;">
            </div>
            <h3 class="fw-bold mb-1" style="color: var(--hotel-primary); letter-spacing: -0.02em;">
                {{ $appSettings['guest_house_name'] ?? 'Hotel Management System' }}
            </h3>
            <div class="small fw-medium" style="color: var(--hotel-muted);">{{ $appSettings['guest_house_subtitle'] ?? 'Hospitality & Financial Ledger' }}</div>
        </div>

        @include('components.flash')
        @yield('content')

        <div class="text-center mt-4 pt-3 border-top small fw-medium" style="color: var(--hotel-muted); border-color: var(--hotel-border) !important;">
            <i class="fa-solid fa-shield-halved me-1" style="color: var(--hotel-bronze-dark);" aria-hidden="true"></i>
            Hotel Operations &amp; Financial Suite
        </div>
    </div>

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
