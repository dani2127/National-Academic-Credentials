@extends('layouts.nacvs')

@section('title', __('My QR Code'))
@section('page-title', __('My QR Code'))
@section('page-icon', 'qr-code')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('graduate.dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('graduate.credential') }}">{{ __('My Credential') }}</a></li>
    <li class="breadcrumb-item active">{{ __('QR Code') }}</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6 col-xl-5">
        <div class="nacvs-card qr-page" x-data="{ copied: false, failed: false }">
            <div class="card-body p-4 text-center">
                <p class="text-muted mb-3">{{ __('Anyone who scans this code sees that your credential is genuine and registered with the Ministry of Education.') }}</p>

                <div class="qr-page-code" role="img" aria-label="{{ __('QR code for certificate :number', ['number' => $graduate->certificate_number]) }}">
                    {!! $qrSvg !!}
                </div>

                <div class="mt-3">
                    <div class="text-muted fs-sm">{{ __('Certificate number') }}</div>
                    <code class="cert-number fs-6">{{ $graduate->certificate_number }}</code>
                </div>

                <div class="d-grid gap-2 mt-4 qr-page-actions">
                    <a href="{{ route('graduate.credential.qr.svg') }}" class="btn btn-primary" download>
                        <i class="ph-duotone ph-download-simple me-2" aria-hidden="true"></i>{{ __('Download QR code') }}
                    </a>
                    <div class="row g-2">
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-secondary w-100" onclick="window.print()">
                                <i class="ph-duotone ph-printer me-2" aria-hidden="true"></i>{{ __('Print') }}
                            </button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-secondary w-100" :class="{ 'btn-success': copied }"
                                    @click="navigator.clipboard.writeText('{{ $link }}').then(() => { copied = true; failed = false; setTimeout(() => copied = false, 2500); }).catch(() => { failed = true; })">
                                <i class="ph-duotone me-2" :class="copied ? 'ph-check' : 'ph-link'" aria-hidden="true"></i>
                                <span x-text="copied ? @js(__('Copied!')) : @js(__('Copy link'))">{{ __('Copy link') }}</span>
                            </button>
                        </div>
                    </div>
                    <div x-show="failed" x-cloak class="text-start">
                        <label for="qr-link" class="form-label small mb-1">{{ __('Verification link') }}</label>
                        <input id="qr-link" type="text" class="form-control form-control-sm" value="{{ $link }}" readonly onfocus="this.select()">
                    </div>
                </div>
            </div>
        </div>

        <p class="text-muted fs-sm text-center mt-3 mb-0 qr-page-note">
            <i class="ph-duotone ph-certificate me-1" aria-hidden="true"></i>
            {{ __('This code is also printed on your certificate. Employers can scan either one.') }}
        </p>
        <div class="text-center mt-3 qr-page-note">
            <a href="{{ route('graduate.credential') }}" class="btn btn-link"><i class="ph-duotone ph-arrow-left me-1" aria-hidden="true"></i>{{ __('Back to My Credential') }}</a>
        </div>
    </div>
</div>
@endsection
