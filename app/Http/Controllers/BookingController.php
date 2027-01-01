<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingCharge;
use App\Models\BookingService as BookingServiceItem;
use App\Models\Guest;
use App\Models\Hotel;
use App\Models\LedgerAccount;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Setting;
use App\Services\BookingService;
use App\Services\LedgerService;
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
        private readonly BookingService $bookingService,
        private readonly LedgerService $ledgerService
    ) {}

    public function index(Request $request): View
    {
        $query = Booking::with(['guest', 'hotel', 'room.roomType', 'ledgerAccount']);

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('booking_number', 'like', "%{$search}%")
                    ->orWhere('voucher_number', 'like', "%{$search}%")
                    ->orWhere('haji_name_description', 'like', "%{$search}%")
                    ->orWhere('room_info', 'like', "%{$search}%")
                    ->orWhere('remarks', 'like', "%{$search}%")
                    ->orWhereHas('guest', function ($gq) use ($search): void {
                        $gq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('cnic', 'like', "%{$search}%");
                    })
                    ->orWhereHas('hotel', fn ($hq) => $hq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('room', fn ($rq) => $rq->where('room_number', 'like', "%{$search}%"));
            });
        }

        if ($hotelId = $request->input('hotel_id')) {
            $query->where('hotel_id', $hotelId);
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

        $sort = $request->input('sort', 'latest');
        match ($sort) {
            'booking_date' => $query->orderByDesc('booking_date')->orderByDesc('id'),
            'check_in' => $query->orderBy('check_in_date')->orderByDesc('id'),
            'amount' => $query->orderByDesc('total_amount'),
            default => $query->latest('id'),
        };

        $bookings = $query->paginate(15)->withQueryString();
        $hotels = Hotel::query()->orderBy('name')->get();

        $stats = [
            'reserved' => Booking::query()->where('status', 'reserved')->count(),
            'checked_in' => Booking::query()->where('status', 'checked_in')->count(),
            'checked_out' => Booking::query()->where('status', 'checked_out')->count(),
            'cancelled' => Booking::query()->where('status', 'cancelled')->count(),
        ];

        return view('bookings.index', compact('bookings', 'hotels', 'stats'));
    }

    public function create(Request $request): View
    {
        $guests = Guest::query()->orderBy('full_name')->get();
        $hotels = Hotel::query()->where('status', 'active')->orderBy('name')->get();
        if ($hotels->isEmpty()) {
            $hotels = Hotel::query()->orderBy('name')->get();
        }
        $defaultLedgerAccount = $this->ledgerService->ensureDefaultAccount();
        $ledgerAccounts = LedgerAccount::query()->where('is_active', true)->orderBy('name')->get();
        $roomTypes = RoomType::query()->where('is_active', true)->get();
        $rooms = Room::with(['roomType', 'hotel'])->where('is_active', true)->orderBy('room_number')->get();

        return view('bookings.create', [
            'guests' => $guests,
            'hotels' => $hotels,
            'ledgerAccounts' => $ledgerAccounts,
            'defaultLedgerAccountId' => $defaultLedgerAccount->id,
            'roomTypes' => $roomTypes,
            'rooms' => $rooms,
            'selectedHotelId' => $request->query('hotel_id'),
            'selectedRoomId' => $request->query('room_id'),
            'selectedGuestId' => $request->query('guest_id'),
            'defaultTax' => (float) Setting::getValue('tax_percentage', 0),
            'defaultExtraBed' => (float) Setting::getValue('extra_bed_default_charge', 0),
            'nextBookingNumber' => NumberSequenceService::nextBookingNumber(),
        ]);
    }

    public function availableRooms(Request $request): JsonResponse
    {
        $checkIn = Carbon::parse($request->input('check_in_date', now()->toDateString()))->startOfDay();
        $checkOut = Carbon::parse($request->input('check_out_date', now()->addDay()->toDateString()))->startOfDay();
        $hotelId = $request->input('hotel_id');

        $rooms = Room::with(['roomType', 'hotel'])
            ->where('is_active', true)
            ->when($hotelId, fn ($q) => $q->where('hotel_id', $hotelId))
            ->orderBy('room_number')
            ->get()
            ->map(function (Room $room) use ($checkIn, $checkOut): array {
                return [
                    'id' => $room->id,
                    'hotel_id' => $room->hotel_id,
                    'hotel_name' => $room->hotel?->name,
                    'room_number' => $room->room_number,
                    'room_name' => $room->room_name,
                    'room_info' => $room->room_info ?: "Room {$room->room_number}",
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
            'haji_name_description' => ['nullable', 'string', 'max:255'],
            'new_guest_name' => ['nullable', 'string', 'max:255'],
            'new_guest_father' => ['nullable', 'string', 'max:255'],
            'new_guest_phone' => ['nullable', 'string', 'max:30'],
            'new_guest_cnic' => ['nullable', 'string', 'max:30'],
            'new_guest_address' => ['nullable', 'string', 'max:500'],
            'new_guest_is_group' => ['nullable', 'boolean'],
            'hotel_id' => ['nullable', 'exists:hotels,id'],
            'ledger_account_id' => ['nullable', 'exists:ledger_accounts,id'],
            'voucher_number' => ['nullable', 'string', 'max:80'],
            'booking_type' => ['required', 'in:advance,walk_in'],
            'booking_date' => ['required', 'date'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'room_info' => ['nullable', 'string', 'max:120'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'persons' => ['nullable', 'integer', 'min:1', 'max:500'],
            'pricing_mode' => ['nullable', 'in:per_person,per_room'],
            'adults' => ['nullable', 'integer', 'min:1', 'max:500'],
            'children' => ['nullable', 'integer', 'min:0', 'max:500'],
            'room_price_per_night' => ['required', 'numeric', 'min:0'],
            'extra_beds' => ['nullable', 'integer', 'min:0', 'max:50'],
            'extra_bed_charges' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'manual_receivable_override' => ['nullable', 'numeric', 'min:0'],
            'advance_payment' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'in:cash,bank_transfer,jazzcash,easypaisa'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'additional_guest_ids' => ['nullable', 'array'],
            'additional_guest_ids.*' => ['exists:guests,id'],
            'services' => ['nullable', 'array'],
            'notes' => ['nullable', 'string'],
            'remarks' => ['nullable', 'string'],
        ]);

        $hajiLabel = trim((string) ($validated['haji_name_description'] ?? ''));

        if (($validated['guest_mode'] ?? 'existing') === 'new') {
            $newName = trim((string) ($validated['new_guest_name'] ?? '')) ?: $hajiLabel;
            if ($newName === '') {
                return back()->withInput()->withErrors(['new_guest_name' => 'Please provide a Guest / Haji Name or Description.']);
            }
            $guest = Guest::create([
                'guest_code' => NumberSequenceService::nextGuestCode(),
                'full_name' => $newName,
                'group_description' => $hajiLabel !== '' && $hajiLabel !== $newName ? $hajiLabel : null,
                'is_group' => $request->boolean('new_guest_is_group'),
                'father_husband_name' => $validated['new_guest_father'] ?? null,
                'phone' => $validated['new_guest_phone'] ?? null,
                'cnic' => $validated['new_guest_cnic'] ?? null,
                'address' => $validated['new_guest_address'] ?? null,
                'country' => 'Saudi Arabia',
                'nationality' => 'International',
                'guest_type' => $request->boolean('new_guest_is_group') ? 'group' : 'local',
                'created_by' => Auth::id(),
            ]);
            $validated['guest_id'] = $guest->id;
            if ($hajiLabel === '') {
                $validated['haji_name_description'] = $guest->full_name;
            }
        } elseif (empty($validated['guest_id'])) {
            if ($hajiLabel === '') {
                return back()->withInput()->withErrors(['guest_id' => 'Please select an existing guest or enter a Haji Name / Description.']);
            }

            $existingGuest = Guest::query()->where('full_name', $hajiLabel)->first();
            if (! $existingGuest) {
                $existingGuest = Guest::create([
                    'guest_code' => NumberSequenceService::nextGuestCode(),
                    'full_name' => $hajiLabel,
                    'is_group' => true,
                    'country' => 'Saudi Arabia',
                    'nationality' => 'International',
                    'guest_type' => 'group',
                    'created_by' => Auth::id(),
                ]);
            }
            $validated['guest_id'] = $existingGuest->id;
        }

        if (empty($validated['adults'])) {
            $validated['adults'] = (int) ($validated['persons'] ?? 1);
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
            'hotel',
            'ledgerAccount',
            'ledgerEntries.histories.changedByUser',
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
        $availableRooms = Room::with(['roomType', 'hotel'])
            ->where('is_active', true)
            ->when($booking->room_id, fn ($q) => $q->where('id', '!=', $booking->room_id))
            ->when($booking->hotel_id, fn ($q) => $q->where('hotel_id', $booking->hotel_id))
            ->orderBy('room_number')
            ->get()
            ->filter(fn (Room $r) => $r->isAvailableForDates($checkIn, $checkOut, $booking->id));

        $allGuests = Guest::query()->orderBy('full_name')->get();

        return view('bookings.show', [
            'booking' => $booking,
            'availableRooms' => $availableRooms,
            'allGuests' => $allGuests,
            'defaultLateCheckoutCharge' => (float) Setting::getValue('late_checkout_charge', 0),
        ]);
    }

    public function edit(Booking $booking): View
    {
        $booking->load(['guest', 'hotel', 'room', 'ledgerAccount']);
        $guests = Guest::query()->orderBy('full_name')->get();
        $hotels = Hotel::query()->orderBy('name')->get();
        $ledgerAccounts = LedgerAccount::query()->where('is_active', true)->orderBy('name')->get();
        $rooms = Room::with(['roomType', 'hotel'])->where('is_active', true)->orderBy('room_number')->get();

        return view('bookings.edit', compact('booking', 'guests', 'hotels', 'ledgerAccounts', 'rooms'));
    }

    public function update(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'booking_date' => ['required', 'date'],
            'voucher_number' => ['nullable', 'string', 'max:80'],
            'haji_name_description' => ['required', 'string', 'max:255'],
            'hotel_id' => ['nullable', 'exists:hotels,id'],
            'ledger_account_id' => ['nullable', 'exists:ledger_accounts,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'room_info' => ['nullable', 'string', 'max:120'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'persons' => ['required', 'integer', 'min:1', 'max:500'],
            'pricing_mode' => ['required', 'in:per_person,per_room'],
            'adults' => ['nullable', 'integer', 'min:1', 'max:500'],
            'children' => ['nullable', 'integer', 'min:0', 'max:500'],
            'room_price_per_night' => ['required', 'numeric', 'min:0'],
            'extra_beds' => ['nullable', 'integer', 'min:0', 'max:50'],
            'extra_bed_charges' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'manual_receivable_override' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'change_reason' => ['nullable', 'string', 'max:255'],
        ]);

        if (empty($validated['adults'])) {
            $validated['adults'] = $validated['persons'];
        }

        $this->bookingService->updateBooking($booking, $validated);

        return redirect()->route('bookings.show', $booking)->with('success', 'Booking and ledger records updated successfully.');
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

        return back()->with('success', "Booking {$booking->booking_number} checked out.");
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
        if ($booking->ledger_account_id || $booking->ledgerEntries()->exists()) {
            $this->ledgerService->syncBookingToLedger($booking->fresh(), null, "Added service: {$validated['service_name']}");
        }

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
        if ($booking->ledger_account_id || $booking->ledgerEntries()->exists()) {
            $this->ledgerService->syncBookingToLedger($booking->fresh(), null, "Added charge: {$validated['description']}");
        }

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
