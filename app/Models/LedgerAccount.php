<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LedgerAccount extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'account_code',
        'name',
        'account_type',
        'contact_person',
        'phone',
        'email',
        'address',
        'opening_balance_date',
        'opening_balance',
        'currency_code',
        'notes',
        'is_default',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance_date' => 'date',
            'opening_balance' => 'decimal:2',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getCurrentNetBalanceAttribute(): float
    {
        $opening = (float) $this->opening_balance;
        $receivable = (float) $this->entries()->sum('receivable_amount');
        $received = (float) $this->entries()->sum('amount_received');

        return round($opening + $receivable - $received, 2);
    }
}
