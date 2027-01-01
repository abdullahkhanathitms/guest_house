<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LedgerEntry extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'ledger_account_id',
        'entry_type',
        'booking_id',
        'payment_id',
        'guest_id',
        'hotel_id',
        'entry_date',
        'description',
        'voucher_number',
        'hotel_name',
        'check_in_date',
        'check_out_date',
        'room_info',
        'persons',
        'nights',
        'rate',
        'amount_received',
        'receivable_amount',
        'running_balance',
        'remarks',
        'payment_method',
        'sort_order',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'check_in_date' => 'date',
            'check_out_date' => 'date',
            'rate' => 'decimal:2',
            'amount_received' => 'decimal:2',
            'receivable_amount' => 'decimal:2',
            'running_balance' => 'decimal:2',
        ];
    }

    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(LedgerEntryHistory::class)->latest('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
