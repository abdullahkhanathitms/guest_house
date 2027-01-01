@extends('layouts.app')

@section('title', 'Expenses')

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'SAR'; @endphp

<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-money-bill-wave" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Expense Management</h2>
            <div class="gh-page-subtitle">Track operational bills, maintenance, food, supplies, and salaries</div>
        </div>
    </div>
    @permission('expenses.manage')
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-outline-hotel" data-bs-toggle="modal" data-bs-target="#categoryModal"><i class="fa-solid fa-tags" aria-hidden="true"></i> + Category</button>
        <button class="btn btn-outline-hotel" data-bs-toggle="modal" data-bs-target="#supplierModal"><i class="fa-solid fa-truck" aria-hidden="true"></i> + Supplier</button>
        <button class="btn btn-hotel" data-bs-toggle="modal" data-bs-target="#addExpenseModal"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add Expense</button>
    </div>
    @endpermission
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="gh-kpi-card accent-danger">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon danger"><i class="fa-solid fa-calendar-day" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value text-danger">{{ $currency }} {{ number_format($summary['today'], 0) }}</div>
                    <div class="gh-kpi-label">Today's Expenses</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="gh-kpi-card accent-amber">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon amber"><i class="fa-solid fa-calendar-week" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value text-warning">{{ $currency }} {{ number_format($summary['month'], 0) }}</div>
                    <div class="gh-kpi-label">This Month Expenses</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="gh-kpi-card accent-brown">
            <div class="gh-kpi-top">
                <div class="gh-kpi-icon brown"><i class="fa-solid fa-receipt" aria-hidden="true"></i></div>
                <div>
                    <div class="gh-kpi-value">{{ $currency }} {{ number_format($summary['total'], 0) }}</div>
                    <div class="gh-kpi-label">Total Recorded Expenses</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="gh-card p-3 mb-3">
    <form method="GET" action="{{ route('expenses.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label small">Search</label><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Expense ID, title, payee..."></div>
        <div class="col-md-3">
            <label class="form-label small">Category</label>
            <select name="expense_category_id" class="form-select">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('expense_category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><label class="form-label small">From Date</label><input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control"></div>
        <div class="col-md-2"><label class="form-label small">To Date</label><input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control"></div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-hotel flex-grow-1"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Filter</button>
            <a href="{{ route('expenses.index') }}" class="btn btn-light">Reset</a>
        </div>
    </form>
</div>

<div class="gh-card">
    <div class="gh-card-header">
        <h6 class="gh-card-title">
            <span class="gh-card-icon"><i class="fa-solid fa-receipt" aria-hidden="true"></i></span>
            <span>Expense Register</span>
        </h6>
    </div>
    <div class="table-responsive">
        <table class="table gh-table">
            <thead><tr><th>Expense ID</th><th>Date</th><th>Category</th><th>Title</th><th>Paid To</th><th>Method</th><th>Amount</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse($expenses as $exp)
                <tr>
                    <td class="fw-bold">{{ $exp->expense_number }}</td>
                    <td class="text-nowrap">{{ $exp->expense_date?->format('d-m-Y') }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $exp->category?->name }}</span></td>
                    <td>{{ $exp->title }}</td>
                    <td>{{ $exp->paid_to ?? $exp->supplier?->name ?? '-' }}</td>
                    <td>{{ ucwords(str_replace('_', ' ', $exp->payment_method)) }}</td>
                    <td class="fw-bold text-danger text-nowrap">{{ $currency }} {{ number_format((float) $exp->amount, 0) }}</td>
                    <td class="text-end text-nowrap">
                        <div class="d-inline-flex gap-1">
                            <a href="{{ route('expenses.show', $exp) }}" class="btn btn-sm btn-outline-hotel btn-icon-action" title="View"><i class="fa-solid fa-eye" aria-hidden="true"></i></a>
                            <a href="{{ route('expenses.print', $exp) }}" target="_blank" class="btn btn-sm btn-beige btn-icon-action" title="Print"><i class="fa-solid fa-print" aria-hidden="true"></i></a>
                            @permission('expenses.delete')
                            <form action="{{ route('expenses.destroy', $exp) }}" method="POST" class="d-inline" data-confirm="Delete expense {{ $exp->expense_number }}?">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger btn-icon-action" title="Delete"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                            </form>
                            @endpermission
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center py-4 text-muted">No expenses recorded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $expenses->links() }}</div>
</div>

<!-- Add Expense Modal -->
<div class="modal fade" id="addExpenseModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('expenses.store') }}" method="POST" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-circle-plus" aria-hidden="true"></i>Record New Expense</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-4"><label class="form-label small">Expense Date *</label><input type="date" name="expense_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                    <div class="col-md-4">
                        <label class="form-label small">Category *</label>
                        <select name="expense_category_id" class="form-select" required>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">Payment Method *</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="jazzcash">JazzCash</option>
                            <option value="easypaisa">Easypaisa</option>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label small">Title *</label><input type="text" name="title" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label small">Amount *</label><input type="number" step="0.01" name="amount" class="form-control" min="0.01" required></div>
                    <div class="col-md-4">
                        <label class="form-label small">Supplier (Optional)</label>
                        <select name="supplier_id" class="form-select">
                            <option value="">-- None --</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label small">Paid To</label><input type="text" name="paid_to" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small">Reference No.</label><input type="text" name="reference_number" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label small">Receipt Attachment</label><input type="file" name="receipt" class="form-control" accept="image/*,.pdf"></div>
                    <div class="col-md-6"><label class="form-label small">Description</label><input type="text" name="description" class="form-control"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-check" aria-hidden="true"></i> Save Expense</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('expenses.categories.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-tags" aria-hidden="true"></i>Add Custom Expense Category</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small">Category Name *</label><input type="text" name="name" class="form-control" required></div>
                <div><label class="form-label small">Description</label><input type="text" name="description" class="form-control"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-check" aria-hidden="true"></i> Add Category</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="supplierModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('expenses.suppliers.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title"><i class="fa-solid fa-truck" aria-hidden="true"></i>Add Supplier</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small">Supplier Name *</label><input type="text" name="name" class="form-control" required></div>
                <div class="mb-2"><label class="form-label small">Phone</label><input type="text" name="phone" class="form-control"></div>
                <div class="mb-2"><label class="form-label small">Category</label><input type="text" name="category" class="form-control"></div>
                <div><label class="form-label small">Address</label><input type="text" name="address" class="form-control"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-check" aria-hidden="true"></i> Add Supplier</button>
            </div>
        </form>
    </div>
</div>
@endsection
