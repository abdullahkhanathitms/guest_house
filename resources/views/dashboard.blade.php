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

<!-- Operational KPI Row -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-4 col-xl">
        <div class="gh-kpi-card">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon brown"><i class="bi bi-building"></i></div>
                <div>
                    <div class="gh-kpi-value">{{ number_format($totalHotels) }}</div>
                    <div class="gh-kpi-label">Total Hotels</div>
                </div>
            </div>
            <div class="gh-kpi-delta" style="color: var(--hotel-secondary);">
                <i class="bi bi-check-circle me-1"></i>Active Properties
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl">
        <div class="gh-kpi-card">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon bronze"><i class="bi bi-door-open"></i></div>
                <div>
                    <div class="gh-kpi-value">{{ $availableRooms }} <span class="fs-6 fw-normal text-muted">/ {{ $totalRooms }}</span></div>
                    <div class="gh-kpi-label">Available / Total Rooms</div>
                </div>
            </div>
            <div class="gh-kpi-delta" style="color: var(--hotel-bronze-dark);">
                <span>{{ $occupiedRooms }} Occupied ({{ $occupancyPercent }}%)</span>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl">
        <div class="gh-kpi-card">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon green"><i class="bi bi-calendar2-check-fill"></i></div>
                <div>
                    <div class="gh-kpi-value">{{ number_format($totalBookings) }}</div>
                    <div class="gh-kpi-label">Total Bookings</div>
                </div>
            </div>
            <div class="gh-kpi-delta {{ $bookingsDelta >= 0 ? 'text-success' : 'text-danger' }}">
                {{ $bookingsThisMonth }} this month ({{ $bookingsDelta >= 0 ? '+' : '' }}{{ $bookingsDelta }}%)
            </div>
        </div>
    </div>

    <div class="col-6 col-md-6 col-xl">
        <div class="gh-kpi-card">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon amber"><i class="bi bi-box-arrow-in-right"></i></div>
                <div>
                    <div class="gh-kpi-value">{{ $checkInsToday }} <span class="fs-6 fw-normal text-muted">/ {{ $checkOutsToday }}</span></div>
                    <div class="gh-kpi-label">Today Check-In / Out</div>
                </div>
            </div>
            <div class="gh-kpi-delta text-muted">{{ $newBookingsToday }} new booking(s) today</div>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl">
        <div class="gh-kpi-card">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon purple"><i class="bi bi-people-fill"></i></div>
                <div>
                    <div class="gh-kpi-value">{{ number_format($totalGuests) }}</div>
                    <div class="gh-kpi-label">Guests &amp; Groups</div>
                </div>
            </div>
            <div class="gh-kpi-delta" style="color: var(--hotel-secondary);">Registered profiles &amp; groups</div>
        </div>
    </div>
</div>

