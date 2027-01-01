@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    use App\Support\HotelFormat;
    $currency = HotelFormat::currency($appSettings['currency_symbol'] ?? 'SAR');
    $promoImage = !empty($appSettings['promo_image_path'])
        ? asset('storage/' . $appSettings['promo_image_path'])
        : asset('images/hotel-lobby.jpg');
@endphp

<!-- Dashboard Welcome / Summary Strip -->
<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-gauge-high" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Operations &amp; Financial Dashboard</h2>
            <div class="gh-page-subtitle">Real-time overview of hotels, room occupancy, bookings, and ledger balances</div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @permission('bookings.create')
        <a href="{{ route('bookings.create') }}" class="btn btn-hotel">
            <i class="fa-solid fa-calendar-plus" aria-hidden="true"></i>
            <span>New Booking</span>
        </a>
        @endpermission
        @if(Route::has('ledger.index'))
            @permission('ledger.view')
            <a href="{{ route('ledger.index') }}" class="btn btn-bronze">
                <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                <span>Financial Ledger</span>
            </a>
            @endpermission
        @endif
        @permission('rooms.calendar')
        <a href="{{ route('rooms.calendar') }}" class="btn btn-outline-hotel">
            <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
            <span>Room Calendar</span>
        </a>
        @else
            @permission('rooms.view')
            <a href="{{ route('rooms.calendar') }}" class="btn btn-outline-hotel">
                <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                <span>Room Calendar</span>
            </a>
            @endpermission
        @endpermission
    </div>
</div>

<!-- Operational KPI Row -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-4 col-xl">
        <div class="gh-kpi-card accent-brown">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon brown"><i class="fa-solid fa-building" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value">{{ number_format($totalHotels) }}</div>
                    <div class="gh-kpi-label">Total Hotels</div>
                </div>
            </div>
            <div class="gh-kpi-delta" style="color: var(--hotel-secondary);">
                <i class="fa-solid fa-circle-check text-success" aria-hidden="true"></i>
                <span>Active Properties</span>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl">
        <div class="gh-kpi-card accent-bronze">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon bronze"><i class="fa-solid fa-door-open" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value">{{ $availableRooms }} <span class="fs-6 fw-semibold text-muted">/ {{ $totalRooms }}</span></div>
                    <div class="gh-kpi-label">Available / Total Rooms</div>
                </div>
            </div>
            <div class="gh-kpi-delta" style="color: var(--hotel-bronze-dark);">
                <i class="fa-solid fa-bed" aria-hidden="true"></i>
                <span>{{ $occupiedRooms }} Occupied ({{ $occupancyPercent }}%)</span>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl">
        <div class="gh-kpi-card accent-green">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon green"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value">{{ number_format($totalBookings) }}</div>
                    <div class="gh-kpi-label">Total Bookings</div>
                </div>
            </div>
            <div class="gh-kpi-delta {{ $bookingsDelta >= 0 ? 'text-success' : 'text-danger' }}">
                <i class="fa-solid {{ $bookingsDelta >= 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down' }}" aria-hidden="true"></i>
                <span>{{ $bookingsThisMonth }} this month ({{ $bookingsDelta >= 0 ? '+' : '' }}{{ $bookingsDelta }}%)</span>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-6 col-xl">
        <div class="gh-kpi-card accent-amber">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon amber"><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value">{{ $checkInsToday }} <span class="fs-6 fw-semibold text-muted">/ {{ $checkOutsToday }}</span></div>
                    <div class="gh-kpi-label">Today Check-In / Out</div>
                </div>
            </div>
            <div class="gh-kpi-delta text-muted">
                <i class="fa-solid fa-clock" aria-hidden="true"></i>
                <span>{{ $newBookingsToday }} new booking(s) today</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl">
        <div class="gh-kpi-card accent-purple">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon purple"><i class="fa-solid fa-users" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value">{{ number_format($totalGuests) }}</div>
                    <div class="gh-kpi-label">Guests &amp; Groups</div>
                </div>
            </div>
            <div class="gh-kpi-delta" style="color: var(--hotel-secondary);">
                <i class="fa-solid fa-id-card" aria-hidden="true"></i>
                <span>Registered profiles &amp; groups</span>
            </div>
        </div>
    </div>
</div>

