@extends('layouts.nacvs')

@section('title', __('nacvs.renew_subscription'))
@section('page-title', __('nacvs.renew_subscription'))
@section('page-icon', 'arrows-clockwise')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">{{ __('nacvs.dashboard') }}</a></li>
<li class="breadcrumb-item"><a href="{{ route('employer.subscriptions.index') }}">{{ __('nacvs.subscriptions') }}</a></li>
<li class="breadcrumb-item active">{{ __('nacvs.renew') }}</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">{{ __('nacvs.renew') }} {{ $subscription->plan->name ?? ucfirst($subscription->plan_type) }} {{ __('nacvs.subscription') }}</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <strong>{{ __('nacvs.current_expiry') }}:</strong> {{ $subscription->expires_at->format('M d, Y') }}<br>
                    <strong>{{ __('nacvs.renewal_price') }}:</strong> {{ number_format($subscription->plan?->monthly_price ?? $subscription->price, 2) }} ETB/{{ __('nacvs.month') }}
                </div>

                <form action="{{ route('employer.subscriptions.renew.process') }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <p class="form-label fw-bold" id="payment-method-label">{{ __('nacvs.choose_payment_method') }}</p>
                        @php($chapaEnabled = app(\App\Services\ChapaService::class)->isConfigured())
                        <div class="row g-3">
                            @if($chapaEnabled)
                            <div class="col-12">
                                <div class="form-check card border-success">
                                    <div class="card-body">
                                        <input class="form-check-input" type="radio" name="payment_method" id="chapa" value="chapa" checked>
                                        <label class="form-check-label" for="chapa">
                                            <i class="ph-duotone ph-lightning text-success" aria-hidden="true"></i> <strong>{{ __('Pay online with Chapa') }}</strong>
                                            <span class="badge bg-success ms-1">{{ __('Instant activation') }}</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            @endif
                            <div class="col-md-6">
                                <div class="form-check card">
                                    <div class="card-body">
                                        <input class="form-check-input" type="radio" name="payment_method" id="bank_transfer" value="bank_transfer" @checked(!$chapaEnabled)>
                                        <label class="form-check-label" for="bank_transfer">
                                            <i class="ph-duotone ph-bank" aria-hidden="true"></i> <strong>{{ __('nacvs.bank_transfer') }}</strong>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check card">
                                    <div class="card-body">
                                        <input class="form-check-input" type="radio" name="payment_method" id="telebirr" value="telebirr">
                                        <label class="form-check-label" for="telebirr">
                                            <i class="ph-duotone ph-device-mobile" aria-hidden="true"></i> <strong>{{ __('nacvs.telebirr') }}</strong>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check card">
                                    <div class="card-body">
                                        <input class="form-check-input" type="radio" name="payment_method" id="cbe_birr" value="cbe_birr">
                                        <label class="form-check-label" for="cbe_birr">
                                            <i class="ph-duotone ph-wallet" aria-hidden="true"></i> <strong>{{ __('nacvs.cbe_birr') }}</strong>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check card">
                                    <div class="card-body">
                                        <input class="form-check-input" type="radio" name="payment_method" id="mpesa" value="mpesa">
                                        <label class="form-check-label" for="mpesa">
                                            <i class="ph-duotone ph-device-mobile" aria-hidden="true"></i> <strong>{{ __('nacvs.mpesa') }}</strong>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="{{ route('employer.subscriptions.current') }}" class="btn btn-outline-secondary">{{ __('nacvs.cancel') }}</a>
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="ph-duotone ph-arrow-clockwise" aria-hidden="true"></i> {{ __('nacvs.renew_now') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
