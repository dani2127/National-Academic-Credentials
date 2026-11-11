@extends('layouts.auth')
@section('title', 'Login')
@section('description', 'Login to the National Academic Credentials Verification System')

@section('content')
<form method="POST" action="{{ route('login') }}">
    @csrf

    <div class="mb-3">
        <label for="email" class="form-label">Email Address</label>
        <div class="input-icon">
            <i class="ph-duotone ph-envelope-simple" aria-hidden="true"></i>
            <input id="email" type="email" class="form-control" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="Enter your email">
        </div>
    </div>

    <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <div class="input-icon">
            <i class="ph-duotone ph-lock" aria-hidden="true"></i>
            <input id="password" type="password" class="form-control" name="password" required autocomplete="current-password" placeholder="Enter your password">
        </div>
    </div>

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="remember" id="remember_me">
            <label class="form-check-label" for="remember_me">Remember me</label>
        </div>
        @if(Route::has('password.request'))
            <a href="{{ route('password.request') }}" class="forgot-link">Forgot password?</a>
        @endif
    </div>

    <button type="submit" class="btn btn-login">
        <i class="ph-duotone ph-sign-in me-2" aria-hidden="true"></i>Sign In
    </button>
</form>
@endsection
