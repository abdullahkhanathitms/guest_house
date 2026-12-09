<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\CashSession;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Guest;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Room;
use App\Models\SalaryPayment;
use App\Models\Setting;
use App\Services\ExcelExportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ExcelExportService $excelExportService
    ) {}

    public function index(Request $request): View
    {
        $data = $this->buildReportData($request);

        return view('reports.index', $data);
    }

    public function pdf(Request $request): Response
    {
        $data = $this->buildReportData($request);
        $data['appSettings'] = Setting::getAllCached();

        $pdf = Pdf::loadView('reports.pdf', $data)->setPaper('a4', 'landscape');

        return $pdf->download('report-'.$data['reportType'].'-'.now()->format('Ymd').'.pdf');
    }

    public function excel(Request $request): StreamedResponse
    {
        $data = $this->buildReportData($request);

        return $this->excelExportService->download(
            'report-'.$data['reportType'].'-'.now()->format('Ymd').'.xlsx',
            $data['reportTitle'],
            $data['tableHeaders'],
            $data['tableRows']
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReportData(Request $request): array
    {
        $reportType = $request->input('type', 'revenue_daily');
        $fromDate = $request->input('from_date', now()->startOfMonth()->toDateString());
        $toDate = $request->input('to_date', now()->toDateString());
        $roomId = $request->input('room_id');
        $guestId = $request->input('guest_id');
        $paymentMethod = $request->input('payment_method');
        $categoryId = $request->input('expense_category_id');
        $search = $request->string('search')->trim()->toString();

        $from = Carbon::parse($fromDate)->startOfDay();
        $to = Carbon::parse($toDate)->endOfDay();

        // Core financial summary across selected range (avoiding double counting)
        $recognizedRevenue = (float) Booking::query()
            ->whereIn('status', ['checked_in', 'checked_out'])
            ->whereBetween('check_in_date', [$fromDate, $toDate])
            ->when($roomId, fn ($q) => $q->where('room_id', $roomId))
            ->when($guestId, fn ($q) => $q->where('guest_id', $guestId))
            ->sum('total_amount');

        $actualCollections = (float) Payment::query()
            ->whereBetween('payment_date', [$from, $to])
            ->when($paymentMethod, fn ($q) => $q->where('payment_method', $paymentMethod))
            ->when($guestId, fn ($q) => $q->where('guest_id', $guestId))
            ->when($roomId, fn ($q) => $q->whereHas('booking', fn ($bq) => $bq->where('room_id', $roomId)))
            ->sum('amount');

        $totalRefunds = (float) Refund::query()
            ->whereBetween('refund_date', [$from, $to])
            ->sum('amount');

        $totalExpenses = (float) Expense::query()
            ->whereBetween('expense_date', [$fromDate, $toDate])
            ->when($categoryId, fn ($q) => $q->where('expense_category_id', $categoryId))
            ->when($paymentMethod, fn ($q) => $q->where('payment_method', $paymentMethod))
            ->sum('amount');

        $netProfit = round($recognizedRevenue - $totalExpenses, 2);
        $outstandingTotal = (float) Booking::query()
            ->where('status', '!=', 'cancelled')
            ->when($roomId, fn ($q) => $q->where('room_id', $roomId))
            ->when($guestId, fn ($q) => $q->where('guest_id', $guestId))
            ->sum('balance_amount');

        $advanceTotal = (float) Payment::query()
            ->where('payment_type', 'advance')
            ->whereBetween('payment_date', [$from, $to])
            ->sum('amount');

        $headers = [];
        $rows = [];
        $title = 'Revenue & Financial Report';

        switch ($reportType) {
            case 'revenue_weekly':
            case 'revenue_monthly':
            case 'revenue_yearly':
            case 'revenue_daily':
                $format = match ($reportType) {
                    'revenue_monthly' => 'Y-m',
                    'revenue_yearly' => 'Y',
                    default => 'Y-m-d',
                };
                $title = match ($reportType) {
                    'revenue_weekly' => 'Weekly Revenue Report',
                    'revenue_monthly' => 'Monthly Revenue Report',
                    'revenue_yearly' => 'Yearly Revenue Report',
                    default => 'Daily Revenue Report',
                };

                $payments = Payment::query()
                    ->whereBetween('payment_date', [$from, $to])
                    ->when($paymentMethod, fn ($q) => $q->where('payment_method', $paymentMethod))
                    ->get()
                    ->groupBy(function (Payment $p) use ($format, $reportType): string {
                        if ($reportType === 'revenue_weekly') {
                            return $p->payment_date->format('Y').' - Week '.$p->payment_date->format('W');
                        }

                        return $p->payment_date->format($format);
                    });

                $expensesGrouped = Expense::query()
                    ->whereBetween('expense_date', [$fromDate, $toDate])
                    ->get()
                    ->groupBy(function (Expense $e) use ($format, $reportType): string {
                        if ($reportType === 'revenue_weekly') {
                            return $e->expense_date->format('Y').' - Week '.$e->expense_date->format('W');
                        }

                        return $e->expense_date->format($format);
                    });

                $periods = $payments->keys()->merge($expensesGrouped->keys())->unique()->sort()->values();
                $headers = ['Period', 'Transactions', 'Collections', 'Expenses', 'Net Cash Flow'];
                foreach ($periods as $period) {
                    $pGroup = $payments->get($period, collect());
                    $eGroup = $expensesGrouped->get($period, collect());
                    $col = (float) $pGroup->sum('amount');
                    $exp = (float) $eGroup->sum('amount');
                    $rows[] = [
                        $period,
                        $pGroup->count(),
                        number_format($col, 2),
                        number_format($exp, 2),
                        number_format($col - $exp, 2),
                    ];
                }
                break;

            case 'room_wise':
                $title = 'Room-Wise Revenue Report';
                $headers = ['Room No.', 'Room Name', 'Type', 'Bookings', 'Nights Sold', 'Billed Amount', 'Collected', 'Balance'];
                $rooms = Room::with('roomType')->orderBy('room_number')->get();
                foreach ($rooms as $room) {
                    $bQuery = Booking::query()
                        ->where('room_id', $room->id)
                        ->where('status', '!=', 'cancelled')
                        ->whereBetween('check_in_date', [$fromDate, $toDate]);
                    $rows[] = [
                        $room->room_number,
                        $room->room_name,
                        $room->roomType?->name ?? '-',
                        $bQuery->count(),
                        (int) (clone $bQuery)->sum('nights'),
                        number_format((float) (clone $bQuery)->sum('total_amount'), 2),
                        number_format((float) (clone $bQuery)->sum('paid_amount'), 2),
                        number_format((float) (clone $bQuery)->sum('balance_amount'), 2),
                    ];
                }
                break;

            case 'occupancy':
                $title = 'Room Occupancy Report';
                $totalPeriodDays = max(1, (int) Carbon::parse($fromDate)->diffInDays(Carbon::parse($toDate)) + 1);
                $headers = ['Room No.', 'Room Name', 'Status', 'Occupied Nights', 'Available Nights', 'Occupancy %'];
                $rooms = Room::query()->where('is_active', true)->orderBy('room_number')->get();
                foreach ($rooms as $room) {
                    $nights = (int) Booking::query()
                        ->where('room_id', $room->id)
                        ->whereIn('status', ['checked_in', 'checked_out'])
                        ->whereBetween('check_in_date', [$fromDate, $toDate])
                        ->sum('nights');
                    $occPct = min(100, round(($nights / $totalPeriodDays) * 100, 1));
                    $rows[] = [
                        $room->room_number,
                        $room->room_name,
                        ucwords(str_replace('_', ' ', $room->status)),
                        $nights,
                        max(0, $totalPeriodDays - $nights),
                        $occPct.'%',
                    ];
                }
                break;

            case 'bookings':
            case 'checkin_register':
            case 'checkout_register':
            case 'guest_history':
                $title = match ($reportType) {
                    'checkin_register' => 'Check-In Register',
                    'checkout_register' => 'Check-Out Register',
                    'guest_history' => 'Guest Booking History Report',
                    default => 'Booking Report',
                };
                $headers = ['Booking ID', 'Guest Name', 'Phone', 'Room', 'Check-In', 'Check-Out', 'Nights', 'Total', 'Paid', 'Balance', 'Status'];
                $bQuery = Booking::with(['guest', 'room'])
                    ->when($roomId, fn ($q) => $q->where('room_id', $roomId))
                    ->when($guestId, fn ($q) => $q->where('guest_id', $guestId))
                    ->when($search, fn ($q) => $q->where('booking_number', 'like', "%{$search}%")
                        ->orWhereHas('guest', fn ($gq) => $gq->where('full_name', 'like', "%{$search}%")));

                if ($reportType === 'checkin_register') {
                    $bQuery->whereBetween('check_in_date', [$fromDate, $toDate])->whereIn('status', ['checked_in', 'checked_out']);
                } elseif ($reportType === 'checkout_register') {
                    $bQuery->whereBetween('check_out_date', [$fromDate, $toDate])->where('status', 'checked_out');
                } else {
                    $bQuery->whereBetween('booking_date', [$fromDate, $toDate]);
                }

                foreach ($bQuery->latest('id')->get() as $b) {
                    $rows[] = [
                        $b->booking_number,
                        $b->guest?->full_name ?? '-',
                        $b->guest?->phone ?? '-',
                        $b->room?->room_number ?? '-',
                        $b->check_in_date?->format('d-m-Y'),
                        $b->check_out_date?->format('d-m-Y'),
                        $b->nights,
                        number_format((float) $b->total_amount, 2),
                        number_format((float) $b->paid_amount, 2),
                        number_format((float) $b->balance_amount, 2),
                        ucwords(str_replace('_', ' ', $b->status)),
                    ];
                }
                break;

            case 'advance':
                $title = 'Advance Payment Report';
                $headers = ['Payment No.', 'Date', 'Booking ID', 'Guest', 'Method', 'Amount'];
                $items = Payment::with(['booking', 'guest'])
                    ->where('payment_type', 'advance')
                    ->whereBetween('payment_date', [$from, $to])
                    ->latest('payment_date')
                    ->get();
                foreach ($items as $p) {
                    $rows[] = [
                        $p->payment_number,
                        $p->payment_date?->format('d-m-Y h:i A'),
                        $p->booking?->booking_number ?? '-',
                        $p->guest?->full_name ?? '-',
                        ucwords(str_replace('_', ' ', $p->payment_method)),
                        number_format((float) $p->amount, 2),
                    ];
                }
                break;

            case 'outstanding':
                $title = 'Outstanding Balance Report';
                $headers = ['Booking ID', 'Guest Name', 'Phone', 'Room', 'Check-Out', 'Total Amount', 'Paid', 'Remaining Balance'];
                $items = Booking::with(['guest', 'room'])
                    ->where('status', '!=', 'cancelled')
                    ->where('balance_amount', '>', 0)
                    ->orderByDesc('balance_amount')
                    ->get();
                foreach ($items as $b) {
                    $rows[] = [
                        $b->booking_number,
                        $b->guest?->full_name ?? '-',
                        $b->guest?->phone ?? '-',
                        $b->room?->room_number ?? '-',
                        $b->check_out_date?->format('d-m-Y'),
                        number_format((float) $b->total_amount, 2),
                        number_format((float) $b->paid_amount, 2),
                        number_format((float) $b->balance_amount, 2),
                    ];
                }
                break;

            case 'payment_methods':
                $title = 'Payment Method Report';
                $headers = ['Payment Method', 'Transactions', 'Total Collected'];
                $grouped = Payment::query()
                    ->select('payment_method', DB::raw('COUNT(*) as tx_count'), DB::raw('SUM(amount) as total_amount'))
                    ->whereBetween('payment_date', [$from, $to])
                    ->groupBy('payment_method')
                    ->get();
                foreach ($grouped as $g) {
                    $rows[] = [
                        ucwords(str_replace('_', ' ', $g->payment_method)),
                        $g->tx_count,
                        number_format((float) $g->total_amount, 2),
                    ];
                }
                break;

            case 'expenses':
                $title = 'Expense Report';
                $headers = ['Expense ID', 'Date', 'Category', 'Title', 'Paid To', 'Method', 'Amount'];
                $items = Expense::with('category')
                    ->whereBetween('expense_date', [$fromDate, $toDate])
                    ->when($categoryId, fn ($q) => $q->where('expense_category_id', $categoryId))
                    ->when($paymentMethod, fn ($q) => $q->where('payment_method', $paymentMethod))
                    ->latest('expense_date')
                    ->get();
                foreach ($items as $e) {
                    $rows[] = [
                        $e->expense_number,
                        $e->expense_date?->format('d-m-Y'),
                        $e->category?->name ?? '-',
                        $e->title,
                        $e->paid_to ?? '-',
                        ucwords(str_replace('_', ' ', $e->payment_method)),
                        number_format((float) $e->amount, 2),
                    ];
                }
                break;

            case 'expense_categories':
                $title = 'Expense Category Summary Report';
                $headers = ['Category', 'Entries', 'Total Amount'];
                $categories = ExpenseCategory::with(['expenses' => fn ($q) => $q->whereBetween('expense_date', [$fromDate, $toDate])])->get();
                foreach ($categories as $cat) {
                    $rows[] = [
                        $cat->name,
                        $cat->expenses->count(),
                        number_format((float) $cat->expenses->sum('amount'), 2),
                    ];
                }
                break;

            case 'cash':
                $title = 'Cash Opening & Closing Report';
                $headers = ['Session No.', 'Date', 'Cashier', 'Opening', 'Cash In', 'Expenses', 'Refunds', 'Expected', 'Actual', 'Diff', 'Status'];
                $sessions = CashSession::with('cashier')
                    ->whereBetween('session_date', [$fromDate, $toDate])
                    ->latest('session_date')
                    ->get();
                foreach ($sessions as $s) {
                    $rows[] = [
                        $s->session_number,
                        $s->session_date?->format('d-m-Y'),
                        $s->cashier?->name ?? '-',
                        number_format((float) $s->opening_cash, 2),
                        number_format((float) $s->total_cash_received, 2),
                        number_format((float) $s->total_cash_expenses, 2),
                        number_format((float) $s->total_cash_refunds, 2),
                        number_format((float) $s->expected_closing_cash, 2),
                        $s->actual_closing_cash !== null ? number_format((float) $s->actual_closing_cash, 2) : '-',
                        $s->cash_difference !== null ? number_format((float) $s->cash_difference, 2) : '-',
                        ucfirst($s->status),
                    ];
                }
                break;

            case 'salary':
                $title = 'Staff Salary Report';
                $headers = ['Payment No.', 'Date', 'Employee', 'Designation', 'Type', 'Method', 'Amount'];
                $items = SalaryPayment::with('staff')
                    ->whereBetween('payment_date', [$fromDate, $toDate])
                    ->latest('payment_date')
                    ->get();
                foreach ($items as $sp) {
                    $rows[] = [
                        $sp->payment_number,
                        $sp->payment_date?->format('d-m-Y'),
                        $sp->staff?->full_name ?? '-',
                        $sp->staff?->designation ?? '-',
                        ucfirst($sp->payment_type),
                        ucwords(str_replace('_', ' ', $sp->payment_method)),
                        number_format((float) $sp->amount, 2),
                    ];
                }
                break;
        }

        return [
            'reportType' => $reportType,
            'reportTitle' => $title,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'recognizedRevenue' => $recognizedRevenue,
            'actualCollections' => $actualCollections,
            'totalRefunds' => $totalRefunds,
            'totalExpenses' => $totalExpenses,
            'netProfit' => $netProfit,
            'outstandingTotal' => $outstandingTotal,
            'advanceTotal' => $advanceTotal,
            'tableHeaders' => $headers,
            'tableRows' => $rows,
            'rooms' => Room::query()->orderBy('room_number')->get(),
            'guests' => Guest::query()->orderBy('full_name')->get(),
            'categories' => ExpenseCategory::query()->orderBy('name')->get(),
        ];
    }
}
