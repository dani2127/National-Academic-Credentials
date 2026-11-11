@extends('layouts.nacvs')
@section('title', __('Employer Requests'))
@section('page-title', __('Employer Requests'))
@section('page-icon', 'buildings')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('ministry.dashboard') }}">{{ __('Ministry') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Employer Requests') }}</li>
@endsection

@section('content')
<div class="alert alert-info small">
    <i class="ph-duotone ph-shield-check me-1" aria-hidden="true"></i>
    {{ __('These organisations signed up as employers and confirmed their email. Open the trade license, check that the name and TIN match it, then approve. Approved employers can verify credentials by Fayda ID and in bulk.') }}
</div>

<div class="nacvs-table mb-4">
    <div class="table-header">
        <h6><i class="ph-duotone ph-buildings me-2 text-primary" aria-hidden="true"></i>{{ __('Waiting for your approval') }}</h6>
        <span class="badge bg-warning text-dark">{{ $requests->count() }} {{ __('pending') }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-stack align-middle">
            <thead>
                <tr>
                    <th>{{ __('Organisation') }}</th>
                    <th>{{ __('TIN') }}</th>
                    <th>{{ __('Contact person') }}</th>
                    <th>{{ __('Trade license') }}</th>
                    <th>{{ __('Signed up') }}</th>
                    <th>{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $profile)
                <tr>
                    <td data-label="{{ __('Organisation') }}">
                        <div class="fw-semibold">{{ $profile->organization_name }}</div>
                        <small class="text-muted">{{ $profile->organization_type_label }}</small>
                    </td>
                    <td data-label="{{ __('TIN') }}"><code>{{ $profile->tin }}</code></td>
                    <td data-label="{{ __('Contact person') }}">
                        <div>{{ $profile->user->name }} <small class="text-muted">· {{ $profile->contact_title }}</small></div>
                        <small class="text-muted">{{ $profile->user->email }} · {{ $profile->contact_phone }}</small>
                    </td>
                    <td data-label="{{ __('Trade license') }}">
                        <a href="{{ route('ministry.employer-requests.license', $profile) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                            <i class="ph-duotone ph-{{ $profile->license_mime === 'application/pdf' ? 'file-pdf' : 'image' }} me-1" aria-hidden="true"></i>{{ __('Open') }}
                        </a>
                    </td>
                    <td data-label="{{ __('Signed up') }}"><small>{{ $profile->created_at->diffForHumans() }}</small></td>
                    <td data-label="{{ __('Action') }}">
                        <div class="d-flex flex-column gap-2">
                            <form method="POST" action="{{ route('ministry.employer-requests.approve', $profile) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success w-100">
                                    <i class="ph-duotone ph-check me-1" aria-hidden="true"></i>{{ __('Approve') }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('ministry.employer-requests.reject', $profile) }}" class="d-flex gap-1">
                                @csrf
                                <label for="reason-{{ $profile->id }}" class="visually-hidden">{{ __('Reason for rejecting') }}</label>
                                <input id="reason-{{ $profile->id }}" name="reason" required maxlength="500" class="form-control form-control-sm" placeholder="{{ __('Reason, e.g. TIN does not match license') }}">
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('Reject') }}">
                                    <i class="ph-duotone ph-x" aria-hidden="true"></i><span class="visually-hidden">{{ __('Reject') }}</span>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-5 text-muted">
                    <i class="ph-duotone ph-checks fs-1 d-block mb-2 text-success" aria-hidden="true"></i>
                    {{ __('No employer requests right now.') }}
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($recent->isNotEmpty())
<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="ph-duotone ph-clock-counter-clockwise me-2" aria-hidden="true"></i>{{ __('Recently decided') }}</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-stack align-middle">
            <thead>
                <tr><th>{{ __('Organisation') }}</th><th>{{ __('TIN') }}</th><th>{{ __('Decision') }}</th><th>{{ __('By') }}</th></tr>
            </thead>
            <tbody>
                @foreach($recent as $profile)
                <tr>
                    <td data-label="{{ __('Organisation') }}">{{ $profile->organization_name }}</td>
                    <td data-label="{{ __('TIN') }}"><code>{{ $profile->tin }}</code></td>
                    <td data-label="{{ __('Decision') }}">
                        @if($profile->status === \App\Models\EmployerProfile::STATUS_APPROVED)
                            <span class="badge bg-success">{{ __('Approved') }}</span>
                        @else
                            <span class="badge bg-danger">{{ __('Rejected') }}</span>
                            <small class="text-muted d-block">{{ $profile->rejection_reason }}</small>
                        @endif
                    </td>
                    <td data-label="{{ __('By') }}"><small>{{ $profile->reviewer?->name }} · {{ $profile->reviewed_at?->diffForHumans() }}</small></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
