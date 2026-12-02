@extends('layouts.nacvs')
@section('title', __('Staff'))
@section('page-title', __('Staff'))
@section('page-icon', 'user-check')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('hei.dashboard') }}">{{ __('HEI') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Staff') }}</li>
@endsection

@section('content')
@if($canConfirm && $toConfirm > 0)
<div class="alert alert-warning">
    <i class="ph-duotone ph-user-check me-1" aria-hidden="true"></i>
    {{ trans_choice(':count new staff member is waiting for your confirmation. Confirm only people you know work at your university.|:count new staff members are waiting for your confirmation. Confirm only people you know work at your university.', $toConfirm, ['count' => $toConfirm]) }}
</div>
@endif
<div class="row g-4">
    <div class="col-xl-8">
        @if($requests->isNotEmpty())
        <div class="nacvs-table mb-4">
            <div class="table-header">
                <h6><i class="ph-duotone ph-hourglass-medium me-2 text-warning" aria-hidden="true"></i>{{ __('Old sign-up requests') }}</h6>
                <span class="badge bg-warning text-dark">{{ $requests->count() }} {{ __('pending') }}</span>
            </div>
            <p class="small text-muted px-3 pt-2 mb-0">{{ __('These people signed up themselves before staff sign-up was closed. Approve only people you know hold that position.') }}</p>
            <div class="table-responsive">
                <table class="table table-hover table-stack mb-0">
                    <thead>
                        <tr><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Asked to be') }}</th><th>{{ __('University') }}</th><th>{{ __('Action') }}</th></tr>
                    </thead>
                    <tbody>
                        @foreach($requests as $person)
                        <tr>
                            <td data-label="{{ __('Name') }}" class="fw-semibold">{{ $person->name }}</td>
                            <td data-label="{{ __('Email') }}"><small>{{ $person->email }}</small></td>
                            <td data-label="{{ __('Asked to be') }}"><span class="badge bg-secondary">{{ $roleLabels[$person->requested_role] ?? $person->requested_role }}</span></td>
                            <td data-label="{{ __('University') }}"><small>{{ $person->institutions->pluck('name')->join(', ') }}</small></td>
                            <td data-label="{{ __('Action') }}">
                                <div class="d-flex gap-2">
                                    <form method="POST" action="{{ route('hei.staff-requests.approve', $person) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success"><i class="ph-duotone ph-check me-1" aria-hidden="true"></i>{{ __('Approve') }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('hei.staff-requests.reject', $person) }}" onsubmit="return confirm(@js(__('Reject this request?')))">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="ph-duotone ph-x me-1" aria-hidden="true"></i>{{ __('Reject') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <div class="nacvs-table">
            <div class="table-header">
                <h6><i class="ph-duotone ph-users me-2 text-primary" aria-hidden="true"></i>{{ $institution ? __('Staff of :name', ['name' => $institution->name]) : __('University staff') }}</h6>
                <span class="badge bg-secondary">{{ $staff->count() }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover table-stack mb-0">
                    <thead>
                        <tr><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Role') }}</th>@unless($institution)<th>{{ __('University') }}</th>@endunless<th>{{ __('Status') }}</th><th class="text-end">{{ __('Action') }}</th></tr>
                    </thead>
                    <tbody>
                        @forelse($staff as $person)
                        @php
                            $role = $person->roles->pluck('name')->first(fn ($r) => isset($roleLabels[$r])) ?? $person->requested_role;
                            $canSwitchThis = $person->id !== auth()->id() && \App\Http\Controllers\HEI\StaffController::canSwitch(auth()->user(), $person);
                            $switchOff = $canSwitchThis && $person->is_active;
                            $switchOn = $canSwitchThis && $canConfirm && $person->isSwitchedOff();
                            $hasAction = ($canConfirm && $person->awaitsVpConfirmation()) || ($canAdd && $person->awaitsInvitation()) || $switchOff || $switchOn;
                        @endphp
                        <tr>
                            <td data-label="{{ __('Name') }}" class="fw-semibold">{{ $person->name }}</td>
                            <td data-label="{{ __('Email') }}"><small>{{ $person->email }}</small></td>
                            <td data-label="{{ __('Role') }}">{{ $roleLabels[$role] ?? $role }}</td>
                            @unless($institution)<td data-label="{{ __('University') }}"><small>{{ $person->institutions->pluck('name')->join(', ') }}</small></td>@endunless
                            <td data-label="{{ __('Status') }}">
                                @if($person->awaitsVpConfirmation())
                                    <span class="badge bg-info text-dark">{{ __('Waiting for the Vice President') }}</span>
                                    <small class="text-muted d-block">{{ __('Added by :name, :time', ['name' => $person->inviter?->name ?? __('the HEI Admin'), 'time' => $person->created_at->diffForHumans()]) }}</small>
                                @elseif($person->awaitsMinistryStaffCheck())
                                    <span class="badge bg-info text-dark">{{ __('Waiting for the Ministry') }}</span>
                                    <small class="text-muted d-block">{{ __('Confirmed by the Vice President; the Ministry checks staff without an official email.') }}</small>
                                @elseif($person->awaitsInvitation())
                                    <span class="badge bg-warning text-dark">{{ __('Invited') }}</span>
                                    <small class="text-muted d-block">{{ __('Sent :time, password not set yet', ['time' => $person->invited_at->diffForHumans()]) }}</small>
                                @elseif($person->is_active)
                                    <span class="badge bg-success">{{ __('Active') }}</span>
                                @else
                                    <span class="badge bg-secondary">{{ __('Switched off') }}</span>
                                    @if($person->isSwitchedOff())
                                        <small class="text-muted d-block">{{ __(':reason · by :name, :date', [
                                            'reason' => $reasonLabels[$person->switched_off_reason] ?? $person->switched_off_reason,
                                            'name' => $person->switchedOffBy?->name ?? '-',
                                            'date' => $person->switched_off_at->timezone(config('nacvs.timezone'))->format('d M Y'),
                                        ]) }}</small>
                                    @endif
                                @endif
                            </td>
                            <td data-label="{{ __('Action') }}" class="text-end {{ $hasAction ? '' : 'd-none d-md-table-cell' }}">
                                @if($canConfirm && $person->awaitsVpConfirmation())
                                    <div class="d-flex gap-2 justify-content-end">
                                        <form method="POST" action="{{ route('hei.staff.confirm', $person) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success"><i class="ph-duotone ph-check me-1" aria-hidden="true"></i>{{ __('Confirm') }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('hei.staff.decline', $person) }}" onsubmit="return confirm(@js(__('Decline :name? The account will be removed.', ['name' => $person->name])))">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="ph-duotone ph-x me-1" aria-hidden="true"></i>{{ __('Decline') }}</button>
                                        </form>
                                    </div>
                                @elseif($canAdd && $person->awaitsInvitation())
                                    <form method="POST" action="{{ route('hei.staff.resend', $person) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-primary"><i class="ph-duotone ph-paper-plane-tilt me-1" aria-hidden="true"></i>{{ __('Send again') }}</button>
                                    </form>
                                @elseif($switchOff)
                                    {{-- Someone left or the account may be misused: access ends at once --}}
                                    <details class="staff-switch d-inline-block text-start">
                                        <summary class="btn btn-sm btn-outline-danger"><i class="ph-duotone ph-power me-1" aria-hidden="true"></i>{{ __('Switch off') }}</summary>
                                        <form method="POST" action="{{ route('hei.staff.switch-off', $person) }}" class="d-flex flex-column gap-2 mt-2"
                                              onsubmit="return confirm(@js(__('Switch off :name? They will be signed out and cannot sign in again until the Vice President switches them back on.', ['name' => $person->name])))">
                                            @csrf
                                            <label for="reason-{{ $person->id }}" class="form-label small mb-0">{{ __('Why?') }}</label>
                                            <select id="reason-{{ $person->id }}" name="reason" class="form-select form-select-sm" required>
                                                <option value="" disabled selected>{{ __('Choose…') }}</option>
                                                @foreach($reasonLabels as $value => $label)
                                                    <option value="{{ $value }}">{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-danger">{{ __('Switch off now') }}</button>
                                        </form>
                                    </details>
                                @elseif($switchOn)
                                    <form method="POST" action="{{ route('hei.staff.switch-on', $person) }}"
                                          onsubmit="return confirm(@js(__('Switch :name back on? They will be able to sign in again.', ['name' => $person->name])))">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success"><i class="ph-duotone ph-power me-1" aria-hidden="true"></i>{{ __('Switch back on') }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center py-5 text-muted">
                            <i class="ph-duotone ph-users fs-1 d-block mb-2" aria-hidden="true"></i>
                            {{ __('No staff yet. Add your registrars and deans with the form.') }}
                        </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        @if($canAdd)
        <div class="nacvs-card mb-4">
            <div class="card-header"><i class="ph-duotone ph-user-plus me-2" aria-hidden="true"></i>{{ __('Add a staff member') }}</div>
            <div class="card-body p-3">
                <form method="POST" action="{{ route('hei.staff.store') }}" class="d-flex flex-column gap-2">
                    @csrf
                    <label for="staff-name" class="form-label small mb-0">{{ __('Full name') }} <span class="text-danger">*</span></label>
                    <input id="staff-name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required maxlength="255" autocomplete="off">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror

                    <label for="staff-email" class="form-label small mb-0">{{ __('Work email') }} <span class="text-danger">*</span></label>
                    <input id="staff-email" type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required maxlength="255" autocomplete="off" @if($institution->email_domain) placeholder="{{ 'name@'.$institution->email_domain }}" @endif>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">
                        @if($institution->email_domain)
                            {{ __('Only official addresses ending in @:domain are accepted.', ['domain' => $institution->email_domain]) }}
                        @else
                            {{ __('Your university has no official email domain, so the Ministry also checks each new staff member.') }}
                        @endif
                    </div>

                    <label for="staff-role" class="form-label small mb-0">{{ __('Role') }} <span class="text-danger">*</span></label>
                    <select id="staff-role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                        <option value="" disabled @selected(!old('role'))>{{ __('Choose…') }}</option>
                        @foreach($inviteRoles as $value)
                            <option value="{{ $value }}" @selected(old('role') === $value)>{{ $roleLabels[$value] }}</option>
                        @endforeach
                    </select>
                    @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror

                    <button type="submit" class="btn btn-primary mt-1"><i class="ph-duotone ph-paper-plane-tilt me-1" aria-hidden="true"></i>{{ __('Add and send invitation') }}</button>
                </form>
            </div>
        </div>
        @endif

        <div class="nacvs-card">
            <div class="card-body p-3 small">
                <h6 class="fw-bold"><i class="ph-duotone ph-shield-check me-1 text-primary" aria-hidden="true"></i>{{ __('How staff accounts work') }}</h6>
                <ol class="ps-3 mb-0 d-flex flex-column gap-1">
                    <li>{{ __('The HEI Admin adds a registrar or dean who works at the university.') }}</li>
                    <li>{{ __('The Vice President confirms or declines. Nothing is sent before that.') }}</li>
                    <li>{{ __('The person gets an email with a link to choose their own password. Nobody else sees it.') }}</li>
                    <li>{{ __('The link works once, for :days days. "Send again" replaces it.', ['days' => \App\Models\User::INVITATION_DAYS]) }}</li>
                    <li>{{ __('Vice presidents are added by the Ministry.') }}</li>
                    <li>{{ __('When someone leaves, the HEI Admin or the Vice President switches their account off. It works at once. Only the Vice President can switch it back on.') }}</li>
                </ol>
            </div>
        </div>
    </div>
</div>
@endsection
