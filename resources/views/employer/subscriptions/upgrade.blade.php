@extends('layouts.nacvs')

@section('title', __('nacvs.upgrade_subscription'))
@section('page-title', __('nacvs.upgrade_subscription'))
@section('page-icon', 'arrow-circle-up')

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
            · {{ __('nacvs.expires') }} {{ $currentSubscription->expires_at->format('M d, Y') }}
            ({{ __(':days days left', ['days' => $currentSubscription->days_until_expiry]) }})<br>
            <small>{{ __('You get credit for the days left on your current plan. The new plan takes over for those same days; your expiry date stays the same.') }}</small>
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
                @php($quote = $quotes[$plan->slug])
                <div class="text-center mb-3">
                    <h2 class="mb-0">{{ number_format($plan->monthly_price, 2) }} <small>ETB</small></h2>
                    <p class="text-muted mb-0">{{ __('nacvs.per_month') }}</p>
                </div>

                <table class="table table-sm mb-3">
                    <tr>
                        <td>{{ __('New plan for :days days', ['days' => $quote['remaining_days']]) }}</td>
                        <td class="text-end">{{ number_format($quote['new_cost'], 2) }} ETB</td>
                    </tr>
                    <tr class="text-success">
                        <td>{{ __('Credit for your current plan') }}</td>
                        <td class="text-end">− {{ number_format($quote['credit'], 2) }} ETB</td>
                    </tr>
                    <tr class="fw-bold">
                        <td>{{ __('You pay today') }}</td>
                        <td class="text-end">{{ number_format($quote['amount'], 2) }} ETB</td>
                    </tr>
                </table>
                @if($quote['amount'] <= 0)
                <p class="small text-muted">{{ __('This plan costs less, so the switch is free. Unused credit is not refunded.') }}</p>
                @endif

                <ul class="list-unstyled mb-4">
                    @foreach($plan->features as $feature)
                    <li class="mb-2"><i class="ph-duotone ph-check-circle text-success" aria-hidden="true"></i> {{ $feature }}</li>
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