<!-- Financial Summary Row -->
<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <div class="gh-kpi-card">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon green"><i class="bi bi-cash-coin"></i></div>
                <div>
                    <div class="gh-kpi-value text-success">{{ HotelFormat::money($totalAmountReceived, $currency) }}</div>
                    <div class="gh-kpi-label">Total Amount Received</div>
                </div>
            </div>
            <div class="gh-kpi-progress">
                <div class="gh-kpi-progress-bar" style="width: {{ $totalReceivable > 0 ? min(100, round(($totalAmountReceived / $totalReceivable) * 100)) : 0 }}%; background: #1F7A4C;"></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="gh-kpi-card">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon bronze"><i class="bi bi-journal-arrow-up"></i></div>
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
        <div class="gh-kpi-card">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon brown"><i class="bi bi-wallet2"></i></div>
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
                <div class="gh-kpi-progress-bar" style="width: {{ $totalReceivable > 0 ? min(100, round((abs($currentNetBalance) / max(1, $totalReceivable)) * 100)) : 0 }}%; background: #30221B;"></div>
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
                    <i class="bi bi-bar-chart-fill" style="color: var(--hotel-bronze);"></i>
                    <span>Booking &amp; Sales Overview</span>
                </h3>
                <div class="gh-range-pills" id="salesRangeGroup">
                    <button type="button" class="gh-range-btn" data-range="7">7 Days</button>
                    <button type="button" class="gh-range-btn active" data-range="30">30 Days</button>
                    <button type="button" class="gh-range-btn" data-range="90">90 Days</button>
                </div>
            </div>
            <div class="p-3 flex-grow-1" style="min-height: 225px;">
                <canvas id="salesOverviewChart" height="180"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6 col-lg-4">
        <div class="gh-card h-100 d-flex flex-column">
            <div class="gh-card-header">
                <h3 class="gh-card-title">
                    <i class="bi bi-door-closed-fill" style="color: var(--hotel-bronze);"></i>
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
                            <span><span class="gh-legend-dot" style="background: #30221B;"></span>Occupied</span>
                            <strong>{{ $occupiedRooms }}</strong>
                        </div>
                        <div class="gh-legend-row">
                            <span><span class="gh-legend-dot" style="background: #B58A60;"></span>Available</span>
                            <strong>{{ $availableRooms }}</strong>
                        </div>
                        <div class="gh-legend-row">
                            <span><span class="gh-legend-dot" style="background: #D4A359;"></span>Cleaning</span>
                            <strong>{{ $cleaningRooms }}</strong>
                        </div>
                        <div class="gh-legend-row">
                            <span><span class="gh-legend-dot" style="background: #C7B9AA;"></span>Out of Order</span>
                            <strong>{{ $outOfOrderRooms }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6 col-lg-3">
        <div class="gh-card h-100 d-flex flex-column">
            <div class="gh-quick-header">
                <i class="bi bi-lightning-charge-fill" style="color: var(--hotel-bronze);"></i>
                <span>Quick Actions</span>
            </div>
            <div class="p-3 flex-grow-1 d-flex flex-column justify-content-center">
                <a href="{{ route('bookings.create') }}" class="gh-quick-btn">
                    <span><i class="bi bi-calendar-plus me-2"></i>New Booking</span>
                    <i class="bi bi-chevron-right text-muted"></i>
                </a>
                @if(Route::has('ledger.index'))
                <a href="{{ route('ledger.index') }}" class="gh-quick-btn">
                    <span><i class="bi bi-journal-text me-2"></i>Financial Ledger</span>
                    <i class="bi bi-chevron-right text-muted"></i>
                </a>
                @endif
                @if(Route::has('hotels.index'))
                <a href="{{ route('hotels.index') }}" class="gh-quick-btn">
                    <span><i class="bi bi-building me-2"></i>Manage Hotels</span>
                    <i class="bi bi-chevron-right text-muted"></i>
                </a>
                @endif
                <a href="{{ route('rooms.index') }}" class="gh-quick-btn">
                    <span><i class="bi bi-door-open me-2"></i>Room Status</span>
                    <i class="bi bi-chevron-right text-muted"></i>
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
                    <i class="bi bi-calendar-week" style="color: var(--hotel-bronze);"></i>
                    <span>Recent Bookings</span>
                </h3>
                <a href="{{ route('bookings.index') }}" class="text-decoration-none fw-semibold small" style="color: var(--hotel-primary);">
                    View All <i class="bi bi-arrow-right"></i>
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
                            <td class="fw-semibold">
                                <a href="{{ route('bookings.show', $booking) }}" class="text-decoration-none" style="color: var(--hotel-primary);">
                                    {{ $booking->voucher_number ?: $booking->booking_number }}
                                </a>
                            </td>
                            <td>{{ $booking->haji_name_description ?: ($booking->guest?->full_name ?? 'N/A') }}</td>
                            <td>{{ $booking->hotel?->name ?? '-' }}</td>
                            <td>{{ $booking->room_info ?: ($booking->room ? 'Room '.$booking->room->room_number : '-') }}</td>
                            <td>{{ HotelFormat::date($booking->check_in_date) }}</td>
                            <td class="fw-semibold">{{ HotelFormat::money($booking->total_amount, $currency) }}</td>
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
                    <i class="bi bi-clock-history" style="color: var(--hotel-bronze);"></i>
                    <span>Upcoming Check-Ins &amp; Outs</span>
                </h3>
            </div>
            <div class="p-3">
                <div class="small fw-bold text-uppercase mb-2" style="color: var(--hotel-secondary);">Upcoming Check-Ins</div>
                @forelse($upcomingCheckIns as $ci)
                    <div class="d-flex justify-content-between align-items-center py-1 border-bottom small">
                        <div>
                            <a href="{{ route('bookings.show', $ci) }}" class="fw-semibold text-decoration-none" style="color: var(--hotel-primary);">
                                {{ \Illuminate\Support\Str::limit($ci->haji_name_description ?: $ci->guest?->full_name, 20) }}
                            </a>
                            <div class="text-muted" style="font-size: 0.72rem;">{{ $ci->hotel?->name ?? '-' }} • {{ $ci->room_info ?: ($ci->room?->room_number ?? '-') }}</div>
                        </div>
                        <span class="badge bg-light text-dark border">{{ HotelFormat::date($ci->check_in_date) }}</span>
                    </div>
                @empty
                    <div class="text-muted small mb-2">No upcoming check-ins.</div>
                @endforelse

                <div class="small fw-bold text-uppercase mt-3 mb-2" style="color: var(--hotel-secondary);">Upcoming Check-Outs</div>
                @forelse($upcomingCheckOuts as $co)
                    <div class="d-flex justify-content-between align-items-center py-1 border-bottom small">
                        <div>
                            <a href="{{ route('bookings.show', $co) }}" class="fw-semibold text-decoration-none" style="color: var(--hotel-primary);">
                                {{ \Illuminate\Support\Str::limit($co->haji_name_description ?: $co->guest?->full_name, 20) }}
                            </a>
                            <div class="text-muted" style="font-size: 0.72rem;">{{ $co->hotel?->name ?? '-' }} • {{ $co->room_info ?: ($co->room?->room_number ?? '-') }}</div>
                        </div>
                        <span class="badge bg-light text-dark border">{{ HotelFormat::date($co->check_out_date) }}</span>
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
                    <i class="bi bi-award-fill me-1" style="color: #E9DDCE;"></i>
                    {{ $appSettings['promo_badge_text'] ?? 'Executive Hospitality Suite' }}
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
                    <i class="bi bi-journal-text" style="color: var(--hotel-bronze);"></i>
                    <span>Recent Financial Ledger Transactions</span>
                </h3>
                @if(Route::has('ledger.index'))
                <a href="{{ route('ledger.index') }}" class="text-decoration-none fw-semibold small" style="color: var(--hotel-primary);">
                    Open Full Ledger <i class="bi bi-arrow-right"></i>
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
                            <td>{{ HotelFormat::date($entry->entry_date) }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $entry->ledgerAccount?->name }}</span></td>
                            <td class="fw-semibold">{{ $entry->description }}</td>
                            <td>{{ $entry->hotel?->name ?? $entry->hotel_name ?? '-' }}</td>
                            <td class="text-end text-success">{{ (float) $entry->amount_received > 0 ? HotelFormat::money($entry->amount_received, $currency) : '-' }}</td>
                            <td class="text-end">{{ (float) $entry->receivable_amount > 0 ? HotelFormat::money($entry->receivable_amount, $currency) : '-' }}</td>
                            <td class="text-end fw-bold">{{ HotelFormat::money($entry->running_balance, $currency) }}</td>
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
                    <i class="bi bi-buildings" style="color: var(--hotel-bronze);"></i>
                    <span>Hotel Occupancy Overview</span>
                </h3>
                @if(Route::has('hotels.index'))
                <a href="{{ route('hotels.index') }}" class="text-decoration-none fw-semibold small" style="color: var(--hotel-primary);">
                    All Hotels <i class="bi bi-arrow-right"></i>
                </a>
                @endif
            </div>
            <div class="p-3">
                @forelse($hotelsOverview as $h)
                    @php
                        $pct = $h->total_rooms_count > 0 ? round(($h->occupied_rooms_count / $h->total_rooms_count) * 100) : 0;
                    @endphp
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-semibold">{{ $h->name }}</span>
                            <span class="text-muted">{{ $h->occupied_rooms_count }}/{{ $h->total_rooms_count }} rooms • {{ $h->active_bookings_count }} active</span>
                        </div>
                        <div class="progress" style="height: 6px; background: var(--hotel-ivory);">
                            <div class="progress-bar" style="width: {{ $pct }}%; background: var(--hotel-bronze);"></div>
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
    gradient.addColorStop(0, 'rgba(181, 138, 96, 0.28)');
    gradient.addColorStop(1, 'rgba(48, 34, 27, 0.02)');

    const salesChart = new Chart(salesCtx, {
        type: 'line',
        data: {
            labels: @json($salesOverview['labels']),
            datasets: [{
                label: 'Activity (' + currencySymbol + ')',
                data: @json($salesOverview['values']),
                borderColor: '#30221B',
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
                    ticks: { color: '#85786C', font: { size: 11 }, maxTicksLimit: 7 }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: '#E7DED4', borderDash: [4, 4] },
                    ticks: {
                        color: '#85786C',
                        font: { size: 11 },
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
                backgroundColor: ['#30221B', '#B58A60', '#D4A359', '#C7B9AA'],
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
