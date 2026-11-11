@extends('layouts.auth')
@section('title', __('Confirm Password'))

@section('content')
<p class="text-muted small mb-3">
    {{ __('This is a secure area of the application. Please confirm your password before continuing.') }}
</p>

<form method="POST" action="{{ route('password.confirm') }}">
    @csrf

    <div class="mb-4">
        <label for="password" class="form-label">{{ __('Password') }}</label>
        <div class="input-icon">
            <i class="ph-duotone ph-lock" aria-hidden="true"></i>
            <input id="password" type="password" class="form-control" name="password" required autofocus autocomplete="current-password">
        </div>
    </div>

    <button type="submit" class="btn btn-login">
        <i class="ph-duotone ph-shield-check me-2" aria-hidden="true"></i>{{ __('Confirm') }}
    </button>
</form>
@endsection
