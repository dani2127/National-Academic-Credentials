@extends('layouts.nacvs')

@section('title', $plan->name . ' ' . __('nacvs.plan'))

@section('page-title', $plan->name . ' ' . __('nacvs.subscription_plan'))
@section('page-icon', 'credit-card')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">{{ __('nacvs.dashboard') }}</a></li>
<li class="breadcrumb-item"><a href="{{ route('employer.subscriptions.index') }}">{{ __('nacvs.subscriptions') }}</a></li>
<li class="breadcrumb-item active">{{ $plan->name }}</li>
@endsection

@section('content')
@if($activeSubscription)
<div class="alert alert-info">
    <i class="ph-duotone ph-info" aria-hidden="true"></i>
    {{ __('nacvs.already_have_active_subscription') }}
    <a href="{{ route('employer.subscriptions.upgrade') }}">{{ __('nacvs.click_here_to_upgrade') }}</a>
</div>
@endif

<div class="row">
    <div class="col-lg-4 mb-4">
        <!-- Plan Details Card -->
        <div class="card border-primary">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">{{ $plan->name }}</h4>
            </div>
            <div class="card-body">
                <p class="text-muted">{{ $plan->description }}</p>

                <hr>

                <h5 class="mb-3">{{ __('nacvs.features_included') }}</h5>
                <ul class="list-unstyled">
                    @foreach($plan->features as $feature)
                    <li class="mb-2">
                        <i class="ph-duotone ph-check-circle text-success" aria-hidden="true"></i> {{ $feature }}
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <!-- Subscribe Form -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">{{ __('nacvs.subscribe_to_plan') }}</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('employer.subscriptions.subscribe', $plan->slug) }}" method="POST">
                    @csrf

                    <!-- Billing Period -->
                    <div class="mb-4">
                        <p class="form-label fw-bold" id="billing-period-label">{{ __('nacvs.choose_billing_period') }}</p>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-check card">
                                    <div class="card-body">
                                        <input class="form-check-input" type="radio" name="billing_period" 
                                               id="monthly" value="monthly" checked>
                                        <label class="form-check-label w-100" for="monthly">
                                            <div class="d-flex justify-content-between">
                                                <span><strong>{{ __('nacvs.monthly') }}</strong></span>
                                                <span class="text-primary"><strong>{{ $plan->formatted_monthly_price }}</strong></span>
                                            </div>
                                            <small class="text-muted">{{ __('nacvs.billed_monthly') }}</small>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check card border-success">
                                    <div class="card-body">
                                        <input class="form-check-input" type="radio" name="billing_period" 
                                               id="annual" value="annual">
                                        <label class="form-check-label w-100" for="annual">
                                            <div class="d-flex justify-content-between">
                                                <span><strong>{{ __('nacvs.annual') }}</strong></span>
                                                <span class="text-success"><strong>{{ $plan->formatted_annual_price }}</strong></span>
                                            </div>
                                            <small class="text-success">
                                                <i class="ph-duotone ph-tag" aria-hidden="true"></i> {{ __('nacvs.save') }} {{ $plan->annual_savings_percent }}%
                                            </small>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @error('billing_period')
                        <div class="text-danger small mt-2">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Payment Method -->
                    <div class="mb-4">
                        <p class="form-label fw-bold" id="payment-method-label">{{ __('nacvs.choose_payment_method') }}</p>
                        @php($chapaEnabled = app(\App\Services\ChapaService::class)->isConfigured())
                        <div class="row g-3">
                            @if($chapaEnabled)
                            <div class="col-12">
                                <div class="form-check card border-success">
                                    <div class="card-body">
                                        <input class="form-check-input" type="radio" name="payment_method"
                                               id="chapa" value="chapa" checked>
                                        <label class="form-check-label" for="chapa">
                                            <i class="ph-duotone ph-lightning text-success" aria-hidden="true"></i> <strong>{{ __('Pay online with Chapa') }}</strong>
                                            <span class="badge bg-success ms-1">{{ __('Instant activation') }}</span><br>
                                            <small class="text-muted">{{ __('Telebirr, CBE Birr, M-Pesa or card. Your subscription activates as soon as the payment succeeds.') }}</small>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            @endif
                            <div class="col-md-6">
                                <div class="form-check card">
                                    <div class="card-body">
                                        <input class="form-check-input" type="radio" name="payment_method"
                                               id="bank_transfer" value="bank_transfer" @checked(!$chapaEnabled)>
                                        <label class="form-check-label" for="bank_transfer">
                                            <i class="ph-duotone ph-bank" aria-hidden="true"></i> <strong>{{ __('nacvs.bank_transfer') }}</strong><br>
                                            <small class="text-muted">{{ __('nacvs.bank_transfer_desc') }}</small>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check card">
                                    <div class="card-body">
                                        <input class="form-check-input" type="radio" name="payment_method" 
                                               id="telebirr" value="telebirr">
                                        <label class="form-check-label" for="telebirr">
                                            <i class="ph-duotone ph-device-mobile" aria-hidden="true"></i> <strong>{{ __('nacvs.telebirr') }}</strong><br>
                                            <small class="text-muted">{{ __('nacvs.telebirr_desc') }}</small>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check card">
                                    <div class="card-body">
                                        <input class="form-check-input" type="radio" name="payment_method" 
                                               id="cbe_birr" value="cbe_birr">
                                        <label class="form-check-label" for="cbe_birr">
                                            <i class="ph-duotone ph-wallet" aria-hidden="true"></i> <strong>{{ __('nacvs.cbe_birr') }}</strong><br>
                                            <small class="text-muted">{{ __('nacvs.cbe_birr_desc') }}</small>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check card">
                                    <div class="card-body">
                                        <input class="form-check-input" type="radio" name="payment_method" 
                                               id="mpesa" value="mpesa">
                                        <label class="form-check-label" for="mpesa">
                                            <i class="ph-duotone ph-device-mobile" aria-hidden="true"></i> <strong>{{ __('nacvs.mpesa') }}</strong><br>
                                            <small class="text-muted">{{ __('nacvs.mpesa_desc') }}</small>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @error('payment_method')
                        <div class="text-danger small mt-2">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Terms and Conditions -->
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="terms" required>
                        <label class="form-check-label" for="terms">
                            {{ __('nacvs.i_agree_to') }} <a href="#" target="_blank">{{ __('nacvs.terms_and_conditions') }}</a>
                        </label>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="{{ route('employer.subscriptions.index') }}" class="btn btn-outline-secondary">
                            <i class="ph-duotone ph-arrow-left" aria-hidden="true"></i> {{ __('nacvs.back') }}
                        </a>
                        <button type="submit" class="btn btn-success btn-lg" @if($activeSubscription) disabled @endif>
                            <i class="ph-duotone ph-credit-card" aria-hidden="true"></i> {{ __('nacvs.proceed_to_payment') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- What Happens Next -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="ph-duotone ph-info" aria-hidden="true"></i> {{ __('nacvs.what_happens_next') }}</h5>
            </div>
            <div class="card-body">
                <ol class="mb-0">
                    <li class="mb-2">{{ __('nacvs.step_1_submit_form') }}</li>
                    <li class="mb-2">{{ __('nacvs.step_2_payment_instructions') }}</li>
                    <li class="mb-2">{{ __('nacvs.step_3_upload_proof') }}</li>
                    <li class="mb-0">{{ __('nacvs.step_4_activation') }}</li>
                </ol>
            </div>
        </div>
    </div>
</div>
@endsection
