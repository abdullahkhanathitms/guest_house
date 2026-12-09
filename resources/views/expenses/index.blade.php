@extends('layouts.app')

@section('title', 'Expenses')

@section('content')
@php $currency = $appSettings['currency_symbol'] ?? 'Rs.'; @endphp

<div class="gh-page-header">
    <div>
        <h2 class="gh-page-title">Expense Management</h2>
        <div class="text-muted small">Track operational bills, maintenance, food, supplies, and salaries</div>
    </div>
    @permission('expenses.manage')
    <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#categoryModal">+ Category</button>
        <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#supplierModal">+ Supplier</button>
        <button class="btn btn-navy" data-bs-toggle="modal" data-bs-target="#addExpenseModal"><i class="bi bi-plus-lg me-1"></i> Add Expense</button>
    </div>
    @endpermission
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="gh-card p-3"><div class="small text-muted">Today's Expenses</div><div class="fs-4 fw-bold text-danger">{{ $currency }} {{ number_format($summary['today'], 0) }}</div></div></div>
    <div class="col-md-4"><div class="gh-card p-3"><div class="small text-muted">This Month Expenses</div><div class="fs-4 fw-bold text-warning">{{ $currency }} {{ number_format($summary['month'], 0) }}</div></div></div>
    <div class="col-md-4"><div class="gh-card p-3"><div class="small text-muted">Total Recorded Expenses</div><div class="fs-4 fw-bold">{{ $currency }} {{ number_format($summary['total'], 0) }}</div></div></div>
</div>

<div class="gh-card p-3 mb-3">
    <form method="GET" action="{{ route('expenses.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3"><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Expense ID, title, payee..."></div>
        <div class="col-md-3">
            <select name="expense_category_id" class="form-select">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('expense_category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control"></div>
        <div class="col-md-2"><input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control"></div>
        <div class="col-md-2 d-flex gap-2"><button type="submit" class="btn btn-navy flex-grow-1">Filter</button><a href="{{ route('expenses.index') }}" class="btn btn-light border">Reset</a></div>
    </form>
</div>

<div class="gh-card">
    <div class="table-responsive">
        <table class="table gh-table">
            <thead><tr><th>Expense ID</th><th>Date</th><th>Category</th><th>Title</th><th>Paid To</th><th>Method</th><th>Amount</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse($expenses as $exp)
                <tr>
                    <td class="fw-bold">{{ $exp->expense_number }}</td>
                    <td>{{ $exp->expense_date?->format('d-m-Y') }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $exp->category?->name }}</span></td>
                    <td>{{ $exp->title }}</td>
                    <td>{{ $exp->paid_to ?? $exp->supplier?->name ?? '-' }}</td>
                    <td>{{ ucwords(str_replace('_', ' ', $exp->payment_method)) }}</td>
                    <td class="fw-bold text-danger">{{ $currency }} {{ number_format((float) $exp->amount, 0) }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('expenses.show', $exp) }}" class="btn btn-sm btn-outline-navy"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('expenses.print', $exp) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i></a>
                        @permission('expenses.delete')
                        <form action="{{ route('expenses.destroy', $exp) }}" method="POST" class="d-inline" data-confirm="Delete expense {{ $exp->expense_number }}?">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        @endpermission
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
            <div class="modal-header"><h5 class="modal-title">Record New Expense</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-4"><label class="small fw-semibold">Expense Date *</label><input type="date" name="expense_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
                    <div class="col-md-4">
                        <label class="small fw-semibold">Category *</label>
                        <select name="expense_category_id" class="form-select" required>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="small fw-semibold">Payment Method *</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="jazzcash">JazzCash</option>
                            <option value="easypaisa">Easypaisa</option>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="small fw-semibold">Title *</label><input type="text" name="title" class="form-control" required></div>
                    <div class="col-md-6"><label class="small fw-semibold">Amount *</label><input type="number" step="0.01" name="amount" class="form-control" min="0.01" required></div>
                    <div class="col-md-4">
                        <label class="small fw-semibold">Supplier (Optional)</label>
                        <select name="supplier_id" class="form-select">
                            <option value="">-- None --</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><label class="small fw-semibold">Paid To</label><input type="text" name="paid_to" class="form-control"></div>
                    <div class="col-md-4"><label class="small fw-semibold">Reference No.</label><input type="text" name="reference_number" class="form-control"></div>
                    <div class="col-md-6"><label class="small fw-semibold">Receipt Attachment</label><input type="file" name="receipt" class="form-control" accept="image/*,.pdf"></div>
                    <div class="col-md-6"><label class="small fw-semibold">Description</label><input type="text" name="description" class="form-control"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-navy">Save Expense</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('expenses.categories.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Add Custom Expense Category</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="small fw-semibold">Category Name *</label><input type="text" name="name" class="form-control" required></div>
                <div><label class="small fw-semibold">Description</label><input type="text" name="description" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-navy">Add Category</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="supplierModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('expenses.suppliers.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Add Supplier</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="small fw-semibold">Supplier Name *</label><input type="text" name="name" class="form-control" required></div>
                <div class="mb-2"><label class="small fw-semibold">Phone</label><input type="text" name="phone" class="form-control"></div>
                <div class="mb-2"><label class="small fw-semibold">Category</label><input type="text" name="category" class="form-control"></div>
                <div><label class="small fw-semibold">Address</label><input type="text" name="address" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-navy">Add Supplier</button></div>
        </form>
    </div>
</div>
@endsection
