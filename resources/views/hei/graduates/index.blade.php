@extends('layouts.nacvs')
@section('title', 'Graduates')
@section('page-title', __('Graduate Records'))
@section('page-icon', 'graduation-cap')
@section('breadcrumb')
    <li class="breadcrumb-item active">Graduates</li>
@endsection

@section('content')
<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="ph-duotone ph-graduation-cap me-2" aria-hidden="true"></i>All Graduates — {{ $institution?->short_name ?? 'All Institutions' }}</h6>
        @can('create', \App\Models\Graduate::class)
        <a href="{{ route('hei.graduates.create') }}" class="btn btn-primary btn-sm">
            <i class="ph-duotone ph-plus-circle me-1" aria-hidden="true"></i> Add Graduate
        </a>
        @endcan
    </div>

    {{-- Search/Filter --}}
    <div class="px-3 py-2 border-bottom bg-light">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" name="q" class="form-control form-control-sm"
                    placeholder="Search name, ID, program..." value="{{ request('q') }}">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    @foreach(\App\Models\Graduate::STATUSES as $key => $label)
                        <option value="{{ $key }}" {{ request('status') == $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="degree_type" class="form-select form-select-sm">
                    <option value="">All Degrees</option>
                    @foreach(\App\Models\Graduate::DEGREE_TYPES as $d)
                        <option {{ request('degree_type') == $d ? 'selected' : '' }}>{{ $d }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-secondary">Filter</button>
                <a href="{{ route('hei.graduates.index') }}" class="btn btn-sm btn-outline-secondary ms-1">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover table-stack">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Student ID</th>
                    <th>Program</th>
                    <th>Degree</th>
                    <th>Grad Year</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($graduates as $g)
                <tr>
                    <td data-label="#" class="text-muted">{{ $graduates->firstItem() + $loop->index }}</td>
                    <td data-label="Name">
                        <div class="fw-semibold">{{ $g->full_name }}</div>
                        <small class="text-muted">{{ $g->fayda_national_id }}</small>
                    </td>
                    <td data-label="Student ID"><code>{{ $g->student_id_number }}</code></td>
                    <td data-label="Program">{{ Str::limit($g->program_name, 22) }}</td>
                    <td data-label="Degree"><span class="badge bg-secondary">{{ $g->degree_type }}</span></td>
                    <td data-label="Grad Year">{{ $g->graduation_year }}</td>
                    <td data-label="Status">
                        <x-status-badge :for="$g" class="rounded-pill badge-status" />
                        @if($g->is_flagged_for_fraud)
                            <span class="badge bg-danger ms-1"><i class="ph-duotone ph-flag" aria-hidden="true"></i></span>
                        @endif
                    </td>
                    <td data-label="Submitted"><small class="text-muted">{{ $g->created_at->format('d M Y') }}</small></td>
                    <td data-label="Actions">
                        <a href="{{ route('hei.graduates.show', $g) }}" class="btn btn-sm btn-outline-primary" title="View">
                            <i class="ph-duotone ph-eye" aria-hidden="true"></i>
                        </a>
                        @can('update', $g)
                        <a href="{{ route('hei.graduates.edit', $g) }}" class="btn btn-sm btn-outline-secondary ms-1" title="{{ in_array($g->status, \App\Models\Graduate::REJECTED_STATUSES, true) ? __('Correct and resubmit') : __('Edit') }}">
                            <i class="ph-duotone ph-pencil-simple" aria-hidden="true"></i>
                        </a>
                        @endcan
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" class="text-center py-5 text-muted">
                    <i class="ph-duotone ph-graduation-cap fs-1 d-block mb-2 opacity-25" aria-hidden="true"></i>
                    No graduates found.
                    @can('create', \App\Models\Graduate::class)<a href="{{ route('hei.graduates.create') }}">Add the first one →</a>@endcan
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3">{{ $graduates->withQueryString()->links() }}</div>
</div>
@endsection
