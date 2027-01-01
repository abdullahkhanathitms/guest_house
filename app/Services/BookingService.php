<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingCharge;
use App\Models\BookingService as BookingServiceItem;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Room;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        private readonly FinancialService $financialService,
        private readonly LedgerService $ledgerService
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBooking(array $data): Booking
    {
        return DB::transaction(function () use ($data): Booking {
            $room = ! empty($data['room_id'])
                ? Room::query()->lockForUpdate()->findOrFail($data['room_id'])
                : null;

            $checkIn = Carbon::parse($data['check_in_date'])->startOfDay();
            $checkOut = Carbon::parse($data['check_out_date'])->startOfDay();

            if ($checkOut->lte($checkIn)) {
                throw ValidationException::withMessages([
                    'check_out_date' => 'Check-out date must be after the check-in date.',
                ]);
            }

            if ($room && ! $room->isAvailableForDates($checkIn, $checkOut)) {
                throw ValidationException::withMessages([
                    'room_id' => "Room {$room->room_number} is not available for the selected dates.",
                ]);
            }

            $nights = isset($data['nights']) && (int) $data['nights'] > 0
                ? (int) $data['nights']
                : max(1, (int) $checkIn->diffInDays($checkOut));

            $persons = max(1, (int) ($data['persons'] ?? (($data['adults'] ?? 1) + ($data['children'] ?? 0))));
            $adults = max(1, (int) ($data['adults'] ?? $persons));
            $children = max(0, (int) ($data['children'] ?? 0));
            $pricingMode = ($data['pricing_mode'] ?? 'per_room') === 'per_person' ? 'per_person' : 'per_room';

            $pricePerNight = isset($data['room_price_per_night'])
                ? (float) $data['room_price_per_night']
                : ($room ? $room->effective_price : (float) Setting::getValue('default_room_price', 0));

            $extraBeds = (int) ($data['extra_beds'] ?? 0);
            $extraBedRate = (float) ($data['extra_bed_charge_per_night'] ?? $room?->extra_bed_price ?? Setting::getValue('extra_bed_default_charge', 1500));
            $extraBedCharges = isset($data['extra_bed_charges'])
                ? (float) $data['extra_bed_charges']
                : round($extraBeds * $extraBedRate * $nights, 2);

            $discount = (float) ($data['discount_amount'] ?? 0);
            $taxPercent = isset($data['tax_percentage'])
                ? (float) $data['tax_percentage']
                : (float) Setting::getValue('tax_percentage', 0);

            $bookingType = $data['booking_type'] ?? 'advance';
            $initialStatus = $bookingType === 'walk_in' && $checkIn->isToday() ? 'checked_in' : 'reserved';

            $hotelId = ! empty($data['hotel_id']) ? (int) $data['hotel_id'] : $room?->hotel_id;
            $ledgerAccountId = ! empty($data['ledger_account_id'])
                ? (int) $data['ledger_account_id']
                : $this->ledgerService->ensureDefaultAccount()->id;

            $manualOverride = isset($data['manual_receivable_override']) && $data['manual_receivable_override'] !== '' && $data['manual_receivable_override'] !== null
                ? round((float) $data['manual_receivable_override'], 2)
                : null;

            $booking = Booking::create([
                'booking_number' => NumberSequenceService::nextBookingNumber(),
                'voucher_number' => $data['voucher_number'] ?? null,
                'booking_date' => $data['booking_date'] ?? now()->toDateString(),
                'booking_type' => $bookingType,
                'guest_id' => $data['guest_id'],
                'haji_name_description' => $data['haji_name_description'] ?? null,
                'hotel_id' => $hotelId,
                'ledger_account_id' => $ledgerAccountId,
                'room_id' => $room?->id,
                'room_info' => $data['room_info'] ?? ($room ? ($room->room_info ?: "Room {$room->room_number}") : null),
                'check_in_date' => $checkIn->toDateString(),
                'check_out_date' => $checkOut->toDateString(),
                'actual_check_in_at' => $initialStatus === 'checked_in' ? now() : null,
                'nights' => $nights,
                'persons' => $persons,
                'pricing_mode' => $pricingMode,
                'adults' => $adults,
                'children' => $children,
                'room_price_per_night' => $pricePerNight,
                'room_rent_total' => 0,
                'extra_beds' => $extraBeds,
                'extra_bed_charges' => $extraBedCharges,
                'additional_services_total' => 0,
                'extra_charges_total' => 0,
                'discount_amount' => $discount,
                'tax_percentage' => $taxPercent,
                'tax_amount' => 0,
                'total_amount' => 0,
                'manual_receivable_override' => $manualOverride,
                'paid_amount' => 0,
                'refunded_amount' => 0,
                'balance_amount' => 0,
                'status' => $initialStatus,
                'notes' => $data['notes'] ?? null,
                'remarks' => $data['remarks'] ?? ($data['notes'] ?? null),
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            if (empty($booking->haji_name_description)) {
                $booking->loadMissing('guest');
                $booking->update(['haji_name_description' => $booking->guest?->full_name]);
            }

            $booking->guests()->syncWithoutDetaching([
                $data['guest_id'] => ['is_primary' => true, 'relation' => 'Primary Guest'],
            ]);

            if (! empty($data['additional_guest_ids']) && is_array($data['additional_guest_ids'])) {
                foreach ($data['additional_guest_ids'] as $additionalGuestId) {
                    if ((int) $additionalGuestId !== (int) $data['guest_id']) {
                        $booking->guests()->syncWithoutDetaching([
                            (int) $additionalGuestId => ['is_primary' => false, 'relation' => 'Accompanying Guest'],
                        ]);
                    }
                }
            }

            if (! empty($data['services']) && is_array($data['services'])) {
                foreach ($data['services'] as $service) {
                    if (empty($service['service_name'])) {
                        continue;
                    }
                    $qty = max(1, (int) ($service['quantity'] ?? 1));
                    $unit = (float) ($service['unit_price'] ?? 0);
                    BookingServiceItem::create([
                        'booking_id' => $booking->id,
                        'service_name' => $service['service_name'],
                        'quantity' => $qty,
                        'unit_price' => $unit,
                        'total_price' => round($qty * $unit, 2),
                        'service_date' => now()->toDateString(),
                        'notes' => $service['notes'] ?? null,
                        'added_by' => Auth::id(),
                    ]);
                }
            }

            $booking->recalculateTotals();
            $booking->refresh();

            if ($room) {
                $this->syncRoomStatusFromBookings($room);
            }

            $advanceAmount = round((float) ($data['advance_payment'] ?? 0), 2);
            if ($advanceAmount > 0) {
                $this->financialService->recordPayment($booking, [
                    'amount' => $advanceAmount,
                    'payment_type' => $advanceAmount >= (float) $booking->total_amount ? 'full' : 'advance',
                    'payment_method' => $data['payment_method'] ?? 'cash',
                    'payment_date' => $data['booking_date'] ?? now(),
                    'reference_number' => $data['payment_reference'] ?? null,
                    'voucher_number' => $booking->voucher_number,
                    'hotel_id' => $booking->hotel_id,
                    'ledger_account_id' => $booking->ledger_account_id,
                    'notes' => $data['payment_notes'] ?? 'Payment recorded at booking creation',
                    'idempotency_key' => $data['idempotency_key'] ?? null,
                    'skip_ledger_post' => true,
                ]);
            }

            if (empty($data['skip_ledger'])) {
                $this->ledgerService->syncBookingToLedger($booking->fresh(), $advanceAmount, 'Booking created');
            }

            $roomLabel = $room ? "Room {$room->room_number}" : ($booking->room_info ?: 'Group Accommodation');
            ActivityLog::record(
                'created',
                'bookings',
                "Created booking {$booking->booking_number} ({$roomLabel})",
                $booking
            );

            return $booking->fresh(['guest', 'hotel', 'room', 'services', 'charges', 'payments', 'ledgerAccount']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateBooking(Booking $booking, array $data): Booking
    {
        return DB::transaction(function () use ($booking, $data): Booking {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            $checkIn = isset($data['check_in_date'])
                ? Carbon::parse($data['check_in_date'])->startOfDay()
                : Carbon::parse($booking->check_in_date)->startOfDay();
            $checkOut = isset($data['check_out_date'])
                ? Carbon::parse($data['check_out_date'])->startOfDay()
                : Carbon::parse($booking->check_out_date)->startOfDay();

            if ($checkOut->lte($checkIn)) {
                throw ValidationException::withMessages([
                    'check_out_date' => 'Check-out date must be after the check-in date.',
                ]);
            }

            $oldRoomId = $booking->room_id;
            $newRoomId = array_key_exists('room_id', $data)
                ? (! empty($data['room_id']) ? (int) $data['room_id'] : null)
                : $oldRoomId;

            $room = $newRoomId ? Room::query()->lockForUpdate()->findOrFail($newRoomId) : null;
            if ($room && ! $room->isAvailableForDates($checkIn, $checkOut, $booking->id)) {
                throw ValidationException::withMessages([
                    'room_id' => "Room {$room->room_number} is not available for the selected dates.",
                ]);
            }

            $nights = isset($data['nights']) && (int) $data['nights'] > 0
                ? (int) $data['nights']
                : max(1, (int) $checkIn->diffInDays($checkOut));

            $persons = max(1, (int) ($data['persons'] ?? $booking->persons ?? (($data['adults'] ?? $booking->adults) + ($data['children'] ?? $booking->children))));

            $manualOverride = array_key_exists('manual_receivable_override', $data)
                ? ($data['manual_receivable_override'] !== '' && $data['manual_receivable_override'] !== null
                    ? round((float) $data['manual_receivable_override'], 2)
                    : null)
                : $booking->manual_receivable_override;

            $booking->update([
                'booking_date' => $data['booking_date'] ?? $booking->booking_date,
                'voucher_number' => array_key_exists('voucher_number', $data) ? $data['voucher_number'] : $booking->voucher_number,
                'haji_name_description' => array_key_exists('haji_name_description', $data) ? $data['haji_name_description'] : $booking->haji_name_description,
                'hotel_id' => array_key_exists('hotel_id', $data) ? ($data['hotel_id'] ?: null) : ($room?->hotel_id ?? $booking->hotel_id),
                'ledger_account_id' => array_key_exists('ledger_account_id', $data) ? ($data['ledger_account_id'] ?: $booking->ledger_account_id) : $booking->ledger_account_id,
                'room_id' => $newRoomId,
                'room_info' => array_key_exists('room_info', $data) ? $data['room_info'] : $booking->room_info,
                'check_in_date' => $checkIn->toDateString(),
                'check_out_date' => $checkOut->toDateString(),
                'nights' => $nights,
                'persons' => $persons,
                'pricing_mode' => $data['pricing_mode'] ?? $booking->pricing_mode,
                'adults' => (int) ($data['adults'] ?? $booking->adults),
                'children' => (int) ($data['children'] ?? $booking->children),
                'room_price_per_night' => $data['room_price_per_night'],
                'extra_beds' => $data['extra_beds'] ?? $booking->extra_beds,
                'extra_bed_charges' => $data['extra_bed_charges'] ?? $booking->extra_bed_charges,
                'discount_amount' => $data['discount_amount'] ?? $booking->discount_amount,
                'tax_percentage' => $data['tax_percentage'] ?? $booking->tax_percentage,
                'manual_receivable_override' => $manualOverride,
                'notes' => array_key_exists('notes', $data) ? $data['notes'] : $booking->notes,
                'remarks' => array_key_exists('remarks', $data) ? $data['remarks'] : ($data['notes'] ?? $booking->remarks),
                'updated_by' => Auth::id(),
            ]);

            $booking->recalculateTotals();
            $booking->refresh();

            if ($oldRoomId && $oldRoomId !== $newRoomId) {
                $oldRoom = Room::query()->lockForUpdate()->find($oldRoomId);
                if ($oldRoom) {
                    $this->syncRoomStatusFromBookings($oldRoom);
                }
            }
            if ($room) {
                $this->syncRoomStatusFromBookings($room);
            }

            if ($booking->ledger_account_id || $booking->ledgerEntries()->exists()) {
                $this->ledgerService->syncBookingToLedger($booking, null, $data['change_reason'] ?? 'Booking updated');
            }

            ActivityLog::record('updated', 'bookings', "Updated booking {$booking->booking_number}", $booking);

            return $booking->fresh(['guest', 'hotel', 'room', 'ledgerAccount']);
        });
    }

    public function checkIn(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking): Booking {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->status !== 'reserved') {
                throw ValidationException::withMessages([
                    'status' => 'Only reserved bookings can be checked in.',
                ]);
            }

            if ($booking->room_id) {
                $room = Room::query()->lockForUpdate()->findOrFail($booking->room_id);
                if ($room->status === 'occupied') {
                    throw ValidationException::withMessages([
                        'room_id' => "Room {$room->room_number} is currently occupied by another guest.",
                    ]);
                }

                $room->update(['status' => 'occupied']);
            }

            $booking->update([
                'status' => 'checked_in',
                'actual_check_in_at' => now(),
                'updated_by' => Auth::id(),
            ]);

            ActivityLog::record('check_in', 'bookings', "Checked in booking {$booking->booking_number}", $booking);

            return $booking->fresh();
        });
    }

    public function checkOut(Booking $booking, float $lateCheckoutCharge = 0, ?string $notes = null): Booking
    {
        return DB::transaction(function () use ($booking, $lateCheckoutCharge, $notes): Booking {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->status !== 'checked_in') {
                throw ValidationException::withMessages([
                    'status' => 'Only checked-in bookings can be checked out.',
                ]);
            }

            if ($lateCheckoutCharge > 0) {
                BookingCharge::create([
                    'booking_id' => $booking->id,
                    'charge_type' => 'late_checkout',
                    'description' => 'Late Check-Out Charge',
                    'amount' => $lateCheckoutCharge,
                    'charge_date' => now()->toDateString(),
                    'added_by' => Auth::id(),
                ]);
            }

            $booking->update([
                'status' => 'checked_out',
                'actual_check_out_at' => now(),
                'notes' => $notes ? trim(($booking->notes ? $booking->notes."\n" : '').$notes) : $booking->notes,
                'updated_by' => Auth::id(),
            ]);

            $booking->recalculateTotals();

            if ($booking->room_id) {
                $room = Room::query()->lockForUpdate()->findOrFail($booking->room_id);
                $room->update([
                    'status' => 'cleaning',
                    'cleaning_status' => 'dirty',
                ]);
            }

            if ($lateCheckoutCharge > 0 && ($booking->ledger_account_id || $booking->ledgerEntries()->exists())) {
                $this->ledgerService->syncBookingToLedger($booking->fresh(), null, 'Late check-out charge applied');
            }

            ActivityLog::record('check_out', 'bookings', "Checked out booking {$booking->booking_number}", $booking);

            return $booking->fresh();
        });
    }

    public function extendStay(Booking $booking, string $newCheckOutDate, ?float $extraStayCharge = null): Booking
    {
        return DB::transaction(function () use ($booking, $newCheckOutDate, $extraStayCharge): Booking {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! in_array($booking->status, ['reserved', 'checked_in'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only active bookings can be extended.',
                ]);
            }

            $checkIn = Carbon::parse($booking->check_in_date)->startOfDay();
            $newOut = Carbon::parse($newCheckOutDate)->startOfDay();
            $oldOut = Carbon::parse($booking->check_out_date)->startOfDay();

            if ($newOut->lte($oldOut)) {
                throw ValidationException::withMessages([
                    'check_out_date' => 'New check-out date must be after the current check-out date.',
                ]);
            }

            if ($booking->room_id) {
                $room = Room::query()->lockForUpdate()->findOrFail($booking->room_id);
                if (! $room->isAvailableForDates($checkIn, $newOut, $booking->id)) {
                    throw ValidationException::withMessages([
                        'check_out_date' => "Room {$room->room_number} is already booked during the extended dates.",
                    ]);
                }
            }

            $newNights = max(1, (int) $checkIn->diffInDays($newOut));
            $booking->update([
                'check_out_date' => $newOut->toDateString(),
                'nights' => $newNights,
                'updated_by' => Auth::id(),
            ]);

            if ($extraStayCharge !== null && $extraStayCharge > 0) {
                BookingCharge::create([
                    'booking_id' => $booking->id,
                    'charge_type' => 'extra_stay',
                    'description' => "Extra Stay Fee (extended to {$newOut->format('d-M-y')})",
                    'amount' => $extraStayCharge,
                    'charge_date' => now()->toDateString(),
                    'added_by' => Auth::id(),
                ]);
            }

            $booking->recalculateTotals();
            if ($booking->ledger_account_id || $booking->ledgerEntries()->exists()) {
                $this->ledgerService->syncBookingToLedger($booking->fresh(), null, "Stay extended to {$newOut->format('d-M-y')}");
            }

            ActivityLog::record('extended', 'bookings', "Extended booking {$booking->booking_number} to {$newOut->toDateString()}", $booking);

            return $booking->fresh();
        });
    }

    public function changeRoom(Booking $booking, int $newRoomId, bool $adjustRate = true): Booking
    {
        return DB::transaction(function () use ($booking, $newRoomId, $adjustRate): Booking {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! in_array($booking->status, ['reserved', 'checked_in'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only active bookings can change rooms.',
                ]);
            }

            $oldRoom = $booking->room_id ? Room::query()->lockForUpdate()->find($booking->room_id) : null;
            $newRoom = Room::query()->lockForUpdate()->findOrFail($newRoomId);

            if ($oldRoom && $oldRoom->id === $newRoom->id) {
                return $booking;
            }

            $checkIn = Carbon::parse($booking->check_in_date)->startOfDay();
            $checkOut = Carbon::parse($booking->check_out_date)->startOfDay();

            if (! $newRoom->isAvailableForDates($checkIn, $checkOut, $booking->id)) {
                throw ValidationException::withMessages([
                    'room_id' => "Room {$newRoom->room_number} is not available for the booking dates.",
                ]);
            }

            $booking->update([
                'room_id' => $newRoom->id,
                'hotel_id' => $newRoom->hotel_id ?? $booking->hotel_id,
                'room_info' => $newRoom->room_info ?: "Room {$newRoom->room_number}",
                'room_price_per_night' => $adjustRate ? $newRoom->effective_price : $booking->room_price_per_night,
                'updated_by' => Auth::id(),
            ]);

            $booking->recalculateTotals();

            if ($booking->status === 'checked_in') {
                if ($oldRoom) {
                    $oldRoom->update(['status' => 'cleaning', 'cleaning_status' => 'dirty']);
                }
                $newRoom->update(['status' => 'occupied']);
            } else {
                if ($oldRoom) {
                    $this->syncRoomStatusFromBookings($oldRoom);
                }
                $this->syncRoomStatusFromBookings($newRoom);
            }

            if ($booking->ledger_account_id || $booking->ledgerEntries()->exists()) {
                $this->ledgerService->syncBookingToLedger($booking->fresh(), null, "Room assigned/changed to {$newRoom->room_number}");
            }

            $fromText = $oldRoom ? "Room {$oldRoom->room_number}" : 'Unassigned';
            ActivityLog::record(
                'room_changed',
                'bookings',
                "Changed booking {$booking->booking_number} from {$fromText} to Room {$newRoom->room_number}",
                $booking
            );

            return $booking->fresh();
        });
    }

    public function cancelBooking(Booking $booking, string $reason, float $refundAmount = 0, string $refundMethod = 'cash'): Booking
    {
        return DB::transaction(function () use ($booking, $reason, $refundAmount, $refundMethod): Booking {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (in_array($booking->status, ['checked_out', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This booking cannot be cancelled.',
                ]);
            }

            if ($refundAmount > (float) $booking->paid_amount - (float) $booking->refunded_amount) {
                throw ValidationException::withMessages([
                    'refund_amount' => 'Refund amount cannot exceed net paid amount.',
                ]);
            }

            $booking->update([
                'status' => 'cancelled',
                'cancellation_reason' => $reason,
                'cancelled_at' => now(),
                'balance_amount' => 0,
                'updated_by' => Auth::id(),
            ]);

            if ($refundAmount > 0) {
                $this->financialService->recordRefund($booking, [
                    'amount' => $refundAmount,
                    'payment_method' => $refundMethod,
                    'reason' => "Booking cancellation: {$reason}",
                ]);
            }

            if ($booking->room_id) {
                $room = Room::query()->lockForUpdate()->findOrFail($booking->room_id);
                $this->syncRoomStatusFromBookings($room);
            }

            if ($booking->ledger_account_id || $booking->ledgerEntries()->exists()) {
                $this->ledgerService->syncBookingToLedger($booking->fresh(), null, "Booking cancelled: {$reason}");
            }

            ActivityLog::record('cancelled', 'bookings', "Cancelled booking {$booking->booking_number}: {$reason}", $booking);

            return $booking->fresh();
        });
    }

    public function generateOrRefreshInvoice(Booking $booking, ?string $notes = null): Invoice
    {
        return DB::transaction(function () use ($booking, $notes): Invoice {
            $booking = Booking::with(['services', 'charges', 'room', 'hotel'])->findOrFail($booking->id);
            $booking->recalculateTotals();
            $booking->refresh();

            $paid = (float) $booking->paid_amount;
            $total = (float) $booking->total_amount;
            $refunded = (float) $booking->refunded_amount;
            $paymentStatus = 'unpaid';
            if ($refunded > 0 && ($paid - $refunded) <= 0) {
                $paymentStatus = 'refunded';
            } elseif ($paid >= $total && $total > 0) {
                $paymentStatus = 'paid';
            } elseif ($paid > 0) {
                $paymentStatus = 'partial';
            }

            $invoice = $booking->invoice;
            if (! $invoice) {
                $invoice = Invoice::create([
                    'invoice_number' => NumberSequenceService::nextInvoiceNumber(),
                    'booking_id' => $booking->id,
                    'guest_id' => $booking->guest_id,
                    'invoice_date' => now()->toDateString(),
                    'due_date' => $booking->check_out_date,
                    'room_charges' => $booking->room_rent_total,
                    'extra_charges' => round((float) $booking->extra_bed_charges + (float) $booking->extra_charges_total, 2),
                    'services_charges' => $booking->additional_services_total,
                    'discount_amount' => $booking->discount_amount,
                    'tax_amount' => $booking->tax_amount,
                    'total_amount' => $booking->total_amount,
                    'paid_amount' => $booking->paid_amount,
                    'balance_amount' => $booking->balance_amount,
                    'payment_status' => $paymentStatus,
                    'notes' => $notes,
                    'generated_by' => Auth::id(),
                ]);
            } else {
                $invoice->update([
                    'room_charges' => $booking->room_rent_total,
                    'extra_charges' => round((float) $booking->extra_bed_charges + (float) $booking->extra_charges_total, 2),
                    'services_charges' => $booking->additional_services_total,
                    'discount_amount' => $booking->discount_amount,
                    'tax_amount' => $booking->tax_amount,
                    'total_amount' => $booking->total_amount,
                    'paid_amount' => $booking->paid_amount,
                    'balance_amount' => $booking->balance_amount,
                    'payment_status' => $paymentStatus,
                    'notes' => $notes ?? $invoice->notes,
                ]);
                $invoice->items()->delete();
            }

            $hotelPrefix = $booking->hotel ? "{$booking->hotel->name} — " : '';
            $roomLabel = $booking->room
                ? "Room {$booking->room->room_number} ({$booking->room->room_name})"
                : ($booking->room_info ?: 'Accommodation');
            $qty = ($booking->pricing_mode ?? 'per_room') === 'per_person'
                ? max(1, (int) ($booking->persons ?: 1)) * max(1, (int) $booking->nights)
                : max(1, (int) $booking->nights);
            $unitDescription = ($booking->pricing_mode ?? 'per_room') === 'per_person'
                ? "{$hotelPrefix}{$roomLabel} - {$booking->persons} person(s) x {$booking->nights} night(s)"
                : "{$hotelPrefix}{$roomLabel} - {$booking->nights} night(s)";

            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'description' => $unitDescription,
                'item_type' => 'room',
                'quantity' => $qty,
                'unit_price' => $booking->room_price_per_night,
                'total_price' => $booking->room_rent_total,
            ]);

            if ((float) $booking->extra_bed_charges > 0) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'description' => "Extra Bed(s) x {$booking->extra_beds}",
                    'item_type' => 'extra_bed',
                    'quantity' => max(1, (int) $booking->extra_beds),
                    'unit_price' => round((float) $booking->extra_bed_charges / max(1, (int) $booking->extra_beds), 2),
                    'total_price' => $booking->extra_bed_charges,
                ]);
            }

            foreach ($booking->services as $service) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'description' => $service->service_name,
                    'item_type' => 'service',
                    'quantity' => $service->quantity,
                    'unit_price' => $service->unit_price,
                    'total_price' => $service->total_price,
                ]);
            }

            foreach ($booking->charges as $charge) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'description' => $charge->description,
                    'item_type' => $charge->charge_type,
                    'quantity' => 1,
                    'unit_price' => $charge->amount,
                    'total_price' => $charge->amount,
                ]);
            }

            return $invoice->fresh(['items', 'booking', 'guest']);
        });
    }

    public function syncRoomStatusFromBookings(Room $room): void
    {
        if (in_array($room->status, ['maintenance', 'out_of_order'], true)) {
            return;
        }

        if ($room->bookings()->where('status', 'checked_in')->exists()) {
            $room->update(['status' => 'occupied']);

            return;
        }

        if ($room->status === 'cleaning' && $room->cleaning_status !== 'clean') {
            return;
        }

        $hasTodayReservation = $room->bookings()
            ->where('status', 'reserved')
            ->whereDate('check_in_date', '<=', now()->toDateString())
            ->whereDate('check_out_date', '>', now()->toDateString())
            ->exists();

        $room->update([
            'status' => $hasTodayReservation ? 'reserved' : 'available',
        ]);
    }
}
