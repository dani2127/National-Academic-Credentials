@extends('layouts.nacvs')
@section('title', __('Your organisation'))
@section('page-title', __('Your organisation'))
@section('page-icon', 'buildings')
@section('breadcrumb')
    <li class="breadcrumb-item active">{{ __('Organisation') }}</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">

        @if($profile?->isApproved())
            {{-- Approved: a read-only summary --}}
            <div class="alert alert-success d-flex align-items-center gap-2">
                <i class="ph-duotone ph-seal-check fs-4" aria-hidden="true"></i>
                <div>{{ __('Approved by the Ministry of Education on :date.', ['date' => $profile->reviewed_at?->format('d M Y')]) }}</div>
            </div>
            <div class="nacvs-card">
                <div class="card-header"><i class="ph-duotone ph-buildings me-2" aria-hidden="true"></i>{{ $profile->organization_name }}</div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 text-muted">{{ __('Type') }}</dt><dd class="col-sm-8">{{ $profile->organization_type_label }}</dd>
                        <dt class="col-sm-4 text-muted">{{ __('TIN') }}</dt><dd class="col-sm-8"><code>{{ $profile->tin }}</code></dd>
                        <dt class="col-sm-4 text-muted">{{ __('Contact person') }}</dt><dd class="col-sm-8">{{ auth()->user()->name }} · {{ $profile->contact_title }} · {{ $profile->contact_phone }}</dd>
                        <dt class="col-sm-4 text-muted">{{ __('Trade license') }}</dt><dd class="col-sm-8">{{ $profile->license_name }}</dd>
                    </dl>
                </div>
            </div>

        @elseif($profile && $profile->status === \App\Models\EmployerProfile::STATUS_PENDING)
            {{-- Waiting for the Ministry --}}
            <div class="nacvs-card text-center">
                <div class="card-body py-5">
                    <i class="ph-duotone ph-hourglass-medium text-warning" style="font-size: 3rem" aria-hidden="true"></i>
                    <h2 class="h4 fw-bold mt-3">{{ __('Waiting for the Ministry of Education') }}</h2>
                    <p class="text-muted mb-1">{{ __('We received the documents for :org on :date.', ['org' => $profile->organization_name, 'date' => $profile->updated_at->format('d M Y')]) }}</p>
                    <p class="text-muted mb-0">{{ __('The Ministry checks the TIN and trade license, then emails you. Verification tools open once your organisation is approved.') }}</p>
                </div>
            </div>

        @else
            {{-- Nothing submitted yet, or rejected: ask for the documents --}}
            @if($profile)
                <div class="alert alert-danger">
                    <strong><i class="ph-duotone ph-x-circle me-1" aria-hidden="true"></i>{{ __('Not approved') }}</strong>
                    <div class="mt-1">{{ __('Reason') }}: {{ $profile->rejection_reason }}</div>
                    <div class="small mt-1">{{ __('Correct the details below and submit again.') }}</div>
                </div>
            @else
                <div class="alert alert-info">
                    <i class="ph-duotone ph-shield-check me-1" aria-hidden="true"></i>
                    {{ __('Before your account can verify credentials, the Ministry of Education needs to know which organisation it belongs to. This is a one-time step.') }}
                </div>
            @endif

            <div class="nacvs-card">
                <div class="card-header"><i class="ph-duotone ph-buildings me-2" aria-hidden="true"></i>{{ __('Tell us about your organisation') }}</div>
                <div class="card-body">
                    <p class="text-muted small">{{ __('Your account name, :name, is the contact person.', ['name' => auth()->user()->name]) }}</p>
                    <form method="POST" action="{{ route('employer.organisation.store') }}" enctype="multipart/form-data">
                        @csrf
                        <x-employer-organisation-fields :profile="$profile" />
                        <button type="submit" class="btn btn-primary mt-4">
                            <i class="ph-duotone ph-paper-plane-tilt me-1" aria-hidden="true"></i>{{ __('Send for approval') }}
                        </button>
                    </form>
                </div>
            </div>
        @endif

    </div>
</div>
@endsection
