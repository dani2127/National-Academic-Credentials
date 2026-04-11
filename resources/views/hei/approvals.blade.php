@extends('layouts.nacvs')
@section('title', 'HEI Approvals')
@section('page-title', '✅ HEI Approval Queue')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('hei.dashboard') }}">HEI</a></li>
    <li class="breadcrumb-item active">Approvals</li>
@endsection

@section('content')
<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="bi bi-check-circle me-2 text-success"></i>Graduates Awaiting HEI Approval</h6>
        <span class="badge bg-warning text-dark">{{ $pendingGraduates->total() }} pending</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr><th>Graduate</th><th>Program</th><th>Degree</th><th>Year</th><th>Submitted By</th><th>Days Waiting</th><th>Action</th></tr>
            </thead>
            <tbody>
                @forelse($pendingGraduates as $g)
                <tr>
                    <td>
                        <div class="fw-600">{{ $g->full_name }}</div>
                        <small class="text-muted">{{ $g->student_id_number }}</small>
                    </td>
                    <td>{{ Str::limit($g->program_name, 24) }}</td>
                    <td><span class="badge bg-secondary">{{ $g->degree_type }}</span></td>
                    <td>{{ $g->graduation_year }}</td>
                    <td><small>{{ $g->submittedBy?->name ?? '—' }}</small></td>
                    <td>
                        @php $days = $g->created_at->diffInDays(now()); @endphp
                        <span class="badge {{ $days > 7 ? 'bg-danger' : 'bg-secondary' }}">{{ $days }}d</span>
                    </td>
                    <td>
                        <a href="{{ route('hei.graduates.show', $g) }}" class="btn btn-sm btn-primary">
                            Review <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-5 text-muted">
                    <i class="bi bi-check-all fs-1 d-block mb-2 text-success"></i>
                    All graduates have been reviewed!
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3">{{ $pendingGraduates->links() }}</div>
</div>
@endsection
