@extends('layouts.app')

@section('title', 'User Management')

@section('content')
<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-users-gear" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">User Management</h2>
            <div class="gh-page-subtitle">Manage system accounts and assigned roles</div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('roles.index') }}" class="btn btn-outline-hotel"><i class="fa-solid fa-user-shield" aria-hidden="true"></i> Manage Roles &amp; Permissions</a>
        <button class="btn btn-hotel" data-bs-toggle="modal" data-bs-target="#addUserModal"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Add User</button>
    </div>
</div>

<div class="gh-card">
    <div class="gh-card-header">
        <h6 class="gh-card-title">
            <span class="gh-card-icon"><i class="fa-solid fa-users" aria-hidden="true"></i></span>
            <span>System Users</span>
        </h6>
    </div>
    <div class="table-responsive">
        <table class="table gh-table">
            <thead>
            <tr>
                <th>Name</th>
                <th>Username</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Role</th>
                <th>Status</th>
                <th>Last Login</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @foreach($users as $u)
                <tr>
                    <td class="fw-semibold">{{ $u->name }}</td>
                    <td><code>{{ $u->username }}</code></td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->phone ?? '-' }}</td>
                    <td><span class="badge bg-primary-subtle text-primary">{{ $u->primary_role_name }}</span></td>
                    <td>
                        <span class="gh-badge {{ $u->is_active ? 'gh-badge-active' : 'gh-badge-absent' }}">
                            {{ $u->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td>{{ $u->last_login_at?->format('d-m-Y h:i A') ?? 'Never' }}</td>
                    <td class="text-end text-nowrap">
                        <div class="d-inline-flex gap-1">
                            <button class="btn btn-sm btn-beige" data-bs-toggle="modal" data-bs-target="#editUserModal{{ $u->id }}">
                                <i class="fa-solid fa-pen" aria-hidden="true"></i> Edit
                            </button>
                            @if($u->id !== auth()->id())
                            <form action="{{ route('users.destroy', $u) }}" method="POST" class="d-inline" data-confirm="Remove user {{ $u->name }}?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger btn-icon-action" title="Delete User">
                                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $users->links() }}</div>
</div>

@foreach($users as $u)
<div class="modal fade" id="editUserModal{{ $u->id }}" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('users.update', $u) }}" method="POST" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-user-pen" aria-hidden="true"></i>Edit User: {{ $u->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small">Full Name</label>
                    <input type="text" name="name" class="form-control" value="{{ $u->name }}" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label small">Username</label>
                        <input type="text" name="username" class="form-control" value="{{ $u->username }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Phone</label>
                        <input type="text" name="phone" class="form-control" value="{{ $u->phone }}">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Email</label>
                    <input type="email" name="email" class="form-control" value="{{ $u->email }}" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Role</label>
                    <select name="role_id" class="form-select" required>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}" {{ $u->roles->contains('id', $role->id) ? 'selected' : '' }}>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label small">New Password (optional)</label>
                        <input type="password" name="password" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Confirm Password</label>
                        <input type="password" name="password_confirmation" class="form-control">
                    </div>
                </div>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="active{{ $u->id }}" {{ $u->is_active ? 'checked' : '' }}>
                    <label class="form-check-label" for="active{{ $u->id }}">Account Active</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>
@endforeach

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('users.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa-solid fa-user-plus" aria-hidden="true"></i>Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small">Full Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label small">Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Phone</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Role</label>
                    <select name="role_id" class="form-select" required>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label small">Password</label>
                        <input type="password" name="password" class="form-control" required minlength="6">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Confirm Password</label>
                        <input type="password" name="password_confirmation" class="form-control" required minlength="6">
                    </div>
                </div>
                <input type="hidden" name="is_active" value="1">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-check" aria-hidden="true"></i> Create User</button>
            </div>
        </form>
    </div>
</div>
@endsection
