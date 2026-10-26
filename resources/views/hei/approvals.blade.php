@extends('layouts.nacvs')
@section('title', __('HEI Approvals'))
@section('page-title', '✅ ' . $stageLabel)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('hei.dashboard') }}">{{ __('HEI') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Approvals') }}</li>
@endsection

@section('content')
<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="bi bi-check-circle me-2 text-success"></i>{{ $stageLabel }} - {{ __('Graduates Awaiting Approval') }}</h6>
        <span class="badge bg-warning text-dark">{{ $pendingGraduates->total() }} {{ __('pending') }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>{{ __('Graduate') }}</th>
                    <th>{{ __('Program') }}</th>
                    <th>{{ __('Degree') }}</th>
                    <th>{{ __('Year') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Submitted By') }}</th>
                    <th>{{ __('Days Waiting') }}</th>
                    <th>{{ __('Action') }}</th>
                </tr>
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
                    <td>
                        <span class="badge bg-{{ $g->status_color }}">{{ $g->status_label }}</span>
                    </td>
                    <td><small>{{ $g->submittedBy?->name ?? '—' }}</small></td>
                    <td>
                        @php $days = $g->created_at->diffInDays(now()); @endphp
                        <span class="badge {{ $days > 7 ? 'bg-danger' : 'bg-secondary' }}">{{ $days }}d</span>
                    </td>
                    <td>
                        <a href="{{ route('hei.graduates.show', $g) }}" class="btn btn-sm btn-primary">
                            {{ __('Review') }} <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-5 text-muted">
                    <i class="bi bi-check-all fs-1 d-block mb-2 text-success"></i>
                    @if(auth()->user()->hasRole('hei-dean'))
                        {{ __('All graduates have been reviewed by the Dean!') }}
                    @elseif(auth()->user()->hasRole('hei-vp'))
                        {{ __('All Dean-approved graduates have been reviewed by the VP!') }}
                    @elseif(auth()->user()->hasRole('hei-admin'))
                        {{ __('All VP-approved graduates have been reviewed by the HEI Admin!') }}
                    @else
                        {{ __('All graduates have been reviewed!') }}
                    @endif
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3">{{ $pendingGraduates->links() }}</div>
</div>
@endsection
