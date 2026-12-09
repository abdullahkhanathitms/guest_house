<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Setting;
use App\Services\BookingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService
    ) {}

    public function index(Request $request): View
    {
        $query = Invoice::with(['booking.room', 'guest'])->latest('id');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('booking', fn ($bq) => $bq->where('booking_number', 'like', "%{$search}%"))
                    ->orWhereHas('guest', fn ($gq) => $gq->where('full_name', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->string('payment_status')->trim()->toString()) {
            $query->where('payment_status', $status);
        }

        $invoices = $query->paginate(15)->withQueryString();
        $bookingsWithoutInvoice = Booking::with(['guest', 'room'])
            ->whereDoesntHave('invoices')
            ->where('status', '!=', 'cancelled')
            ->latest('id')
            ->get();

        return view('invoices.index', compact('invoices', 'bookingsWithoutInvoice'));
    }

    public function generateFromBooking(Request $request, Booking $booking): RedirectResponse
    {
        $invoice = $this->bookingService->generateOrRefreshInvoice($booking, $request->input('notes'));

        return redirect()->route('invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->invoice_number} generated/updated.");
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['booking.room.roomType', 'booking.payments', 'guest', 'items', 'generatedBy']);

        return view('invoices.show', compact('invoice'));
    }

    public function print(Invoice $invoice): View
    {
        $invoice->increment('print_count');
        $invoice->load(['booking.room.roomType', 'guest', 'items', 'generatedBy']);

        return view('invoices.print', [
            'invoice' => $invoice,
            'isDuplicate' => $invoice->print_count > 1,
        ]);
    }

    public function pdf(Invoice $invoice): Response
    {
        $invoice->increment('print_count');
        $invoice->load(['booking.room.roomType', 'guest', 'items', 'generatedBy']);

        $pdf = Pdf::loadView('invoices.pdf', [
            'invoice' => $invoice,
            'isDuplicate' => $invoice->print_count > 1,
            'appSettings' => Setting::getAllCached(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download($invoice->invoice_number.'.pdf');
    }
}
