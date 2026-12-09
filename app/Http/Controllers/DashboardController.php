<?php

namespace App\Http\Controllers;

use App\Models\Booking;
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

        // 1. Rooms & Room Status counts
        $totalRooms = Room::query()->where('is_active', true)->count();
        $occupiedRooms = Room::query()->where('is_active', true)->where('status', 'occupied')->count();
        $availableRooms = Room::query()->where('is_active', true)->whereIn('status', ['available', 'reserved'])->count();
        $cleaningRooms = Room::query()->where('is_active', true)->where('status', 'cleaning')->count();
        $outOfOrderRooms = Room::query()->where('is_active', true)->whereIn('status', ['maintenance', 'out_of_order'])->count();

        $occupancyPercent = $totalRooms > 0 ? (int) round(($occupiedRooms / $totalRooms) * 100) : 0;

        // 2. Bookings This Month & growth
        $bookingsThisMonth = Booking::query()
            ->where('status', '!=', 'cancelled')
            ->whereBetween('booking_date', [$monthStart, $monthEnd])
            ->count();

        $bookingsLastMonth = Booking::query()
            ->where('status', '!=', 'cancelled')
            ->whereBetween('booking_date', [$prevMonthStart, $prevMonthEnd])
            ->count();

        $bookingsDelta = $this->percentDelta($bookingsThisMonth, $bookingsLastMonth);

        // 3. Revenue This Month (payments minus refunds) & growth
        $revenueThisMonth = (float) Payment::query()
            ->whereBetween(DB::raw('DATE(payment_date)'), [$monthStart, $monthEnd])
            ->sum('amount');

        $revenueLastMonth = (float) Payment::query()
            ->whereBetween(DB::raw('DATE(payment_date)'), [$prevMonthStart, $prevMonthEnd])
            ->sum('amount');

        $revenueDelta = $this->percentDelta($revenueThisMonth, $revenueLastMonth);

        // 4. Guest rating from settings
        $guestRating = (float) Setting::getValue('guest_rating', 4.8);

        // 5. Recent Bookings (latest 5)
        $recentBookings = Booking::with(['guest', 'room'])
            ->latest('id')
            ->limit(5)
            ->get();

        // 6. Today's Summary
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

        // 7. Initial 30-day Sales Overview series
        $salesOverview = $this->buildSalesSeries(30);

        return view('dashboard', [
            'totalRooms' => $totalRooms,
            'occupiedRooms' => $occupiedRooms,
            'availableRooms' => $availableRooms,
            'cleaningRooms' => $cleaningRooms,
            'outOfOrderRooms' => $outOfOrderRooms,
            'occupancyPercent' => $occupancyPercent,
            'bookingsThisMonth' => $bookingsThisMonth,
            'bookingsDelta' => $bookingsDelta,
            'revenueThisMonth' => $revenueThisMonth,
            'revenueDelta' => $revenueDelta,
            'guestRating' => $guestRating,
            'recentBookings' => $recentBookings,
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
     * @return array{labels: array<int, string>, values: array<int, float>}
     */
    private function buildSalesSeries(int $days): array
    {
        $start = now()->subDays($days - 1)->startOfDay();
        $end = now()->endOfDay();

        $dailyTotals = Payment::query()
            ->selectRaw('DATE(payment_date) as pay_day, SUM(amount) as total')
            ->whereBetween('payment_date', [$start, $end])
            ->groupBy('pay_day')
            ->pluck('total', 'pay_day');

        $labels = [];
        $values = [];

        if ($days <= 14) {
            for ($i = $days - 1; $i >= 0; $i--) {
                $date = now()->subDays($i);
                $labels[] = $date->format('M j');
                $values[] = (float) ($dailyTotals[$date->toDateString()] ?? 0);
            }
        } else {
            // Group into crisp 2-day or 6-day buckets so the line chart mirrors the clean curve density
            $bucketSize = $days === 30 ? 2 : 6;
            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                $bucketEnd = $cursor->copy()->addDays($bucketSize - 1);
                if ($bucketEnd->gt($end)) {
                    $bucketEnd = $end->copy();
                }

                $sum = 0.0;
                $d = $cursor->copy();
                while ($d->lte($bucketEnd)) {
                    $sum += (float) ($dailyTotals[$d->toDateString()] ?? 0);
                    $d->addDay();
                }

                $labels[] = $cursor->format('M j');
                $values[] = round($sum, 2);
                $cursor->addDays($bucketSize);
            }
        }

        return [
            'labels' => $labels,
            'values' => $values,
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
