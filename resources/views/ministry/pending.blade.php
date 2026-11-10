@extends('layouts.nacvs')
@section('title', 'Pending MoE Approval')
@section('page-title', __('Pending Ministry Approval Queue'))
@section('page-icon', 'hourglass-medium')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('ministry.dashboard') }}">Ministry</a></li>
    <li class="breadcrumb-item active">Pending Approval</li>
@endsection

@section('content')
<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="ph-duotone ph-hourglass-medium text-warning me-2" aria-hidden="true"></i>
            Credentials Awaiting MoE Approval
            <span class="badge bg-warning text-dark ms-2">{{ $graduates->total() }}</span>
        </h6>
        <a href="{{ route('ministry.analytics') }}" class="btn btn-sm btn-outline-primary">
            <i class="ph-duotone ph-chart-line-up me-1" aria-hidden="true"></i>Analytics
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-stack">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Graduate</th>
                    <th>Institution</th>
                    <th>Degree</th>
                    <th>Program</th>
                    <th>HEI Approved</th>
                    <th>Fraud</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($graduates as $g)
                <tr class="{{ $g->is_flagged_for_fraud ? 'table-danger' : '' }}">
                    <td data-label="#" class="text-muted">{{ $graduates->firstItem() + $loop->index }}</td>
                    <td data-label="Graduate">
                        <div class="fw-semibold">{{ $g->full_name }}</div>
                        <small class="text-muted">{{ $g->fayda_national_id }}</small>
                    </td>
                    <td data-label="Institution">
                        <span class="badge bg-light text-dark border">{{ $g->institution?->short_name }}</span>
                    </td>
                    <td data-label="Degree"><span class="badge bg-secondary">{{ $g->degree_type }}</span></td>
                    <td data-label="Program">{{ Str::limit($g->program_name, 25) }}</td>
                    <td data-label="HEI Approved">
                        <div class="fs-sm">{{ $g->vp_approved_at?->format('d M Y') }}</div>
                        <small class="text-muted">{{ $g->vp_approved_at?->diffForHumans() }}</small>
                    </td>
                    <td data-label="Fraud">
                        @if($g->is_flagged_for_fraud)
                            <span class="badge bg-danger"><i class="ph-duotone ph-flag me-1" aria-hidden="true"></i>Flagged</span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td data-label="Action">
                        <a href="{{ route('ministry.credentials.show', $g) }}" class="btn btn-sm btn-primary">
                            Review <i class="ph-duotone ph-arrow-right ms-1" aria-hidden="true"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-5 text-muted">
                    <i class="ph-duotone ph-checks fs-1 d-block mb-2 text-success" aria-hidden="true"></i>
                    <strong>All clear!</strong> No credentials pending MoE approval.
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3">{{ $graduates->links() }}</div>
</div>
@endsection
