@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $currency = $appSettings['currency_symbol'] ?? 'Rs.';
    $promoImage = !empty($appSettings['promo_image_path'])
        ? asset('storage/' . $appSettings['promo_image_path'])
        : asset('images/promo-room.svg');
@endphp

<!-- Top 4 Summary Cards -->
<div class="row g-3 mb-3">
    <!-- Card 1: Rooms Occupied -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="gh-kpi-card">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon blue">
                    <i class="bi bi-hospital"></i>
                </div>
                <div>
                    <div class="gh-kpi-value">{{ $occupiedRooms }} / {{ $totalRooms }}</div>
                    <div class="gh-kpi-label">Rooms Occupied</div>
                    <div class="gh-kpi-delta text-success">
                        <i class="bi bi-arrow-up"></i> {{ $occupancyPercent }}% Occupancy
                    </div>
                </div>
            </div>
            <div class="gh-kpi-progress">
                <div class="gh-kpi-progress-bar" style="width: {{ min(100, $occupancyPercent) }}%; background: #1F5FA8;"></div>
            </div>
        </div>
    </div>

    <!-- Card 2: Total Bookings (This Month) -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="gh-kpi-card">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon green">
                    <i class="bi bi-calendar2-check-fill"></i>
                </div>
                <div>
                    <div class="gh-kpi-value">{{ number_format($bookingsThisMonth) }}</div>
                    <div class="gh-kpi-label">Total Bookings <span class="text-muted">(This Month)</span></div>
                    <div class="gh-kpi-delta {{ $bookingsDelta >= 0 ? 'text-success' : 'text-danger' }}">
                        <i class="bi {{ $bookingsDelta >= 0 ? 'bi-arrow-up' : 'bi-arrow-down' }}"></i>
                        {{ $bookingsDelta >= 0 ? '+' : '' }}{{ $bookingsDelta }}%
                    </div>
                </div>
            </div>
            <div class="gh-kpi-progress">
                <div class="gh-kpi-progress-bar" style="width: {{ min(100, max(15, $bookingsThisMonth * 5)) }}%; background: #1FA866;"></div>
            </div>
        </div>
    </div>

    <!-- Card 3: Total Revenue (This Month) -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="gh-kpi-card">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon amber">
                    <i class="bi bi-cash-coin"></i>
                </div>
                <div>
                    <div class="gh-kpi-value">{{ $currency }} {{ number_format($revenueThisMonth, 0) }}</div>
                    <div class="gh-kpi-label">Total Revenue <span class="text-muted">(This Month)</span></div>
                    <div class="gh-kpi-delta {{ $revenueDelta >= 0 ? 'text-success' : 'text-danger' }}">
                        <i class="bi {{ $revenueDelta >= 0 ? 'bi-arrow-up' : 'bi-arrow-down' }}"></i>
                        {{ $revenueDelta >= 0 ? '+' : '' }}{{ $revenueDelta }}%
                    </div>
                </div>
            </div>
            <div class="gh-kpi-progress">
                <div class="gh-kpi-progress-bar" style="width: {{ min(100, $revenueThisMonth > 0 ? 72 : 10) }}%; background: #E59838;"></div>
            </div>
        </div>
    </div>

    <!-- Card 4: Guest Rating -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="gh-kpi-card">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon purple">
                    <i class="bi bi-star-fill"></i>
                </div>
                <div>
                    <div class="gh-kpi-value">{{ number_format($guestRating, 1) }} / 5</div>
                    <div class="gh-kpi-label">Guest Rating <span class="text-muted">(Google Reviews)</span></div>
                    <div class="mt-1" style="color: #F59E0B; font-size: 0.9rem; letter-spacing: 1px;">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="bi {{ $guestRating >= $i - 0.3 ? 'bi-star-fill' : 'bi-star-half' }}"></i>
                        @endfor
                    </div>
                </div>
            </div>
            <div class="gh-kpi-progress">
                <div class="gh-kpi-progress-bar" style="width: {{ min(100, ($guestRating / 5) * 100) }}%; background: #F59E0B;"></div>
            </div>
        </div>
    </div>
</div>

