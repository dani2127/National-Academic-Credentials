@extends('layouts.auth')
@section('title', __('Register'))
@section('heading', __('Create Account'))
@section('subheading', __('Register for NACVS access'))

@section('content')
<form method="POST" action="{{ route('register') }}">
    @csrf

    <div class="mb-3">
        <label for="name" class="form-label">{{ __('Full Name') }}</label>
        <div class="input-icon">
            <i class="bi bi-person" aria-hidden="true"></i>
            <input id="name" type="text" class="form-control" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="{{ __('Enter your full name') }}">
        </div>
    </div>

    <div class="mb-3">
        <label for="email" class="form-label">{{ __('Email Address') }}</label>
        <div class="input-icon">
            <i class="bi bi-envelope" aria-hidden="true"></i>
            <input id="email" type="email" class="form-control" name="email" value="{{ old('email') }}" required autocomplete="username" placeholder="{{ __('Enter your email') }}">
        </div>
    </div>

    <div class="mb-3">
        <label for="password" class="form-label">{{ __('Password') }}</label>
        <div class="input-icon">
            <i class="bi bi-lock" aria-hidden="true"></i>
            <input id="password" type="password" class="form-control" name="password" required autocomplete="new-password" placeholder="{{ __('Create a password') }}">
        </div>
    </div>

    <div class="mb-4">
        <label for="password_confirmation" class="form-label">{{ __('Confirm Password') }}</label>
        <div class="input-icon">
            <i class="bi bi-lock-fill" aria-hidden="true"></i>
            <input id="password_confirmation" type="password" class="form-control" name="password_confirmation" required autocomplete="new-password" placeholder="{{ __('Confirm your password') }}">
        </div>
    </div>

    <button type="submit" class="btn btn-login">
        <i class="bi bi-person-plus me-2" aria-hidden="true"></i>{{ __('Create Account') }}
    </button>
</form>
@endsection

@section('footer')
    <a href="{{ route('login') }}"><i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>{{ __('Already have an account? Sign In') }}</a>
@endsection
