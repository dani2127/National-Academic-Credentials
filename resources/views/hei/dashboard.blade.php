@extends('layouts.nacvs')

@section('title', 'HEI Dashboard')
@section('page-title', __('HEI Portal') . ' — ' . ($institution?->name ?? __('My Institution')))
@section('page-icon', 'bank')
@section('breadcrumb')
    <li class="breadcrumb-item active">HEI Dashboard</li>
@endsection

@section('content')

@if(!$institution)
    <div class="alert alert-warning"><i class="ph-duotone ph-warning me-2" aria-hidden="true"></i>
        You are not assigned to any institution. Contact your super admin.
    </div>
@else

{{-- Institution Banner --}}
<div class="nacvs-banner mb-4 p-4">
    <div class="d-flex align-items-center flex-wrap gap-3">
        <div class="banner-icon" aria-hidden="true"><i class="ph-duotone ph-bank"></i></div>
        <div class="flex-grow-1">
            <h2 class="h5 text-white mb-0 fw-bold">{{ $institution->name }}</h2>
            <small class="text-white-50">{{ $institution->region }} · {{ $institution->city }} · <strong class="text-white">{{ $institution->short_name }}</strong></small>
        </div>
        @if($canAddGraduates)
        <div>
            <a href="{{ route('hei.graduates.create') }}" class="btn btn-warning fw-semibold">
                <i class="ph-duotone ph-plus-circle me-1" aria-hidden="true"></i> {{ __('Add Graduate') }}
            </a>
        </div>
        @endif
    </div>
</div>

{{-- Dean / VP: what is waiting for this person right now --}}
@if($awaitingCount !== null)
<div class="nacvs-card mb-4 border-start border-4 {{ $awaitingCount ? 'border-warning' : 'border-success' }}">
    <div class="card-body p-4">
        <div class="d-flex align-items-center flex-wrap gap-3 {{ $awaitingCount ? 'mb-3' : '' }}">
            <div class="display-6 fw-bold {{ $awaitingCount ? 'text-warning' : 'text-success' }}">{{ $awaitingCount }}</div>
            <div class="flex-grow-1">
                @if($awaitingCount)
                    <h3 class="h5 fw-bold mb-0">{{ trans_choice('{1} record is waiting for your approval|[2,*] records are waiting for your approval', $awaitingCount) }}</h3>
                    <small class="text-muted">{{ __('Oldest first. Nothing moves to the next step until you review it.') }}</small>
                @else
                    <h3 class="h5 fw-bold mb-0"><i class="ph-duotone ph-checks text-success me-1" aria-hidden="true"></i>{{ __('All caught up') }}</h3>
                    <small class="text-muted">{{ __('No records are waiting for your approval.') }}</small>
                @endif
            </div>
            @if($awaitingCount)
            <a href="{{ route('hei.approvals') }}" class="btn btn-primary fw-semibold">
                {{ __('Review now') }} <i class="ph-duotone ph-arrow-right ms-1" aria-hidden="true"></i>
            </a>
            @endif
        </div>

        @if($awaitingCount)
        <div class="table-responsive">
            <table class="table table-sm table-hover table-stack mb-0">
                <thead>
                    <tr><th>{{ __('Graduate') }}</th><th>{{ __('Program') }}</th><th>{{ __('Waiting') }}</th><th><span class="visually-hidden">{{ __('Action') }}</span></th></tr>
                </thead>
                <tbody>
                    @foreach($awaiting as $g)
                    @php $days = (int) $g->updated_at->diffInDays(now()); @endphp
                    <tr>
                        <td data-label="{{ __('Graduate') }}"><span class="fw-semibold">{{ $g->full_name }}</span> <small class="text-muted">{{ $g->student_id_number }}</small></td>
                        <td data-label="{{ __('Program') }}">{{ Str::limit($g->program_name, 30) }}</td>
                        <td data-label="{{ __('Waiting') }}"><span class="badge {{ $days >= 5 ? 'bg-danger' : 'bg-secondary' }}">{{ trans_choice('{0} today|{1} :count day|[2,*] :count days', $days, ['count' => $days]) }}</span></td>
                        <td class="text-end"><a href="{{ route('hei.graduates.show', $g) }}" class="btn btn-sm btn-outline-primary">{{ __('Review') }}</a></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>
@endif

{{-- Stat Cards --}}
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="graduation-cap" tone="primary" :value="$stats['total']" label="Total Graduates" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="clock-counter-clockwise" tone="warning" :value="$stats['in_review']" label="In University Review" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="paper-plane-tilt" tone="info" :value="$stats['with_ministry']" label="Waiting for Ministry" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="seal-check" tone="success" :value="$stats['approved']" label="Fully Approved" />
    </div>
</div>

{{-- Recent Graduates Table --}}
<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="ph-duotone ph-graduation-cap me-2" aria-hidden="true"></i>Recent Graduate Submissions</h6>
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
                            <i class="ph-duotone ph-eye" aria-hidden="true"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-5 text-muted">
                    <i class="ph-duotone ph-graduation-cap fs-1 d-block mb-2 opacity-25" aria-hidden="true"></i>
                    No graduates submitted yet.
                    @if($canAddGraduates)
                    <a href="{{ route('hei.graduates.create') }}" class="d-block mt-2 btn btn-sm btn-primary">Add First Graduate</a>
                    @endif
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endif
@endsection
