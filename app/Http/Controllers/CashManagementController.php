<?php

namespace App\Http\Controllers;

use App\Models\CashSession;
use App\Models\CashTransaction;
use App\Services\FinancialService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CashManagementController extends Controller
{
    public function __construct(
        private readonly FinancialService $financialService
    ) {}

    public function index(): View
    {
        $activeSession = $this->financialService->getActiveCashSession(Auth::id());
        if ($activeSession) {
            $activeSession->load(['cashier', 'transactions.creator']);
        }

        $sessions = CashSession::with(['cashier', 'closedBy'])
            ->latest('session_date')
            ->latest('id')
            ->paginate(15);

        return view('cash.index', compact('activeSession', 'sessions'));
    }

    public function open(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'opening_cash' => ['required', 'numeric', 'min:0'],
            'session_date' => ['nullable', 'date'],
            'opening_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $session = $this->financialService->openCashSession(
            (float) $validated['opening_cash'],
            $validated['opening_notes'] ?? null,
            $validated['session_date'] ?? now()->toDateString()
        );

        return redirect()->route('cash.index')->with('success', "Cash session {$session->session_number} opened.");
    }

    public function close(Request $request, CashSession $cashSession): RedirectResponse
    {
        $validated = $request->validate([
            'actual_closing_cash' => ['required', 'numeric', 'min:0'],
            'closing_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $session = $this->financialService->closeCashSession(
            $cashSession,
            (float) $validated['actual_closing_cash'],
            $validated['closing_notes'] ?? null
        );

        return redirect()->route('cash.show', $session)->with('success', "Cash session {$session->session_number} closed.");
    }

    public function storeTransaction(Request $request, CashSession $cashSession): RedirectResponse
    {
        if ($cashSession->status !== 'open') {
            return back()->with('error', 'Cannot post transactions to a closed cash session.');
        }

        $validated = $request->validate([
            'transaction_type' => ['required', 'in:other_receipt,cash_expense,supplier_payment'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $direction = $validated['transaction_type'] === 'other_receipt' ? 'in' : 'out';

        CashTransaction::create([
            'cash_session_id' => $cashSession->id,
            'transaction_type' => $validated['transaction_type'],
            'direction' => $direction,
            'amount' => $validated['amount'],
            'description' => $validated['description'],
            'transaction_at' => now(),
            'created_by' => Auth::id(),
        ]);

        $cashSession->recalculateTotals();

        return back()->with('success', 'Cash transaction recorded.');
    }

    public function show(CashSession $cashSession): View
    {
        $cashSession->load(['cashier', 'closedBy', 'transactions.creator']);

        return view('cash.show', compact('cashSession'));
    }
}
