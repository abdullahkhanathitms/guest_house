<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ $appSettings['guest_house_name'] ?? 'Hotel Management System' }}</title>

    <link rel="stylesheet" href="{{ asset('vendor/inter/inter.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app-theme.css') }}">
    @stack('styles')
</head>
<body>
<div class="gh-sidebar-backdrop" id="sidebarBackdrop"></div>

@php
    $logoPath = !empty($appSettings['logo_path']) ? asset('storage/' . $appSettings['logo_path']) : asset('images/hotel-crest.svg');
    $hotelSystemName = $appSettings['guest_house_name'] ?? 'Hotel Management System';

    $propertiesActive = request()->routeIs('hotels.*', 'rooms.*');
    $bookingsActive = request()->routeIs('bookings.*', 'guests.*');
    $financeActive = request()->routeIs('ledger.*', 'payments.*', 'invoices.*', 'cash.*', 'expenses.*');
    $reportsActive = request()->routeIs('reports.*');
    $staffActive = request()->routeIs('staff.*');
    $settingsActive = request()->routeIs('settings.*', 'users.*', 'roles.*');
@endphp

<div class="gh-wrapper">
    <!-- Dark Espresso Sidebar -->
    <aside class="gh-sidebar" id="ghSidebar">
        <div class="gh-sidebar-brand">
            <div class="gh-sidebar-crest-wrap">
                <img src="{{ $logoPath }}" alt="{{ $hotelSystemName }} Logo" class="gh-sidebar-crest">
            </div>
            <div class="gh-sidebar-brand-text">
                <h2 class="gh-sidebar-title">{{ $hotelSystemName }}</h2>
                <div class="gh-sidebar-tagline">{{ $appSettings['guest_house_tagline'] ?? 'Hospitality & Ledger Suite' }}</div>
            </div>
        </div>

        <nav class="gh-sidebar-nav" aria-label="Main Navigation">
            <div class="gh-nav-section">Workspace</div>

            <a href="{{ route('dashboard') }}"
               title="Dashboard"
               class="gh-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <span class="gh-nav-ico"><i class="fa-solid fa-gauge-high" aria-hidden="true"></i></span>
                <span class="gh-nav-label">Dashboard</span>
            </a>

            @permission('hotels.view', 'hotels.manage', 'rooms.view', 'rooms.manage')
            <button type="button"
                    title="Properties & Rooms"
                    data-flyout-trigger="properties"
                    aria-expanded="false"
                    class="gh-nav-item {{ $propertiesActive ? 'active' : '' }}">
                <span class="gh-nav-ico"><i class="fa-solid fa-hotel" aria-hidden="true"></i></span>
                <span class="gh-nav-label">Properties &amp; Rooms</span>
                <i class="fa-solid fa-chevron-right gh-nav-chev" aria-hidden="true"></i>
            </button>
            @endpermission

            @permission('bookings.view', 'bookings.create', 'guests.view', 'guests.manage')
            <button type="button"
                    title="Bookings & Guests"
                    data-flyout-trigger="bookings"
                    aria-expanded="false"
                    class="gh-nav-item {{ $bookingsActive ? 'active' : '' }}">
                <span class="gh-nav-ico"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i></span>
                <span class="gh-nav-label">Bookings &amp; Guests</span>
                <i class="fa-solid fa-chevron-right gh-nav-chev" aria-hidden="true"></i>
            </button>
            @endpermission

            <div class="gh-nav-section">Finance &amp; Control</div>

            @permission('ledger.view', 'payments.view', 'invoices.view', 'cash.view', 'expenses.view')
            <button type="button"
                    title="Accounts & Finance"
                    data-flyout-trigger="finance"
                    aria-expanded="false"
                    class="gh-nav-item {{ $financeActive ? 'active' : '' }}">
                <span class="gh-nav-ico"><i class="fa-solid fa-wallet" aria-hidden="true"></i></span>
                <span class="gh-nav-label">Accounts &amp; Finance</span>
                <i class="fa-solid fa-chevron-right gh-nav-chev" aria-hidden="true"></i>
            </button>
            @endpermission

            @permission('reports.view', 'reports.police', 'ledger.view')
            <button type="button"
                    title="Reports & Police"
                    data-flyout-trigger="reports"
                    aria-expanded="false"
                    class="gh-nav-item {{ $reportsActive ? 'active' : '' }}">
                <span class="gh-nav-ico"><i class="fa-solid fa-chart-pie" aria-hidden="true"></i></span>
                <span class="gh-nav-label">Reports &amp; Police</span>
                <i class="fa-solid fa-chevron-right gh-nav-chev" aria-hidden="true"></i>
            </button>
            @endpermission

            @permission('staff.view', 'staff.manage', 'staff.salary')
            <button type="button"
                    title="Staff & Payroll"
                    data-flyout-trigger="staff"
                    aria-expanded="false"
                    class="gh-nav-item {{ $staffActive ? 'active' : '' }}">
                <span class="gh-nav-ico"><i class="fa-solid fa-id-badge" aria-hidden="true"></i></span>
                <span class="gh-nav-label">Staff &amp; Payroll</span>
                <i class="fa-solid fa-chevron-right gh-nav-chev" aria-hidden="true"></i>
            </button>
            @endpermission

            @permission('settings.manage', 'users.manage')
            <button type="button"
                    title="Settings & Access"
                    data-flyout-trigger="settings"
                    aria-expanded="false"
                    class="gh-nav-item {{ $settingsActive ? 'active' : '' }}">
                <span class="gh-nav-ico"><i class="fa-solid fa-sliders" aria-hidden="true"></i></span>
                <span class="gh-nav-label">Settings &amp; Access</span>
                <i class="fa-solid fa-chevron-right gh-nav-chev" aria-hidden="true"></i>
            </button>
            @endpermission

            <form action="{{ route('logout') }}" method="POST" class="mt-auto pt-3">
                @csrf
                <button type="submit" title="Logout" class="gh-nav-item is-logout">
                    <span class="gh-nav-ico"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i></span>
                    <span class="gh-nav-label">Logout</span>
                </button>
            </form>
        </nav>

        <div class="gh-sidebar-footer">
            <div class="gh-sidebar-footer-inner">
                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                <div>{{ $appSettings['guest_house_address'] ?? 'Hospitality Operations & Accounts Hub' }}</div>
            </div>
        </div>
    </aside>

    <!-- Floating Right-Side Popover Submenu Cards (Tender-Inspired Clean Flyouts) -->
    @permission('hotels.view', 'hotels.manage', 'rooms.view', 'rooms.manage')
    <div data-flyout="properties" class="gh-flyout-card no-print">
        <div class="gh-flyout-head">
            <svg class="gh-flyout-waves" viewBox="0 0 220 64" preserveAspectRatio="none" aria-hidden="true">
                <path d="M55,64 C115,38 155,14 220,0 L220,64 Z" fill="#B58A60" fill-opacity="0.28"/>
                <path d="M110,64 C155,42 188,20 220,10 L220,64 Z" fill="#E9DDCE" fill-opacity="0.18"/>
            </svg>
            <div class="gh-flyout-head-left">
                <span class="gh-flyout-head-ico"><i class="fa-solid fa-hotel" aria-hidden="true"></i></span>
                <span class="gh-flyout-head-title">Properties &amp; Rooms</span>
            </div>
            <button type="button" class="gh-flyout-close" data-flyout-close aria-label="Close submenu">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <div class="gh-flyout-body">
            @if(Route::has('hotels.index'))
                @permission('hotels.view')
                <a href="{{ route('hotels.index') }}" class="gh-flyout-item {{ request()->routeIs('hotels.index', 'hotels.show', 'hotels.edit') ? 'is-sub-active' : '' }}">
                    <span class="gh-flyout-ico"><i class="fa-solid fa-building" aria-hidden="true"></i></span>
                    <span class="gh-flyout-sep"></span>
                    <span class="gh-flyout-text">
                        <span class="gh-flyout-label">Hotels &amp; Properties</span>
                        <span class="gh-flyout-sub">Manage hotel branches, contacts &amp; rooms</span>
                    </span>
                    <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
                </a>
                @endpermission
                @permission('hotels.manage')
                <a href="{{ route('hotels.create') }}" class="gh-flyout-item {{ request()->routeIs('hotels.create') ? 'is-sub-active' : '' }}">
                    <span class="gh-flyout-ico"><i class="fa-solid fa-circle-plus" aria-hidden="true"></i></span>
                    <span class="gh-flyout-sep"></span>
                    <span class="gh-flyout-text">
                        <span class="gh-flyout-label">Add New Hotel</span>
                        <span class="gh-flyout-sub">Register a new property profile</span>
                    </span>
                    <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
                </a>
                @endpermission
            @endif
            @permission('rooms.view')
            <a href="{{ route('rooms.index') }}" class="gh-flyout-item {{ request()->routeIs('rooms.index', 'rooms.show', 'rooms.edit') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-door-open" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Room Directory</span>
                    <span class="gh-flyout-sub">View rates, PEX capacity &amp; housekeeping</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            @endpermission
            @permission('rooms.manage')
            <a href="{{ route('rooms.create') }}" class="gh-flyout-item {{ request()->routeIs('rooms.create') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-bed" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Add New Room</span>
                    <span class="gh-flyout-sub">Set room number, type &amp; nightly rate</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            @endpermission
            @permission('rooms.view')
            <a href="{{ route('rooms.calendar') }}" class="gh-flyout-item {{ request()->routeIs('rooms.calendar') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Availability Calendar</span>
                    <span class="gh-flyout-sub">Real-time monthly room matrix</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            @endpermission
        </div>
    </div>
    @endpermission

    @permission('bookings.view', 'bookings.create', 'guests.view', 'guests.manage')
    <div data-flyout="bookings" class="gh-flyout-card no-print">
        <div class="gh-flyout-head">
            <svg class="gh-flyout-waves" viewBox="0 0 220 64" preserveAspectRatio="none" aria-hidden="true">
                <path d="M55,64 C115,38 155,14 220,0 L220,64 Z" fill="#B58A60" fill-opacity="0.28"/>
                <path d="M110,64 C155,42 188,20 220,10 L220,64 Z" fill="#E9DDCE" fill-opacity="0.18"/>
            </svg>
            <div class="gh-flyout-head-left">
                <span class="gh-flyout-head-ico"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i></span>
                <span class="gh-flyout-head-title">Bookings &amp; Guests</span>
            </div>
            <button type="button" class="gh-flyout-close" data-flyout-close aria-label="Close submenu">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <div class="gh-flyout-body">
            @permission('bookings.view')
            <a href="{{ route('bookings.index') }}" class="gh-flyout-item {{ request()->routeIs('bookings.index', 'bookings.show', 'bookings.edit') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Booking Register</span>
                    <span class="gh-flyout-sub">Check-ins, check-outs &amp; group stays</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            @endpermission
            @permission('bookings.create')
            <a href="{{ route('bookings.create') }}" class="gh-flyout-item {{ request()->routeIs('bookings.create') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-calendar-plus" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Create New Booking</span>
                    <span class="gh-flyout-sub">New reservation &amp; auto ledger entry</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            @endpermission
            @permission('guests.view')
            <a href="{{ route('guests.index') }}" class="gh-flyout-item {{ request()->routeIs('guests.index', 'guests.show', 'guests.edit') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-users" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Guests &amp; Groups</span>
                    <span class="gh-flyout-sub">Haji records, group labels &amp; documents</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            @endpermission
            @permission('guests.manage')
            <a href="{{ route('guests.create') }}" class="gh-flyout-item {{ request()->routeIs('guests.create') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-user-plus" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Register Guest / Group</span>
                    <span class="gh-flyout-sub">Add new profile &amp; passport/CNIC copy</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            @endpermission
        </div>
    </div>
    @endpermission

    @permission('ledger.view', 'payments.view', 'invoices.view', 'cash.view', 'expenses.view')
    <div data-flyout="finance" class="gh-flyout-card is-wide no-print">
        <div class="gh-flyout-head">
            <svg class="gh-flyout-waves" viewBox="0 0 220 64" preserveAspectRatio="none" aria-hidden="true">
                <path d="M55,64 C115,38 155,14 220,0 L220,64 Z" fill="#B58A60" fill-opacity="0.28"/>
                <path d="M110,64 C155,42 188,20 220,10 L220,64 Z" fill="#E9DDCE" fill-opacity="0.18"/>
            </svg>
            <div class="gh-flyout-head-left">
                <span class="gh-flyout-head-ico"><i class="fa-solid fa-wallet" aria-hidden="true"></i></span>
                <span class="gh-flyout-head-title">Accounts &amp; Finance</span>
            </div>
            <button type="button" class="gh-flyout-close" data-flyout-close aria-label="Close submenu">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <div class="gh-flyout-body">
            @if(Route::has('ledger.index'))
                @permission('ledger.view')
                <a href="{{ route('ledger.index') }}" class="gh-flyout-item {{ request()->routeIs('ledger.*') ? 'is-sub-active' : '' }}">
                    <span class="gh-flyout-ico"><i class="fa-solid fa-book-open" aria-hidden="true"></i></span>
                    <span class="gh-flyout-sep"></span>
                    <span class="gh-flyout-text">
                        <span class="gh-flyout-label">Financial Ledger</span>
                        <span class="gh-flyout-sub">Account statements, running balance &amp; PDF</span>
                    </span>
                    <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
                </a>
                @endpermission
            @endif
            @permission('payments.view')
            <a href="{{ route('payments.index') }}" class="gh-flyout-item {{ request()->routeIs('payments.*') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-credit-card" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Payments &amp; Receipts</span>
                    <span class="gh-flyout-sub">Collect balances, issue receipts &amp; refunds</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            @endpermission
            @permission('invoices.view')
            <a href="{{ route('invoices.index') }}" class="gh-flyout-item {{ request()->routeIs('invoices.*') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Invoices &amp; Billing</span>
                    <span class="gh-flyout-sub">Generate A4 invoices &amp; downloadable PDFs</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            @endpermission
            @permission('cash.view')
            <a href="{{ route('cash.index') }}" class="gh-flyout-item {{ request()->routeIs('cash.*') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-vault" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Cash Management</span>
                    <span class="gh-flyout-sub">Daily drawer open/close &amp; cash tracking</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            @endpermission
            @permission('expenses.view')
            <a href="{{ route('expenses.index') }}" class="gh-flyout-item {{ request()->routeIs('expenses.*') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-money-bill-wave" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Expenses</span>
                    <span class="gh-flyout-sub">Operational costs, suppliers &amp; vouchers</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            @endpermission
        </div>
    </div>
    @endpermission

    @permission('reports.view', 'reports.police', 'ledger.view')
    <div data-flyout="reports" class="gh-flyout-card is-wide no-print">
        <div class="gh-flyout-head">
            <svg class="gh-flyout-waves" viewBox="0 0 220 64" preserveAspectRatio="none" aria-hidden="true">
                <path d="M55,64 C115,38 155,14 220,0 L220,64 Z" fill="#B58A60" fill-opacity="0.28"/>
                <path d="M110,64 C155,42 188,20 220,10 L220,64 Z" fill="#E9DDCE" fill-opacity="0.18"/>
            </svg>
            <div class="gh-flyout-head-left">
                <span class="gh-flyout-head-ico"><i class="fa-solid fa-chart-pie" aria-hidden="true"></i></span>
                <span class="gh-flyout-head-title">Reports &amp; Police</span>
            </div>
            <button type="button" class="gh-flyout-close" data-flyout-close aria-label="Close submenu">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <div class="gh-flyout-body">
            @if(Route::has('ledger.index'))
                @permission('ledger.view')
                <a href="{{ route('ledger.index') }}" class="gh-flyout-item {{ request()->routeIs('ledger.*') ? 'is-sub-active' : '' }}">
                    <span class="gh-flyout-ico"><i class="fa-solid fa-book" aria-hidden="true"></i></span>
                    <span class="gh-flyout-sep"></span>
                    <span class="gh-flyout-text">
                        <span class="gh-flyout-label">Financial Ledger Report</span>
                        <span class="gh-flyout-sub">Account statement with Print, PDF &amp; Excel</span>
                    </span>
                    <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
                </a>
                @endpermission
            @endif
            @permission('reports.view')
            <a href="{{ route('reports.index') }}" class="gh-flyout-item {{ request()->routeIs('reports.index') && !request('type') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-chart-line" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Revenue &amp; Profit</span>
                    <span class="gh-flyout-sub">Daily, monthly &amp; yearly financial overview</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            <a href="{{ route('reports.index', ['type' => 'occupancy']) }}" class="gh-flyout-item {{ request('type') === 'occupancy' ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-building-circle-check" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Occupancy Report</span>
                    <span class="gh-flyout-sub">Room availability &amp; utilization metrics</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            <a href="{{ route('reports.index', ['type' => 'outstanding']) }}" class="gh-flyout-item {{ request('type') === 'outstanding' ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Outstanding Balances</span>
                    <span class="gh-flyout-sub">Pending guest &amp; group receivables</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            <a href="{{ route('reports.index', ['type' => 'expenses']) }}" class="gh-flyout-item {{ request('type') === 'expenses' ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-receipt" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Expense Report</span>
                    <span class="gh-flyout-sub">Categorized expenditure &amp; supplier log</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            <a href="{{ route('reports.index', ['type' => 'cash']) }}" class="gh-flyout-item {{ request('type') === 'cash' ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-cash-register" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Cash Closing Report</span>
                    <span class="gh-flyout-sub">Daily cash drawer reconciliations</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            @endpermission
            @permission('reports.police')
            <a href="{{ route('reports.police') }}" class="gh-flyout-item {{ request()->routeIs('reports.police') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Police Guest Report</span>
                    <span class="gh-flyout-sub">Printable guest register for local station</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            @endpermission
        </div>
    </div>
    @endpermission

    @permission('staff.view', 'staff.manage', 'staff.salary')
    <div data-flyout="staff" class="gh-flyout-card no-print">
        <div class="gh-flyout-head">
            <svg class="gh-flyout-waves" viewBox="0 0 220 64" preserveAspectRatio="none" aria-hidden="true">
                <path d="M55,64 C115,38 155,14 220,0 L220,64 Z" fill="#B58A60" fill-opacity="0.28"/>
                <path d="M110,64 C155,42 188,20 220,10 L220,64 Z" fill="#E9DDCE" fill-opacity="0.18"/>
            </svg>
            <div class="gh-flyout-head-left">
                <span class="gh-flyout-head-ico"><i class="fa-solid fa-id-badge" aria-hidden="true"></i></span>
                <span class="gh-flyout-head-title">Staff &amp; Payroll</span>
            </div>
            <button type="button" class="gh-flyout-close" data-flyout-close aria-label="Close submenu">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <div class="gh-flyout-body">
            @permission('staff.view')
            <a href="{{ route('staff.index') }}" class="gh-flyout-item {{ request()->routeIs('staff.index', 'staff.show') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-user-tie" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Staff Directory</span>
                    <span class="gh-flyout-sub">Employees, designations &amp; base salaries</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            @endpermission
            @permission('staff.manage')
            <a href="{{ route('staff.attendance') }}" class="gh-flyout-item {{ request()->routeIs('staff.attendance') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-calendar-day" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Daily Attendance</span>
                    <span class="gh-flyout-sub">Mark check-in/out &amp; monthly summary</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            @endpermission
            @permission('staff.salary')
            <a href="{{ route('staff.salaries') }}" class="gh-flyout-item {{ request()->routeIs('staff.salaries') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-money-check-dollar" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Salaries &amp; Advances</span>
                    <span class="gh-flyout-sub">Monthly payroll generation &amp; payouts</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            @endpermission
        </div>
    </div>
    @endpermission

    @permission('settings.manage', 'users.manage')
    <div data-flyout="settings" class="gh-flyout-card no-print">
        <div class="gh-flyout-head">
            <svg class="gh-flyout-waves" viewBox="0 0 220 64" preserveAspectRatio="none" aria-hidden="true">
                <path d="M55,64 C115,38 155,14 220,0 L220,64 Z" fill="#B58A60" fill-opacity="0.28"/>
                <path d="M110,64 C155,42 188,20 220,10 L220,64 Z" fill="#E9DDCE" fill-opacity="0.18"/>
            </svg>
            <div class="gh-flyout-head-left">
                <span class="gh-flyout-head-ico"><i class="fa-solid fa-sliders" aria-hidden="true"></i></span>
                <span class="gh-flyout-head-title">Settings &amp; Access</span>
            </div>
            <button type="button" class="gh-flyout-close" data-flyout-close aria-label="Close submenu">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <div class="gh-flyout-body">
            @permission('settings.manage')
            <a href="{{ route('settings.index') }}" class="gh-flyout-item {{ request()->routeIs('settings.*') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-gear" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">System Settings</span>
                    <span class="gh-flyout-sub">Branding, currency, taxes &amp; police setup</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            @endpermission
            @permission('users.manage')
            <a href="{{ route('users.index') }}" class="gh-flyout-item {{ request()->routeIs('users.*') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-users-gear" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">User Management</span>
                    <span class="gh-flyout-sub">Manage system accounts &amp; statuses</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            <a href="{{ route('roles.index') }}" class="gh-flyout-item {{ request()->routeIs('roles.*') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-user-shield" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">Roles &amp; Permissions</span>
                    <span class="gh-flyout-sub">Configure module-level access control</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
            @endpermission
            <a href="{{ route('profile.edit') }}" class="gh-flyout-item {{ request()->routeIs('profile.*') ? 'is-sub-active' : '' }}">
                <span class="gh-flyout-ico"><i class="fa-solid fa-circle-user" aria-hidden="true"></i></span>
                <span class="gh-flyout-sep"></span>
                <span class="gh-flyout-text">
                    <span class="gh-flyout-label">My Profile &amp; Password</span>
                    <span class="gh-flyout-sub">Personal details &amp; account security</span>
                </span>
                <i class="fa-solid fa-chevron-right gh-flyout-arrow" aria-hidden="true"></i>
            </a>
        </div>
    </div>
    @endpermission

    <!-- Main Workspace -->
    <div class="gh-main">
        <!-- Top Header -->
        <header class="gh-topbar no-print">
            <div class="gh-topbar-left">
                <button type="button" class="gh-toggle-btn" id="sidebarToggleBtn" title="Toggle Sidebar" aria-label="Toggle Sidebar">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="gh-topbar-title">{{ $hotelSystemName }}</h1>
                    <p class="gh-topbar-subtitle">{{ $appSettings['guest_house_subtitle'] ?? 'Hospitality & Financial Ledger' }}</p>
                </div>
            </div>

            <div class="gh-topbar-right">
                <div class="gh-date-pill d-none d-sm-inline-flex">
                    <i class="fa-regular fa-calendar-days" aria-hidden="true"></i>
                    <span>{{ now()->format('D, d-M-y') }}</span>
                </div>

                <div class="dropdown">
                    <button class="gh-profile-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        @if(auth()->user()->avatar)
                            <img src="{{ asset('storage/' . auth()->user()->avatar) }}" alt="Avatar" class="gh-avatar">
                        @else
                            <span class="gh-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                        @endif
                        <span class="d-none d-md-inline">{{ auth()->user()->name }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end mt-2">
                        <li class="px-3 py-2 border-bottom mb-1">
                            <div class="fw-bold small">{{ auth()->user()->name }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ auth()->user()->primary_role_name }}</div>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                <i class="fa-solid fa-circle-user" aria-hidden="true"></i>
                                <span>My Profile &amp; Password</span>
                            </a>
                        </li>
                        @if(Route::has('ledger.index'))
                            @permission('ledger.view')
                            <li>
                                <a class="dropdown-item" href="{{ route('ledger.index') }}">
                                    <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                                    <span>Financial Ledger</span>
                                </a>
                            </li>
                            @endpermission
                        @endif
                        @permission('cash.view')
                        <li>
                            <a class="dropdown-item" href="{{ route('cash.index') }}">
                                <i class="fa-solid fa-vault" aria-hidden="true"></i>
                                <span>Cash Management</span>
                            </a>
                        </li>
                        @endpermission
                        @permission('settings.manage')
                        <li>
                            <a class="dropdown-item" href="{{ route('settings.index') }}">
                                <i class="fa-solid fa-gear" aria-hidden="true"></i>
                                <span>System Settings</span>
                            </a>
                        </li>
                        @endpermission
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="fa-solid fa-right-from-bracket text-danger" aria-hidden="true"></i>
                                    <span>Logout</span>
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Page Body -->
        <main class="gh-content">
            @unless(request()->routeIs('dashboard'))
                <nav aria-label="breadcrumb" class="hotel-breadcrumb no-print">
                    <ol class="breadcrumb mb-2">
                        <li class="breadcrumb-item">
                            <a href="{{ route('dashboard') }}"><i class="fa-solid fa-house me-1" aria-hidden="true"></i>Dashboard</a>
                        </li>
                        @yield('breadcrumb')
                        <li class="breadcrumb-item active" aria-current="page">@yield('title', 'Overview')</li>
                    </ol>
                </nav>
            @endunless

            @include('components.flash')
            @yield('content')
        </main>

        <!-- Bottom Footer -->
        <footer class="gh-footer no-print">
            <div>
                <span class="gh-status-dot"></span>
                <strong style="color: var(--hotel-primary);">System Online</strong>
                <span class="mx-2 text-muted">|</span>
                <span>Last Updated: {{ now()->format('d-M-y h:i A') }}</span>
            </div>
            <div>
                {{ $hotelSystemName }} <span class="fw-semibold">v2.0</span>
            </div>
        </footer>
    </div>
</div>

<!-- Confirmation Dialog Modal -->
<div class="modal fade" id="hotelConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title"><i class="fa-solid fa-triangle-exclamation text-warning" aria-hidden="true"></i>Confirm Action</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body small" id="hotelConfirmMessage">Are you sure you want to proceed?</div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-danger" id="hotelConfirmSubmit">Confirm</button>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('vendor/chartjs/chart.umd.js') }}"></script>
<script src="{{ asset('js/app-theme.js') }}"></script>
@stack('scripts')
</body>
</html>
