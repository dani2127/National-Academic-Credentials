@extends('layouts.nacvs')

@section('title', __('nacvs.complete_payment'))

@section('page-title', __('nacvs.complete_payment'))
@section('page-icon', 'credit-card')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">{{ __('nacvs.dashboard') }}</a></li>
<li class="breadcrumb-item"><a href="{{ route('employer.subscriptions.index') }}">{{ __('nacvs.subscriptions') }}</a></li>
<li class="breadcrumb-item active">{{ __('nacvs.payment') }}</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-8 mx-auto">
        <!-- Payment Status Alert -->
        @if($payment->isPending())
        <div class="alert alert-warning">
            <i class="ph-duotone ph-hourglass-medium" aria-hidden="true"></i>
            <strong>{{ __('nacvs.payment_pending') }}</strong>
            {{ __('nacvs.complete_payment_to_activate') }}
        </div>
        @elseif($payment->isCompleted())
        <div class="alert alert-success">
            <i class="ph-duotone ph-check-circle" aria-hidden="true"></i>
            <strong>{{ __('nacvs.payment_completed') }}</strong>
            {{ __('nacvs.subscription_is_active') }}
        </div>
        @endif

        <!-- Payment Summary Card -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">{{ __('nacvs.payment_summary') }}</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <p class="text-muted mb-1">{{ __('nacvs.subscription_plan') }}</p>
                        <h5 class="mb-0">{{ $payment->subscription->plan->name ?? ucfirst($payment->subscription->plan_type) }}</h5>
                    </div>
                    <div class="col-md-6 mb-3">
                        <p class="text-muted mb-1">{{ __('nacvs.payment_method') }}</p>
                        <h5 class="mb-0">{{ $payment->payment_method_label }}</h5>
                    </div>
                    <div class="col-md-6 mb-3">
                        <p class="text-muted mb-1">{{ __('nacvs.amount') }}</p>
                        <h4 class="mb-0 text-success">{{ $payment->formatted_amount }}</h4>
                    </div>
                    <div class="col-md-6 mb-3">
                        <p class="text-muted mb-1">{{ __('nacvs.transaction_id') }}</p>
                        <h6 class="mb-0"><code>{{ $payment->transaction_id }}</code></h6>
                    </div>
                    <div class="col-md-6">
                        <p class="text-muted mb-1">{{ __('nacvs.status') }}</p>
                        <x-status-badge :for="$payment" />
                    </div>
                    <div class="col-md-6">
                        <p class="text-muted mb-1">{{ __('nacvs.created') }}</p>
                        <p class="mb-0">{{ $payment->created_at->format('M d, Y H:i') }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Instructions -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="ph-duotone ph-info" aria-hidden="true"></i> {{ $instructions['title'] }}
                </h5>
            </div>
            <div class="card-body">
                <ol class="mb-0">
                    @foreach($instructions['steps'] as $step)
                    <li class="mb-2">{{ $step }}</li>
                    @endforeach
                </ol>
            </div>
        </div>

        <!-- Chapa Online Payment -->
        @if($payment->payment_method === 'chapa' && $payment->isPending())
        <div class="card mb-4 border-success">
            <div class="card-body text-center">
                <i class="ph-duotone ph-lightning text-success fs-1" aria-hidden="true"></i>
                <h4 class="mt-3">{{ __('Pay online with Chapa') }}</h4>
                <p class="text-muted">{{ __('Telebirr, CBE Birr, M-Pesa or card. Your subscription activates as soon as the payment succeeds.') }}</p>
                <a href="{{ route('employer.subscriptions.chapa.checkout', $payment) }}" class="btn btn-success btn-lg">
                    {{ __('Continue to Chapa') }} <i class="ph-duotone ph-arrow-right" aria-hidden="true"></i>
                </a>
                <div class="mt-3">
                    <a href="{{ route('employer.subscriptions.chapa.return', $payment) }}" class="small">
                        {{ __('Already paid? Check payment status') }}
                    </a>
                </div>
            </div>
        </div>
        @elseif($payment->payment_method === 'chapa' && $payment->isCompleted())
        <div class="card mb-4">
            <div class="card-body text-center">
                <i class="ph-duotone ph-check-circle text-success fs-1" aria-hidden="true"></i>
                <h4 class="mt-3">{{ __('Payment confirmed by Chapa') }}</h4>
                <a href="{{ route('employer.subscriptions.current') }}" class="btn btn-primary mt-2">
                    {{ __('View my subscription') }}
                </a>
            </div>
        </div>
        @elseif($payment->payment_method === 'chapa')
        <div class="card mb-4">
            <div class="card-body text-center">
                <i class="ph-duotone ph-x-circle text-danger fs-1" aria-hidden="true"></i>
                <h4 class="mt-3">{{ __('Payment failed') }}</h4>
                <a href="{{ route('employer.subscriptions.index') }}" class="btn btn-primary mt-2">
                    {{ __('nacvs.back_to_subscriptions') }}
                </a>
            </div>
        </div>
        <!-- Upload Payment Proof Form (manual methods: bank transfer, Telebirr, CBE Birr, M-Pesa) -->
        @elseif(in_array($payment->payment_method, \App\Models\SubscriptionPayment::MANUAL_METHODS, true) && $payment->isPending() && !$payment->payment_proof_path)
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="ph-duotone ph-cloud-arrow-up" aria-hidden="true"></i> {{ __('nacvs.upload_payment_proof') }}
                </h5>
            </div>
            <div class="card-body">
                <form action="{{ route('employer.subscriptions.payment.upload-proof', $payment) }}" 
                      method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="mb-3">
                        <label for="transaction_id" class="form-label">
                            {{ __('nacvs.bank_transaction_id') }} <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control @error('transaction_id') is-invalid @enderror" 
                               id="transaction_id" name="transaction_id" 
                               placeholder="e.g., TRX123456789" required>
                        @error('transaction_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="text-muted">{{ __('nacvs.enter_transaction_id_from_receipt') }}</small>
                    </div>

                    <div class="mb-3">
                        <label for="payment_proof" class="form-label">
                            {{ __('nacvs.payment_receipt') }} <span class="text-danger">*</span>
                        </label>
                        <input type="file" class="form-control @error('payment_proof') is-invalid @enderror" 
                               id="payment_proof" name="payment_proof" 
                               accept="image/jpeg,image/png,image/jpg,application/pdf" required>
                        @error('payment_proof')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="text-muted">
                            {{ __('nacvs.upload_bank_receipt') }} (JPEG, PNG, PDF. Max 5MB)
                        </small>
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label">{{ __('nacvs.additional_notes') }}</label>
                        <textarea class="form-control @error('notes') is-invalid @enderror" 
                                  id="notes" name="notes" rows="3" 
                                  placeholder="{{ __('nacvs.optional_payment_notes') }}"></textarea>
                        @error('notes')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="{{ route('employer.subscriptions.index') }}" class="btn btn-outline-secondary">
                            {{ __('nacvs.back_to_subscriptions') }}
                        </a>
                        <button type="submit" class="btn btn-success">
                            <i class="ph-duotone ph-cloud-arrow-up" aria-hidden="true"></i> {{ __('nacvs.submit_payment_proof') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @elseif(in_array($payment->payment_method, \App\Models\SubscriptionPayment::MANUAL_METHODS, true) && $payment->isPending())
        {{-- Proof uploaded; waiting for the Ministry to check it --}}
        <div class="card">
            <div class="card-body text-center">
                <i class="ph-duotone ph-check-circle text-success fs-1" aria-hidden="true"></i>
                <h4 class="mt-3">{{ __('nacvs.payment_proof_submitted') }}</h4>
                <p class="text-muted">{{ __('nacvs.waiting_ministry_verification') }}</p>
                <a href="{{ route('employer.subscriptions.index') }}" class="btn btn-primary">
                    {{ __('nacvs.back_to_subscriptions') }}
                </a>
            </div>
        </div>
        @else
        <!-- Manual payment already decided (completed, failed or refunded) -->
        <div class="card">
            <div class="card-body text-center">
                <x-status-badge :for="$payment" class="fs-6" />
                <p class="text-muted mt-3">{{ __('nacvs.transaction_id') }}: <strong>{{ $payment->transaction_id }}</strong></p>
                <a href="{{ route('employer.subscriptions.index') }}" class="btn btn-primary mt-2">
                    {{ __('nacvs.back_to_subscriptions') }}
                </a>
            </div>
        </div>
        @endif

        <!-- Help Section -->
        <div class="card mt-4 border-info">
            <div class="card-body">
                <h6><i class="ph-duotone ph-question" aria-hidden="true"></i> {{ __('nacvs.need_help') }}</h6>
                <p class="mb-0 text-muted">
                    {{ __('nacvs.payment_support_text') }}
                    <a href="mailto:support@nacvs.et">support@nacvs.et</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