<!-- Financial Summary Row -->
<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <div class="gh-kpi-card accent-green">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon green"><i class="fa-solid fa-coins" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value text-success">{{ HotelFormat::money($totalAmountReceived, $currency) }}</div>
                    <div class="gh-kpi-label">Total Amount Received</div>
                </div>
            </div>
            <div class="gh-kpi-progress">
                <div class="gh-kpi-progress-bar" style="width: {{ $totalReceivable > 0 ? min(100, round(($totalAmountReceived / $totalReceivable) * 100)) : 0 }}%; background: #16A34A;"></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="gh-kpi-card accent-bronze">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon bronze"><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value">{{ HotelFormat::money($totalReceivable, $currency) }}</div>
                    <div class="gh-kpi-label">Total Receivable</div>
                </div>
            </div>
            <div class="gh-kpi-progress">
                <div class="gh-kpi-progress-bar" style="width: 100%; background: #B58A60;"></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="gh-kpi-card accent-brown">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon brown"><i class="fa-solid fa-wallet" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value {{ $currentNetBalance > 0 ? 'text-danger' : ($currentNetBalance < 0 ? 'text-success' : '') }}">
                        {{ HotelFormat::money($currentNetBalance, $currency) }}
                    </div>
                    <div class="gh-kpi-label">
                        Current Net Balance
                        <span class="ms-1 badge bg-light text-dark border">
                            {{ $currentNetBalance >= 0 ? 'Receivable' : 'Payable' }}
                        </span>
                    </div>
                </div>
            </div>
            <div class="gh-kpi-progress">
                <div class="gh-kpi-progress-bar" style="width: {{ $totalReceivable > 0 ? min(100, round((abs($currentNetBalance) / max(1, $totalReceivable)) * 100)) : 0 }}%; background: #2E2019;"></div>
            </div>
        </div>
    </div>
</div>

