<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentReceipt extends Model
{
    protected $fillable = [
        'receipt_number',
        'payment_id',
        'booking_id',
        'guest_id',
        'receipt_date',
        'amount_received',
        'payment_method',
        'previous_balance',
        'remaining_balance',
        'received_by',
        'print_count',
    ];

    protected function casts(): array
    {
        return [
            'receipt_date' => 'datetime',
            'amount_received' => 'decimal:2',
            'previous_balance' => 'decimal:2',
            'remaining_balance' => 'decimal:2',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
