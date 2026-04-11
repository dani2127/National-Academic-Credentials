@extends('layouts.nacvs')

@section('title', 'Ministry Dashboard')
@section('page-title', '🏢 Ministry of Education — National Dashboard')
@section('breadcrumb')
    <li class="breadcrumb-item active">Ministry Dashboard</li>
@endsection

@section('content')
{{-- STAT CARDS --}}
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fff3cd;color:#856404;"><i class="bi bi-hourglass-split"></i></div>
            <div class="stat-value text-warning">{{ $stats['pending_moe'] }}</div>
            <div class="stat-label">Awaiting MoE Approval</div>
            <div class="stat-accent"><i class="bi bi-hourglass-split"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon" style="background:#d1fae5;color:#065f46;"><i class="bi bi-patch-check-fill"></i></div>
            <div class="stat-value text-success">{{ $stats['approved_today'] }}</div>
            <div class="stat-label">Approved Today</div>
            <div class="stat-accent"><i class="bi bi-patch-check-fill"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dbeafe;color:#1e40af;"><i class="bi bi-award-fill"></i></div>
            <div class="stat-value text-primary">{{ number_format($stats['total_approved']) }}</div>
            <div class="stat-label">Total Verified</div>
            <div class="stat-accent"><i class="bi bi-award-fill"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fce7f3;color:#9d174d;"><i class="bi bi-shield-exclamation"></i></div>
            <div class="stat-value text-danger">{{ $stats['open_fraud'] }}</div>
            <div class="stat-label">Open Fraud Flags</div>
            <div class="stat-accent"><i class="bi bi-shield-exclamation"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon" style="background:#ede9fe;color:#5b21b6;"><i class="bi bi-calendar-check"></i></div>
            <div class="stat-value" style="color:#5b21b6;">{{ $stats['approved_month'] }}</div>
            <div class="stat-label">Approved This Month</div>
            <div class="stat-accent"><i class="bi bi-calendar-check"></i></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fff7ed;color:#c2410c;"><i class="bi bi-building"></i></div>
            <div class="stat-value" style="color:#c2410c;">{{ $stats['institutions'] }}</div>
            <div class="stat-label">Registered HEIs</div>
            <div class="stat-accent"><i class="bi bi-building"></i></div>
        </div>
    </div>
</div>

<div class="row g-4">
    {{-- Pending Approval Queue --}}
    <div class="col-xl-7">
        <div class="nacvs-table">
            <div class="table-header">
                <h6><i class="bi bi-hourglass-split text-warning me-2"></i>Pending MoE Approval</h6>
                <a href="{{ route('ministry.credentials.pending') }}" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Graduate</th>
                            <th>Institution</th>
                            <th>Degree</th>
                            <th>HEI Approved</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendingQueue as $g)
                        <tr>
                            <td>
                                <div class="fw-600">{{ $g->full_name }}</div>
                                <small class="text-muted">{{ $g->fayda_national_id }}</small>
                            </td>
                            <td><span class="badge bg-light text-dark">{{ $g->institution?->short_name }}</span></td>
                            <td>{{ $g->degree_type }} · {{ Str::limit($g->program_name, 20) }}</td>
                            <td>{{ $g->hei_approved_at?->diffForHumans() }}</td>
                            <td>
                                <a href="{{ route('ministry.credentials.show', $g) }}" class="btn btn-xs btn-outline-primary btn-sm">
                                    Review <i class="bi bi-arrow-right"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center py-4 text-muted">
                            <i class="bi bi-check-all fs-3 d-block mb-2"></i>No credentials pending MoE approval.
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
                <h6><i class="bi bi-shield-exclamation text-danger me-2"></i>Open Fraud Flags</h6>
                <a href="{{ route('ministry.fraud') }}" class="btn btn-sm btn-danger">Manage</a>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>Graduate</th><th>Type</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        @forelse($recentFraud as $flag)
                        <tr>
                            <td>
                                <div class="fw-600" style="font-size:.85rem;">{{ $flag->graduate?->full_name }}</div>
                                <small class="text-muted">{{ $flag->graduate?->institution?->short_name }}</small>
                            </td>
                            <td><span class="badge bg-danger-subtle text-danger" style="font-size:.7rem;">{{ $flag->type_label }}</span></td>
                            <td><small class="text-muted">{{ $flag->created_at->diffForHumans() }}</small></td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center py-4 text-muted">
                            <i class="bi bi-shield-check fs-3 d-block mb-2 text-success"></i>No open fraud flags.
                        </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Quick Actions --}}
        <div class="nacvs-card mt-4">
            <div class="card-header"><i class="bi bi-lightning-charge me-2"></i>Quick Actions</div>
            <div class="card-body">
                <a href="{{ route('ministry.analytics') }}" class="btn btn-outline-primary w-100 mb-2">
                    <i class="bi bi-graph-up-arrow me-2"></i>View Analytics Dashboard
                </a>
                <a href="{{ route('public.verify') }}" class="btn btn-outline-secondary w-100">
                    <i class="bi bi-qr-code-scan me-2"></i>Public Verification Page
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
