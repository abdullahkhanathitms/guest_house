<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomMaintenance extends Model
{
    protected $table = 'room_maintenance';

    protected $fillable = [
        'room_id',
        'title',
        'description',
        'cost',
        'reported_date',
        'resolved_date',
        'status',
        'technician_name',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:2',
            'reported_date' => 'date',
            'resolved_date' => 'date',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
