@extends('layouts.nacvs')

@section('title', 'HEI Dashboard')
@section('page-title', __('HEI Portal') . ' — ' . ($institution?->name ?? __('My Institution')))
@section('page-icon', 'bank')
@section('breadcrumb')
    <li class="breadcrumb-item active">HEI Dashboard</li>
@endsection

@section('content')

@if(!$institution)
    <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2" aria-hidden="true"></i>
        You are not assigned to any institution. Contact your super admin.
    </div>
@else

{{-- Institution Banner --}}
<div class="nacvs-banner mb-4 p-4">
    <div class="d-flex align-items-center flex-wrap gap-3">
        <div class="banner-icon" aria-hidden="true"><i class="bi bi-bank"></i></div>
        <div class="flex-grow-1">
            <h2 class="h5 text-white mb-0 fw-bold">{{ $institution->name }}</h2>
            <small class="text-white-50">{{ $institution->region }} · {{ $institution->city }} · <strong class="text-white">{{ $institution->short_name }}</strong></small>
        </div>
        <div>
            <a href="{{ route('hei.graduates.create') }}" class="btn btn-warning fw-semibold">
                <i class="bi bi-plus-circle me-1" aria-hidden="true"></i> Add Graduate
            </a>
        </div>
    </div>
</div>

{{-- Stat Cards --}}
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="mortarboard-fill" tone="primary" :value="$stats['total']" label="Total Graduates" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="clock-history" tone="warning" :value="$stats['pending']" label="Pending HEI Review" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="send-check" tone="info" :value="$stats['hei_approved']" label="Sent to Ministry" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="patch-check-fill" tone="success" :value="$stats['approved']" label="Fully Approved" />
    </div>
</div>

{{-- Recent Graduates Table --}}
<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="bi bi-mortarboard me-2" aria-hidden="true"></i>Recent Graduate Submissions</h6>
        <a href="{{ route('hei.graduates.index') }}" class="btn btn-sm btn-primary">View All</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-stack">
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
                    <td data-label="Name">
                        <div class="fw-semibold">{{ $g->full_name }}</div>
                        <small class="text-muted">{{ $g->student_id_number }}</small>
                    </td>
                    <td data-label="Program">{{ Str::limit($g->program_name, 25) }}</td>
                    <td data-label="Degree">{{ $g->degree_type }}</td>
                    <td data-label="Year">{{ $g->graduation_year }}</td>
                    <td data-label="Status">
                        <x-status-badge :for="$g" class="rounded-pill badge-status" />
                    </td>
                    <td data-label="Submitted"><small class="text-muted">{{ $g->created_at->diffForHumans() }}</small></td>
                    <td data-label="Action">
                        <a href="{{ route('hei.graduates.show', $g) }}" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-5 text-muted">
                    <i class="bi bi-mortarboard fs-1 d-block mb-2 opacity-25" aria-hidden="true"></i>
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
