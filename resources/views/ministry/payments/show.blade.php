@extends('layouts.nacvs')

@section('title', __('nacvs.payment_details'))
@section('page-title', __('nacvs.payment_verification'))
@section('page-icon', 'credit-card')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('ministry.dashboard') }}">{{ __('nacvs.dashboard') }}</a></li>
<li class="breadcrumb-item"><a href="{{ route('ministry.payments.index') }}">{{ __('nacvs.payments') }}</a></li>
<li class="breadcrumb-item active">{{ __('nacvs.details') }}</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">{{ __('nacvs.payment_information') }}</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p class="text-muted mb-1">{{ __('nacvs.employer') }}</p>
                        <h6>{{ $payment->subscription->user->name }}</h6>
                        <small class="text-muted">{{ $payment->subscription->user->email }}</small>
                    </div>
                    <div class="col-md-6">
                        <p class="text-muted mb-1">{{ __('nacvs.subscription_plan') }}</p>
                        <h6>{{ $payment->subscription->plan->name ?? ucfirst($payment->subscription->plan_type) }}</h6>
                    </div>
                </div>

                <hr>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <p class="text-muted mb-1">{{ __('nacvs.amount') }}</p>
                        <h4 class="text-success">{{ $payment->formatted_amount }}</h4>
                    </div>
                    <div class="col-md-4">
                        <p class="text-muted mb-1">{{ __('nacvs.payment_method') }}</p>
                        <h6>{{ $payment->payment_method_label }}</h6>
                    </div>
                    <div class="col-md-4">
                        <p class="text-muted mb-1">{{ __('nacvs.status') }}</p>
                        <x-status-badge :for="$payment" />
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <p class="text-muted mb-1">{{ __('nacvs.transaction_id') }}</p>
                        <p><code>{{ $payment->transaction_id }}</code></p>
                    </div>
                    <div class="col-md-6">
                        <p class="text-muted mb-1">{{ __('nacvs.created') }}</p>
                        <p>{{ $payment->created_at->format('M d, Y H:i') }}</p>
                    </div>
                </div>

                @if($payment->notes)
                <div class="alert alert-info">
                    <strong>{{ __('nacvs.notes') }}:</strong> {{ $payment->notes }}
                </div>
                @endif
            </div>
        </div>

        @if($payment->payment_proof_path)
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">{{ __('nacvs.payment_proof') }}</h5>
            </div>
            <div class="card-body text-center">
                <a href="{{ route('ministry.payments.download-proof', $payment) }}" class="btn btn-primary" target="_blank">
                    <i class="ph-duotone ph-download-simple" aria-hidden="true"></i> {{ __('nacvs.download_payment_proof') }}
                </a>
            </div>
        </div>
        @endif

        @if($payment->isPending())
        <div class="card">
            <div class="card-header bg-warning text-white">
                <h5 class="mb-0">{{ __('nacvs.verify_payment') }}</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('ministry.payments.verify', $payment) }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="notes" class="form-label">{{ __('nacvs.verification_notes') }}</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" name="action" value="approve" class="btn btn-success flex-fill">
                            <i class="ph-duotone ph-check-circle" aria-hidden="true"></i> {{ __('nacvs.approve_payment') }}
                        </button>
                        <button type="submit" name="action" value="reject" class="btn btn-danger flex-fill">
                            <i class="ph-duotone ph-x-circle" aria-hidden="true"></i> {{ __('nacvs.reject_payment') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endif
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">{{ __('nacvs.subscription_details') }}</h6>
            </div>
            <div class="card-body">
                <p class="text-muted mb-1">{{ __('nacvs.starts') }}</p>
                <p>{{ $payment->subscription->starts_at->format('M d, Y') }}</p>

                <p class="text-muted mb-1">{{ __('nacvs.expires') }}</p>
                <p>{{ $payment->subscription->expires_at->format('M d, Y') }}</p>

                <p class="text-muted mb-1">{{ __('nacvs.monthly_quota') }}</p>
                <p>{{ $payment->subscription->monthly_quota }} {{ __('nacvs.verifications') }}</p>
            </div>
        </div>

        @if($payment->isCompleted() && $payment->verifier)
        <div class="card mt-3">
            <div class="card-body">
                <h6>{{ __('nacvs.verified_by') }}</h6>
                <p class="mb-1">{{ $payment->verifier->name }}</p>
                <small class="text-muted">{{ $payment->verified_at->format('M d, Y H:i') }}</small>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
