<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\CashSession;
use App\Models\CashTransaction;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Models\PaymentReceipt;
use App\Models\Refund;
use App\Models\Salary;
use App\Models\SalaryPayment;
use App\Models\Staff;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinancialService
{
    public function __construct(
        private readonly LedgerService $ledgerService
    ) {}

    public function getActiveCashSession(?int $userId = null): ?CashSession
    {
        $query = CashSession::query()
            ->where('status', 'open')
            ->latest('opened_at');

        if ($userId !== null) {
            $userSession = (clone $query)->where('cashier_id', $userId)->first();
            if ($userSession) {
                return $userSession;
            }
        }

        return $query->first();
    }

    public function openCashSession(float $openingCash, ?string $notes = null, ?string $sessionDate = null): CashSession
    {
        return DB::transaction(function () use ($openingCash, $notes, $sessionDate): CashSession {
            $userId = Auth::id();
            $date = $sessionDate ?? now()->toDateString();

            $existing = CashSession::query()
                ->where('cashier_id', $userId)
                ->whereDate('session_date', $date)
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'session_date' => 'A cash session for today already exists for your account.',
                ]);
            }

            $openSession = CashSession::query()
                ->where('cashier_id', $userId)
                ->where('status', 'open')
                ->first();

            if ($openSession) {
                throw ValidationException::withMessages([
                    'session_date' => "Please close your previous open session ({$openSession->session_number}) before opening a new one.",
                ]);
            }

            $session = CashSession::create([
                'session_number' => NumberSequenceService::nextCashSessionNumber($date),
                'session_date' => $date,
                'cashier_id' => $userId,
                'opening_cash' => $openingCash,
                'expected_closing_cash' => $openingCash,
                'status' => 'open',
                'opening_notes' => $notes,
                'opened_at' => now(),
            ]);

            ActivityLog::record('opened', 'cash_management', "Opened cash session {$session->session_number}", $session);

            return $session;
        });
    }

    public function closeCashSession(CashSession $session, float $actualClosingCash, ?string $notes = null): CashSession
    {
        return DB::transaction(function () use ($session, $actualClosingCash, $notes): CashSession {
            $session = CashSession::query()->lockForUpdate()->findOrFail($session->id);

            if ($session->status === 'closed') {
                throw ValidationException::withMessages([
                    'status' => 'This cash session is already closed.',
                ]);
            }

            $session->recalculateTotals();
            $session->refresh();

            $diff = round($actualClosingCash - (float) $session->expected_closing_cash, 2);

            $session->update([
                'actual_closing_cash' => $actualClosingCash,
                'cash_difference' => $diff,
                'status' => 'closed',
                'closing_notes' => $notes,
                'closed_at' => now(),
                'closed_by' => Auth::id(),
            ]);

            ActivityLog::record('closed', 'cash_management', "Closed cash session {$session->session_number}", $session);

            return $session->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordPayment(Booking $booking, array $data): Payment
    {
        return DB::transaction(function () use ($booking, $data): Payment {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! empty($data['idempotency_key'])) {
                $duplicate = Payment::query()
                    ->where('idempotency_key', $data['idempotency_key'])
                    ->first();
                if ($duplicate) {
                    return $duplicate->load('receipt');
                }
            }

            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment amount must be greater than zero.',
                ]);
            }

            $previousBalance = (float) $booking->balance_amount;
            $method = $data['payment_method'] ?? 'cash';
            $cashSession = $method === 'cash' ? $this->getActiveCashSession(Auth::id()) : null;

            $payment = Payment::create([
                'payment_number' => NumberSequenceService::nextPaymentNumber(),
                'booking_id' => $booking->id,
                'hotel_id' => $data['hotel_id'] ?? $booking->hotel_id,
                'ledger_account_id' => $data['ledger_account_id'] ?? $booking->ledger_account_id,
                'guest_id' => $booking->guest_id,
                'invoice_id' => $booking->invoice?->id,
                'payment_date' => $data['payment_date'] ?? now(),
                'amount' => $amount,
                'payment_type' => $data['payment_type'] ?? ($amount >= $previousBalance ? 'full' : 'partial'),
                'payment_method' => $method,
                'reference_number' => $data['reference_number'] ?? null,
                'voucher_number' => $data['voucher_number'] ?? $booking->voucher_number,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'notes' => $data['notes'] ?? null,
                'received_by' => Auth::id(),
                'cash_session_id' => $cashSession?->id,
            ]);

            $booking->recalculateTotals();
            $booking->refresh();

            PaymentReceipt::create([
                'receipt_number' => NumberSequenceService::nextReceiptNumber(),
                'payment_id' => $payment->id,
                'booking_id' => $booking->id,
                'guest_id' => $booking->guest_id,
                'receipt_date' => $payment->payment_date,
                'amount_received' => $amount,
                'payment_method' => $method,
                'previous_balance' => $previousBalance,
                'remaining_balance' => $booking->balance_amount,
                'received_by' => Auth::id(),
            ]);

            if ($cashSession) {
                CashTransaction::create([
                    'cash_session_id' => $cashSession->id,
                    'transaction_type' => $payment->payment_type === 'advance' ? 'advance_payment' : 'booking_payment',
                    'direction' => 'in',
                    'amount' => $amount,
                    'reference_type' => Payment::class,
                    'reference_id' => $payment->id,
                    'description' => "Payment {$payment->payment_number} for Booking {$booking->booking_number}",
                    'transaction_at' => $payment->payment_date,
                    'created_by' => Auth::id(),
                ]);
                $cashSession->recalculateTotals();
            }

            if (empty($data['skip_ledger_post']) && ($booking->ledger_account_id || $booking->ledgerEntries()->exists())) {
                $this->ledgerService->recordBookingPaymentToLedger($payment);
            }

            ActivityLog::record('payment_received', 'payments', "Recorded payment {$payment->payment_number} ({$amount})", $payment);

            return $payment->fresh(['receipt', 'booking', 'guest']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordRefund(Booking $booking, array $data): Refund
    {
        return DB::transaction(function () use ($booking, $data): Refund {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            $amount = round((float) $data['amount'], 2);
            $netPaid = round((float) $booking->paid_amount - (float) $booking->refunded_amount, 2);

            if ($amount <= 0 || $amount > $netPaid) {
                throw ValidationException::withMessages([
                    'amount' => 'Refund amount must be positive and cannot exceed net paid amount.',
                ]);
            }

            $method = $data['payment_method'] ?? 'cash';
            $cashSession = $method === 'cash' ? $this->getActiveCashSession(Auth::id()) : null;

            $refund = Refund::create([
                'refund_number' => NumberSequenceService::nextRefundNumber(),
                'booking_id' => $booking->id,
                'guest_id' => $booking->guest_id,
                'payment_id' => $data['payment_id'] ?? null,
                'refund_date' => $data['refund_date'] ?? now(),
                'amount' => $amount,
                'payment_method' => $method,
                'reason' => $data['reason'] ?? null,
                'reference_number' => $data['reference_number'] ?? null,
                'processed_by' => Auth::id(),
                'cash_session_id' => $cashSession?->id,
            ]);

            $booking->recalculateTotals();

            if ($cashSession) {
                CashTransaction::create([
                    'cash_session_id' => $cashSession->id,
                    'transaction_type' => 'refund',
                    'direction' => 'out',
                    'amount' => $amount,
                    'reference_type' => Refund::class,
                    'reference_id' => $refund->id,
                    'description' => "Refund {$refund->refund_number} for Booking {$booking->booking_number}",
                    'transaction_at' => $refund->refund_date,
                    'created_by' => Auth::id(),
                ]);
                $cashSession->recalculateTotals();
            }

            ActivityLog::record('refund_processed', 'payments', "Processed refund {$refund->refund_number} ({$amount})", $refund);

            return $refund;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordExpense(array $data): Expense
    {
        return DB::transaction(function () use ($data): Expense {
            $method = $data['payment_method'] ?? 'cash';
            $cashSession = $method === 'cash' ? $this->getActiveCashSession(Auth::id()) : null;

            $expense = Expense::create([
                'expense_number' => NumberSequenceService::nextExpenseNumber(),
                'expense_date' => $data['expense_date'],
                'expense_category_id' => $data['expense_category_id'],
                'supplier_id' => $data['supplier_id'] ?? null,
                'paid_to' => $data['paid_to'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'amount' => round((float) $data['amount'], 2),
                'payment_method' => $method,
                'reference_number' => $data['reference_number'] ?? null,
                'receipt_path' => $data['receipt_path'] ?? null,
                'added_by' => Auth::id(),
                'cash_session_id' => $cashSession?->id,
            ]);

            if ($cashSession) {
                CashTransaction::create([
                    'cash_session_id' => $cashSession->id,
                    'transaction_type' => ! empty($data['supplier_id']) ? 'supplier_payment' : 'cash_expense',
                    'direction' => 'out',
                    'amount' => $expense->amount,
                    'reference_type' => Expense::class,
                    'reference_id' => $expense->id,
                    'description' => "Expense {$expense->expense_number}: {$expense->title}",
                    'transaction_at' => now(),
                    'created_by' => Auth::id(),
                ]);
                $cashSession->recalculateTotals();
            }

            ActivityLog::record('created', 'expenses', "Recorded expense {$expense->expense_number} ({$expense->amount})", $expense);

            return $expense;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordSalaryPayment(Staff $staff, array $data, ?Salary $salary = null): SalaryPayment
    {
        return DB::transaction(function () use ($staff, $data, $salary): SalaryPayment {
            $salaryCategory = ExpenseCategory::query()->firstOrCreate(
                ['slug' => 'salary-expenses'],
                [
                    'name' => 'Salary Expenses',
                    'description' => 'Staff salaries and advances',
                    'is_system' => true,
                    'is_active' => true,
                ]
            );

            $type = $data['payment_type'] ?? 'salary';
            $amount = round((float) $data['amount'], 2);

            $expense = $this->recordExpense([
                'expense_date' => $data['payment_date'],
                'expense_category_id' => $salaryCategory->id,
                'paid_to' => $staff->full_name,
                'title' => ($type === 'advance' ? 'Advance Salary' : 'Salary Payment')." - {$staff->full_name} ({$staff->employee_code})",
                'description' => $data['notes'] ?? null,
                'amount' => $amount,
                'payment_method' => $data['payment_method'] ?? 'cash',
                'reference_number' => $data['reference_number'] ?? null,
            ]);

            $salaryPayment = SalaryPayment::create([
                'payment_number' => NumberSequenceService::nextSalaryPaymentNumber(),
                'salary_id' => $salary?->id,
                'staff_id' => $staff->id,
                'payment_date' => $data['payment_date'],
                'payment_type' => $type,
                'amount' => $amount,
                'payment_method' => $data['payment_method'] ?? 'cash',
                'reference_number' => $data['reference_number'] ?? null,
                'expense_id' => $expense->id,
                'notes' => $data['notes'] ?? null,
                'paid_by' => Auth::id(),
            ]);

            if ($salary) {
                $salary->recalculate();
            }

            ActivityLog::record('salary_paid', 'staff', "Paid {$type} {$salaryPayment->payment_number} to {$staff->full_name}", $salaryPayment);

            return $salaryPayment;
        });
    }
}
