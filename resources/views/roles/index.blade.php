@extends('layouts.app')

@section('title', 'Roles & Permissions')

@section('content')
<div class="gh-page-header">
    <div>
        <h2 class="gh-page-title">Roles &amp; Permissions</h2>
        <div class="text-muted small">Configure role-based access control across all modules</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('users.index') }}" class="btn btn-outline-navy"><i class="bi bi-people me-1"></i> Users</a>
        <button class="btn btn-navy" data-bs-toggle="modal" data-bs-target="#newRoleModal"><i class="bi bi-plus-lg me-1"></i> New Role</button>
    </div>
</div>

<div class="row g-3">
    @foreach($roles as $role)
        <div class="col-12">
            <div class="gh-card p-3">
                <form action="{{ route('roles.update', $role) }}" method="POST">
                    @csrf
                    @method('PUT')
                    @php $isLockedAdmin = in_array($role->slug, ['admin', 'super-admin'], true); @endphp
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2 border-bottom gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <div>
                                <input type="text" name="name" value="{{ $role->name }}" class="form-control form-control-sm fw-bold" {{ $isLockedAdmin ? 'readonly' : '' }}>
                            </div>
                            <span class="badge bg-light text-dark border">{{ $role->users_count }} Users</span>
                            <span class="text-muted small">{{ $role->description }}</span>
                        </div>
                        @if(!$isLockedAdmin)
                            <button type="submit" class="btn btn-sm btn-navy">Save Permissions</button>
                        @else
                            <span class="badge bg-primary">Full System Access (Locked)</span>
                        @endif
                    </div>

                    <div class="row g-2">
                        @foreach($permissionsByModule as $module => $perms)
                            <div class="col-md-4 col-lg-3">
                                <div class="p-2 rounded bg-light border h-100">
                                    <div class="fw-bold small text-uppercase mb-2" style="color: var(--gh-navy);">{{ $module }}</div>
                                    @foreach($perms as $perm)
                                        <div class="form-check form-check-sm">
                                            <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $perm->id }}"
                                                   id="r{{ $role->id }}p{{ $perm->id }}"
                                                   {{ ($isLockedAdmin || $role->permissions->contains('id', $perm->id)) ? 'checked' : '' }}
                                                   {{ $isLockedAdmin ? 'disabled' : '' }}>
                                            <label class="form-check-label small" for="r{{ $role->id }}p{{ $perm->id }}">{{ $perm->name }}</label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </form>
            </div>
        </div>
    @endforeach
</div>

<div class="modal fade" id="newRoleModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('roles.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Create New Role</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Role Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Description</label>
                        <input type="text" name="description" class="form-control">
                    </div>
                </div>
                <div class="row g-2">
                    @foreach($permissionsByModule as $module => $perms)
                        <div class="col-md-4">
                            <div class="p-2 rounded bg-light border h-100">
                                <div class="fw-bold small text-uppercase mb-1">{{ $module }}</div>
                                @foreach($perms as $perm)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $perm->id }}" id="newp{{ $perm->id }}">
                                        <label class="form-check-label small" for="newp{{ $perm->id }}">{{ $perm->name }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-navy">Create Role</button>
            </div>
        </form>
    </div>
</div>
@endsection
