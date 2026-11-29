@extends('layouts.nacvs')
@section('title', __('Staff Accounts'))
@section('page-title', __('University Staff Accounts'))
@section('page-icon', 'user-check')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('ministry.dashboard') }}">{{ __('Ministry') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Staff Accounts') }}</li>
@endsection

@section('content')
<div class="alert alert-info small">
    <i class="ph-duotone ph-info me-1" aria-hidden="true"></i>
    {{ __('Registrars and deans are added by their university HEI Admin and confirmed by its Vice President. Universities without an official email domain also need your approval before the invitation is sent.') }}
</div>

<div class="nacvs-table mb-4">
    <div class="table-header">
        <h6><i class="ph-duotone ph-hourglass-medium me-2 text-warning" aria-hidden="true"></i>{{ __('Waiting for your approval') }}</h6>
        <span class="badge bg-warning text-dark">{{ $waiting->count() }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-stack mb-0">
            <thead>
                <tr><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Role') }}</th><th>{{ __('University') }}</th><th>{{ __('Added and confirmed by') }}</th><th class="text-end">{{ __('Action') }}</th></tr>
            </thead>
            <tbody>
                @forelse($waiting as $person)
                <tr>
                    <td data-label="{{ __('Name') }}" class="fw-semibold">{{ $person->name }}</td>
                    <td data-label="{{ __('Email') }}"><small>{{ $person->email }}</small> <span class="badge bg-light text-dark border">{{ __('personal email') }}</span></td>
                    <td data-label="{{ __('Role') }}">{{ $roleLabels[$person->requested_role] ?? $person->requested_role }}</td>
                    <td data-label="{{ __('University') }}"><small>{{ $person->institutions->pluck('name')->join(', ') }}</small></td>
                    <td data-label="{{ __('Added and confirmed by') }}"><small>{{ $person->inviter?->name ?? '-' }} / {{ $confirmers[$person->staff_confirmed_by] ?? '-' }}</small></td>
                    <td data-label="{{ __('Action') }}" class="text-end">
                        <div class="d-flex gap-2 justify-content-end">
                            <form method="POST" action="{{ route('ministry.staff.approve', $person) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success"><i class="ph-duotone ph-check me-1" aria-hidden="true"></i>{{ __('Approve') }}</button>
                            </form>
                            <form method="POST" action="{{ route('ministry.staff.decline', $person) }}" onsubmit="return confirm(@js(__('Decline :name? The account will be removed.', ['name' => $person->name])))">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="ph-duotone ph-x me-1" aria-hidden="true"></i>{{ __('Decline') }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-4 text-muted">
                    <i class="ph-duotone ph-checks fs-2 d-block mb-1 text-success" aria-hidden="true"></i>{{ __('Nothing is waiting for you.') }}
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="ph-duotone ph-users me-2 text-primary" aria-hidden="true"></i>{{ __('Recently added staff') }}</h6>
        <span class="badge bg-secondary">{{ __('Last :count', ['count' => $limit]) }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-stack mb-0">
            <thead>
                <tr><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Role') }}</th><th>{{ __('University') }}</th><th>{{ __('Added by') }}</th><th>{{ __('Confirmed by') }}</th><th>{{ __('Status') }}</th></tr>
            </thead>
            <tbody>
                @forelse($recent as $person)
                @php
                    $role = $person->roles->pluck('name')->first(fn ($r) => isset($roleLabels[$r])) ?? $person->requested_role;
                @endphp
                <tr>
                    <td data-label="{{ __('Name') }}" class="fw-semibold">{{ $person->name }}</td>
                    <td data-label="{{ __('Email') }}"><small>{{ $person->email }}</small></td>
                    <td data-label="{{ __('Role') }}">{{ $roleLabels[$role] ?? $role }}</td>
                    <td data-label="{{ __('University') }}"><small>{{ $person->institutions->pluck('name')->join(', ') }}</small></td>
                    <td data-label="{{ __('Added by') }}"><small>{{ $person->inviter?->name ?? '-' }}<br><span class="text-muted">{{ $person->created_at->format('d M Y') }}</span></small></td>
                    <td data-label="{{ __('Confirmed by') }}"><small>{{ $confirmers[$person->staff_confirmed_by] ?? '-' }}</small></td>
                    <td data-label="{{ __('Status') }}">
                        @if($person->awaitsVpConfirmation())
                            <span class="badge bg-info text-dark">{{ __('Waiting for the Vice President') }}</span>
                        @elseif($person->awaitsInvitation())
                            <span class="badge bg-warning text-dark">{{ __('Invited') }}</span>
                        @elseif($person->is_active)
                            <span class="badge bg-success">{{ __('Active') }}</span>
                        @else
                            <span class="badge bg-secondary">{{ __('Switched off') }}</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-4 text-muted">{{ __('No staff accounts added by universities yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
