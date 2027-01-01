<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Guest;
use App\Models\Hotel;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\LedgerEntryHistory;
use App\Services\ExcelExportService;
use App\Services\LedgerService;
use App\Services\NumberSequenceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LedgerController extends Controller
{
    public function __construct(
        private readonly LedgerService $ledgerService,
        private readonly ExcelExportService $excelExportService
    ) {}

    public function index(Request $request): View
    {
        $defaultAccount = $this->ledgerService->ensureDefaultAccount();
        $accounts = LedgerAccount::query()->where('is_active', true)->orderBy('name')->get();

        $accountId = $request->input('account_id') ?: $defaultAccount->id;
        $account = LedgerAccount::query()->find($accountId) ?? $defaultAccount;

        $statement = $this->ledgerService->buildStatement($account, $request->only([
            'from_date',
            'to_date',
            'hotel_id',
            'search',
            'voucher_number',
            'entry_type',
            'sort_mode',
        ]));

        $hotels = Hotel::query()->orderBy('name')->get();
        $guests = Guest::query()->orderBy('full_name')->get();
        $histories = LedgerEntryHistory::with('changedByUser')
            ->where('ledger_account_id', $account->id)
            ->latest('id')
            ->limit(25)
            ->get();

        return view('ledger.index', [
            'accounts' => $accounts,
            'account' => $account,
            'statement' => $statement,
            'hotels' => $hotels,
            'guests' => $guests,
            'histories' => $histories,
        ]);
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:ledger_accounts,name'],
            'account_type' => ['required', 'in:client,agent,corporate,general'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'opening_balance_date' => ['required', 'date'],
            'opening_balance' => ['required', 'numeric'],
            'currency_code' => ['required', 'string', 'max:10'],
            'notes' => ['nullable', 'string'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('is_default')) {
            LedgerAccount::query()->update(['is_default' => false]);
        }

        $account = LedgerAccount::create([
            'account_code' => NumberSequenceService::nextLedgerAccountCode(),
            'name' => $validated['name'],
            'account_type' => $validated['account_type'],
            'contact_person' => $validated['contact_person'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'opening_balance_date' => $validated['opening_balance_date'],
            'opening_balance' => round((float) $validated['opening_balance'], 2),
            'currency_code' => strtoupper($validated['currency_code']),
            'notes' => $validated['notes'] ?? null,
            'is_default' => $request->boolean('is_default'),
            'is_active' => true,
            'created_by' => Auth::id(),
        ]);

        ActivityLog::record('created', 'ledger', "Created ledger account {$account->name}", $account);

        return redirect()->route('ledger.index', ['account_id' => $account->id])
            ->with('success', "Ledger account {$account->name} created.");
    }

    public function updateAccount(Request $request, LedgerAccount $account): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:ledger_accounts,name,'.$account->id],
            'account_type' => ['required', 'in:client,agent,corporate,general'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'opening_balance_date' => ['required', 'date'],
            'opening_balance' => ['required', 'numeric'],
            'currency_code' => ['required', 'string', 'max:10'],
            'notes' => ['nullable', 'string'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $account, $validated): void {
            if ($request->boolean('is_default')) {
                LedgerAccount::query()->where('id', '!=', $account->id)->update(['is_default' => false]);
            }

            $oldOpening = (float) $account->opening_balance;
            $newOpening = round((float) $validated['opening_balance'], 2);

            $account->update([
                'name' => $validated['name'],
                'account_type' => $validated['account_type'],
                'contact_person' => $validated['contact_person'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'opening_balance_date' => $validated['opening_balance_date'],
                'opening_balance' => $newOpening,
                'currency_code' => strtoupper($validated['currency_code']),
                'notes' => $validated['notes'] ?? null,
                'is_default' => $request->boolean('is_default'),
            ]);

            if ($oldOpening !== $newOpening) {
                LedgerEntryHistory::create([
                    'ledger_account_id' => $account->id,
                    'action' => 'opening_balance_updated',
                    'previous_values' => ['opening_balance' => $oldOpening],
                    'new_values' => ['opening_balance' => $newOpening],
                    'change_reason' => 'Opening balance updated',
                    'changed_by' => Auth::id(),
                ]);
            }

            $this->ledgerService->recalculateAccountBalances($account);
        });

        ActivityLog::record('updated', 'ledger', "Updated ledger account {$account->name}", $account);

        return redirect()->route('ledger.index', ['account_id' => $account->id])
            ->with('success', "Ledger account {$account->name} updated and running balances recalculated.");
    }

    public function storeEntry(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ledger_account_id' => ['required', 'exists:ledger_accounts,id'],
            'entry_type' => ['required', 'in:booking,payment,adjustment,refund'],
            'entry_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'voucher_number' => ['nullable', 'string', 'max:80'],
            'hotel_id' => ['nullable', 'exists:hotels,id'],
            'hotel_name' => ['nullable', 'string', 'max:255'],
            'guest_id' => ['nullable', 'exists:guests,id'],
            'check_in_date' => ['nullable', 'date'],
            'check_out_date' => ['nullable', 'date', 'after_or_equal:check_in_date'],
            'room_info' => ['nullable', 'string', 'max:120'],
            'persons' => ['nullable', 'integer', 'min:0', 'max:500'],
            'nights' => ['nullable', 'integer', 'min:0', 'max:365'],
            'rate' => ['nullable', 'numeric', 'min:0'],
            'amount_received' => ['nullable', 'numeric', 'min:0'],
            'receivable_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:40'],
            'remarks' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'change_reason' => ['nullable', 'string', 'max:255'],
        ]);

        if (
            ($validated['entry_type'] === 'payment')
            && ((float) ($validated['amount_received'] ?? 0) <= 0)
        ) {
            return back()->withInput()->withErrors(['amount_received' => 'Payment amount received must be greater than zero.']);
        }

        $account = LedgerAccount::findOrFail($validated['ledger_account_id']);
        $this->ledgerService->createManualEntry($account, $validated);

        return redirect()->route('ledger.index', ['account_id' => $account->id])
            ->with('success', 'Financial ledger entry recorded successfully.');
    }

    public function updateEntry(Request $request, LedgerEntry $entry): RedirectResponse
    {
        $validated = $request->validate([
            'entry_type' => ['required', 'in:booking,payment,adjustment,refund'],
            'entry_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'voucher_number' => ['nullable', 'string', 'max:80'],
            'hotel_id' => ['nullable', 'exists:hotels,id'],
            'hotel_name' => ['nullable', 'string', 'max:255'],
            'check_in_date' => ['nullable', 'date'],
            'check_out_date' => ['nullable', 'date', 'after_or_equal:check_in_date'],
            'room_info' => ['nullable', 'string', 'max:120'],
            'persons' => ['nullable', 'integer', 'min:0', 'max:500'],
            'nights' => ['nullable', 'integer', 'min:0', 'max:365'],
            'rate' => ['nullable', 'numeric', 'min:0'],
            'amount_received' => ['required', 'numeric', 'min:0'],
            'receivable_amount' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:40'],
            'remarks' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'change_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $this->ledgerService->updateEntry($entry, $validated, $validated['change_reason'] ?? 'Updated from Financial Ledger');

        return redirect()->route('ledger.index', ['account_id' => $entry->ledger_account_id])
            ->with('success', 'Ledger entry updated and running balances recalculated.');
    }

    public function moveEntry(Request $request, LedgerEntry $entry): RedirectResponse
    {
        $direction = $request->input('direction') === 'up' ? 'up' : 'down';

        DB::transaction(function () use ($entry, $direction): void {
            $account = LedgerAccount::query()->lockForUpdate()->findOrFail($entry->ledger_account_id);
            $ordered = LedgerEntry::query()
                ->where('ledger_account_id', $account->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->values();

            $idx = $ordered->search(fn (LedgerEntry $item) => $item->id === $entry->id);
            if ($idx === false) {
                return;
            }

            $swapIdx = $direction === 'up' ? $idx - 1 : $idx + 1;
            if (! isset($ordered[$swapIdx])) {
                return;
            }

            // Normalize sort_order in steps of 10 before swapping
            foreach ($ordered as $i => $item) {
                $item->sort_order = ($i + 1) * 10;
            }

            $tmp = $ordered[$idx]->sort_order;
            $ordered[$idx]->sort_order = $ordered[$swapIdx]->sort_order;
            $ordered[$swapIdx]->sort_order = $tmp;

            foreach ($ordered as $item) {
                $item->saveQuietly();
            }

            LedgerEntryHistory::create([
                'ledger_account_id' => $account->id,
                'ledger_entry_id' => $entry->id,
                'action' => 'reordered',
                'change_reason' => "Moved entry {$direction} in posting sequence",
                'changed_by' => Auth::id(),
            ]);

            $this->ledgerService->recalculateAccountBalances($account);
        });

        return back()->with('success', 'Ledger sequence updated.');
    }

    public function destroyEntry(Request $request, LedgerEntry $entry): RedirectResponse
    {
        $accountId = $entry->ledger_account_id;
        $this->ledgerService->deleteEntry($entry, $request->input('reason', 'Deleted from Financial Ledger'));

        return redirect()->route('ledger.index', ['account_id' => $accountId])
            ->with('success', 'Ledger entry deleted and running balances recalculated.');
    }

    public function print(Request $request): View
    {
        $statement = $this->resolveStatementFromRequest($request);

        return view('ledger.print', compact('statement'));
    }

    public function pdf(Request $request): Response
    {
        $statement = $this->resolveStatementFromRequest($request);
        $account = $statement['account'];

        $pdf = Pdf::loadView('ledger.pdf', [
            'statement' => $statement,
        ])->setPaper('a4', 'landscape');

        $pdf->render();
        $canvas = $pdf->getDomPDF()->getCanvas();
        $canvas->page_text(395, 566, 'Page {PAGE_NUM} of {PAGE_COUNT}', null, 8.5, [0.22, 0.22, 0.22]);

        $slug = Str::slug($account->name ?: 'ledger');

        return $pdf->download("{$slug}-ledger-".now()->format('d-M-y').'.pdf');
    }

    public function excel(Request $request): StreamedResponse
    {
        $statement = $this->resolveStatementFromRequest($request);
        $slug = Str::slug($statement['account']->name ?: 'ledger');

        return $this->excelExportService->downloadLedger(
            "{$slug}-ledger-".now()->format('d-M-y').'.xlsx',
            $statement
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveStatementFromRequest(Request $request): array
    {
        $defaultAccount = $this->ledgerService->ensureDefaultAccount();
        $accountId = $request->input('account_id') ?: $defaultAccount->id;
        $account = LedgerAccount::query()->find($accountId) ?? $defaultAccount;

        return $this->ledgerService->buildStatement($account, $request->only([
            'from_date',
            'to_date',
            'hotel_id',
            'search',
            'voucher_number',
            'entry_type',
            'sort_mode',
        ]));
    }
}
