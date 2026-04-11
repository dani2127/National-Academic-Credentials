@extends('layouts.nacvs')
@section('title', 'Graduates')
@section('page-title', '🎓 Graduate Records')
@section('breadcrumb')
    <li class="breadcrumb-item active">Graduates</li>
@endsection

@section('content')
<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="bi bi-mortarboard me-2"></i>All Graduates — {{ $institution?->short_name ?? 'All Institutions' }}</h6>
        <a href="{{ route('hei.graduates.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle me-1"></i> Add Graduate
        </a>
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
        <table class="table table-hover">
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
                    <td class="text-muted">{{ $graduates->firstItem() + $loop->index }}</td>
                    <td>
                        <div class="fw-600">{{ $g->full_name }}</div>
                        <small class="text-muted">{{ $g->fayda_national_id }}</small>
                    </td>
                    <td><code>{{ $g->student_id_number }}</code></td>
                    <td>{{ Str::limit($g->program_name, 22) }}</td>
                    <td><span class="badge bg-secondary">{{ $g->degree_type }}</span></td>
                    <td>{{ $g->graduation_year }}</td>
                    <td>
                        <span class="badge rounded-pill bg-{{ $g->status_color }} badge-status">
                            {{ $g->status_label }}
                        </span>
                        @if($g->is_flagged_for_fraud)
                            <span class="badge bg-danger ms-1"><i class="bi bi-flag-fill"></i></span>
                        @endif
                    </td>
                    <td><small class="text-muted">{{ $g->created_at->format('d M Y') }}</small></td>
                    <td>
                        <a href="{{ route('hei.graduates.show', $g) }}" class="btn btn-sm btn-outline-primary" title="View">
                            <i class="bi bi-eye"></i>
                        </a>
                        @if(!in_array($g->status, ['moe_approved','revoked']))
                        <a href="{{ route('hei.graduates.edit', $g) }}" class="btn btn-sm btn-outline-secondary ms-1" title="Edit">
                            <i class="bi bi-pencil"></i>
                        </a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" class="text-center py-5 text-muted">
                    <i class="bi bi-mortarboard fs-1 d-block mb-2 opacity-25"></i>
                    No graduates found. <a href="{{ route('hei.graduates.create') }}">Add the first one →</a>
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3">{{ $graduates->withQueryString()->links() }}</div>
</div>
@endsection
