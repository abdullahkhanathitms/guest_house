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
        private readonly FinancialService $financialService
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBooking(array $data): Booking
    {
        return DB::transaction(function () use ($data): Booking {
            $room = Room::query()->lockForUpdate()->findOrFail($data['room_id']);
            $checkIn = Carbon::parse($data['check_in_date'])->startOfDay();
            $checkOut = Carbon::parse($data['check_out_date'])->startOfDay();

            if ($checkOut->lte($checkIn)) {
                throw ValidationException::withMessages([
                    'check_out_date' => 'Check-out date must be after the check-in date.',
                ]);
            }

            if (! $room->isAvailableForDates($checkIn, $checkOut)) {
                throw ValidationException::withMessages([
                    'room_id' => "Room {$room->room_number} is not available for the selected dates.",
                ]);
            }

            $nights = max(1, (int) $checkIn->diffInDays($checkOut));
            $pricePerNight = isset($data['room_price_per_night'])
                ? (float) $data['room_price_per_night']
                : $room->effective_price;
            $roomRent = round($pricePerNight * $nights, 2);

            $extraBeds = (int) ($data['extra_beds'] ?? 0);
            $extraBedRate = (float) ($data['extra_bed_charge_per_night'] ?? $room->extra_bed_price ?? Setting::getValue('extra_bed_default_charge', 1500));
            $extraBedCharges = isset($data['extra_bed_charges'])
                ? (float) $data['extra_bed_charges']
                : round($extraBeds * $extraBedRate * $nights, 2);

            $discount = (float) ($data['discount_amount'] ?? 0);
            $taxPercent = isset($data['tax_percentage'])
                ? (float) $data['tax_percentage']
                : (float) Setting::getValue('tax_percentage', 0);

            $bookingType = $data['booking_type'] ?? 'advance';
            $initialStatus = $bookingType === 'walk_in' && $checkIn->isToday() ? 'checked_in' : 'reserved';

            $booking = Booking::create([
                'booking_number' => NumberSequenceService::nextBookingNumber(),
                'booking_date' => $data['booking_date'] ?? now()->toDateString(),
                'booking_type' => $bookingType,
                'guest_id' => $data['guest_id'],
                'room_id' => $room->id,
                'check_in_date' => $checkIn->toDateString(),
                'check_out_date' => $checkOut->toDateString(),
                'actual_check_in_at' => $initialStatus === 'checked_in' ? now() : null,
                'nights' => $nights,
                'adults' => (int) ($data['adults'] ?? 1),
                'children' => (int) ($data['children'] ?? 0),
                'room_price_per_night' => $pricePerNight,
                'room_rent_total' => $roomRent,
                'extra_beds' => $extraBeds,
                'extra_bed_charges' => $extraBedCharges,
                'additional_services_total' => 0,
                'extra_charges_total' => 0,
                'discount_amount' => $discount,
                'tax_percentage' => $taxPercent,
                'tax_amount' => 0,
                'total_amount' => 0,
                'paid_amount' => 0,
                'refunded_amount' => 0,
                'balance_amount' => 0,
                'status' => $initialStatus,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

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

            $this->syncRoomStatusFromBookings($room);

            $advanceAmount = (float) ($data['advance_payment'] ?? 0);
            if ($advanceAmount > 0) {
                $this->financialService->recordPayment($booking, [
                    'amount' => $advanceAmount,
                    'payment_type' => $advanceAmount >= (float) $booking->total_amount ? 'full' : 'advance',
                    'payment_method' => $data['payment_method'] ?? 'cash',
                    'reference_number' => $data['payment_reference'] ?? null,
                    'notes' => 'Advance payment at booking creation',
                    'idempotency_key' => $data['idempotency_key'] ?? null,
                ]);
            }

            ActivityLog::record(
                'created',
                'bookings',
                "Created booking {$booking->booking_number} for Room {$room->room_number}",
                $booking
            );

            return $booking->fresh(['guest', 'room', 'services', 'charges', 'payments']);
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

            $room = Room::query()->lockForUpdate()->findOrFail($booking->room_id);
            if ($room->status === 'occupied') {
                throw ValidationException::withMessages([
                    'room_id' => "Room {$room->room_number} is currently occupied by another guest.",
                ]);
            }

            $booking->update([
                'status' => 'checked_in',
                'actual_check_in_at' => now(),
                'updated_by' => Auth::id(),
            ]);

            $room->update([
                'status' => 'occupied',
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

            $room = Room::query()->lockForUpdate()->findOrFail($booking->room_id);
            $room->update([
                'status' => 'cleaning',
                'cleaning_status' => 'dirty',
            ]);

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

            $room = Room::query()->lockForUpdate()->findOrFail($booking->room_id);
            if (! $room->isAvailableForDates($checkIn, $newOut, $booking->id)) {
                throw ValidationException::withMessages([
                    'check_out_date' => "Room {$room->room_number} is already booked during the extended dates.",
                ]);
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
                    'description' => "Extra Stay Fee (extended to {$newOut->format('d-m-Y')})",
                    'amount' => $extraStayCharge,
                    'charge_date' => now()->toDateString(),
                    'added_by' => Auth::id(),
                ]);
            }

            $booking->recalculateTotals();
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

            $oldRoom = Room::query()->lockForUpdate()->findOrFail($booking->room_id);
            $newRoom = Room::query()->lockForUpdate()->findOrFail($newRoomId);

            if ($oldRoom->id === $newRoom->id) {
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
                'room_price_per_night' => $adjustRate ? $newRoom->effective_price : $booking->room_price_per_night,
                'updated_by' => Auth::id(),
            ]);

            $booking->recalculateTotals();

            if ($booking->status === 'checked_in') {
                $oldRoom->update(['status' => 'cleaning', 'cleaning_status' => 'dirty']);
                $newRoom->update(['status' => 'occupied']);
            } else {
                $this->syncRoomStatusFromBookings($oldRoom);
                $this->syncRoomStatusFromBookings($newRoom);
            }

            ActivityLog::record(
                'room_changed',
                'bookings',
                "Changed booking {$booking->booking_number} from Room {$oldRoom->room_number} to Room {$newRoom->room_number}",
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

            $room = Room::query()->lockForUpdate()->findOrFail($booking->room_id);
            $this->syncRoomStatusFromBookings($room);

            ActivityLog::record('cancelled', 'bookings', "Cancelled booking {$booking->booking_number}: {$reason}", $booking);

            return $booking->fresh();
        });
    }

    public function generateOrRefreshInvoice(Booking $booking, ?string $notes = null): Invoice
    {
        return DB::transaction(function () use ($booking, $notes): Invoice {
            $booking = Booking::with(['services', 'charges', 'room'])->findOrFail($booking->id);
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

            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'description' => "Room {$booking->room->room_number} ({$booking->room->room_name}) - {$booking->nights} night(s)",
                'item_type' => 'room',
                'quantity' => $booking->nights,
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
