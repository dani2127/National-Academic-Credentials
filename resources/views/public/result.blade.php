@extends('layouts.public')
@section('title', __('Verification Result'))
@section('heading', __('Verification Result'))
@section('subheading', 'National Academic Credentials Verification System')

@php
    $searched = $query ?? ($certificate ?? '');
    $type = $searchType ?? 'certificate_number';
    // A real certificate number goes straight to the assistant, which checks it and offers
    // to send a fraud report to the Ministry; anything else starts the fraud conversation.
    $looksLikeCertificate = (bool) preg_match('/^[A-Z]{2,5}-\d{4}-[A-Z0-9]+-\d+$/i', trim($searched));
    // Employers with a plan see the full record; the free public answer is shorter
    $fullDetails = \App\Services\PublicLookupGuard::hasEmployerPlan(auth()->user());
@endphp

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">

        @if($graduate && $graduate->isVerified())
        {{-- VERIFIED --}}
        <div class="public-card result-card result-card--success">
            <div class="text-center mb-4">
                <div class="result-stamp result-stamp--success" aria-hidden="true"><i class="ph-duotone ph-seal-check"></i></div>
                <h2 class="result-title text-success-emphasis">{{ __('Credential verified') }}</h2>
                <p class="text-muted mb-0">{{ __('This credential is genuine and registered in the national register of the Ministry of Education.') }}</p>
            </div>

            <div class="row g-4">
                <div class="col-md-8">
                    <dl class="mb-0">
                        <div class="detail-row">
                            <dt class="detail-label">{{ __('Full name') }}</dt>
                            <dd class="fw-bold">{{ $graduate->full_name }}</dd>
                        </div>
                        <div class="detail-row">
                            <dt class="detail-label">{{ __('Institution') }}</dt>
                            <dd>{{ $graduate->institution?->name }}</dd>
                        </div>
                        <div class="detail-row">
                            <dt class="detail-label">{{ __('Program') }}</dt>
                            <dd>{{ $graduate->program_name }}</dd>
                        </div>
                        <div class="detail-row">
                            <dt class="detail-label">{{ __('Degree') }}</dt>
                            <dd><span class="badge bg-primary px-3 py-2">{{ $graduate->degree_type }}</span></dd>
                        </div>
                        <div class="detail-row">
                            <dt class="detail-label">{{ __('Graduation year') }}</dt>
                            <dd>{{ $graduate->graduation_year }}</dd>
                        </div>
                        <div class="detail-row">
                            <dt class="detail-label">{{ __('Certificate number') }}</dt>
                            <dd><code class="cert-code">{{ $graduate->certificate_number }}</code></dd>
                        </div>
                        <div class="detail-row">
                            <dt class="detail-label">{{ __('Approved by') }}</dt>
                            <dd class="text-success-emphasis fw-semibold"><i class="ph-duotone ph-bank me-1" aria-hidden="true"></i>{{ __('Ministry of Education, Ethiopia') }}</dd>
                        </div>
                        @if($fullDetails)
                        <div class="detail-row">
                            <dt class="detail-label">{{ __('Approved on') }}</dt>
                            <dd>{{ $graduate->moe_approved_at?->format('d F Y') }}</dd>
                        </div>
                        @endif
                        @if($graduate->corrected_at)
                        {{-- Anyone checking should know the data changed after issue (CorrectionService) --}}
                        <div class="detail-row">
                            <dt class="detail-label">{{ __('Corrected on') }}</dt>
                            <dd>{{ $graduate->corrected_at->format('d F Y') }} <small class="text-muted">({{ __('approved by the university and the Ministry') }})</small></dd>
                        </div>
                        @endif
                    </dl>
                </div>
                @if($fullDetails && ($qr = app(\App\Services\QrCodeService::class)->getBase64($graduate)))
                <div class="col-md-4 text-center">
                    <div class="qr-box">
                        <img src="{{ $qr }}" alt="{{ __('Verification QR code') }}">
                        <div class="text-muted mt-2 fs-2xs">{{ __('Scan to check again') }}</div>
                    </div>
                </div>
                @endif
            </div>

            @unless($fullDetails)
            <p class="result-upsell mt-4 mb-0">
                <i class="ph-duotone ph-buildings me-1" aria-hidden="true"></i>
                {{ __('Employer accounts also see the approval date and QR code, check many certificates at once and keep a record of every check.') }}
                <a href="{{ route('register') }}">{{ __('Sign up as an employer') }}</a>
            </p>
            @endunless

            <p class="result-note mt-3 mb-0">
                <i class="ph-duotone ph-lock-key me-1" aria-hidden="true"></i>
                {{ __('Checked on :time. Every check is recorded for the Ministry\'s security audit.', ['time' => now()->timezone(config('nacvs.timezone'))->format('d M Y, H:i')]) }}
            </p>
        </div>

        @elseif($graduate && !$graduate->isVerified())
        {{-- FOUND BUT NOT APPROVED (in progress, rejected or revoked) --}}
        <div class="public-card result-card result-card--warning">
            <div class="text-center mb-4">
                <div class="result-stamp result-stamp--warning" aria-hidden="true"><i class="ph-duotone ph-hourglass-medium"></i></div>
                <h2 class="result-title text-warning-emphasis">{{ __('Not approved yet') }}</h2>
                <p class="text-muted mb-0">{{ __('A matching record exists, but the Ministry of Education has not approved it. Do not accept it as a verified credential.') }}</p>
            </div>
            <dl class="mb-0">
                <div class="detail-row">
                    <dt class="detail-label">{{ __('Searched for') }}</dt>
                    <dd><code class="cert-code">{{ $searched }}</code></dd>
                </div>
                <div class="detail-row">
                    <dt class="detail-label">{{ __('Current status') }}</dt>
                    <dd class="fw-semibold">{{ $graduate->status_label }}</dd>
                </div>
            </dl>
        </div>

        @else
        {{-- NOT FOUND: usually a typing mistake, sometimes a fake --}}
        <div class="public-card result-card result-card--danger">
            <div class="text-center mb-4">
                <div class="result-stamp result-stamp--danger" aria-hidden="true"><i class="ph-duotone ph-magnifying-glass"></i></div>
                <h2 class="result-title text-danger-emphasis">{{ __('Not found in the national register') }}</h2>
                <p class="text-muted mb-0">
                    {{ __('No credential matches') }} <code class="cert-code">{{ $searched }}</code>
                </p>
            </div>

            <div class="result-help">
                <h3 class="h6 fw-bold mb-2">{{ __('Before you decide, check:') }}</h3>
                <ul class="mb-0">
                    <li>{{ __('The number is typed exactly as on the certificate, for example') }} <code>ETH-2024-AAU-000001</code></li>
                    <li>{{ __('It is the certificate number, not a student ID') }}</li>
                    <li>{{ __('Very new certificates may not be approved yet. The university\'s registrar can confirm.') }}</li>
                </ul>
            </div>

            {{-- Search again without going back --}}
            <form method="POST" action="{{ route('public.verify.search') }}" class="result-retry mt-4">
                @csrf
                <input type="hidden" name="search_type" value="{{ $type === 'fayda_id' && auth()->user()?->canLookupByFayda() ? 'fayda_id' : 'certificate_number' }}">
                <label for="retry-query" class="form-label fw-semibold">{{ __('Check the number again') }}</label>
                <div class="input-group">
                    <input id="retry-query" type="text" name="search_query" value="{{ $searched }}" class="form-control" required minlength="3" maxlength="100"
                           autocapitalize="characters" autocorrect="off" spellcheck="false">
                    <button type="submit" class="btn btn-primary"><i class="ph-duotone ph-magnifying-glass me-1" aria-hidden="true"></i>{{ __('Check') }}</button>
                </div>
            </form>

            <div class="result-report mt-4">
                <p class="mb-2 text-muted small">{{ __('If someone gave you this number as a genuine certificate and it is still not found, tell the Ministry.') }}</p>
                <button type="button" class="btn btn-outline-danger btn-sm"
                        data-chat-ask="{{ $looksLikeCertificate ? strtoupper(trim($searched)) : __('I want to report a fake certificate') }}">
                    <i class="ph-duotone ph-flag me-1" aria-hidden="true"></i>{{ __('Report a suspected fake') }}
                </button>
            </div>
        </div>
        @endif

        <div class="d-flex justify-content-center flex-wrap gap-2 mt-4">
            <a href="{{ route('public.verify') }}" class="btn btn-outline-primary">
                <i class="ph-duotone ph-arrow-left me-1" aria-hidden="true"></i>{{ __('Check another') }}
            </a>
            <a href="{{ route('home') }}" class="btn btn-outline-secondary">{{ __('Home') }}</a>
        </div>
    </div>
</div>
@endsection
