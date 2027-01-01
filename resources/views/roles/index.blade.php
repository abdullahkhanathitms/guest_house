@extends('layouts.app')

@section('title', 'Roles & Permissions')

@section('content')
<div class="gh-page-header">
    <div class="gh-page-head-left">
        <div class="gh-page-icon"><i class="fa-solid fa-user-shield" aria-hidden="true"></i></div>
        <div>
            <h2 class="gh-page-title">Roles &amp; Permissions</h2>
            <div class="gh-page-subtitle">Configure role-based access control across all modules</div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('users.index') }}" class="btn btn-outline-hotel"><i class="fa-solid fa-users" aria-hidden="true"></i> Users</a>
        <button class="btn btn-hotel" data-bs-toggle="modal" data-bs-target="#newRoleModal"><i class="fa-solid fa-plus" aria-hidden="true"></i> New Role</button>
    </div>
</div>

<div class="row g-3">
    @foreach($roles as $role)
        <div class="col-12">
            <div class="gh-card p-3 p-md-4">
                <form action="{{ route('roles.update', $role) }}" method="POST">
                    @csrf
                    @method('PUT')
                    @php $isLockedAdmin = in_array($role->slug, ['admin', 'super-admin'], true); @endphp
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-3 border-bottom gap-2">
                        <div class="d-flex align-items-center flex-wrap gap-3">
                            <div>
                                <input type="text" name="name" value="{{ $role->name }}" class="form-control form-control-sm fw-bold" {{ $isLockedAdmin ? 'readonly' : '' }}>
                            </div>
                            <span class="badge bg-light text-dark border px-3 py-2">{{ $role->users_count }} Users</span>
                            <span class="text-muted small">{{ $role->description }}</span>
                        </div>
                        @if(!$isLockedAdmin)
                            <button type="submit" class="btn btn-sm btn-hotel"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save Permissions</button>
                        @else
                            <span class="gh-badge gh-badge-active"><i class="fa-solid fa-lock" aria-hidden="true"></i> Full System Access (Locked)</span>
                        @endif
                    </div>

                    <div class="row g-2">
                        @foreach($permissionsByModule as $module => $perms)
                            <div class="col-md-4 col-lg-3">
                                <div class="p-3 rounded-3 bg-light border h-100">
                                    <div class="fw-bold small text-uppercase mb-2" style="color: var(--hotel-primary); letter-spacing: 0.04em;">{{ $module }}</div>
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
                <h5 class="modal-title"><i class="fa-solid fa-user-shield" aria-hidden="true"></i>Create New Role</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small">Role Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Description</label>
                        <input type="text" name="description" class="form-control">
                    </div>
                </div>
                <div class="row g-2">
                    @foreach($permissionsByModule as $module => $perms)
                        <div class="col-md-4">
                            <div class="p-2 rounded-3 bg-light border h-100">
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
                <button type="submit" class="btn btn-hotel"><i class="fa-solid fa-check" aria-hidden="true"></i> Create Role</button>
            </div>
        </form>
    </div>
</div>
@endsection
