@extends('layouts.nacvs')
@section('title', 'Super Admin Dashboard')
@section('page-title', __('System Administration'))
@section('page-icon', 'gear-six')
@section('breadcrumb')
    <li class="breadcrumb-item active">Admin Dashboard</li>
@endsection

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <x-stat-card icon="users" tone="primary" :value="$stats['total_users']" label="Total Users" />
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <x-stat-card icon="buildings" tone="purple" :value="$stats['total_institutions']" label="Institutions" />
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <x-stat-card icon="graduation-cap" tone="orange" :value="number_format($stats['total_graduates'])" label="Total Graduates" />
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <x-stat-card icon="seal-check" tone="success" :value="number_format($stats['approved_graduates'])" label="Verified" />
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <x-stat-card icon="hourglass-medium" tone="warning" :value="$stats['pending_graduates']" label="Pending" />
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <x-stat-card icon="shield-warning" tone="danger" :value="$stats['flagged_graduates']" label="Fraud Flags" />
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="nacvs-table">
            <div class="table-header">
                <h6><i class="ph-duotone ph-users me-2" aria-hidden="true"></i>Recent Users</h6>
                <a href="{{ route('admin.users') }}" class="btn btn-sm btn-primary">Manage All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover table-stack">
                    <thead>
                        <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th></tr>
                    </thead>
                    <tbody>
                        @foreach($recentUsers as $u)
                        <tr>
                            <td data-label="Name"><strong>{{ $u->name }}</strong></td>
                            <td data-label="Email">{{ $u->email }}</td>
                            <td data-label="Role">
                                @foreach($u->roles as $role)
                                    <span class="badge bg-secondary fs-2xs">{{ $role->name }}</span>
                                @endforeach
                                @if($u->roles->isEmpty())<span class="text-muted">–</span>@endif
                            </td>
                            <td data-label="Status">
                                <span class="badge {{ $u->is_active ? 'bg-success' : 'bg-danger' }}">
                                    {{ $u->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td data-label="Joined"><small class="text-muted">{{ $u->created_at->format('d M Y') }}</small></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="nacvs-card h-100">
            <div class="card-header"><i class="ph-duotone ph-lightning me-2" aria-hidden="true"></i>Quick Actions</div>
            <div class="card-body d-flex flex-column gap-2">
                <a href="{{ route('admin.users') }}" class="btn btn-outline-primary"><i class="ph-duotone ph-user-plus me-2" aria-hidden="true"></i>Manage Users & Roles</a>
                <a href="{{ route('admin.institutions') }}" class="btn btn-outline-secondary"><i class="ph-duotone ph-buildings me-2" aria-hidden="true"></i>Register New Institution</a>
                <a href="{{ route('ministry.credentials.pending') }}" class="btn btn-outline-warning"><i class="ph-duotone ph-hourglass me-2" aria-hidden="true"></i>Review Pending Credentials</a>
                <a href="{{ route('admin.settings') }}" class="btn btn-outline-dark"><i class="ph-duotone ph-gear-six me-2" aria-hidden="true"></i>System Settings</a>
                <a href="{{ route('auditor.logs') }}" class="btn btn-outline-info"><i class="ph-duotone ph-notepad me-2" aria-hidden="true"></i>View Audit Logs</a>
            </div>
        </div>
    </div>
</div>
@endsection
