@extends('layouts.public')
@section('title', __('Verify Credential'))
@section('heading', __('Verify an Academic Credential'))
@section('subheading', __("Check a certificate against the Ministry of Education's national register"))

@php
    $canUseFayda = (bool) auth()->user()?->canLookupByFayda();
    $type = old('search_type', 'certificate_number');
    $isFayda = $canUseFayda && $type === 'fayda_id';
    $queryError = $errors->first('search_query') ?: $errors->first('search_type');
@endphp

@section('content')
<div class="row justify-content-center">
    <div class="col-md-9 col-lg-7">
        @if(session('error'))
            <div class="alert alert-warning mb-4" role="alert">{{ session('error') }}</div>
        @endif

        <div class="public-card verify-card">
            <form method="POST" action="{{ route('public.verify.search') }}" novalidate data-verify-form>
                @csrf

                @if($canUseFayda)
                {{-- Signed-in employers can also search by Fayda ID --}}
                <fieldset class="verify-type mb-4">
                    <legend class="visually-hidden">{{ __('Search by') }}</legend>
                    <input type="radio" class="btn-check" name="search_type" id="type-certificate" value="certificate_number" @checked(!$isFayda)>
                    <label for="type-certificate"><i class="ph-duotone ph-certificate me-1" aria-hidden="true"></i>{{ __('Certificate number') }}</label>
                    <input type="radio" class="btn-check" name="search_type" id="type-fayda" value="fayda_id" @checked($isFayda)>
                    <label for="type-fayda"><i class="ph-duotone ph-identification-card me-1" aria-hidden="true"></i>{{ __('Fayda ID') }}</label>
                </fieldset>
                @else
                <input type="hidden" name="search_type" value="certificate_number">
                @endif

                <div class="mb-4">
                    <label for="search_query" class="form-label fw-bold" data-label-certificate="{{ __('Certificate number') }}" data-label-fayda="{{ __('Fayda National ID') }}">
                        {{ $isFayda ? __('Fayda National ID') : __('Certificate number') }}
                    </label>
                    <input type="text" id="search_query" name="search_query"
                           class="form-control form-control-lg verify-input @if($queryError) is-invalid @endif"
                           placeholder="{{ $isFayda ? '' : 'ETH-2024-AAU-000001' }}" value="{{ old('search_query') }}"
                           required minlength="3" maxlength="100" autocomplete="off" autocapitalize="characters" autocorrect="off" spellcheck="false"
                           aria-describedby="search_query_hint{{ $queryError ? ' search_query_error' : '' }}" @if($queryError) aria-invalid="true" @endif>
                    @if($queryError)
                        <div id="search_query_error" class="invalid-feedback">{{ $queryError }}</div>
                    @endif
                    <div id="search_query_hint" class="form-text" data-hint-certificate="{{ __('Printed on the certificate, for example ETH-2024-AAU-000001') }}" data-hint-fayda="{{ __('The graduate\'s Fayda national ID number') }}">
                        {{ $isFayda ? __('The graduate\'s Fayda national ID number') : __('Printed on the certificate, for example ETH-2024-AAU-000001') }}
                    </div>
                </div>

                <div class="mb-4">
                    <label for="verifier_name" class="form-label">
                        {{ __('Your name or organisation') }} <span class="text-muted fw-normal">({{ __('optional') }})</span>
                    </label>
                    <input type="text" id="verifier_name" name="verifier_name" class="form-control" maxlength="150"
                           placeholder="{{ __('e.g. Ethio Telecom HR Department') }}" autocomplete="organization" aria-describedby="verifier_name_hint">
                    <div id="verifier_name_hint" class="form-text">{{ __('Kept in the Ministry\'s record of who checked this credential.') }}</div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100">
                    <i class="ph-duotone ph-magnifying-glass me-2" aria-hidden="true"></i>{{ __('Check credential') }}
                </button>
                <div class="mt-2">
                    @include('partials.qr-scan', ['class' => 'btn btn-outline-primary btn-lg w-100'])
                </div>
            </form>
        </div>

        <ol class="verify-steps" aria-label="{{ __('How it works') }}">
            <li>
                <span class="verify-steps-icon" aria-hidden="true"><i class="ph-duotone ph-keyboard"></i></span>
                <span><strong>{{ __('Type the number') }}</strong>{{ __('exactly as printed') }}</span>
            </li>
            <li>
                <span class="verify-steps-icon" aria-hidden="true"><i class="ph-duotone ph-bank"></i></span>
                <span><strong>{{ __('We check the register') }}</strong>{{ __('kept by the Ministry of Education') }}</span>
            </li>
            <li>
                <span class="verify-steps-icon" aria-hidden="true"><i class="ph-duotone ph-seal-check"></i></span>
                <span><strong>{{ __('See the answer') }}</strong>{{ __('straight away') }}</span>
            </li>
        </ol>

        <p class="text-center mt-4 text-muted small">
            <i class="ph-duotone ph-lock me-1" aria-hidden="true"></i> {{ __('All verification searches are logged for security and audit purposes.') }}
        </p>
    </div>
</div>

@if($canUseFayda)
<script>
    // Switch the label, hint and example when the employer picks Fayda ID
    (() => {
        const form = document.querySelector('[data-verify-form]');
        const label = form.querySelector('label[for="search_query"]');
        const hint = document.getElementById('search_query_hint');
        const input = document.getElementById('search_query');
        form.querySelectorAll('input[name="search_type"]').forEach((radio) => radio.addEventListener('change', () => {
            const fayda = radio.value === 'fayda_id';
            label.textContent = fayda ? label.dataset.labelFayda : label.dataset.labelCertificate;
            hint.textContent = fayda ? hint.dataset.hintFayda : hint.dataset.hintCertificate;
            input.placeholder = fayda ? '' : 'ETH-2024-AAU-000001';
            input.inputMode = fayda ? 'numeric' : 'text';
            input.focus();
        }));
    })();
</script>
@endif
@endsection
