@extends('layouts.auth')
@section('title', __('Forgot Password'))

@section('content')
<p class="text-muted small mb-3">
    {{ __('Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.') }}
</p>

<form method="POST" action="{{ route('password.email') }}">
    @csrf

    <div class="mb-4">
        <label for="email" class="form-label">{{ __('Email') }}</label>
        <div class="input-icon">
            <i class="bi bi-envelope" aria-hidden="true"></i>
            <input id="email" type="email" class="form-control" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </div>
    </div>

    <button type="submit" class="btn btn-login">
        <i class="bi bi-send me-2" aria-hidden="true"></i>{{ __('Email Password Reset Link') }}
    </button>
</form>
@endsection

@section('footer')
    <a href="{{ route('login') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>{{ __('Back to Login') }}</a>
@endsection
