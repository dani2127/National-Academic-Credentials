@extends('layouts.nacvs')
@section('title', 'All Credentials')
@section('page-title', __('All National Credentials'))
@section('page-icon', 'seal-check')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('ministry.dashboard') }}">Ministry</a></li>
    <li class="breadcrumb-item active">All Credentials</li>
@endsection

@section('content')
<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="ph-duotone ph-medal me-2" aria-hidden="true"></i>All Credentials</h6>
        <span class="text-muted small">{{ $graduates->total() }} total</span>
    </div>
    <div class="px-3 py-2 border-bottom bg-light">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-3">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Name, ID, cert number..." value="{{ request('q') }}">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    @foreach(\App\Models\Graduate::STATUSES as $k => $v)
                        <option value="{{ $k }}" {{ request('status') == $k ? 'selected' : '' }}>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="institution_id" class="form-select form-select-sm">
                    <option value="">All Institutions</option>
                    @foreach(\App\Models\HigherEducationInstitution::orderBy('short_name')->get() as $hei)
                        <option value="{{ $hei->id }}" {{ request('institution_id') == $hei->id ? 'selected' : '' }}>{{ $hei->short_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-secondary">Filter</button>
                <a href="{{ route('ministry.credentials') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-stack">
            <thead>
                <tr>
                    <th>#</th><th>Graduate</th><th>Institution</th><th>Degree</th>
                    <th>Certificate No.</th><th>Status</th><th>Updated</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($graduates as $g)
                <tr class="{{ $g->is_flagged_for_fraud ? 'table-danger' : '' }}">
                    <td data-label="#" class="text-muted">{{ $graduates->firstItem() + $loop->index }}</td>
                    <td data-label="Graduate">
                        <div class="fw-semibold">{{ $g->full_name }}</div>
                        <small class="text-muted">{{ $g->fayda_national_id ?? $g->student_id_number }}</small>
                    </td>
                    <td data-label="Institution"><span class="badge bg-light text-dark border">{{ $g->institution?->short_name }}</span></td>
                    <td data-label="Degree"><span class="badge bg-secondary">{{ $g->degree_type }}</span></td>
                    <td data-label="Certificate No.">
                        @if($g->certificate_number)
                            <code class="fs-xs">{{ $g->certificate_number }}</code>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td data-label="Status">
                        <x-status-badge :for="$g" class="rounded-pill badge-status" />
                        @if($g->is_flagged_for_fraud)
                            <span class="badge bg-danger ms-1 badge-status"><i class="ph-duotone ph-flag" aria-hidden="true"></i></span>
                        @endif
                    </td>
                    <td data-label="Updated"><small class="text-muted">{{ $g->updated_at->diffForHumans() }}</small></td>
                    <td data-label="Action">
                        <a href="{{ route('ministry.credentials.show', $g) }}" class="btn btn-sm btn-outline-primary">
                            <i class="ph-duotone ph-eye" aria-hidden="true"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-5 text-muted">No credentials found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3">{{ $graduates->withQueryString()->links() }}</div>
</div>
@endsection
