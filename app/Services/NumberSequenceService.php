<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CashSession;
use App\Models\Expense;
use App\Models\Guest;
use App\Models\Hotel;
use App\Models\Invoice;
use App\Models\LedgerAccount;
use App\Models\Payment;
use App\Models\PaymentReceipt;
use App\Models\Refund;
use App\Models\SalaryPayment;
use App\Models\Setting;
use App\Models\Staff;
use Illuminate\Database\Eloquent\Model;

class NumberSequenceService
{
    public static function nextBookingNumber(): string
    {
        $prefix = (string) Setting::getValue('booking_prefix', 'BK-');

        return self::nextCode(Booking::class, 'booking_number', $prefix, 1001);
    }

    public static function nextInvoiceNumber(): string
    {
        $prefix = (string) Setting::getValue('invoice_prefix', 'INV-');

        return self::nextCode(Invoice::class, 'invoice_number', $prefix, 1001);
    }

    public static function nextReceiptNumber(): string
    {
        $prefix = (string) Setting::getValue('receipt_prefix', 'RCP-');

        return self::nextCode(PaymentReceipt::class, 'receipt_number', $prefix, 1001);
    }

    public static function nextPaymentNumber(): string
    {
        return self::nextCode(Payment::class, 'payment_number', 'PAY-', 1001);
    }

    public static function nextRefundNumber(): string
    {
        return self::nextCode(Refund::class, 'refund_number', 'RFD-', 1001);
    }

    public static function nextExpenseNumber(): string
    {
        return self::nextCode(Expense::class, 'expense_number', 'EXP-', 1001);
    }

    public static function nextGuestCode(): string
    {
        return self::nextCode(Guest::class, 'guest_code', 'GST-', 1001);
    }

    public static function nextEmployeeCode(): string
    {
        return self::nextCode(Staff::class, 'employee_code', 'EMP-', 1001);
    }

    public static function nextHotelCode(): string
    {
        return self::nextCode(Hotel::class, 'hotel_code', 'HTL-', 1001);
    }

    public static function nextLedgerAccountCode(): string
    {
        return self::nextCode(LedgerAccount::class, 'account_code', 'LED-', 1001);
    }

    public static function nextSalaryPaymentNumber(): string
    {
        return self::nextCode(SalaryPayment::class, 'payment_number', 'SAL-', 1001);
    }

    public static function nextCashSessionNumber(string $date): string
    {
        $compactDate = str_replace('-', '', $date);
        $prefix = 'CSH-'.$compactDate.'-';

        $count = CashSession::query()
            ->where('session_number', 'like', $prefix.'%')
            ->count();

        return $prefix.str_pad((string) ($count + 1), 2, '0', STR_PAD_LEFT);
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private static function nextCode(string $modelClass, string $column, string $prefix, int $startAt): string
    {
        $query = $modelClass::query();

        if (method_exists($modelClass, 'bootSoftDeletes')) {
            $query->withTrashed();
        }

        $latest = $query->orderByDesc('id')->value($column);
        $nextNumber = $startAt;

        if (is_string($latest) && preg_match('/(\d+)$/', $latest, $matches) === 1) {
            $nextNumber = max($startAt, ((int) $matches[1]) + 1);
        }

        while ($modelClass::query()
            ->when(method_exists($modelClass, 'bootSoftDeletes'), fn ($q) => $q->withTrashed())
            ->where($column, $prefix.$nextNumber)
            ->exists()) {
            $nextNumber++;
        }

        return $prefix.$nextNumber;
    }
}
