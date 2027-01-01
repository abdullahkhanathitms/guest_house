<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Guest;
use App\Models\Hotel;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $prevMonthStart = now()->subMonthNoOverflow()->startOfMonth()->toDateString();
        $prevMonthEnd = now()->subMonthNoOverflow()->endOfMonth()->toDateString();

        // 1. Hotels & Rooms overview
        $totalHotels = Hotel::query()->where('status', 'active')->count();
        $totalRooms = Room::query()->where('is_active', true)->count();
        $occupiedRooms = Room::query()->where('is_active', true)->where('status', 'occupied')->count();
        $availableRooms = Room::query()->where('is_active', true)->whereIn('status', ['available', 'reserved'])->count();
        $cleaningRooms = Room::query()->where('is_active', true)->where('status', 'cleaning')->count();
        $outOfOrderRooms = Room::query()->where('is_active', true)->whereIn('status', ['maintenance', 'out_of_order'])->count();
        $occupancyPercent = $totalRooms > 0 ? (int) round(($occupiedRooms / $totalRooms) * 100) : 0;

        // 2. Bookings & Guests
        $totalBookings = Booking::query()->where('status', '!=', 'cancelled')->count();
        $totalGuests = Guest::query()->count();

        $bookingsThisMonth = Booking::query()
            ->where('status', '!=', 'cancelled')
            ->whereBetween('booking_date', [$monthStart, $monthEnd])
            ->count();

        $bookingsLastMonth = Booking::query()
            ->where('status', '!=', 'cancelled')
            ->whereBetween('booking_date', [$prevMonthStart, $prevMonthEnd])
            ->count();

        $bookingsDelta = $this->percentDelta($bookingsThisMonth, $bookingsLastMonth);

        // 3. Today's check-ins & check-outs
        $checkInsToday = Booking::query()
            ->where('status', 'checked_in')
            ->where(function ($q) use ($today): void {
                $q->whereDate('actual_check_in_at', $today)
                    ->orWhereDate('check_in_date', $today);
            })
            ->count();

        $checkOutsToday = Booking::query()
            ->where('status', 'checked_out')
            ->where(function ($q) use ($today): void {
                $q->whereDate('actual_check_out_at', $today)
                    ->orWhereDate('check_out_date', $today);
            })
            ->count();

        $newBookingsToday = Booking::query()
            ->where('status', '!=', 'cancelled')
            ->whereDate('booking_date', $today)
            ->count();

        $paymentsToday = (float) Payment::query()
            ->whereDate('payment_date', $today)
            ->sum('amount');

        // 4. Real Financial Ledger & Booking totals (no double counting)
        $ledgerOpening = (float) LedgerAccount::query()->where('is_active', true)->sum('opening_balance');
        $ledgerReceived = (float) LedgerEntry::query()->sum('amount_received');
        $ledgerReceivable = (float) LedgerEntry::query()->sum('receivable_amount');

        $unlinkedBookingsReceivable = (float) Booking::query()
            ->where('status', '!=', 'cancelled')
            ->whereDoesntHave('ledgerEntries')
            ->sum('total_amount');
        $unlinkedBookingsReceived = (float) Booking::query()
            ->where('status', '!=', 'cancelled')
            ->whereDoesntHave('ledgerEntries')
            ->sum('paid_amount');

        $totalAmountReceived = round($ledgerReceived + $unlinkedBookingsReceived, 2);
        $totalReceivable = round($ledgerReceivable + $unlinkedBookingsReceivable, 2);
        $currentNetBalance = round($ledgerOpening + $totalReceivable - $totalAmountReceived, 2);

        $revenueThisMonth = (float) Payment::query()
            ->whereBetween(DB::raw('DATE(payment_date)'), [$monthStart, $monthEnd])
            ->sum('amount');

        $revenueLastMonth = (float) Payment::query()
            ->whereBetween(DB::raw('DATE(payment_date)'), [$prevMonthStart, $prevMonthEnd])
            ->sum('amount');

        $revenueDelta = $this->percentDelta($revenueThisMonth, $revenueLastMonth);
        $guestRating = (float) Setting::getValue('guest_rating', 4.9);

        // 5. Recent Bookings & Upcoming Check-Ins / Check-Outs
        $recentBookings = Booking::with(['guest', 'room', 'hotel'])
            ->latest('id')
            ->limit(6)
            ->get();

        $upcomingCheckIns = Booking::with(['guest', 'room', 'hotel'])
            ->where('status', 'reserved')
            ->whereDate('check_in_date', '>=', $today)
            ->orderBy('check_in_date')
            ->limit(5)
            ->get();

        $upcomingCheckOuts = Booking::with(['guest', 'room', 'hotel'])
            ->where('status', 'checked_in')
            ->whereDate('check_out_date', '>=', $today)
            ->orderBy('check_out_date')
            ->limit(5)
            ->get();

        // 6. Recent Financial Transactions & Hotel Occupancy Overview
        $recentLedgerEntries = LedgerEntry::with(['hotel', 'ledgerAccount'])
            ->latest('entry_date')
            ->latest('id')
            ->limit(6)
            ->get();

        $hotelsOverview = Hotel::query()
            ->withCount([
                'rooms as total_rooms_count' => fn ($q) => $q->where('is_active', true),
                'rooms as occupied_rooms_count' => fn ($q) => $q->where('is_active', true)->where('status', 'occupied'),
                'rooms as available_rooms_count' => fn ($q) => $q->where('is_active', true)->whereIn('status', ['available', 'reserved']),
                'bookings as active_bookings_count' => fn ($q) => $q->whereIn('status', ['reserved', 'checked_in']),
            ])
            ->orderBy('name')
            ->limit(6)
            ->get();

        // 7. Initial 30-day Booking & Revenue Overview series
        $salesOverview = $this->buildSalesSeries(30);

        return view('dashboard', [
            'totalHotels' => $totalHotels,
            'totalRooms' => $totalRooms,
            'occupiedRooms' => $occupiedRooms,
            'availableRooms' => $availableRooms,
            'cleaningRooms' => $cleaningRooms,
            'outOfOrderRooms' => $outOfOrderRooms,
            'occupancyPercent' => $occupancyPercent,
            'totalBookings' => $totalBookings,
            'totalGuests' => $totalGuests,
            'bookingsThisMonth' => $bookingsThisMonth,
            'bookingsDelta' => $bookingsDelta,
            'totalAmountReceived' => $totalAmountReceived,
            'totalReceivable' => $totalReceivable,
            'currentNetBalance' => $currentNetBalance,
            'revenueThisMonth' => $revenueThisMonth,
            'revenueDelta' => $revenueDelta,
            'guestRating' => $guestRating,
            'recentBookings' => $recentBookings,
            'upcomingCheckIns' => $upcomingCheckIns,
            'upcomingCheckOuts' => $upcomingCheckOuts,
            'recentLedgerEntries' => $recentLedgerEntries,
            'hotelsOverview' => $hotelsOverview,
            'checkInsToday' => $checkInsToday,
            'checkOutsToday' => $checkOutsToday,
            'newBookingsToday' => $newBookingsToday,
            'paymentsToday' => $paymentsToday,
            'salesOverview' => $salesOverview,
        ]);
    }

    public function salesOverview(Request $request): JsonResponse
    {
        $range = (int) $request->input('range', 30);
        if (! in_array($range, [7, 30, 90], true)) {
            $range = 30;
        }

        return response()->json($this->buildSalesSeries($range));
    }

    /**
     * @return array{labels: array<int, string>, values: array<int, float>, bookings: array<int, int>}
     */
    private function buildSalesSeries(int $days): array
    {
        $start = now()->subDays($days - 1)->startOfDay();
        $end = now()->endOfDay();

        $dailyLedgerReceivable = LedgerEntry::query()
            ->selectRaw('DATE(entry_date) as tx_day, SUM(receivable_amount) as total')
            ->whereBetween('entry_date', [$start->toDateString(), $end->toDateString()])
            ->groupBy('tx_day')
            ->pluck('total', 'tx_day');

        $dailyPayments = Payment::query()
            ->selectRaw('DATE(payment_date) as pay_day, SUM(amount) as total')
            ->whereBetween('payment_date', [$start, $end])
            ->groupBy('pay_day')
            ->pluck('total', 'pay_day');

        $dailyBookings = Booking::query()
            ->selectRaw('DATE(booking_date) as bk_day, COUNT(*) as cnt')
            ->where('status', '!=', 'cancelled')
            ->whereBetween('booking_date', [$start->toDateString(), $end->toDateString()])
            ->groupBy('bk_day')
            ->pluck('cnt', 'bk_day');

        $labels = [];
        $values = [];
        $bookings = [];

        if ($days <= 14) {
            for ($i = $days - 1; $i >= 0; $i--) {
                $date = now()->subDays($i);
                $ds = $date->toDateString();
                $labels[] = $date->format('d-M');
                $val = (float) ($dailyLedgerReceivable[$ds] ?? 0) ?: (float) ($dailyPayments[$ds] ?? 0);
                $values[] = round($val, 2);
                $bookings[] = (int) ($dailyBookings[$ds] ?? 0);
            }
        } else {
            $bucketSize = $days === 30 ? 2 : 6;
            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                $bucketEnd = $cursor->copy()->addDays($bucketSize - 1);
                if ($bucketEnd->gt($end)) {
                    $bucketEnd = $end->copy();
                }

                $sum = 0.0;
                $bkCount = 0;
                $d = $cursor->copy();
                while ($d->lte($bucketEnd)) {
                    $ds = $d->toDateString();
                    $dayAmt = (float) ($dailyLedgerReceivable[$ds] ?? 0) ?: (float) ($dailyPayments[$ds] ?? 0);
                    $sum += $dayAmt;
                    $bkCount += (int) ($dailyBookings[$ds] ?? 0);
                    $d->addDay();
                }

                $labels[] = $cursor->format('d-M');
                $values[] = round($sum, 2);
                $bookings[] = $bkCount;
                $cursor->addDays($bucketSize);
            }
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'bookings' => $bookings,
        ];
    }

    private function percentDelta(float|int $current, float|int $previous): int
    {
        if ($previous <= 0) {
            return $current > 0 ? 100 : 0;
        }

        return (int) round((($current - $previous) / $previous) * 100);
    }
}
