<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ $appSettings['guest_house_name'] ?? 'Hotel Management System' }}</title>

    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app-theme.css') }}">
    @stack('styles')
</head>
<body>
<div class="gh-sidebar-backdrop" id="sidebarBackdrop"></div>

<div class="gh-wrapper">
    <!-- Dark Espresso Sidebar -->
    <aside class="gh-sidebar" id="ghSidebar">
        <div class="gh-sidebar-brand">
            @php
                $logoPath = !empty($appSettings['logo_path']) ? asset('storage/' . $appSettings['logo_path']) : asset('images/hotel-crest.svg');
                $hotelSystemName = $appSettings['guest_house_name'] ?? 'Hotel Management System';
            @endphp
            <img src="{{ $logoPath }}" alt="{{ $hotelSystemName }} Logo" class="gh-sidebar-crest">
            <h2 class="gh-sidebar-title">{{ $hotelSystemName }}</h2>
            <div class="gh-sidebar-tagline">{{ $appSettings['guest_house_tagline'] ?? 'Multi-Property Hospitality & Ledger Control' }}</div>
        </div>

        <nav class="gh-sidebar-nav">
            <div class="gh-nav-section">Overview</div>
            <a href="{{ route('dashboard') }}" class="gh-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>

            <div class="gh-nav-section">Hospitality Operations</div>
            @if(Route::has('hotels.index'))
                @permission('hotels.view')
                <a href="{{ route('hotels.index') }}" class="gh-nav-item {{ request()->routeIs('hotels.*') ? 'active' : '' }}">
                    <i class="bi bi-building"></i>
                    <span>Hotels &amp; Properties</span>
                </a>
                @endpermission
            @endif

            @permission('rooms.view')
            <a href="{{ route('rooms.index') }}" class="gh-nav-item {{ request()->routeIs('rooms.*') ? 'active' : '' }}">
                <i class="bi bi-door-open"></i>
                <span>Rooms</span>
            </a>
            @endpermission

            @permission('guests.view')
            <a href="{{ route('guests.index') }}" class="gh-nav-item {{ request()->routeIs('guests.*') ? 'active' : '' }}">
                <i class="bi bi-people"></i>
                <span>Guests &amp; Groups</span>
            </a>
            @endpermission

            @permission('bookings.view')
            <a href="{{ route('bookings.index') }}" class="gh-nav-item {{ request()->routeIs('bookings.*') ? 'active' : '' }}">
                <i class="bi bi-calendar2-check"></i>
                <span>Bookings</span>
            </a>
            @endpermission

            <div class="gh-nav-section">Accounting &amp; Ledger</div>
            @if(Route::has('ledger.index'))
                @permission('ledger.view')
                <a href="{{ route('ledger.index') }}" class="gh-nav-item {{ request()->routeIs('ledger.*') ? 'active' : '' }}">
                    <i class="bi bi-journal-text"></i>
                    <span>Financial Ledger</span>
                </a>
                @endpermission
            @endif

            @permission('payments.view')
            <a href="{{ route('payments.index') }}" class="gh-nav-item {{ request()->routeIs('payments.*') ? 'active' : '' }}">
                <i class="bi bi-credit-card"></i>
                <span>Payments &amp; Receipts</span>
            </a>
            @endpermission

            @permission('invoices.view')
            <a href="{{ route('invoices.index') }}" class="gh-nav-item {{ request()->routeIs('invoices.*') ? 'active' : '' }}">
                <i class="bi bi-receipt"></i>
                <span>Invoices</span>
            </a>
            @endpermission

            @permission('cash.view')
            <a href="{{ route('cash.index') }}" class="gh-nav-item {{ request()->routeIs('cash.*') ? 'active' : '' }}">
                <i class="bi bi-safe2"></i>
                <span>Cash Management</span>
            </a>
            @endpermission

            @permission('expenses.view')
            <a href="{{ route('expenses.index') }}" class="gh-nav-item {{ request()->routeIs('expenses.*') ? 'active' : '' }}">
                <i class="bi bi-cash-stack"></i>
                <span>Expenses</span>
            </a>
            @endpermission

            <div class="gh-nav-section">Reports &amp; Administration</div>
            @permission('reports.view', 'reports.police')
            @php $reportsActive = request()->routeIs('reports.*'); @endphp
            <button class="gh-nav-item {{ $reportsActive ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#reportsSubmenu" aria-expanded="{{ $reportsActive ? 'true' : 'false' }}">
                <i class="bi bi-bar-chart-line"></i>
                <span class="flex-grow-1">Reports</span>
                <i class="bi bi-chevron-down small"></i>
            </button>
            <div class="collapse {{ $reportsActive ? 'show' : '' }} gh-submenu" id="reportsSubmenu">
                @if(Route::has('ledger.index'))
                    @permission('ledger.view')
                    <a href="{{ route('ledger.index') }}" class="gh-submenu-link">
                        <i class="bi bi-journal-bookmark"></i> Financial Ledger Report
                    </a>
                    @endpermission
                @endif
                @permission('reports.view')
                <a href="{{ route('reports.index') }}" class="gh-submenu-link {{ request()->routeIs('reports.index') && !request('type') ? 'active' : '' }}">
                    <i class="bi bi-graph-up"></i> Revenue &amp; Profit
                </a>
                <a href="{{ route('reports.index', ['type' => 'occupancy']) }}" class="gh-submenu-link {{ request('type') === 'occupancy' ? 'active' : '' }}">
                    <i class="bi bi-building-check"></i> Occupancy Report
                </a>
                <a href="{{ route('reports.index', ['type' => 'outstanding']) }}" class="gh-submenu-link {{ request('type') === 'outstanding' ? 'active' : '' }}">
                    <i class="bi bi-exclamation-circle"></i> Outstanding Balances
                </a>
                <a href="{{ route('reports.index', ['type' => 'expenses']) }}" class="gh-submenu-link {{ request('type') === 'expenses' ? 'active' : '' }}">
                    <i class="bi bi-wallet2"></i> Expense Report
                </a>
                <a href="{{ route('reports.index', ['type' => 'cash']) }}" class="gh-submenu-link {{ request('type') === 'cash' ? 'active' : '' }}">
                    <i class="bi bi-cash-coin"></i> Cash Closing Report
                </a>
                @endpermission
                @permission('reports.police')
                <a href="{{ route('reports.police') }}" class="gh-submenu-link {{ request()->routeIs('reports.police') ? 'active' : '' }}">
                    <i class="bi bi-shield-check"></i> Police Guest Report
                </a>
                @endpermission
            </div>
            @endpermission

            @permission('staff.view')
            <a href="{{ route('staff.index') }}" class="gh-nav-item {{ request()->routeIs('staff.*') ? 'active' : '' }}">
                <i class="bi bi-person-badge"></i>
                <span>Staff</span>
            </a>
            @endpermission

            @permission('settings.manage', 'users.manage')
            <a href="{{ route('settings.index') }}" class="gh-nav-item {{ request()->routeIs('settings.*', 'users.*', 'roles.*') ? 'active' : '' }}">
                <i class="bi bi-gear"></i>
                <span>Settings</span>
            </a>
            @endpermission

            <form action="{{ route('logout') }}" method="POST" class="mt-2">
                @csrf
                <button type="submit" class="gh-nav-item" style="color: #F2B5A7;">
                    <i class="bi bi-box-arrow-left" style="color: #F2B5A7;"></i>
                    <span>Logout</span>
                </button>
            </form>
        </nav>

        <div class="gh-sidebar-footer">
            <div class="gh-sidebar-footer-inner">
                <i class="bi bi-geo-alt-fill mt-1" style="color: var(--hotel-bronze);"></i>
                <div>{{ $appSettings['guest_house_address'] ?? 'Hospitality Operations & Accounts Hub' }}</div>
            </div>
        </div>
    </aside>

    <!-- Main Workspace -->
    <div class="gh-main">
        <!-- Top Header -->
        <header class="gh-topbar no-print">
            <div class="gh-topbar-left">
                <button type="button" class="gh-toggle-btn" id="sidebarToggleBtn" title="Toggle Sidebar">
                    <i class="bi bi-list"></i>
                </button>
                <div>
                    <h1 class="gh-topbar-title">{{ $hotelSystemName }}</h1>
                    <p class="gh-topbar-subtitle">{{ $appSettings['guest_house_subtitle'] ?? 'Hospitality & Financial Ledger' }}</p>
                </div>
            </div>

            <div class="gh-topbar-right">
                <div class="gh-date-pill d-none d-sm-flex">
                    <i class="bi bi-calendar3"></i>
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
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border mt-2">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-bold small">{{ auth()->user()->name }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ auth()->user()->primary_role_name }}</div>
                        </li>
                        <li>
                            <a class="dropdown-item py-2" href="{{ route('profile.edit') }}">
                                <i class="bi bi-person-circle me-2"></i> My Profile &amp; Password
                            </a>
                        </li>
                        @if(Route::has('ledger.index'))
                            @permission('ledger.view')
                            <li>
                                <a class="dropdown-item py-2" href="{{ route('ledger.index') }}">
                                    <i class="bi bi-journal-text me-2"></i> Financial Ledger
                                </a>
                            </li>
                            @endpermission
                        @endif
                        @permission('cash.view')
                        <li>
                            <a class="dropdown-item py-2" href="{{ route('cash.index') }}">
                                <i class="bi bi-safe2 me-2"></i> Cash Management
                            </a>
                        </li>
                        @endpermission
                        @permission('settings.manage')
                        <li>
                            <a class="dropdown-item py-2" href="{{ route('settings.index') }}">
                                <i class="bi bi-gear me-2"></i> System Settings
                            </a>
                        </li>
                        @endpermission
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item py-2 text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i> Logout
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
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="bi bi-house-door me-1"></i>Dashboard</a></li>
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
                <h6 class="modal-title"><i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Confirm Action</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body small" id="hotelConfirmMessage">Are you sure you want to proceed?</div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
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
