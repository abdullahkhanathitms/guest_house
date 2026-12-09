<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'booking_number',
        'booking_date',
        'booking_type',
        'guest_id',
        'room_id',
        'check_in_date',
        'check_out_date',
        'actual_check_in_at',
        'actual_check_out_at',
        'nights',
        'adults',
        'children',
        'room_price_per_night',
        'room_rent_total',
        'extra_beds',
        'extra_bed_charges',
        'additional_services_total',
        'extra_charges_total',
        'discount_amount',
        'tax_percentage',
        'tax_amount',
        'total_amount',
        'paid_amount',
        'refunded_amount',
        'balance_amount',
        'status',
        'cancellation_reason',
        'cancelled_at',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'check_in_date' => 'date',
            'check_out_date' => 'date',
            'actual_check_in_at' => 'datetime',
            'actual_check_out_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'room_price_per_night' => 'decimal:2',
            'room_rent_total' => 'decimal:2',
            'extra_bed_charges' => 'decimal:2',
            'additional_services_total' => 'decimal:2',
            'extra_charges_total' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_percentage' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
            'balance_amount' => 'decimal:2',
        ];
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function guests(): BelongsToMany
    {
        return $this->belongsToMany(Guest::class, 'booking_guests')
            ->withPivot(['is_primary', 'relation'])
            ->withTimestamps();
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(BookingService::class);
    }

    public function charges(): HasMany
    {
        return $this->hasMany(BookingCharge::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->latestOfMany();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function recalculateTotals(): void
    {
        $servicesTotal = (float) $this->services()->sum('total_price');
        $chargesTotal = (float) $this->charges()->sum('amount');
        $roomRent = round((float) $this->room_price_per_night * (int) $this->nights, 2);

        $subtotal = $roomRent + (float) $this->extra_bed_charges + $servicesTotal + $chargesTotal;
        $taxable = max(0, $subtotal - (float) $this->discount_amount);
        $taxAmount = round($taxable * ((float) $this->tax_percentage / 100), 2);
        $totalAmount = round(max(0, $taxable + $taxAmount), 2);

        $paidAmount = (float) $this->payments()->sum('amount');
        $refundedAmount = (float) $this->refunds()->sum('amount');
        $netPaid = max(0, $paidAmount - $refundedAmount);
        $balanceAmount = $this->status === 'cancelled'
            ? 0
            : round(max(0, $totalAmount - $paidAmount), 2);

        $this->update([
            'room_rent_total' => $roomRent,
            'additional_services_total' => $servicesTotal,
            'extra_charges_total' => $chargesTotal,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
            'paid_amount' => $paidAmount,
            'refunded_amount' => $refundedAmount,
            'balance_amount' => $balanceAmount,
        ]);

        if ($this->invoice) {
            $paymentStatus = 'unpaid';
            if ($refundedAmount > 0 && $netPaid <= 0) {
                $paymentStatus = 'refunded';
            } elseif ($paidAmount >= $totalAmount && $totalAmount > 0) {
                $paymentStatus = 'paid';
            } elseif ($paidAmount > 0) {
                $paymentStatus = 'partial';
            }

            $this->invoice->update([
                'room_charges' => $roomRent,
                'extra_charges' => round((float) $this->extra_bed_charges + $chargesTotal, 2),
                'services_charges' => $servicesTotal,
                'discount_amount' => $this->discount_amount,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'balance_amount' => $balanceAmount,
                'payment_status' => $paymentStatus,
            ]);
        }
    }
}