<!-- Middle Row: Sales Overview | Room Status & Occupancy | Quick Actions -->
<div class="row g-3 mb-3">
    <div class="col-12 col-lg-5">
        <div class="gh-card h-100 d-flex flex-column">
            <div class="gh-card-header">
                <h3 class="gh-card-title">
                    <span class="gh-card-icon"><i class="fa-solid fa-chart-column" aria-hidden="true"></i></span>
                    <span>Booking &amp; Sales Overview</span>
                </h3>
                <div class="gh-range-pills" id="salesRangeGroup">
                    <button type="button" class="gh-range-btn" data-range="7">7 Days</button>
                    <button type="button" class="gh-range-btn active" data-range="30">30 Days</button>
                    <button type="button" class="gh-range-btn" data-range="90">90 Days</button>
                </div>
            </div>
            <div class="p-3 flex-grow-1" style="min-height: 235px;">
                <canvas id="salesOverviewChart" height="190"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6 col-lg-4">
        <div class="gh-card h-100 d-flex flex-column">
            <div class="gh-card-header">
                <h3 class="gh-card-title">
                    <span class="gh-card-icon"><i class="fa-solid fa-bed" aria-hidden="true"></i></span>
                    <span>Room Occupancy Overview</span>
                </h3>
            </div>
            <div class="p-3 flex-grow-1 d-flex align-items-center">
                <div class="row w-100 align-items-center g-2">
                    <div class="col-6">
                        <div class="gh-donut-wrap">
                            <canvas id="roomStatusChart"></canvas>
                            <div class="gh-donut-center">
                                <span class="gh-donut-pct">{{ $occupancyPercent }}%</span>
                                <span class="gh-donut-sub">Occupied</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="gh-legend-row">
                            <span><span class="gh-legend-dot" style="background: #2E2019;"></span>Occupied</span>
                            <strong class="tabular-nums">{{ $occupiedRooms }}</strong>
                        </div>
                        <div class="gh-legend-row">
                            <span><span class="gh-legend-dot" style="background: #B58A60;"></span>Available</span>
                            <strong class="tabular-nums">{{ $availableRooms }}</strong>
                        </div>
                        <div class="gh-legend-row">
                            <span><span class="gh-legend-dot" style="background: #D97706;"></span>Cleaning</span>
                            <strong class="tabular-nums">{{ $cleaningRooms }}</strong>
                        </div>
                        <div class="gh-legend-row">
                            <span><span class="gh-legend-dot" style="background: #C7B9AA;"></span>Out of Order</span>
                            <strong class="tabular-nums">{{ $outOfOrderRooms }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6 col-lg-3">
        <div class="gh-card h-100 d-flex flex-column overflow-hidden">
            <div class="gh-quick-header">
                <i class="fa-solid fa-bolt" aria-hidden="true"></i>
                <span>Quick Actions</span>
            </div>
            <div class="p-3 flex-grow-1 d-flex flex-column justify-content-center">
                <a href="{{ route('bookings.create') }}" class="gh-quick-btn">
                    <span class="gh-quick-btn-left">
                        <span class="gh-quick-btn-ico"><i class="fa-solid fa-calendar-plus" aria-hidden="true"></i></span>
                        <span>New Booking</span>
                    </span>
                    <i class="fa-solid fa-chevron-right text-muted small" aria-hidden="true"></i>
                </a>
                @if(Route::has('ledger.index'))
                <a href="{{ route('ledger.index') }}" class="gh-quick-btn">
                    <span class="gh-quick-btn-left">
                        <span class="gh-quick-btn-ico"><i class="fa-solid fa-book-open" aria-hidden="true"></i></span>
                        <span>Financial Ledger</span>
                    </span>
                    <i class="fa-solid fa-chevron-right text-muted small" aria-hidden="true"></i>
                </a>
                @endif
                @if(Route::has('hotels.index'))
                <a href="{{ route('hotels.index') }}" class="gh-quick-btn">
                    <span class="gh-quick-btn-left">
                        <span class="gh-quick-btn-ico"><i class="fa-solid fa-building" aria-hidden="true"></i></span>
                        <span>Manage Hotels</span>
                    </span>
                    <i class="fa-solid fa-chevron-right text-muted small" aria-hidden="true"></i>
                </a>
                @endif
                <a href="{{ route('rooms.index') }}" class="gh-quick-btn">
                    <span class="gh-quick-btn-left">
                        <span class="gh-quick-btn-ico"><i class="fa-solid fa-door-open" aria-hidden="true"></i></span>
                        <span>Room Status</span>
                    </span>
                    <i class="fa-solid fa-chevron-right text-muted small" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Row 4: Recent Bookings | Upcoming Check-Ins / Check-Outs | Property Showcase -->
<div class="row g-3 mb-3">
    <div class="col-12 col-lg-6">
        <div class="gh-card h-100">
            <div class="gh-card-header">
                <h3 class="gh-card-title">
                    <span class="gh-card-icon"><i class="fa-solid fa-calendar-week" aria-hidden="true"></i></span>
                    <span>Recent Bookings</span>
                </h3>
                <a href="{{ route('bookings.index') }}" class="btn btn-sm btn-outline-hotel">
                    <span>View All</span>
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="table gh-table align-middle">
                    <thead>
                    <tr>
                        <th>Voucher / ID</th>
                        <th>Haji / Guest</th>
                        <th>Hotel</th>
                        <th>Room Info</th>
                        <th>Check-In</th>
                        <th>Receivable</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($recentBookings as $booking)
                        <tr>
                            <td class="fw-bold">
                                <a href="{{ route('bookings.show', $booking) }}" class="text-decoration-none" style="color: var(--hotel-primary);">
                                    {{ $booking->voucher_number ?: $booking->booking_number }}
                                </a>
                            </td>
                            <td class="fw-medium">{{ $booking->haji_name_description ?: ($booking->guest?->full_name ?? 'N/A') }}</td>
                            <td>{{ $booking->hotel?->name ?? '-' }}</td>
                            <td>{{ $booking->room_info ?: ($booking->room ? 'Room '.$booking->room->room_number : '-') }}</td>
                            <td class="text-nowrap">{{ HotelFormat::date($booking->check_in_date) }}</td>
                            <td class="fw-bold">{{ HotelFormat::money($booking->total_amount, $currency) }}</td>
                            <td>
                                <span class="gh-badge gh-badge-{{ $booking->status }}">
                                    {{ ucwords(str_replace('_', ' ', $booking->status)) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No bookings recorded yet.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6 col-lg-3">
        <div class="gh-card h-100">
            <div class="gh-card-header">
                <h3 class="gh-card-title">
                    <span class="gh-card-icon"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span>
                    <span>Upcoming Check-Ins &amp; Outs</span>
                </h3>
            </div>
            <div class="p-3">
                <div class="small fw-bold text-uppercase mb-2" style="color: var(--hotel-secondary); letter-spacing: 0.04em;">
                    <i class="fa-solid fa-right-to-bracket me-1 text-success" aria-hidden="true"></i>Upcoming Check-Ins
                </div>
                @forelse($upcomingCheckIns as $ci)
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                        <div class="min-w-0 pe-2">
                            <a href="{{ route('bookings.show', $ci) }}" class="fw-bold text-decoration-none d-block text-truncate" style="color: var(--hotel-primary);">
                                {{ \Illuminate\Support\Str::limit($ci->haji_name_description ?: $ci->guest?->full_name, 22) }}
                            </a>
                            <div class="text-muted text-truncate" style="font-size: 0.74rem;">{{ $ci->hotel?->name ?? '-' }} • {{ $ci->room_info ?: ($ci->room?->room_number ?? '-') }}</div>
                        </div>
                        <span class="badge bg-light text-dark border text-nowrap">{{ HotelFormat::date($ci->check_in_date) }}</span>
                    </div>
                @empty
                    <div class="text-muted small mb-2">No upcoming check-ins.</div>
                @endforelse

                <div class="small fw-bold text-uppercase mt-3 mb-2" style="color: var(--hotel-secondary); letter-spacing: 0.04em;">
                    <i class="fa-solid fa-right-from-bracket me-1 text-warning" aria-hidden="true"></i>Upcoming Check-Outs
                </div>
                @forelse($upcomingCheckOuts as $co)
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                        <div class="min-w-0 pe-2">
                            <a href="{{ route('bookings.show', $co) }}" class="fw-bold text-decoration-none d-block text-truncate" style="color: var(--hotel-primary);">
                                {{ \Illuminate\Support\Str::limit($co->haji_name_description ?: $co->guest?->full_name, 22) }}
                            </a>
                            <div class="text-muted text-truncate" style="font-size: 0.74rem;">{{ $co->hotel?->name ?? '-' }} • {{ $co->room_info ?: ($co->room?->room_number ?? '-') }}</div>
                        </div>
                        <span class="badge bg-light text-dark border text-nowrap">{{ HotelFormat::date($co->check_out_date) }}</span>
                    </div>
                @empty
                    <div class="text-muted small">No active check-outs scheduled.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6 col-lg-3">
        <div class="gh-promo-card">
            <img src="{{ $promoImage }}" alt="Hotel Property" class="gh-promo-img">
            <div class="gh-promo-overlay">
                <div class="gh-promo-title">{{ $appSettings['promo_title'] ?? ($appSettings['guest_house_name'] ?? 'Hotel Management System') }}</div>
                <div class="gh-promo-desc">{{ $appSettings['promo_description'] ?? 'Multi-Hotel Operations • Group & PEX Reservations • Real-Time Financial Ledger' }}</div>
                <div class="gh-promo-pill">
                    <i class="fa-solid fa-award" style="color: #F4DEC3;" aria-hidden="true"></i>
                    <span>{{ $appSettings['promo_badge_text'] ?? 'Executive Hospitality Suite' }}</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Row 5: Recent Financial Ledger Transactions & Hotel Occupancy Overview -->
<div class="row g-3">
    <div class="col-12 col-lg-8">
        <div class="gh-card h-100">
            <div class="gh-card-header">
                <h3 class="gh-card-title">
                    <span class="gh-card-icon"><i class="fa-solid fa-book-open" aria-hidden="true"></i></span>
                    <span>Recent Financial Ledger Transactions</span>
                </h3>
                @if(Route::has('ledger.index'))
                <a href="{{ route('ledger.index') }}" class="btn btn-sm btn-outline-hotel">
                    <span>Open Full Ledger</span>
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table gh-table align-middle">
                    <thead>
                    <tr>
                        <th>Date</th>
                        <th>Account</th>
                        <th>Haji Name / Description</th>
                        <th>Hotel</th>
                        <th class="text-end">Received</th>
                        <th class="text-end">Receivable</th>
                        <th class="text-end">Net Balance</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($recentLedgerEntries as $entry)
                        <tr>
                            <td class="text-nowrap">{{ HotelFormat::date($entry->entry_date) }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $entry->ledgerAccount?->name }}</span></td>
                            <td class="fw-semibold">{{ $entry->description }}</td>
                            <td>{{ $entry->hotel?->name ?? $entry->hotel_name ?? '-' }}</td>
                            <td class="text-end text-success fw-semibold text-nowrap">{{ (float) $entry->amount_received > 0 ? HotelFormat::money($entry->amount_received, $currency) : '-' }}</td>
                            <td class="text-end text-nowrap">{{ (float) $entry->receivable_amount > 0 ? HotelFormat::money($entry->receivable_amount, $currency) : '-' }}</td>
                            <td class="text-end fw-bold text-nowrap">{{ HotelFormat::money($entry->running_balance, $currency) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No financial ledger entries recorded yet.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="gh-card h-100">
            <div class="gh-card-header">
                <h3 class="gh-card-title">
                    <span class="gh-card-icon"><i class="fa-solid fa-hotel" aria-hidden="true"></i></span>
                    <span>Hotel Occupancy Overview</span>
                </h3>
                @if(Route::has('hotels.index'))
                <a href="{{ route('hotels.index') }}" class="btn btn-sm btn-outline-hotel">
                    <span>All Hotels</span>
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
                @endif
            </div>
            <div class="p-3">
                @forelse($hotelsOverview as $h)
                    @php
                        $pct = $h->total_rooms_count > 0 ? round(($h->occupied_rooms_count / $h->total_rooms_count) * 100) : 0;
                    @endphp
                    <div class="mb-3 p-2 rounded-3 border bg-light bg-opacity-50">
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="fw-bold" style="color: var(--hotel-primary);">{{ $h->name }}</span>
                            <span class="text-muted fw-medium tabular-nums">{{ $h->occupied_rooms_count }}/{{ $h->total_rooms_count }} rooms • {{ $h->active_bookings_count }} active</span>
                        </div>
                        <div class="progress" style="height: 7px; background: var(--hotel-beige); border-radius: 999px;">
                            <div class="progress-bar" style="width: {{ $pct }}%; background: linear-gradient(90deg, #B58A60 0%, #8F6741 100%); border-radius: 999px;"></div>
                        </div>
                    </div>
                @empty
                    <div class="text-muted small text-center py-3">No hotels added yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const currencySymbol = @json($currency);
    const salesCtx = document.getElementById('salesOverviewChart');

    const gradient = salesCtx.getContext('2d').createLinearGradient(0, 0, 0, 220);
    gradient.addColorStop(0, 'rgba(181, 138, 96, 0.30)');
    gradient.addColorStop(1, 'rgba(46, 32, 25, 0.02)');

    const salesChart = new Chart(salesCtx, {
        type: 'line',
        data: {
            labels: @json($salesOverview['labels']),
            datasets: [{
                label: 'Activity (' + currencySymbol + ')',
                data: @json($salesOverview['values']),
                borderColor: '#2E2019',
                backgroundColor: gradient,
                borderWidth: 2.5,
                tension: 0.35,
                fill: true,
                pointRadius: 4,
                pointHoverRadius: 6,
                pointBackgroundColor: '#B58A60',
                pointBorderColor: '#FFFFFF',
                pointBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function (ctx) {
                            return currencySymbol + ' ' + Number(ctx.parsed.y || 0).toLocaleString();
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#6C5F54', font: { family: "'Inter', sans-serif", size: 11 }, maxTicksLimit: 7 }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: '#EAE2D8', borderDash: [4, 4] },
                    ticks: {
                        color: '#6C5F54',
                        font: { family: "'Inter', sans-serif", size: 11 },
                        callback: function (value) {
                            if (value >= 1000) {
                                return (value / 1000) + 'k';
                            }
                            return value;
                        }
                    }
                }
            }
        }
    });

    document.querySelectorAll('#salesRangeGroup .gh-range-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('#salesRangeGroup .gh-range-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            const range = btn.getAttribute('data-range');
            fetch(@json(route('dashboard.sales-overview')) + '?range=' + encodeURIComponent(range), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(data => {
                salesChart.data.labels = data.labels || [];
                salesChart.data.datasets[0].data = data.values || [];
                salesChart.update();
            });
        });
    });

    const roomCtx = document.getElementById('roomStatusChart');
    new Chart(roomCtx, {
        type: 'doughnut',
        data: {
            labels: ['Occupied', 'Available', 'Cleaning', 'Out of Order'],
            datasets: [{
                data: [{{ $occupiedRooms }}, {{ $availableRooms }}, {{ $cleaningRooms }}, {{ $outOfOrderRooms }}],
                backgroundColor: ['#2E2019', '#B58A60', '#D97706', '#C7B9AA'],
                borderWidth: 2,
                borderColor: '#FFFFFF'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            cutout: '70%',
            plugins: {
                legend: { display: false }
            }
        }
    });
});
</script>
@endpush
