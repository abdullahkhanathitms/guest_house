<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\LedgerEntryHistory;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LedgerService
{
    public function ensureDefaultAccount(): LedgerAccount
    {
        $account = LedgerAccount::query()
            ->where('is_default', true)
            ->first()
            ?? LedgerAccount::query()->orderBy('id')->first();

        if ($account) {
            return $account;
        }

        return LedgerAccount::create([
            'account_code' => NumberSequenceService::nextLedgerAccountCode(),
            'name' => 'AL ISLAM TR',
            'account_type' => 'client',
            'opening_balance_date' => '2026-07-01',
            'opening_balance' => 0.00,
            'currency_code' => 'SAR',
            'notes' => 'Primary Hotel Financial Ledger Account',
            'is_default' => true,
            'is_active' => true,
            'created_by' => Auth::id(),
        ]);
    }

    /**
     * Recalculate and persist running balances across an account's entries.
     *
     * @return array{opening_balance: float, total_received: float, total_receivable: float, final_net_balance: float}
     */
    public function recalculateAccountBalances(LedgerAccount $account, string $sortMode = 'sequence'): array
    {
        $query = LedgerEntry::query()
            ->where('ledger_account_id', $account->id)
            ->lockForUpdate();

        if ($sortMode === 'date') {
            $query->orderBy('entry_date')->orderBy('sort_order')->orderBy('id');
        } else {
            $query->orderBy('sort_order')->orderBy('id');
        }

        $entries = $query->get();

        $opening = round((float) $account->opening_balance, 2);
        $running = $opening;
        $totalReceived = 0.0;
        $totalReceivable = 0.0;

        foreach ($entries as $entry) {
            $received = round((float) $entry->amount_received, 2);
            $receivable = round((float) $entry->receivable_amount, 2);
            $running = round($running + $receivable - $received, 2);

            $totalReceived = round($totalReceived + $received, 2);
            $totalReceivable = round($totalReceivable + $receivable, 2);

            if ((float) $entry->running_balance !== $running) {
                $entry->running_balance = $running;
                $entry->saveQuietly();
            }
        }

        return [
            'opening_balance' => $opening,
            'total_received' => $totalReceived,
            'total_receivable' => $totalReceivable,
            'final_net_balance' => $running,
        ];
    }

    public function nextSortOrder(int $accountId): int
    {
        $max = (int) LedgerEntry::withTrashed()
            ->where('ledger_account_id', $accountId)
            ->max('sort_order');

        return $max + 10;
    }

    public function syncBookingToLedger(
        Booking $booking,
        ?float $initialAmountReceived = null,
        string $reason = 'Booking synchronized with financial ledger'
    ): LedgerEntry {
        return DB::transaction(function () use ($booking, $initialAmountReceived, $reason): LedgerEntry {
            $booking->loadMissing(['guest', 'hotel', 'room']);

            $accountId = $booking->ledger_account_id ?: $this->ensureDefaultAccount()->id;
            if (! $booking->ledger_account_id) {
                $booking->update(['ledger_account_id' => $accountId]);
            }

            $account = LedgerAccount::query()->lockForUpdate()->findOrFail($accountId);

            $entry = LedgerEntry::query()
                ->where('booking_id', $booking->id)
                ->where('entry_type', 'booking')
                ->first();

            $hotelName = $booking->hotel?->name
                ?? $booking->room?->hotel?->name
                ?? null;

            $persons = max(1, (int) ($booking->persons ?: ($booking->adults + $booking->children)));
            $receivable = $booking->status === 'cancelled'
                ? 0.00
                : round((float) $booking->total_amount, 2);

            // Preserve any separate payment entries already posted after booking creation
            $separatePaymentsSum = (float) LedgerEntry::query()
                ->where('booking_id', $booking->id)
                ->where('entry_type', 'payment')
                ->sum('amount_received');

            $bookingRowReceived = $initialAmountReceived !== null
                ? round($initialAmountReceived, 2)
                : ($entry ? round((float) $entry->amount_received, 2) : round(max(0, (float) $booking->paid_amount - $separatePaymentsSum), 2));

            $payload = [
                'ledger_account_id' => $account->id,
                'entry_type' => 'booking',
                'booking_id' => $booking->id,
                'guest_id' => $booking->guest_id,
                'hotel_id' => $booking->hotel_id ?? $booking->room?->hotel_id,
                'entry_date' => $booking->booking_date?->toDateString() ?? now()->toDateString(),
                'description' => $booking->haji_name_description ?: ($booking->guest?->full_name ?? $booking->booking_number),
                'voucher_number' => $booking->voucher_number,
                'hotel_name' => $hotelName,
                'check_in_date' => $booking->check_in_date?->toDateString(),
                'check_out_date' => $booking->check_out_date?->toDateString(),
                'room_info' => $booking->room_info ?: ($booking->room ? ($booking->room->room_info ?: $booking->room->room_number) : null),
                'persons' => $persons,
                'nights' => (int) $booking->nights,
                'rate' => round((float) $booking->room_price_per_night, 2),
                'amount_received' => $bookingRowReceived,
                'receivable_amount' => $receivable,
                'remarks' => $booking->remarks ?? $booking->notes,
                'updated_by' => Auth::id(),
            ];

            if ($entry) {
                $previous = $this->snapshotEntry($entry);
                $entry->update($payload);
                $this->recordHistory($account->id, $entry->id, $booking->id, 'updated', $previous, $this->snapshotEntry($entry->fresh()), $reason);
            } else {
                $payload['sort_order'] = $this->nextSortOrder($account->id);
                $payload['created_by'] = Auth::id();
                $entry = LedgerEntry::create($payload);
                $this->recordHistory($account->id, $entry->id, $booking->id, 'created', null, $this->snapshotEntry($entry), $reason);
            }

            $this->recalculateAccountBalances($account);

            return $entry->fresh();
        });
    }

    public function recordBookingPaymentToLedger(Payment $payment): ?LedgerEntry
    {
        return DB::transaction(function () use ($payment): ?LedgerEntry {
            $payment->loadMissing(['booking.hotel', 'booking.room.hotel', 'guest']);
            $booking = $payment->booking;

            $accountId = $payment->ledger_account_id
                ?: $booking?->ledger_account_id
                ?: $this->ensureDefaultAccount()->id;

            $account = LedgerAccount::query()->lockForUpdate()->findOrFail($accountId);

            // Prevent duplicate ledger row for the same payment
            $existing = LedgerEntry::query()->where('payment_id', $payment->id)->first();
            if ($existing) {
                return $existing;
            }

            $hotelId = $payment->hotel_id ?? $booking?->hotel_id ?? $booking?->room?->hotel_id;
            $hotelName = $booking?->hotel?->name ?? $booking?->room?->hotel?->name;

            $entry = LedgerEntry::create([
                'ledger_account_id' => $account->id,
                'entry_type' => 'payment',
                'booking_id' => $booking?->id,
                'payment_id' => $payment->id,
                'guest_id' => $payment->guest_id ?? $booking?->guest_id,
                'hotel_id' => $hotelId,
                'entry_date' => $payment->payment_date?->toDateString() ?? now()->toDateString(),
                'description' => $payment->notes ?: ('Payment Received - '.($booking?->haji_name_description ?: $payment->guest?->full_name ?? $payment->payment_number)),
                'voucher_number' => $payment->voucher_number ?: $payment->reference_number ?: $booking?->voucher_number,
                'hotel_name' => $hotelName,
                'nights' => 0,
                'amount_received' => round((float) $payment->amount, 2),
                'receivable_amount' => 0.00,
                'remarks' => $payment->notes,
                'payment_method' => $payment->payment_method,
                'sort_order' => $this->nextSortOrder($account->id),
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            $this->recordHistory($account->id, $entry->id, $booking?->id, 'created', null, $this->snapshotEntry($entry), "Payment {$payment->payment_number} recorded");
            $this->recalculateAccountBalances($account);

            return $entry->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createManualEntry(LedgerAccount $account, array $data): LedgerEntry
    {
        return DB::transaction(function () use ($account, $data): LedgerEntry {
            $account = LedgerAccount::query()->lockForUpdate()->findOrFail($account->id);
            $hotel = ! empty($data['hotel_id']) ? Hotel::find($data['hotel_id']) : null;

            $entryType = $data['entry_type'] ?? 'payment';
            $persons = isset($data['persons']) && $data['persons'] !== '' ? (int) $data['persons'] : null;
            $nights = isset($data['nights']) && $data['nights'] !== '' ? (int) $data['nights'] : null;
            if ($nights === null && ! empty($data['check_in_date']) && ! empty($data['check_out_date'])) {
                $nights = max(0, (int) Carbon::parse($data['check_in_date'])->diffInDays(Carbon::parse($data['check_out_date'])));
            }
            if ($entryType === 'payment' && $nights === null) {
                $nights = 0;
            }

            $rate = isset($data['rate']) && $data['rate'] !== '' ? round((float) $data['rate'], 2) : null;
            $received = round((float) ($data['amount_received'] ?? 0), 2);
            $receivable = round((float) ($data['receivable_amount'] ?? 0), 2);

            $sortOrder = isset($data['sort_order']) && $data['sort_order'] !== '' && $data['sort_order'] !== null
                ? (int) $data['sort_order']
                : $this->nextSortOrder($account->id);

            $entry = LedgerEntry::create([
                'ledger_account_id' => $account->id,
                'entry_type' => $entryType,
                'booking_id' => $data['booking_id'] ?? null,
                'guest_id' => $data['guest_id'] ?? null,
                'hotel_id' => $hotel?->id,
                'entry_date' => $data['entry_date'],
                'description' => $data['description'],
                'voucher_number' => $data['voucher_number'] ?? null,
                'hotel_name' => $hotel?->name ?? ($data['hotel_name'] ?? null),
                'check_in_date' => $data['check_in_date'] ?? null,
                'check_out_date' => $data['check_out_date'] ?? null,
                'room_info' => $data['room_info'] ?? null,
                'persons' => $persons,
                'nights' => $nights,
                'rate' => $rate,
                'amount_received' => $received,
                'receivable_amount' => $receivable,
                'remarks' => $data['remarks'] ?? null,
                'payment_method' => $data['payment_method'] ?? null,
                'sort_order' => $sortOrder,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            $this->recordHistory($account->id, $entry->id, $entry->booking_id, 'created', null, $this->snapshotEntry($entry), $data['change_reason'] ?? 'Manual ledger entry created');
            $this->recalculateAccountBalances($account);

            ActivityLog::record('created', 'ledger', "Added {$entryType} ledger entry: {$entry->description}", $entry);

            return $entry->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateEntry(LedgerEntry $entry, array $data, ?string $reason = null): LedgerEntry
    {
        return DB::transaction(function () use ($entry, $data, $reason): LedgerEntry {
            $entry = LedgerEntry::query()->lockForUpdate()->findOrFail($entry->id);
            $account = LedgerAccount::query()->lockForUpdate()->findOrFail($entry->ledger_account_id);
            $previous = $this->snapshotEntry($entry);

            $hotel = ! empty($data['hotel_id']) ? Hotel::find($data['hotel_id']) : null;
            $hotelName = $hotel?->name ?? ($data['hotel_name'] ?? $entry->hotel_name);

            $nights = array_key_exists('nights', $data) && $data['nights'] !== '' && $data['nights'] !== null
                ? (int) $data['nights']
                : $entry->nights;
            if (! empty($data['check_in_date']) && ! empty($data['check_out_date']) && (! isset($data['nights']) || $data['nights'] === '')) {
                $nights = max(0, (int) Carbon::parse($data['check_in_date'])->diffInDays(Carbon::parse($data['check_out_date'])));
            }

            $entry->update([
                'entry_type' => $data['entry_type'] ?? $entry->entry_type,
                'hotel_id' => array_key_exists('hotel_id', $data) ? ($hotel?->id) : $entry->hotel_id,
                'hotel_name' => $hotelName,
                'entry_date' => $data['entry_date'] ?? $entry->entry_date,
                'description' => $data['description'] ?? $entry->description,
                'voucher_number' => array_key_exists('voucher_number', $data) ? $data['voucher_number'] : $entry->voucher_number,
                'check_in_date' => array_key_exists('check_in_date', $data) ? $data['check_in_date'] : $entry->check_in_date,
                'check_out_date' => array_key_exists('check_out_date', $data) ? $data['check_out_date'] : $entry->check_out_date,
                'room_info' => array_key_exists('room_info', $data) ? $data['room_info'] : $entry->room_info,
                'persons' => array_key_exists('persons', $data) ? ($data['persons'] !== '' && $data['persons'] !== null ? (int) $data['persons'] : null) : $entry->persons,
                'nights' => $nights,
                'rate' => array_key_exists('rate', $data) ? ($data['rate'] !== '' && $data['rate'] !== null ? round((float) $data['rate'], 2) : null) : $entry->rate,
                'amount_received' => array_key_exists('amount_received', $data) ? round((float) ($data['amount_received'] ?? 0), 2) : $entry->amount_received,
                'receivable_amount' => array_key_exists('receivable_amount', $data) ? round((float) ($data['receivable_amount'] ?? 0), 2) : $entry->receivable_amount,
                'remarks' => array_key_exists('remarks', $data) ? $data['remarks'] : $entry->remarks,
                'payment_method' => array_key_exists('payment_method', $data) ? $data['payment_method'] : $entry->payment_method,
                'sort_order' => array_key_exists('sort_order', $data) && $data['sort_order'] !== '' && $data['sort_order'] !== null ? (int) $data['sort_order'] : $entry->sort_order,
                'updated_by' => Auth::id(),
            ]);

            $this->recordHistory($account->id, $entry->id, $entry->booking_id, 'updated', $previous, $this->snapshotEntry($entry->fresh()), $reason ?? 'Ledger entry updated');
            $this->recalculateAccountBalances($account);

            ActivityLog::record('updated', 'ledger', "Updated ledger entry: {$entry->description}", $entry);

            return $entry->fresh();
        });
    }

    public function deleteEntry(LedgerEntry $entry, ?string $reason = null): void
    {
        DB::transaction(function () use ($entry, $reason): void {
            $entry = LedgerEntry::query()->lockForUpdate()->findOrFail($entry->id);
            $account = LedgerAccount::query()->lockForUpdate()->findOrFail($entry->ledger_account_id);
            $previous = $this->snapshotEntry($entry);

            $this->recordHistory($account->id, $entry->id, $entry->booking_id, 'deleted', $previous, null, $reason ?? 'Ledger entry removed');
            $entry->delete();
            $this->recalculateAccountBalances($account);

            ActivityLog::record('deleted', 'ledger', "Deleted ledger entry: {$previous['description']}", $entry);
        });
    }

    /**
     * Build complete filtered statement with accurate running balances and grand totals.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildStatement(LedgerAccount $account, array $filters = []): array
    {
        $sortMode = ($filters['sort_mode'] ?? 'sequence') === 'date' ? 'date' : 'sequence';
        $fromDate = $filters['from_date'] ?? null;
        $toDate = $filters['to_date'] ?? null;
        $hotelId = $filters['hotel_id'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));
        $voucher = trim((string) ($filters['voucher_number'] ?? ''));
        $entryType = trim((string) ($filters['entry_type'] ?? ''));

        $allQuery = LedgerEntry::with(['hotel', 'booking', 'guest'])
            ->where('ledger_account_id', $account->id);

        if ($sortMode === 'date') {
            $allQuery->orderBy('entry_date')->orderBy('sort_order')->orderBy('id');
        } else {
            $allQuery->orderBy('sort_order')->orderBy('id');
        }

        $allEntries = $allQuery->get();

        $hasSubsetFilter = ! empty($hotelId) || $search !== '' || $voucher !== '' || $entryType !== '';
        $openingBalance = round((float) $account->opening_balance, 2);
        $openingDate = $account->opening_balance_date?->toDateString();

        // First compute full account running balance across every entry
        $running = $openingBalance;
        $priorBalanceBeforeFromDate = $openingBalance;
        $hasEntriesBeforeFromDate = false;

        foreach ($allEntries as $entry) {
            $received = round((float) $entry->amount_received, 2);
            $receivable = round((float) $entry->receivable_amount, 2);

            if (! empty($fromDate) && $entry->entry_date && $entry->entry_date->toDateString() < $fromDate) {
                $priorBalanceBeforeFromDate = round($priorBalanceBeforeFromDate + $receivable - $received, 2);
                $hasEntriesBeforeFromDate = true;
            }

            $running = round($running + $receivable - $received, 2);
            $entry->setAttribute('computed_balance', $running);
        }

        // Apply user filters
        $filtered = $allEntries->filter(function (LedgerEntry $entry) use ($fromDate, $toDate, $hotelId, $search, $voucher, $entryType): bool {
            $dateStr = $entry->entry_date?->toDateString();
            if (! empty($fromDate) && $dateStr && $dateStr < $fromDate) {
                return false;
            }
            if (! empty($toDate) && $dateStr && $dateStr > $toDate) {
                return false;
            }
            if (! empty($hotelId) && (int) $entry->hotel_id !== (int) $hotelId) {
                return false;
            }
            if ($entryType !== '' && $entry->entry_type !== $entryType) {
                return false;
            }
            if ($voucher !== '' && stripos((string) $entry->voucher_number, $voucher) === false) {
                return false;
            }
            if ($search !== '') {
                $haystack = implode(' ', [
                    (string) $entry->description,
                    (string) $entry->voucher_number,
                    (string) ($entry->hotel?->name ?? $entry->hotel_name),
                    (string) $entry->room_info,
                    (string) $entry->remarks,
                ]);
                if (stripos($haystack, $search) === false) {
                    return false;
                }
            }

            return true;
        })->values();

        // When subset filters are active, calculate running balance across displayed subset cleanly
        $displayOpeningBalance = $hasSubsetFilter
            ? 0.00
            : ($hasEntriesBeforeFromDate ? $priorBalanceBeforeFromDate : $openingBalance);

        $displayOpeningDate = $hasEntriesBeforeFromDate && ! $hasSubsetFilter
            ? $fromDate
            : ($openingDate ?: ($fromDate ?: now()->toDateString()));

        if ($hasSubsetFilter) {
            $subsetRunning = 0.00;
            foreach ($filtered as $entry) {
                $subsetRunning = round($subsetRunning + (float) $entry->receivable_amount - (float) $entry->amount_received, 2);
                $entry->setAttribute('computed_balance', $subsetRunning);
            }
        }

        $totalReceived = round((float) $filtered->sum('amount_received'), 2);
        $totalReceivable = round((float) $filtered->sum('receivable_amount'), 2);
        $finalNetBalance = round($displayOpeningBalance + $totalReceivable - $totalReceived, 2);

        return [
            'account' => $account,
            'entries' => $filtered,
            'openingBalance' => $displayOpeningBalance,
            'openingDate' => $displayOpeningDate,
            'totalReceived' => $totalReceived,
            'totalReceivable' => $totalReceivable,
            'finalNetBalance' => $finalNetBalance,
            'isSubsetFiltered' => $hasSubsetFilter,
            'sortMode' => $sortMode,
            'filters' => [
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'hotel_id' => $hotelId,
                'search' => $search,
                'voucher_number' => $voucher,
                'entry_type' => $entryType,
                'sort_mode' => $sortMode,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshotEntry(LedgerEntry $entry): array
    {
        return [
            'entry_date' => $entry->entry_date?->toDateString(),
            'entry_type' => $entry->entry_type,
            'description' => $entry->description,
            'voucher_number' => $entry->voucher_number,
            'hotel_id' => $entry->hotel_id,
            'hotel_name' => $entry->hotel_name,
            'check_in_date' => $entry->check_in_date?->toDateString(),
            'check_out_date' => $entry->check_out_date?->toDateString(),
            'room_info' => $entry->room_info,
            'persons' => $entry->persons,
            'nights' => $entry->nights,
            'rate' => (float) ($entry->rate ?? 0),
            'amount_received' => (float) $entry->amount_received,
            'receivable_amount' => (float) $entry->receivable_amount,
            'running_balance' => (float) $entry->running_balance,
            'remarks' => $entry->remarks,
            'sort_order' => (int) $entry->sort_order,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $previous
     * @param  array<string, mixed>|null  $new
     */
    private function recordHistory(
        int $accountId,
        ?int $entryId,
        ?int $bookingId,
        string $action,
        ?array $previous,
        ?array $new,
        ?string $reason
    ): void {
        LedgerEntryHistory::create([
            'ledger_account_id' => $accountId,
            'ledger_entry_id' => $entryId,
            'booking_id' => $bookingId,
            'action' => $action,
            'previous_values' => $previous,
            'new_values' => $new,
            'change_reason' => $reason,
            'changed_by' => Auth::id(),
        ]);
    }
}
