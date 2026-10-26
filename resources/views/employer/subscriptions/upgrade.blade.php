@extends('layouts.nacvs')

@section('title', __('nacvs.upgrade_subscription'))
@section('page-title', __('nacvs.upgrade_subscription'))

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">{{ __('nacvs.dashboard') }}</a></li>
<li class="breadcrumb-item"><a href="{{ route('employer.subscriptions.index') }}">{{ __('nacvs.subscriptions') }}</a></li>
<li class="breadcrumb-item active">{{ __('nacvs.upgrade') }}</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <div class="alert alert-info">
            <strong>{{ __('nacvs.current_plan') }}:</strong> {{ $currentSubscription->plan->name ?? ucfirst($currentSubscription->plan_type) }}
        </div>
    </div>
</div>

<div class="row">
    @foreach($plans as $plan)
    <div class="col-md-4 mb-4">
        <div class="card h-100">
            <div class="card-header text-center {{ $plan->slug === 'premium' ? 'bg-primary text-white' : '' }}">
                <h4 class="mb-0">{{ $plan->name }}</h4>
            </div>
            <div class="card-body">
                <div class="text-center mb-3">
                    <h2 class="mb-0">{{ number_format($plan->monthly_price, 2) }} <small>ETB</small></h2>
                    <p class="text-muted mb-0">{{ __('nacvs.per_month') }}</p>
                </div>

                <ul class="list-unstyled mb-4">
                    @foreach($plan->features as $feature)
                    <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> {{ $feature }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="card-footer">
                <form action="{{ route('employer.subscriptions.upgrade.process') }}" method="POST">
                    @csrf
                    <input type="hidden" name="plan_slug" value="{{ $plan->slug }}">
                    <select name="payment_method" class="form-select form-select-sm mb-2" required>
                        @if(app(\App\Services\ChapaService::class)->isConfigured())
                        <option value="chapa" selected>{{ __('Pay online with Chapa') }}</option>
                        @endif
                        <option value="bank_transfer">{{ __('nacvs.bank_transfer') }}</option>
                        <option value="telebirr">{{ __('nacvs.telebirr') }}</option>
                        <option value="cbe_birr">{{ __('nacvs.cbe_birr') }}</option>
                        <option value="mpesa">{{ __('nacvs.mpesa') }}</option>
                    </select>
                    <button type="submit" class="btn btn-success w-100">{{ __('nacvs.upgrade_to_plan') }}</button>
                </form>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endsection