<!-- Middle Row: Sales Overview | Room Status | Quick Actions -->
<div class="row g-3 mb-3">
    <!-- Sales Overview Line Chart -->
    <div class="col-12 col-lg-5 col-xl-5">
        <div class="gh-card h-100 d-flex flex-column">
            <div class="gh-card-header">
                <h3 class="gh-card-title">
                    <i class="bi bi-bar-chart-fill" style="color: var(--gh-navy);"></i>
                    <span>Sales Overview</span>
                </h3>
                <div class="gh-range-pills" id="salesRangeGroup">
                    <button type="button" class="gh-range-btn" data-range="7">7 Days</button>
                    <button type="button" class="gh-range-btn active" data-range="30">30 Days</button>
                    <button type="button" class="gh-range-btn" data-range="90">90 Days</button>
                </div>
            </div>
            <div class="p-3 flex-grow-1" style="min-height: 220px;">
                <canvas id="salesOverviewChart" height="175"></canvas>
            </div>
        </div>
    </div>

    <!-- Room Status Donut Chart -->
    <div class="col-12 col-md-6 col-lg-4 col-xl-4">
        <div class="gh-card h-100 d-flex flex-column">
            <div class="gh-card-header">
                <h3 class="gh-card-title">
                    <i class="bi bi-door-closed-fill" style="color: var(--gh-navy);"></i>
                    <span>Room Status</span>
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
                            <span><span class="gh-legend-dot" style="background: #1B9C5E;"></span>Occupied</span>
                            <strong>{{ $occupiedRooms }}</strong>
                        </div>
                        <div class="gh-legend-row">
                            <span><span class="gh-legend-dot" style="background: #2574D4;"></span>Available</span>
                            <strong>{{ $availableRooms }}</strong>
                        </div>
                        <div class="gh-legend-row">
                            <span><span class="gh-legend-dot" style="background: #F59E0B;"></span>Cleaning</span>
                            <strong>{{ $cleaningRooms }}</strong>
                        </div>
                        <div class="gh-legend-row">
                            <span><span class="gh-legend-dot" style="background: #94A3B8;"></span>Out of Order</span>
                            <strong>{{ $outOfOrderRooms }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="col-12 col-md-6 col-lg-3 col-xl-3">
        <div class="gh-card h-100 d-flex flex-column">
            <div class="gh-quick-header">
                <i class="bi bi-lightning-charge-fill"></i>
                <span>Quick Actions</span>
            </div>
            <div class="p-3 flex-grow-1 d-flex flex-column justify-content-center">
                <a href="{{ route('bookings.create') }}" class="gh-quick-btn">
                    <span><i class="bi bi-calendar-plus me-2 text-primary"></i>New Booking</span>
                    <i class="bi bi-chevron-right text-muted"></i>
                </a>
                <a href="{{ route('invoices.index') }}" class="gh-quick-btn">
                    <span><i class="bi bi-file-earmark-text me-2 text-primary"></i>Generate Invoice</span>
                    <i class="bi bi-chevron-right text-muted"></i>
                </a>
                <a href="{{ route('rooms.index') }}" class="gh-quick-btn">
                    <span><i class="bi bi-door-open me-2 text-primary"></i>Check Room Status</span>
                    <i class="bi bi-chevron-right text-muted"></i>
                </a>
                <a href="{{ route('reports.index') }}" class="gh-quick-btn">
                    <span><i class="bi bi-bar-chart-line me-2 text-primary"></i>View Reports</span>
                    <i class="bi bi-chevron-right text-muted"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Bottom Row: Recent Bookings | Today's Summary | Property Promo Card -->
<div class="row g-3">
    <!-- Recent Bookings -->
    <div class="col-12 col-lg-5 col-xl-5">
        <div class="gh-card h-100">
            <div class="gh-card-header">
                <h3 class="gh-card-title">
                    <i class="bi bi-calendar-week" style="color: var(--gh-navy);"></i>
                    <span>Recent Bookings</span>
                </h3>
                <a href="{{ route('bookings.index') }}" class="text-decoration-none fw-semibold small" style="color: var(--gh-navy);">
                    View All <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="table gh-table align-middle">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Booking ID</th>
                        <th>Guest Name</th>
                        <th>Room</th>
                        <th>Check-In</th>
                        <th>Check-Out</th>
                        <th>Status</th>
                        <th class="text-center">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($recentBookings as $index => $booking)
                        <tr>
                            <td class="text-muted">{{ $index + 1 }}</td>
                            <td class="fw-semibold" style="color: var(--gh-navy);">{{ $booking->booking_number }}</td>
                            <td>{{ $booking->guest?->full_name ?? 'N/A' }}</td>
                            <td>{{ $booking->room?->room_number ?? '-' }}</td>
                            <td>{{ $booking->check_in_date?->format('d-m-Y') }}</td>
                            <td>{{ $booking->check_out_date?->format('d-m-Y') }}</td>
                            <td>
                                <span class="gh-badge gh-badge-{{ $booking->status }}">
                                    {{ ucwords(str_replace('_', ' ', $booking->status)) }}
                                </span>
                            </td>
                            <td class="text-center">
                                <a href="{{ route('bookings.show', $booking) }}" class="btn btn-sm btn-light border-0 text-dark" title="View Booking">
                                    <i class="bi bi-eye-fill"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No bookings found yet.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Today's Summary -->
    <div class="col-12 col-md-6 col-lg-4 col-xl-4">
        <div class="gh-card h-100">
            <div class="gh-card-header">
                <h3 class="gh-card-title">
                    <i class="bi bi-sun-fill text-warning"></i>
                    <span>Today's Summary</span>
                </h3>
            </div>
            <div class="p-3">
                <div class="gh-summary-row">
                    <span class="gh-summary-label">
                        <i class="bi bi-box-arrow-in-right"></i> Check-Ins Today
                    </span>
                    <strong class="fs-6">{{ $checkInsToday }}</strong>
                </div>
                <div class="gh-summary-row">
                    <span class="gh-summary-label">
                        <i class="bi bi-box-arrow-right"></i> Check-Outs Today
                    </span>
                    <strong class="fs-6">{{ $checkOutsToday }}</strong>
                </div>
                <div class="gh-summary-row">
                    <span class="gh-summary-label">
                        <i class="bi bi-calendar-plus"></i> New Bookings
                    </span>
                    <strong class="fs-6">{{ $newBookingsToday }}</strong>
                </div>
                <div class="gh-summary-row">
                    <span class="gh-summary-label">
                        <i class="bi bi-credit-card-2-back"></i> Payments Received
                    </span>
                    <strong class="fs-6" style="color: var(--gh-navy-dark);">{{ $currency }} {{ number_format($paymentsToday, 0) }}</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Guest House Promotional Card -->
    <div class="col-12 col-md-6 col-lg-3 col-xl-3">
        <div class="gh-promo-card">
            <img src="{{ $promoImage }}" alt="Guest House Property" class="gh-promo-img">
            <div class="gh-promo-overlay">
                <div class="gh-promo-title">{{ $appSettings['promo_title'] ?? ($appSettings['guest_house_name'] ?? 'Karista Guest House') }}</div>
                <div class="gh-promo-desc">{{ $appSettings['promo_description'] ?? 'Luxury Rooms • 24/7 AC • Generator Backup | Secure & Fully Furnished' }}</div>
                <div class="gh-promo-pill">
                    <i class="bi bi-heart-fill text-warning me-1"></i>
                    {{ $appSettings['promo_badge_text'] ?? 'Thank you for choosing us!' }}
                </div>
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
    gradient.addColorStop(0, 'rgba(31, 84, 147, 0.22)');
    gradient.addColorStop(1, 'rgba(31, 84, 147, 0.01)');

    const salesChart = new Chart(salesCtx, {
        type: 'line',
        data: {
            labels: @json($salesOverview['labels']),
            datasets: [{
                label: 'Revenue (' + currencySymbol + ')',
                data: @json($salesOverview['values']),
                borderColor: '#1F5493',
                backgroundColor: gradient,
                borderWidth: 2.5,
                tension: 0.35,
                fill: true,
                pointRadius: 4,
                pointHoverRadius: 6,
                pointBackgroundColor: '#173F78',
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
                    ticks: { color: '#64748B', font: { size: 11 }, maxTicksLimit: 7 }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: '#E2E8F0', borderDash: [4, 4] },
                    ticks: {
                        color: '#64748B',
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

    // Dynamic range filter AJAX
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

    // Room Status Donut Chart
    const roomCtx = document.getElementById('roomStatusChart');
    new Chart(roomCtx, {
        type: 'doughnut',
        data: {
            labels: ['Occupied', 'Available', 'Cleaning', 'Out of Order'],
            datasets: [{
                data: [{{ $occupiedRooms }}, {{ $availableRooms }}, {{ $cleaningRooms }}, {{ $outOfOrderRooms }}],
                backgroundColor: ['#1B9C5E', '#2574D4', '#F59E0B', '#CBD5E1'],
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
