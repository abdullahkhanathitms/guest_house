<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CashTransaction;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Supplier;
use App\Services\FinancialService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function __construct(
        private readonly FinancialService $financialService
    ) {}

    public function index(Request $request): View
    {
        $query = Expense::with(['category', 'supplier', 'addedBy'])->latest('expense_date')->latest('id');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('expense_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('paid_to', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->input('expense_category_id')) {
            $query->where('expense_category_id', $categoryId);
        }

        if ($method = $request->input('payment_method')) {
            $query->where('payment_method', $method);
        }

        if ($from = $request->input('from_date')) {
            $query->whereDate('expense_date', '>=', $from);
        }

        if ($to = $request->input('to_date')) {
            $query->whereDate('expense_date', '<=', $to);
        }

        $expenses = $query->paginate(15)->withQueryString();
        $categories = ExpenseCategory::query()->where('is_active', true)->orderBy('name')->get();
        $suppliers = Supplier::query()->orderBy('name')->get();

        $summary = [
            'today' => (float) Expense::query()->whereDate('expense_date', now()->toDateString())->sum('amount'),
            'month' => (float) Expense::query()
                ->whereBetween('expense_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->sum('amount'),
            'total' => (float) Expense::query()->sum('amount'),
        ];

        return view('expenses.index', compact('expenses', 'categories', 'suppliers', 'summary'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'expense_date' => ['required', 'date'],
            'expense_category_id' => ['required', 'exists:expense_categories,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'paid_to' => ['nullable', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,bank_transfer,jazzcash,easypaisa'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        if ($request->hasFile('receipt')) {
            $validated['receipt_path'] = $request->file('receipt')->store('expense-receipts', 'public');
        }

        $expense = $this->financialService->recordExpense($validated);

        return redirect()->route('expenses.show', $expense)->with('success', "Expense {$expense->expense_number} recorded.");
    }

    public function show(Expense $expense): View
    {
        $expense->load(['category', 'supplier', 'addedBy', 'cashSession']);

        return view('expenses.show', compact('expense'));
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $validated = $request->validate([
            'expense_date' => ['required', 'date'],
            'expense_category_id' => ['required', 'exists:expense_categories,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'paid_to' => ['nullable', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reference_number' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($expense, $validated): void {
            $expense->update($validated);

            $tx = CashTransaction::query()
                ->where('reference_type', Expense::class)
                ->where('reference_id', $expense->id)
                ->first();

            if ($tx) {
                $tx->update([
                    'amount' => $validated['amount'],
                    'description' => "Expense {$expense->expense_number}: {$validated['title']}",
                ]);
                $tx->cashSession?->recalculateTotals();
            }

            ActivityLog::record('updated', 'expenses', "Updated expense {$expense->expense_number}", $expense);
        });

        return back()->with('success', 'Expense updated successfully.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        DB::transaction(function () use ($expense): void {
            $tx = CashTransaction::query()
                ->where('reference_type', Expense::class)
                ->where('reference_id', $expense->id)
                ->first();

            if ($tx) {
                $session = $tx->cashSession;
                $tx->delete();
                $session?->recalculateTotals();
            }

            $expense->delete();
            ActivityLog::record('deleted', 'expenses', "Deleted expense {$expense->expense_number}", $expense);
        });

        return redirect()->route('expenses.index')->with('success', 'Expense deleted.');
    }

    public function print(Expense $expense): View
    {
        $expense->load(['category', 'supplier', 'addedBy']);

        return view('expenses.print', compact('expense'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:expense_categories,name'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        ExpenseCategory::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_system' => false,
            'is_active' => true,
        ]);

        return back()->with('success', 'Expense category added.');
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'category' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        Supplier::create($validated);

        return back()->with('success', 'Supplier added.');
    }
}
