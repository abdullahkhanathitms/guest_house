<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Salary extends Model
{
    protected $fillable = [
        'staff_id',
        'salary_month',
        'base_salary',
        'bonus',
        'deductions',
        'advance_deducted',
        'net_salary',
        'paid_amount',
        'remaining_amount',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'base_salary' => 'decimal:2',
            'bonus' => 'decimal:2',
            'deductions' => 'decimal:2',
            'advance_deducted' => 'decimal:2',
            'net_salary' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
        ];
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalaryPayment::class);
    }

    public function recalculate(): void
    {
        $net = round(max(0, (float) $this->base_salary + (float) $this->bonus - (float) $this->deductions - (float) $this->advance_deducted), 2);
        $paid = (float) $this->payments()->sum('amount');
        $remaining = round(max(0, $net - $paid), 2);
        $status = $paid <= 0 ? 'unpaid' : ($remaining <= 0 ? 'paid' : 'partial');

        $this->update([
            'net_salary' => $net,
            'paid_amount' => $paid,
            'remaining_amount' => $remaining,
            'status' => $status,
        ]);
    }
}
