<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingCharge;
use App\Models\BookingService as BookingServiceItem;
use App\Models\Guest;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Setting;
use App\Services\BookingService;
use App\Services\NumberSequenceService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService
    ) {}

    public function index(Request $request): View
    {
        $query = Booking::with(['guest', 'room.roomType'])->latest('id');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('booking_number', 'like', "%{$search}%")
                    ->orWhereHas('guest', function ($gq) use ($search): void {
                        $gq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('cnic', 'like', "%{$search}%");
                    })
                    ->orWhereHas('room', fn ($rq) => $rq->where('room_number', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->string('status')->trim()->toString()) {
            $query->where('status', $status);
        }

        if ($from = $request->input('from_date')) {
            $query->whereDate('check_in_date', '>=', $from);
        }

        if ($to = $request->input('to_date')) {
            $query->whereDate('check_in_date', '<=', $to);
        }

        $bookings = $query->paginate(15)->withQueryString();

        $stats = [
            'reserved' => Booking::query()->where('status', 'reserved')->count(),
            'checked_in' => Booking::query()->where('status', 'checked_in')->count(),
            'checked_out' => Booking::query()->where('status', 'checked_out')->count(),
            'cancelled' => Booking::query()->where('status', 'cancelled')->count(),
        ];

        return view('bookings.index', compact('bookings', 'stats'));
    }

    public function create(Request $request): View
    {
        $guests = Guest::query()->orderBy('full_name')->get();
        $roomTypes = RoomType::query()->where('is_active', true)->get();
        $rooms = Room::with('roomType')->where('is_active', true)->orderBy('room_number')->get();

        return view('bookings.create', [
            'guests' => $guests,
            'roomTypes' => $roomTypes,
            'rooms' => $rooms,
            'selectedRoomId' => $request->query('room_id'),
            'selectedGuestId' => $request->query('guest_id'),
            'defaultTax' => (float) Setting::getValue('tax_percentage', 0),
            'defaultExtraBed' => (float) Setting::getValue('extra_bed_default_charge', 1500),
            'nextBookingNumber' => NumberSequenceService::nextBookingNumber(),
        ]);
    }

    public function availableRooms(Request $request): JsonResponse
    {
        $checkIn = Carbon::parse($request->input('check_in_date', now()->toDateString()))->startOfDay();
        $checkOut = Carbon::parse($request->input('check_out_date', now()->addDay()->toDateString()))->startOfDay();

        $rooms = Room::with('roomType')
            ->where('is_active', true)
            ->orderBy('room_number')
            ->get()
            ->map(function (Room $room) use ($checkIn, $checkOut): array {
                return [
                    'id' => $room->id,
                    'room_number' => $room->room_number,
                    'room_name' => $room->room_name,
                    'room_type_id' => $room->room_type_id,
                    'room_type_name' => $room->roomType?->name,
                    'price' => $room->effective_price,
                    'extra_bed_price' => (float) $room->extra_bed_price,
                    'capacity' => $room->capacity,
                    'available' => $checkOut->gt($checkIn) && $room->isAvailableForDates($checkIn, $checkOut),
                ];
            });

        return response()->json(['rooms' => $rooms]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'guest_mode' => ['nullable', 'in:existing,new'],
            'guest_id' => ['nullable', 'exists:guests,id'],
            'new_guest_name' => ['required_if:guest_mode,new', 'nullable', 'string', 'max:255'],
            'new_guest_father' => ['nullable', 'string', 'max:255'],
            'new_guest_phone' => ['required_if:guest_mode,new', 'nullable', 'string', 'max:30'],
            'new_guest_cnic' => ['nullable', 'string', 'max:30'],
            'new_guest_address' => ['nullable', 'string', 'max:500'],
            'booking_type' => ['required', 'in:advance,walk_in'],
            'booking_date' => ['required', 'date'],
            'room_id' => ['required', 'exists:rooms,id'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'adults' => ['required', 'integer', 'min:1', 'max:20'],
            'children' => ['nullable', 'integer', 'min:0', 'max:20'],
            'room_price_per_night' => ['required', 'numeric', 'min:0'],
            'extra_beds' => ['nullable', 'integer', 'min:0', 'max:10'],
            'extra_bed_charges' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'advance_payment' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'in:cash,bank_transfer,jazzcash,easypaisa'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'additional_guest_ids' => ['nullable', 'array'],
            'additional_guest_ids.*' => ['exists:guests,id'],
            'services' => ['nullable', 'array'],
            'notes' => ['nullable', 'string'],
        ]);

        if (($validated['guest_mode'] ?? 'existing') === 'new') {
            $guest = Guest::create([
                'guest_code' => NumberSequenceService::nextGuestCode(),
                'full_name' => $validated['new_guest_name'],
                'father_husband_name' => $validated['new_guest_father'] ?? null,
                'phone' => $validated['new_guest_phone'],
                'cnic' => $validated['new_guest_cnic'] ?? null,
                'address' => $validated['new_guest_address'] ?? null,
                'country' => 'Pakistan',
                'nationality' => 'Pakistani',
                'guest_type' => 'local',
                'created_by' => Auth::id(),
            ]);
            $validated['guest_id'] = $guest->id;
        } elseif (empty($validated['guest_id'])) {
            return back()->withInput()->withErrors(['guest_id' => 'Please select an existing guest or register a new guest.']);
        }

        $validated['idempotency_key'] = $request->input('idempotency_key');
        $booking = $this->bookingService->createBooking($validated);

        return redirect()->route('bookings.show', $booking)
            ->with('success', "Booking {$booking->booking_number} created successfully.");
    }

    public function show(Booking $booking): View
    {
        $booking->load([
            'guest',
            'guests',
            'room.roomType',
            'services',
            'charges',
            'payments.receipt',
            'payments.receivedBy',
            'refunds.processedBy',
            'invoice',
        ]);

        $checkIn = Carbon::parse($booking->check_in_date)->startOfDay();
        $checkOut = Carbon::parse($booking->check_out_date)->startOfDay();
        $availableRooms = Room::with('roomType')
            ->where('is_active', true)
            ->where('id', '!=', $booking->room_id)
            ->orderBy('room_number')
            ->get()
            ->filter(fn (Room $r) => $r->isAvailableForDates($checkIn, $checkOut, $booking->id));

        $allGuests = Guest::query()->orderBy('full_name')->get();

        return view('bookings.show', [
            'booking' => $booking,
            'availableRooms' => $availableRooms,
            'allGuests' => $allGuests,
            'defaultLateCheckoutCharge' => (float) Setting::getValue('late_checkout_charge', 1500),
        ]);
    }

    public function edit(Booking $booking): View
    {
        $booking->load(['guest', 'room']);
        $guests = Guest::query()->orderBy('full_name')->get();
        $rooms = Room::with('roomType')->where('is_active', true)->orderBy('room_number')->get();

        return view('bookings.edit', compact('booking', 'guests', 'rooms'));
    }

    public function update(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'adults' => ['required', 'integer', 'min:1', 'max:20'],
            'children' => ['nullable', 'integer', 'min:0', 'max:20'],
            'room_price_per_night' => ['required', 'numeric', 'min:0'],
            'extra_beds' => ['nullable', 'integer', 'min:0', 'max:10'],
            'extra_bed_charges' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string'],
        ]);

        $booking->update([
            'adults' => $validated['adults'],
            'children' => $validated['children'] ?? 0,
            'room_price_per_night' => $validated['room_price_per_night'],
            'extra_beds' => $validated['extra_beds'] ?? 0,
            'extra_bed_charges' => $validated['extra_bed_charges'] ?? 0,
            'discount_amount' => $validated['discount_amount'] ?? 0,
            'tax_percentage' => $validated['tax_percentage'] ?? 0,
            'notes' => $validated['notes'] ?? null,
            'updated_by' => Auth::id(),
        ]);

        $booking->recalculateTotals();
        ActivityLog::record('updated', 'bookings', "Updated booking {$booking->booking_number}", $booking);

        return redirect()->route('bookings.show', $booking)->with('success', 'Booking updated successfully.');
    }

    public function checkIn(Booking $booking): RedirectResponse
    {
        $this->bookingService->checkIn($booking);

        return back()->with('success', "Booking {$booking->booking_number} checked in.");
    }

    public function checkOut(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'late_checkout_charge' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $this->bookingService->checkOut(
            $booking,
            (float) ($validated['late_checkout_charge'] ?? 0),
            $validated['notes'] ?? null
        );

        return back()->with('success', "Booking {$booking->booking_number} checked out. Room marked for cleaning.");
    }

    public function extendStay(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'new_check_out_date' => ['required', 'date', 'after:'.$booking->check_out_date->toDateString()],
            'extra_stay_charge' => ['nullable', 'numeric', 'min:0'],
        ]);

        $this->bookingService->extendStay(
            $booking,
            $validated['new_check_out_date'],
            isset($validated['extra_stay_charge']) ? (float) $validated['extra_stay_charge'] : null
        );

        return back()->with('success', 'Stay extended successfully.');
    }

    public function changeRoom(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'new_room_id' => ['required', 'exists:rooms,id'],
            'adjust_rate' => ['nullable', 'boolean'],
        ]);

        $this->bookingService->changeRoom(
            $booking,
            (int) $validated['new_room_id'],
            $request->boolean('adjust_rate', true)
        );

        return back()->with('success', 'Room changed successfully.');
    }

    public function addService(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'service_name' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'service_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        BookingServiceItem::create([
            'booking_id' => $booking->id,
            'service_name' => $validated['service_name'],
            'quantity' => $validated['quantity'],
            'unit_price' => $validated['unit_price'],
            'total_price' => round((int) $validated['quantity'] * (float) $validated['unit_price'], 2),
            'service_date' => $validated['service_date'],
            'notes' => $validated['notes'] ?? null,
            'added_by' => Auth::id(),
        ]);

        $booking->recalculateTotals();

        return back()->with('success', 'Additional service added to booking.');
    }

    public function addCharge(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'charge_type' => ['required', 'in:extra_bed,late_checkout,extra_stay,damage,other'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'charge_date' => ['required', 'date'],
        ]);

        BookingCharge::create([
            'booking_id' => $booking->id,
            'charge_type' => $validated['charge_type'],
            'description' => $validated['description'],
            'amount' => $validated['amount'],
            'charge_date' => $validated['charge_date'],
            'added_by' => Auth::id(),
        ]);

        $booking->recalculateTotals();

        return back()->with('success', 'Extra charge added to booking.');
    }

    public function addGuest(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'guest_id' => ['required', 'exists:guests,id'],
            'relation' => ['nullable', 'string', 'max:60'],
        ]);

        $booking->guests()->syncWithoutDetaching([
            $validated['guest_id'] => [
                'is_primary' => false,
                'relation' => $validated['relation'] ?? 'Accompanying Guest',
            ],
        ]);

        return back()->with('success', 'Accompanying guest linked to booking.');
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:500'],
            'refund_amount' => ['nullable', 'numeric', 'min:0'],
            'refund_method' => ['nullable', 'in:cash,bank_transfer,jazzcash,easypaisa'],
        ]);

        $this->bookingService->cancelBooking(
            $booking,
            $validated['cancellation_reason'],
            (float) ($validated['refund_amount'] ?? 0),
            $validated['refund_method'] ?? 'cash'
        );

        return back()->with('success', "Booking {$booking->booking_number} cancelled.");
    }
}
