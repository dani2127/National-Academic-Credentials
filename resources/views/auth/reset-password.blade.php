@extends('layouts.auth')
@section('title', __('Reset Password'))

@section('content')
<form method="POST" action="{{ route('password.store') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">

    <div class="mb-3">
        <label for="email" class="form-label">{{ __('Email') }}</label>
        <div class="input-icon">
            <i class="ph-duotone ph-envelope-simple" aria-hidden="true"></i>
            <input id="email" type="email" class="form-control" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username">
        </div>
    </div>

    <div class="mb-3">
        <label for="password" class="form-label">{{ __('Password') }}</label>
        <div class="input-icon">
            <i class="ph-duotone ph-lock" aria-hidden="true"></i>
            <input id="password" type="password" class="form-control" name="password" required autocomplete="new-password">
        </div>
    </div>

    <div class="mb-4">
        <label for="password_confirmation" class="form-label">{{ __('Confirm Password') }}</label>
        <div class="input-icon">
            <i class="ph-duotone ph-lock" aria-hidden="true"></i>
            <input id="password_confirmation" type="password" class="form-control" name="password_confirmation" required autocomplete="new-password">
        </div>
    </div>

    <button type="submit" class="btn btn-login">
        <i class="ph-duotone ph-check-circle me-2" aria-hidden="true"></i>{{ __('Reset Password') }}
    </button>
</form>
@endsection
