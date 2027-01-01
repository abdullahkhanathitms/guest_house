<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'hotel_id',
        'room_number',
        'room_name',
        'room_info',
        'room_type_id',
        'floor',
        'capacity',
        'num_beds',
        'extra_bed_available',
        'extra_bed_price',
        'regular_price',
        'seasonal_price',
        'is_seasonal_active',
        'description',
        'facilities',
        'status',
        'cleaning_status',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'facilities' => 'array',
            'extra_bed_available' => 'boolean',
            'extra_bed_price' => 'decimal:2',
            'regular_price' => 'decimal:2',
            'seasonal_price' => 'decimal:2',
            'is_seasonal_active' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(RoomImage::class);
    }

    public function pricings(): HasMany
    {
        return $this->hasMany(RoomPricing::class);
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(RoomMaintenance::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function getEffectivePriceAttribute(): float
    {
        $today = now()->toDateString();

        $activeSeasonalRule = $this->pricings()
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->latest('id')
            ->first();

        if ($activeSeasonalRule) {
            return (float) $activeSeasonalRule->price;
        }

        if ($this->is_seasonal_active && $this->seasonal_price !== null) {
            return (float) $this->seasonal_price;
        }

        return (float) $this->regular_price;
    }

    public function isAvailableForDates(CarbonInterface $checkIn, CarbonInterface $checkOut, ?int $ignoreBookingId = null): bool
    {
        if (! $this->is_active || in_array($this->status, ['maintenance', 'out_of_order'], true)) {
            return false;
        }

        $query = $this->bookings()
            ->whereIn('status', ['reserved', 'checked_in'])
            ->where('check_in_date', '<', $checkOut->toDateString())
            ->where('check_out_date', '>', $checkIn->toDateString());

        if ($ignoreBookingId !== null) {
            $query->where('id', '!=', $ignoreBookingId);
        }

        return ! $query->exists();
    }

    public function canBeDeleted(): bool
    {
        return ! $this->bookings()->withTrashed()->exists() && ! $this->maintenances()->exists();
    }

    public function getPrimaryImageUrlAttribute(): string
    {
        $primary = $this->images->firstWhere('is_primary', true) ?? $this->images->first();
        if ($primary && ! empty($primary->image_path)) {
            return asset('storage/'.$primary->image_path);
        }

        return asset('images/hotel-deluxe-room.jpg');
    }
}
