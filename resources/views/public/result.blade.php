@extends('layouts.public')
@section('title', __('Verification Result'))
@section('heading', __('Verification Result'))
@section('subheading', 'National Academic Credentials Verification System')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">

        @if($graduate && $graduate->isVerified())
        {{-- VERIFIED --}}
        <div class="public-card border-start border-5 border-success">
            <div class="text-center mb-4">
                <div class="result-stamp result-stamp--success" aria-hidden="true"><i class="bi bi-patch-check-fill"></i></div>
                <h2 class="h3 fw-extrabold text-success">{{ __('CREDENTIAL VERIFIED') }}</h2>
                <p class="text-muted">{{ __('This credential is authentic and registered in the national database.') }}</p>
            </div>

            <div class="row g-4">
                <div class="col-md-8">
                    <dl class="mb-0">
                        <div class="detail-row">
                            <dt class="detail-label">{{ __('Full Name') }}</dt>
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
                            <dt class="detail-label">{{ __('Graduation Year') }}</dt>
                            <dd>{{ $graduate->graduation_year }}</dd>
                        </div>
                        <div class="detail-row">
                            <dt class="detail-label">{{ __('Certificate Number') }}</dt>
                            <dd><code class="cert-code">{{ $graduate->certificate_number }}</code></dd>
                        </div>
                        <div class="detail-row">
                            <dt class="detail-label">{{ __('Verified By') }}</dt>
                            <dd class="text-success fw-semibold"><i class="bi bi-bank me-1" aria-hidden="true"></i>{{ __('Ministry of Education, Ethiopia') }}</dd>
                        </div>
                        <div class="detail-row">
                            <dt class="detail-label">{{ __('Verified On') }}</dt>
                            <dd>{{ $graduate->moe_approved_at?->format('d F Y') }}</dd>
                        </div>
                    </dl>
                </div>
                @if($graduate->qr_code_path)
                <div class="col-md-4 text-center">
                    <div class="qr-box">
                        <img src="data:image/svg+xml;base64,{{ base64_encode(\Illuminate\Support\Facades\Storage::disk('local')->get($graduate->qr_code_path) ?? '') }}"
                             alt="{{ __('Verification QR code') }}">
                        <div class="text-muted mt-2 fs-2xs">{{ __('Scan to re-verify') }}</div>
                    </div>
                </div>
                @endif
            </div>

            <div class="result-note mt-4 p-3 rounded-3">
                <small class="text-success"><i class="bi bi-shield-lock-fill me-1" aria-hidden="true"></i>
                    {{ __('Verified at') }} {{ now()->format('d M Y, H:i') }} · {{ __('Search logged for security audit.') }}
                </small>
            </div>
        </div>

        @elseif($graduate && !$graduate->isVerified())
        {{-- FOUND BUT NOT VERIFIED --}}
        <div class="public-card border-start border-5 border-warning">
            <div class="text-center mb-4">
                <div class="result-stamp result-stamp--warning" aria-hidden="true"><i class="bi bi-exclamation-triangle-fill"></i></div>
                <h2 class="h3 fw-extrabold text-warning">{{ __('CREDENTIAL NOT FULLY VERIFIED') }}</h2>
                <p class="text-muted">A matching record was found, but it has <strong>not yet received Ministry of Education approval</strong>.</p>
            </div>
            <div class="alert alert-warning mb-0">
                <strong>{{ __('Current Status') }}:</strong> {{ $graduate->status_label }}<br>
                {{ __('This credential may still be in the approval process. Do not accept it as verified.') }}
            </div>
        </div>

        @else
        {{-- NOT FOUND --}}
        <div class="public-card border-start border-5 border-danger">
            <div class="text-center mb-4">
                <div class="result-stamp result-stamp--danger" aria-hidden="true"><i class="bi bi-x-octagon-fill"></i></div>
                <h2 class="h3 fw-extrabold text-danger">{{ __('CREDENTIAL NOT FOUND') }}</h2>
                <p class="text-muted">No record matching <strong>"{{ $query ?? ($certificate ?? '') }}"</strong> was found in the national database.</p>
            </div>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>
                <strong>{{ __('Warning') }}:</strong> If someone presented this credential as genuine, it may be fraudulent.
                Please report suspected fraud to the Ministry of Education.
            </div>
            <div class="d-flex justify-content-center flex-wrap gap-3 mt-3">
                <a href="{{ route('public.verify') }}" class="btn btn-outline-secondary">{{ __('Try Again') }}</a>
                <a href="mailto:fraud@nacvs.gov.et" class="btn btn-danger">{{ __('Report Fraud') }}</a>
            </div>
        </div>
        @endif

        <div class="d-flex justify-content-center flex-wrap gap-2 mt-4">
            <a href="{{ route('public.verify') }}" class="btn btn-outline-primary">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>{{ __('Verify Another') }}
            </a>
            <a href="{{ route('home') }}" class="btn btn-outline-secondary">{{ __('Home') }}</a>
        </div>
    </div>
</div>
@endsection
