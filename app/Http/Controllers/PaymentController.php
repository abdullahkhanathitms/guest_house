<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\PaymentReceipt;
use App\Models\Refund;
use App\Models\Setting;
use App\Services\FinancialService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private readonly FinancialService $financialService
    ) {}

    public function index(Request $request): View
    {
        $query = Payment::with(['booking.room', 'guest', 'receipt', 'receivedBy'])->latest('payment_date');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('payment_number', 'like', "%{$search}%")
                    ->orWhereHas('booking', fn ($bq) => $bq->where('booking_number', 'like', "%{$search}%"))
                    ->orWhereHas('guest', fn ($gq) => $gq->where('full_name', 'like', "%{$search}%"));
            });
        }

        if ($method = $request->string('payment_method')->trim()->toString()) {
            $query->where('payment_method', $method);
        }

        if ($from = $request->input('from_date')) {
            $query->whereDate('payment_date', '>=', $from);
        }

        if ($to = $request->input('to_date')) {
            $query->whereDate('payment_date', '<=', $to);
        }

        $payments = $query->paginate(15)->withQueryString();

        $outstandingBookings = Booking::with(['guest', 'room'])
            ->where('status', '!=', 'cancelled')
            ->where('balance_amount', '>', 0)
            ->orderByDesc('id')
            ->get();

        $refunds = Refund::with(['booking', 'guest', 'processedBy'])->latest('refund_date')->limit(10)->get();

        $totals = [
            'all' => (float) Payment::query()->sum('amount'),
            'cash' => (float) Payment::query()->where('payment_method', 'cash')->sum('amount'),
            'digital' => (float) Payment::query()->whereIn('payment_method', ['bank_transfer', 'jazzcash', 'easypaisa'])->sum('amount'),
            'outstanding' => (float) Booking::query()->where('status', '!=', 'cancelled')->sum('balance_amount'),
        ];

        return view('payments.index', compact('payments', 'outstandingBookings', 'refunds', 'totals'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'booking_id' => ['required', 'exists:bookings,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_type' => ['required', 'in:advance,partial,full'],
            'payment_method' => ['required', 'in:cash,bank_transfer,jazzcash,easypaisa'],
            'payment_date' => ['nullable', 'date'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ]);

        $booking = Booking::findOrFail($validated['booking_id']);
        $payment = $this->financialService->recordPayment($booking, $validated);

        return redirect()->route('payments.receipt', $payment->receipt)
            ->with('success', "Payment {$payment->payment_number} recorded successfully.");
    }

    public function refund(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'booking_id' => ['required', 'exists:bookings,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,bank_transfer,jazzcash,easypaisa'],
            'reason' => ['required', 'string', 'max:500'],
            'reference_number' => ['nullable', 'string', 'max:100'],
        ]);

        $booking = Booking::findOrFail($validated['booking_id']);
        $refund = $this->financialService->recordRefund($booking, $validated);

        return back()->with('success', "Refund {$refund->refund_number} recorded successfully.");
    }

    public function receipt(PaymentReceipt $receipt): View
    {
        $receipt->increment('print_count');
        $receipt->load(['payment', 'booking.room', 'guest', 'receivedBy']);

        return view('payments.receipt', [
            'receipt' => $receipt,
            'isDuplicate' => $receipt->print_count > 1,
        ]);
    }

    public function receiptPdf(PaymentReceipt $receipt): Response
    {
        $receipt->increment('print_count');
        $receipt->load(['payment', 'booking.room', 'guest', 'receivedBy']);

        $pdf = Pdf::loadView('payments.receipt-pdf', [
            'receipt' => $receipt,
            'isDuplicate' => $receipt->print_count > 1,
            'appSettings' => Setting::getAllCached(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download($receipt->receipt_number.'.pdf');
    }
}
