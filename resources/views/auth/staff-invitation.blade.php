@extends('layouts.auth')
@section('title', __('Set your password'))
@section('heading', __('Welcome to NACVS'))
@section('subheading', __('Choose a password for your staff account'))

@section('content')
<div class="alert alert-info small">
    <i class="ph-duotone ph-identification-badge me-1" aria-hidden="true"></i>
    {{ __(':university has created an account for you as :role.', ['university' => $institution?->name ?? __('Your university'), 'role' => $roleLabel]) }}
</div>

<form method="POST" action="{{ $acceptUrl }}">
    @csrf

    <div class="mb-3">
        <label for="invite-name" class="form-label">{{ __('Name') }}</label>
        <input id="invite-name" type="text" class="form-control" value="{{ $staff->name }}" disabled>
    </div>

    <div class="mb-3">
        <label for="invite-email" class="form-label">{{ __('Email') }}</label>
        <input id="invite-email" type="email" class="form-control" value="{{ $staff->email }}" autocomplete="username" disabled>
    </div>

    <div class="mb-3">
        <label for="password" class="form-label">{{ __('Password') }}</label>
        <div class="input-icon">
            <i class="ph-duotone ph-lock" aria-hidden="true"></i>
            <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" required autofocus autocomplete="new-password" placeholder="{{ __('Create a password') }}">
        </div>
        @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="mb-4">
        <label for="password_confirmation" class="form-label">{{ __('Confirm Password') }}</label>
        <div class="input-icon">
            <i class="ph-duotone ph-lock" aria-hidden="true"></i>
            <input id="password_confirmation" type="password" class="form-control" name="password_confirmation" required autocomplete="new-password" placeholder="{{ __('Confirm your password') }}">
        </div>
    </div>

    <button type="submit" class="btn btn-login">
        <i class="ph-duotone ph-check-circle me-2" aria-hidden="true"></i>{{ __('Set password') }}
    </button>
</form>
@endsection
