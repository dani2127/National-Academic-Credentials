@extends('layouts.nacvs')
@section('title', __('Staff'))
@section('page-title', __('Staff'))
@section('page-icon', 'user-check')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('hei.dashboard') }}">{{ __('HEI') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Staff') }}</li>
@endsection

@section('content')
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
                        @endphp
                        <tr>
                            <td data-label="{{ __('Name') }}" class="fw-semibold">{{ $person->name }}</td>
                            <td data-label="{{ __('Email') }}"><small>{{ $person->email }}</small></td>
                            <td data-label="{{ __('Role') }}">{{ $roleLabels[$role] ?? $role }}</td>
                            @unless($institution)<td data-label="{{ __('University') }}"><small>{{ $person->institutions->pluck('name')->join(', ') }}</small></td>@endunless
                            <td data-label="{{ __('Status') }}">
                                @if($person->awaitsInvitation())
                                    <span class="badge bg-warning text-dark">{{ __('Invited') }}</span>
                                    <small class="text-muted d-block">{{ __('Sent :time, password not set yet', ['time' => $person->invited_at->diffForHumans()]) }}</small>
                                @elseif($person->is_active)
                                    <span class="badge bg-success">{{ __('Active') }}</span>
                                @else
                                    <span class="badge bg-secondary">{{ __('Switched off') }}</span>
                                @endif
                            </td>
                            <td data-label="{{ __('Action') }}" class="text-end {{ $person->awaitsInvitation() ? '' : 'd-none d-md-table-cell' }}">
                                @if($person->awaitsInvitation())
                                    <form method="POST" action="{{ route('hei.staff.resend', $person) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-primary"><i class="ph-duotone ph-paper-plane-tilt me-1" aria-hidden="true"></i>{{ __('Send again') }}</button>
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
        @if($institution)
        <div class="nacvs-card mb-4">
            <div class="card-header"><i class="ph-duotone ph-user-plus me-2" aria-hidden="true"></i>{{ __('Add a staff member') }}</div>
            <div class="card-body p-3">
                <form method="POST" action="{{ route('hei.staff.store') }}" class="d-flex flex-column gap-2">
                    @csrf
                    <label for="staff-name" class="form-label small mb-0">{{ __('Full name') }} <span class="text-danger">*</span></label>
                    <input id="staff-name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required maxlength="255" autocomplete="off">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror

                    <label for="staff-email" class="form-label small mb-0">{{ __('Work email') }} <span class="text-danger">*</span></label>
                    <input id="staff-email" type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required maxlength="255" autocomplete="off">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror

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
                    <li>{{ __('You add a registrar or dean you know works at your university.') }}</li>
                    <li>{{ __('They get an email with a link to choose their own password. You never see it.') }}</li>
                    <li>{{ __('The link works once, for :days days. "Send again" replaces it.', ['days' => \App\Models\User::INVITATION_DAYS]) }}</li>
                    <li>{{ __('Vice presidents are added by the Ministry.') }}</li>
                </ol>
            </div>
        </div>
    </div>
</div>
@endsection
