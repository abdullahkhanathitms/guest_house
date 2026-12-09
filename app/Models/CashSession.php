<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashSession extends Model
{
    protected $fillable = [
        'session_number',
        'session_date',
        'cashier_id',
        'opening_cash',
        'total_cash_received',
        'total_cash_expenses',
        'total_cash_refunds',
        'expected_closing_cash',
        'actual_closing_cash',
        'cash_difference',
        'status',
        'opening_notes',
        'closing_notes',
        'opened_at',
        'closed_at',
        'closed_by',
    ];

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'opening_cash' => 'decimal:2',
            'total_cash_received' => 'decimal:2',
            'total_cash_expenses' => 'decimal:2',
            'total_cash_refunds' => 'decimal:2',
            'expected_closing_cash' => 'decimal:2',
            'actual_closing_cash' => 'decimal:2',
            'cash_difference' => 'decimal:2',
        ];
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CashTransaction::class);
    }

    public function recalculateTotals(): void
    {
        $received = (float) $this->transactions()
            ->where('direction', 'in')
            ->sum('amount');

        $expenses = (float) $this->transactions()
            ->where('direction', 'out')
            ->whereIn('transaction_type', ['cash_expense', 'supplier_payment'])
            ->sum('amount');

        $refunds = (float) $this->transactions()
            ->where('direction', 'out')
            ->where('transaction_type', 'refund')
            ->sum('amount');

        $expected = round((float) $this->opening_cash + $received - $expenses - $refunds, 2);
        $diff = $this->actual_closing_cash !== null
            ? round((float) $this->actual_closing_cash - $expected, 2)
            : null;

        $this->update([
            'total_cash_received' => $received,
            'total_cash_expenses' => $expenses,
            'total_cash_refunds' => $refunds,
            'expected_closing_cash' => $expected,
            'cash_difference' => $diff,
        ]);
    }
}
