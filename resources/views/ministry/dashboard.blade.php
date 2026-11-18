@extends('layouts.nacvs')

@section('title', 'Ministry Dashboard')
@section('page-title', __('Ministry of Education — National Dashboard'))
@section('page-icon', 'buildings')
@section('breadcrumb')
    <li class="breadcrumb-item active">Ministry Dashboard</li>
@endsection

@section('content')
{{-- STAT CARDS --}}
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-2">
        <x-stat-card icon="hourglass-medium" tone="warning" :value="$stats['pending_moe']" label="Awaiting MoE Approval" />
    </div>
    <div class="col-sm-6 col-xl-2">
        <x-stat-card icon="seal-check" tone="success" :value="$stats['approved_today']" label="Approved Today" />
    </div>
    <div class="col-sm-6 col-xl-2">
        <x-stat-card icon="medal" tone="primary" :value="number_format($stats['total_approved'])" label="Total Verified" />
    </div>
    <div class="col-sm-6 col-xl-2">
        <x-stat-card icon="shield-warning" tone="danger" :value="$stats['open_fraud']" label="Open Fraud Flags" />
    </div>
    <div class="col-sm-6 col-xl-2">
        <x-stat-card icon="calendar-check" tone="purple" :value="$stats['approved_month']" label="Approved This Month" />
    </div>
    <div class="col-sm-6 col-xl-2">
        <x-stat-card icon="buildings" tone="orange" :value="$stats['institutions']" label="Registered HEIs" />
    </div>
</div>

<div class="row g-4">
    {{-- Pending Approval Queue --}}
    <div class="col-xl-7">
        <div class="nacvs-table">
            <div class="table-header">
                <h6><i class="ph-duotone ph-hourglass-medium text-warning me-2" aria-hidden="true"></i>Pending MoE Approval</h6>
                <a href="{{ route('ministry.credentials.pending') }}" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover table-stack">
                    <thead>
                        <tr>
                            <th>Graduate</th>
                            <th>Institution</th>
                            <th>Degree</th>
                            <th>University Approved</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendingQueue as $g)
                        <tr>
                            <td data-label="Graduate">
                                <div class="fw-semibold">{{ $g->full_name }}</div>
                                <small class="text-muted">{{ $g->fayda_national_id }}</small>
                            </td>
                            <td data-label="Institution"><span class="badge bg-light text-dark">{{ $g->institution?->short_name }}</span></td>
                            <td data-label="Degree">{{ $g->degree_type }} · {{ Str::limit($g->program_name, 20) }}</td>
                            {{-- The university's last approval is the VP's (the HEI Admin no longer signs off) --}}
                            <td data-label="University Approved">{{ $g->vp_approved_at?->diffForHumans() ?? '—' }}</td>
                            <td data-label="Action">
                                <a href="{{ route('ministry.credentials.show', $g) }}" class="btn btn-xs btn-outline-primary btn-sm">
                                    Review <i class="ph-duotone ph-arrow-right" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center py-4 text-muted">
                            <i class="ph-duotone ph-checks fs-3 d-block mb-2" aria-hidden="true"></i>No credentials pending MoE approval.
                        </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Fraud Flags --}}
    <div class="col-xl-5">
        <div class="nacvs-table">
            <div class="table-header">
                <h6><i class="ph-duotone ph-shield-warning text-danger me-2" aria-hidden="true"></i>Open Fraud Flags</h6>
                <a href="{{ route('ministry.fraud') }}" class="btn btn-sm btn-danger">Manage</a>
            </div>
            <div class="table-responsive">
                <table class="table table-stack">
                    <thead>
                        <tr><th>Graduate</th><th>Type</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        @forelse($recentFraud as $flag)
                        <tr>
                            <td data-label="Graduate">
                                <div class="fw-semibold fs-sm">{{ $flag->graduate?->full_name }}</div>
                                <small class="text-muted">{{ $flag->graduate?->institution?->short_name }}</small>
                            </td>
                            <td data-label="Type"><span class="badge bg-danger-subtle text-danger fs-2xs">{{ $flag->type_label }}</span></td>
                            <td data-label="Date"><small class="text-muted">{{ $flag->created_at->diffForHumans() }}</small></td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center py-4 text-muted">
                            <i class="ph-duotone ph-shield-check fs-3 d-block mb-2 text-success" aria-hidden="true"></i>No open fraud flags.
                        </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Quick Actions --}}
        <div class="nacvs-card mt-4">
            <div class="card-header"><i class="ph-duotone ph-lightning me-2" aria-hidden="true"></i>Quick Actions</div>
            <div class="card-body">
                <a href="{{ route('ministry.analytics') }}" class="btn btn-outline-primary w-100 mb-2">
                    <i class="ph-duotone ph-trend-up me-2" aria-hidden="true"></i>View Analytics Dashboard
                </a>
                <a href="{{ route('public.verify') }}" class="btn btn-outline-secondary w-100">
                    <i class="ph-duotone ph-scan me-2" aria-hidden="true"></i>Public Verification Page
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
