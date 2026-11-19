@extends('layouts.public')
@section('title', __('Please wait'))
@section('heading', __('Verify an Academic Credential'))
@section('subheading', __("Check a certificate against the Ministry of Education's national register"))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="public-card result-card result-card--warning">
            <div class="text-center mb-4">
                <div class="result-stamp result-stamp--warning" aria-hidden="true"><i class="ph-duotone ph-clock-countdown"></i></div>
                <h2 class="result-title text-warning-emphasis">{{ __('Please wait a little') }}</h2>
                <p class="text-muted mb-0">
                    {{ trans_choice('You have made many checks in a short time. You can check again in :count minute.|You have made many checks in a short time. You can check again in :count minutes.', $minutes, ['count' => $minutes]) }}
                </p>
            </div>

            <div class="result-help">
                <h3 class="h6 fw-bold mb-2">{{ __('Need to check many certificates?') }}</h3>
                <p class="mb-0">{{ __('Organisations that hire often can sign up as an employer. Employer accounts can check many certificates, upload whole lists and keep a record of every check for their files.') }}</p>
            </div>
        </div>

        <div class="d-flex justify-content-center flex-wrap gap-2 mt-4">
            <a href="{{ route('register') }}" class="btn btn-primary">{{ __('Sign up as an employer') }}</a>
            <a href="{{ route('home') }}" class="btn btn-outline-secondary">{{ __('Home') }}</a>
        </div>
    </div>
</div>
@endsection
