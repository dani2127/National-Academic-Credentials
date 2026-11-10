@extends('layouts.nacvs')
@section('title', 'Manage Users')
@section('page-title', __('User Management'))
@section('page-icon', 'users')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Admin</a></li>
    <li class="breadcrumb-item active">Users</li>
@endsection

@section('content')
<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="ph-duotone ph-users me-2" aria-hidden="true"></i>All System Users</h6>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createUserModal">
            <i class="ph-duotone ph-user-plus me-1" aria-hidden="true"></i>Add User
        </button>
    </div>

    <div class="px-3 py-2 border-bottom bg-light">
        <form method="GET" class="row g-2">
            <div class="col-md-4">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Search name or email..." value="{{ request('q') }}">
            </div>
            <div class="col-md-3">
                <select name="role" class="form-select form-select-sm">
                    <option value="">All Roles</option>
                    @foreach(\Spatie\Permission\Models\Role::all() as $role)
                        <option {{ request('role') == $role->name ? 'selected' : '' }}>{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <button class="btn btn-sm btn-secondary">Filter</button>
                <a href="{{ route('admin.users') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover table-stack">
            <thead>
                <tr><th>#</th><th>Name</th><th>Email</th><th>Roles</th><th>Institution</th><th>Status</th><th>Joined</th><th>Actions</th></tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                <tr>
                    <td data-label="#" class="text-muted">{{ $users->firstItem() + $loop->index }}</td>
                    <td data-label="Name" class="fw-semibold">{{ $u->name }}</td>
                    <td data-label="Email">{{ $u->email }}</td>
                    <td data-label="Roles">
                        @foreach($u->roles as $r)
                            <span class="badge bg-primary me-1 fs-2xs">{{ $r->name }}</span>
                        @endforeach
                        @if($u->roles->isEmpty())<span class="text-muted small">No role</span>@endif
                    </td>
                    <td data-label="Institution">{{ $u->institution?->short_name ?? '—' }}</td>
                    <td data-label="Status">
                        <span class="badge {{ $u->is_active ? 'bg-success' : 'bg-danger' }}">
                            {{ $u->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td data-label="Joined"><small class="text-muted">{{ $u->created_at->format('d M Y') }}</small></td>
                    <td data-label="Actions">
                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal"
                            data-bs-target="#editRoleModal" data-user-id="{{ $u->id }}"
                            data-user-name="{{ $u->name }}" data-user-role="{{ $u->roles->first()?->name }}">
                            <i class="ph-duotone ph-pencil-simple" aria-hidden="true"></i>
                        </button>
                        <form method="POST" action="{{ route('admin.users.toggle', $u) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm {{ $u->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                onclick="return confirm('Toggle this user\'s status?')">
                                <i class="ph-duotone ph-{{ $u->is_active ? 'pause' : 'play' }}" aria-hidden="true"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-5 text-muted">No users found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3">{{ $users->withQueryString()->links() }}</div>
</div>

{{-- Create User Modal --}}
<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="ph-duotone ph-user-plus me-2" aria-hidden="true"></i>Create New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="field-name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                        <input id="field-name" type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="field-email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                        <input id="field-email" type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="field-role" class="form-label fw-semibold">Role <span class="text-danger">*</span></label>
                        <select id="field-role" name="role" class="form-select" required>
                            @foreach(\Spatie\Permission\Models\Role::all() as $r)
                                <option>{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="field-institution-id" class="form-label fw-semibold">Institution (for HEI roles)</label>
                        <select id="field-institution-id" name="institution_id" class="form-select">
                            <option value="">— None —</option>
                            @foreach(\App\Models\HigherEducationInstitution::orderBy('name')->get() as $hei)
                                <option value="{{ $hei->id }}">{{ $hei->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="field-password" class="form-label fw-semibold">Temporary Password <span class="text-danger">*</span></label>
                        <input id="field-password" type="password" name="password" class="form-control" required minlength="8">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit Role Modal --}}
<div class="modal fade" id="editRoleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.users.role', 0) }}" id="roleForm">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Change Role</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <p>Changing role for: <strong id="roleUserName"></strong></p>
                    <select name="role" class="form-select" required>
                        @foreach(\Spatie\Permission\Models\Role::all() as $r)
                            <option>{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Role</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.getElementById('editRoleModal').addEventListener('show.bs.modal', function (e) {
    const btn = e.relatedTarget;
    document.getElementById('roleUserName').textContent = btn.dataset.userName;
    const form = document.getElementById('roleForm');
    form.action = form.action.replace('/0', '/' + btn.dataset.userId);
    form.querySelector('select').value = btn.dataset.userRole;
});
</script>
@endpush
@endsection
