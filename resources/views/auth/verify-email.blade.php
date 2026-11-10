@extends('layouts.auth')
@section('title', __('Verify Email'))

@section('content')
<p class="text-muted small mb-3">
    {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
</p>

@if (session('status') == 'verification-link-sent')
    <div class="alert alert-success mb-3">
        {{ __('A new verification link has been sent to the email address you provided during registration.') }}
    </div>
@endif

<form method="POST" action="{{ route('verification.send') }}" class="mb-3">
    @csrf
    <button type="submit" class="btn btn-login">
        <i class="ph-duotone ph-envelope-simple-open me-2" aria-hidden="true"></i>{{ __('Resend Verification Email') }}
    </button>
</form>

<form method="POST" action="{{ route('logout') }}" class="text-center">
    @csrf
    <button type="submit" class="btn btn-link btn-sm text-muted">{{ __('Log Out') }}</button>
</form>
@endsection
