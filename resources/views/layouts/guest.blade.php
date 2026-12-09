<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — {{ $appSettings['guest_house_name'] ?? 'Karista Guest House' }}</title>

    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app-theme.css') }}">
    <style>
        .auth-page {
            min-height: 100vh;
            background: linear-gradient(135deg, #132C52 0%, #173F78 55%, #2357A0 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .auth-card {
            background: #FFFFFF;
            border-radius: 16px;
            box-shadow: 0 20px 50px rgba(8, 22, 48, 0.35);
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
                $logoPath = !empty($appSettings['logo_path']) ? asset('storage/' . $appSettings['logo_path']) : asset('images/default-crest.svg');
            @endphp
            <img src="{{ $logoPath }}" alt="Logo" style="width: 78px; height: 78px; object-fit: contain;" class="mb-2">
            <h3 class="fw-bold mb-1" style="font-family: Georgia, serif; color: var(--gh-navy-dark);">
                {{ $appSettings['guest_house_name'] ?? 'Karista Guest House' }}
            </h3>
            <div class="text-muted small">{{ $appSettings['guest_house_subtitle'] ?? 'Management System' }}</div>
        </div>

        @include('components.flash')
        @yield('content')

        <div class="text-center mt-4 pt-3 border-top small text-muted">
            Powered by <strong>ProWave Technologies</strong>
        </div>
    </div>

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
