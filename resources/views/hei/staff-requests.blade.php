@extends('layouts.nacvs')
@section('title', __('Staff Requests'))
@section('page-title', __('Staff Requests'))
@section('page-icon', 'user-check')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('hei.dashboard') }}">{{ __('HEI') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Staff Requests') }}</li>
@endsection

@php
    $roleLabels = ['hei-registrar' => __('Registrar'), 'hei-dean' => __('Dean'), 'hei-vp' => __('Vice President')];
@endphp

@section('content')
<div class="alert alert-info small">
    <i class="ph-duotone ph-shield-check me-1" aria-hidden="true"></i>
    {{ __('These people signed up as staff of your university and confirmed their email. Approve only people you know hold that position: they will be able to sign academic records.') }}
</div>

<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="ph-duotone ph-user-check me-2 text-primary" aria-hidden="true"></i>{{ __('Waiting for your approval') }}</h6>
        <span class="badge bg-warning text-dark">{{ $requests->count() }} {{ __('pending') }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-stack">
            <thead>
                <tr>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Email') }}</th>
                    <th>{{ __('Asked to be') }}</th>
                    <th>{{ __('University') }}</th>
                    <th>{{ __('Email confirmed') }}</th>
                    <th>{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $person)
                <tr>
                    <td data-label="{{ __('Name') }}" class="fw-semibold">{{ $person->name }}</td>
                    <td data-label="{{ __('Email') }}"><small>{{ $person->email }}</small></td>
                    <td data-label="{{ __('Asked to be') }}"><span class="badge bg-secondary">{{ $roleLabels[$person->requested_role] ?? $person->requested_role }}</span></td>
                    <td data-label="{{ __('University') }}"><small>{{ $person->institutions->pluck('name')->join(', ') }}</small></td>
                    <td data-label="{{ __('Email confirmed') }}"><small>{{ $person->email_verified_at->diffForHumans() }}</small></td>
                    <td data-label="{{ __('Action') }}">
                        <div class="d-flex gap-2">
                            <form method="POST" action="{{ route('hei.staff-requests.approve', $person) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success">
                                    <i class="ph-duotone ph-check me-1" aria-hidden="true"></i>{{ __('Approve') }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('hei.staff-requests.reject', $person) }}"
                                  onsubmit="return confirm(@js(__('Reject this request?')))">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="ph-duotone ph-x me-1" aria-hidden="true"></i>{{ __('Reject') }}
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-5 text-muted">
                    <i class="ph-duotone ph-checks fs-1 d-block mb-2 text-success" aria-hidden="true"></i>
                    {{ __('No staff requests right now.') }}
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
