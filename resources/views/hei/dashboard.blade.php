@extends('layouts.nacvs')

@section('title', 'HEI Dashboard')
@section('page-title')
    🏛️ HEI Portal — {{ $institution?->name ?? 'My Institution' }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item active">HEI Dashboard</li>
@endsection

@section('content')

@if(!$institution)
    <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>
        You are not assigned to any institution. Contact your super admin.
    </div>
@else

{{-- Institution Banner --}}
<div class="nacvs-card mb-4 p-4" style="background:linear-gradient(135deg,#0a3d62,#1a6ea8);">
    <div class="d-flex align-items-center gap-3">
        <div style="width:56px;height:56px;border-radius:12px;background:rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center;font-size:1.8rem;">🏛️</div>
        <div>
            <h5 class="text-white mb-0 fw-700">{{ $institution->name }}</h5>
            <small class="text-white-50">{{ $institution->region }} · {{ $institution->city }} · <strong class="text-white">{{ $institution->short_name }}</strong></small>
        </div>
        <div class="ms-auto">
            <a href="{{ route('hei.graduates.create') }}" class="btn btn-warning fw-600">
                <i class="bi bi-plus-circle me-1"></i> Add Graduate
            </a>
        </div>
    </div>
</div>

{{-- Stat Cards --}}
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dbeafe;color:#1e40af;"><i class="bi bi-mortarboard-fill"></i></div>
            <div class="stat-value text-primary">{{ $stats['total'] }}</div>
            <div class="stat-label">Total Graduates</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fff3cd;color:#856404;"><i class="bi bi-clock-history"></i></div>
            <div class="stat-value text-warning">{{ $stats['pending'] }}</div>
            <div class="stat-label">Pending HEI Review</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#d1fae5;color:#065f46;"><i class="bi bi-send-check"></i></div>
            <div class="stat-value text-info">{{ $stats['hei_approved'] }}</div>
            <div class="stat-label">Sent to Ministry</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#d1fae5;color:#065f46;"><i class="bi bi-patch-check-fill"></i></div>
            <div class="stat-value text-success">{{ $stats['approved'] }}</div>
            <div class="stat-label">Fully Approved</div>
        </div>
    </div>
</div>

{{-- Recent Graduates Table --}}
<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="bi bi-mortarboard me-2"></i>Recent Graduate Submissions</h6>
        <a href="{{ route('hei.graduates.index') }}" class="btn btn-sm btn-primary">View All</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Program</th>
                    <th>Degree</th>
                    <th>Year</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentGraduates as $g)
                <tr>
                    <td>
                        <div class="fw-600">{{ $g->full_name }}</div>
                        <small class="text-muted">{{ $g->student_id_number }}</small>
                    </td>
                    <td>{{ Str::limit($g->program_name, 25) }}</td>
                    <td>{{ $g->degree_type }}</td>
                    <td>{{ $g->graduation_year }}</td>
                    <td>
                        <span class="badge rounded-pill bg-{{ $g->status_color }} badge-status">
                            {{ $g->status_label }}
                        </span>
                    </td>
                    <td><small class="text-muted">{{ $g->created_at->diffForHumans() }}</small></td>
                    <td>
                        <a href="{{ route('hei.graduates.show', $g) }}" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-5 text-muted">
                    <i class="bi bi-mortarboard fs-1 d-block mb-2 opacity-25"></i>
                    No graduates submitted yet.
                    <a href="{{ route('hei.graduates.create') }}" class="d-block mt-2 btn btn-sm btn-primary">Add First Graduate</a>
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endif
@endsection
