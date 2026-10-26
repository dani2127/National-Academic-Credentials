@extends('layouts.nacvs')
@section('title', 'Super Admin Dashboard')
@section('page-title', '⚙️ System Administration')
@section('breadcrumb')
    <li class="breadcrumb-item active">Admin Dashboard</li>
@endsection

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <x-stat-card icon="people-fill" tone="primary" :value="$stats['total_users']" label="Total Users" />
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <x-stat-card icon="building" tone="purple" :value="$stats['total_institutions']" label="Institutions" />
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <x-stat-card icon="mortarboard-fill" tone="orange" :value="number_format($stats['total_graduates'])" label="Total Graduates" />
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <x-stat-card icon="patch-check-fill" tone="success" :value="number_format($stats['approved_graduates'])" label="Verified" />
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <x-stat-card icon="hourglass-split" tone="warning" :value="$stats['pending_graduates']" label="Pending" />
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <x-stat-card icon="shield-exclamation" tone="danger" :value="$stats['flagged_graduates']" label="Fraud Flags" />
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="nacvs-table">
            <div class="table-header">
                <h6><i class="bi bi-people me-2"></i>Recent Users</h6>
                <a href="{{ route('admin.users') }}" class="btn btn-sm btn-primary">Manage All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th></tr>
                    </thead>
                    <tbody>
                        @foreach($recentUsers as $u)
                        <tr>
                            <td><strong>{{ $u->name }}</strong></td>
                            <td>{{ $u->email }}</td>
                            <td>
                                @foreach($u->roles as $role)
                                    <span class="badge bg-secondary" style="font-size:.7rem;">{{ $role->name }}</span>
                                @endforeach
                                @if($u->roles->isEmpty())<span class="text-muted">–</span>@endif
                            </td>
                            <td>
                                <span class="badge {{ $u->is_active ? 'bg-success' : 'bg-danger' }}">
                                    {{ $u->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td><small class="text-muted">{{ $u->created_at->format('d M Y') }}</small></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="nacvs-card h-100">
            <div class="card-header"><i class="bi bi-lightning-charge me-2"></i>Quick Actions</div>
            <div class="card-body d-flex flex-column gap-2">
                <a href="{{ route('admin.users') }}" class="btn btn-outline-primary"><i class="bi bi-person-plus me-2"></i>Manage Users & Roles</a>
                <a href="{{ route('admin.institutions') }}" class="btn btn-outline-secondary"><i class="bi bi-building-add me-2"></i>Register New Institution</a>
                <a href="{{ route('ministry.credentials.pending') }}" class="btn btn-outline-warning"><i class="bi bi-hourglass me-2"></i>Review Pending Credentials</a>
                <a href="{{ route('admin.settings') }}" class="btn btn-outline-dark"><i class="bi bi-gear me-2"></i>System Settings</a>
                <a href="{{ route('auditor.logs') }}" class="btn btn-outline-info"><i class="bi bi-journal-text me-2"></i>View Audit Logs</a>
            </div>
        </div>
    </div>
</div>
@endsection
