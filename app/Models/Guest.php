<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Guest extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'guest_code',
        'full_name',
        'father_husband_name',
        'cnic',
        'phone',
        'alternate_phone',
        'email',
        'address',
        'city',
        'country',
        'nationality',
        'passport_number',
        'visa_number',
        'visa_expiry',
        'guest_type',
        'is_group',
        'group_description',
        'photo_path',
        'cnic_front_path',
        'cnic_back_path',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'visa_expiry' => 'date',
            'is_group' => 'boolean',
        ];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(GuestDocument::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function accompanyingBookings(): BelongsToMany
    {
        return $this->belongsToMany(Booking::class, 'booking_guests')
            ->withPivot(['is_primary', 'relation'])
            ->withTimestamps();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function canBeDeleted(): bool
    {
        return ! $this->bookings()->withTrashed()->exists()
            && ! $this->payments()->withTrashed()->exists()
            && ! $this->invoices()->withTrashed()->exists()
            && ! $this->ledgerEntries()->withTrashed()->exists();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getOutstandingBalanceAttribute(): float
    {
        return (float) $this->bookings()
            ->where('status', '!=', 'cancelled')
            ->sum('balance_amount');
    }

    public function getIsRepeatGuestAttribute(): bool
    {
        return $this->bookings()->count() > 1;
    }
}
