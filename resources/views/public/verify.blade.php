@extends('layouts.public')
@section('title', __('Verify Credential'))
@section('heading', __('Verify an Academic Credential'))
@section('subheading', __('Enter a certificate number or Fayda ID to instantly verify authenticity'))

@section('content')
<div class="row justify-content-center">
    <div class="col-md-9 col-lg-7">
        @if($errors->any())
            <div class="alert alert-danger mb-4" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="public-card">
            <form method="POST" action="{{ route('public.verify.search') }}">
                @csrf
                <div class="mb-3">
                    <label for="search_type" class="form-label fw-bold">{{ __('Search By') }}</label>
                    <select id="search_type" name="search_type" class="form-select form-select-lg">
                        <option value="certificate_number">{{ __('Certificate Number') }} (e.g. ETH-2024-AAU-000001)</option>
                        @if(auth()->user()?->canLookupByFayda())
                        <option value="fayda_id">{{ __('Fayda National ID') }}</option>
                        @endif
                    </select>
                </div>
                <div class="mb-3">
                    <label for="search_query" class="form-label fw-bold">{{ __('Enter Value') }}</label>
                    <input type="text" id="search_query" name="search_query" class="form-control form-control-lg"
                        placeholder="ETH-2024-AAU-000001" value="{{ old('search_query') }}" required>
                </div>
                <div class="mb-4">
                    <label for="verifier_name" class="form-label">{{ __('Your Name / Organization (optional)') }}</label>
                    <input type="text" id="verifier_name" name="verifier_name" class="form-control" placeholder="e.g. Ethio Telecom HR Department" autocomplete="organization">
                </div>
                <button type="submit" class="btn btn-primary btn-lg w-100">
                    <i class="ph-duotone ph-magnifying-glass me-2" aria-hidden="true"></i>{{ __('Verify Now') }}
                </button>
            </form>
        </div>

        <p class="text-center mt-4 text-muted small">
            <i class="ph-duotone ph-lock me-1" aria-hidden="true"></i> {{ __('All verification searches are logged for security and audit purposes.') }}
        </p>
    </div>
</div>
@endsection
