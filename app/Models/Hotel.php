<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Hotel extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'hotel_code',
        'name',
        'address',
        'contact_person',
        'phone',
        'email',
        'description',
        'image_path',
        'status',
        'remarks',
        'is_default',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canBeDeleted(): bool
    {
        return ! $this->rooms()->withTrashed()->exists()
            && ! $this->bookings()->withTrashed()->exists()
            && ! $this->ledgerEntries()->withTrashed()->exists();
    }

    public function getImageUrlAttribute(): string
    {
        if (! empty($this->image_path)) {
            return asset('storage/'.$this->image_path);
        }

        return asset('images/hotel-exterior.jpg');
    }
}
