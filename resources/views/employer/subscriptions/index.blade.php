@extends('layouts.nacvs')

@section('title', __('nacvs.subscription_plans'))

@section('page-title', __('nacvs.subscription_plans'))
@section('page-icon', 'dots-nine')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">{{ __('nacvs.dashboard') }}</a></li>
<li class="breadcrumb-item active">{{ __('nacvs.subscription_plans') }}</li>
@endsection

@section('content')
<div class="row mb-4">
    <div class="col-12">
        @if($activeSubscription)
        <!-- Current Subscription Card -->
        <div class="card border-success mb-4">
            <div class="card-header bg-success text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="ph-duotone ph-check-circle" aria-hidden="true"></i>
                        {{ __('nacvs.active_subscription') }}
                    </h5>
                    <a href="{{ route('employer.subscriptions.current') }}" class="btn btn-sm btn-light">
                        {{ __('nacvs.view_details') }}
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <h6 class="text-muted mb-1">{{ __('nacvs.plan') }}</h6>
                        <p class="h5 mb-0">{{ $activeSubscription->plan->name ?? ucfirst($activeSubscription->plan_type) }}</p>
                    </div>
                    <div class="col-md-3">
                        <h6 class="text-muted mb-1">{{ __('nacvs.quota_remaining') }}</h6>
                        <p class="h5 mb-0">{{ $analytics['quota_remaining'] }} / {{ $analytics['quota_total'] }}</p>
                        <div class="progress" style="height: 5px;">
                            <div class="progress-bar bg-success" role="progressbar" 
                                 style="width: {{ 100 - $analytics['quota_percentage'] }}%" 
                                 aria-valuenow="{{ 100 - $analytics['quota_percentage'] }}" 
                                 aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <h6 class="text-muted mb-1">{{ __('nacvs.expires_in') }}</h6>
                        <p class="h5 mb-0">{{ $analytics['days_remaining'] }} {{ __('nacvs.days') }}</p>
                    </div>
                    <div class="col-md-3 text-end">
                        <a href="{{ route('employer.subscriptions.renew') }}" class="btn btn-outline-primary btn-sm">
                            <i class="ph-duotone ph-arrow-clockwise" aria-hidden="true"></i> {{ __('nacvs.renew') }}
                        </a>
                        <a href="{{ route('employer.subscriptions.upgrade') }}" class="btn btn-outline-success btn-sm">
                            <i class="ph-duotone ph-arrow-circle-up" aria-hidden="true"></i> {{ __('nacvs.upgrade') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @else
        <!-- No Active Subscription Alert -->
        <div class="alert alert-info">
            <i class="ph-duotone ph-info" aria-hidden="true"></i>
            <strong>{{ __('nacvs.no_active_subscription') }}</strong>
            {{ __('nacvs.choose_plan_below') }}
        </div>
        @endif
    </div>
</div>

<!-- Subscription Plans -->
<div class="row">
    @foreach($plans as $plan)
    <div class="col-md-4 mb-4">
        <div class="card h-100 @if($activeSubscription && $activeSubscription->plan_type === $plan->slug) border-success @endif">
            <div class="card-header text-center @if($plan->slug === 'premium') bg-primary text-white @endif">
                <h4 class="mb-0">{{ $plan->name }}</h4>
                @if($activeSubscription && $activeSubscription->plan_type === $plan->slug)
                <small class="badge bg-success">{{ __('nacvs.current_plan') }}</small>
                @endif
            </div>
            <div class="card-body">
                <div class="text-center mb-3">
                    <h2 class="mb-0">{{ number_format($plan->monthly_price, 2) }} <small>ETB</small></h2>
                    <p class="text-muted mb-0">{{ __('nacvs.per_month') }}</p>
                    <p class="text-success small">
                        <strong>{{ number_format($plan->annual_price, 2) }} ETB</strong> {{ __('nacvs.per_year') }}
                        <span class="badge bg-success">{{ __('nacvs.save') }} {{ $plan->annual_savings_percent }}%</span>
                    </p>
                </div>

                <p class="text-muted">{{ $plan->description }}</p>

                <ul class="list-unstyled mb-4">
                    @foreach($plan->features as $feature)
                    <li class="mb-2">
                        <i class="ph-duotone ph-check-circle text-success" aria-hidden="true"></i> {{ $feature }}
                    </li>
                    @endforeach
                </ul>
            </div>
            <div class="card-footer text-center">
                @if($activeSubscription && $activeSubscription->plan_type === $plan->slug)
                <button class="btn btn-secondary" disabled>{{ __('nacvs.current_plan') }}</button>
                @elseif($activeSubscription)
                <a href="{{ route('employer.subscriptions.upgrade') }}" class="btn btn-primary">
                    {{ __('nacvs.switch_to_plan') }}
                </a>
                @else
                <a href="{{ route('employer.subscriptions.show', $plan->slug) }}" class="btn btn-success">
                    {{ __('nacvs.choose_plan') }}
                </a>
                @endif
            </div>
        </div>
    </div>
    @endforeach
</div>

<!-- Feature Comparison Table -->
<div class="row mt-5">
    <div class="col-12">
        <h4 class="mb-3" id="plan-comparison-title">{{ __('nacvs.plan_comparison') }}</h4>
        {{-- Scrolls sideways on narrow phones; focusable and named so keyboard and screen reader users can scroll it --}}
        <div class="table-responsive table-scroll" tabindex="0" role="region" aria-labelledby="plan-comparison-title">
            <table class="table table-bordered table-compare mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col">{{ __('nacvs.feature') }}</th>
                        @foreach($plans as $plan)
                        <th scope="col" class="text-center">{{ $plan->name }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th scope="row">{{ __('nacvs.monthly_verifications') }}</th>
                        @foreach($plans as $plan)
                        <td class="text-center">{{ $plan->monthly_quota }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">{{ __('nacvs.bulk_verification') }}</th>
                        @foreach($plans as $plan)
                        <td class="text-center">
                            @if($plan->bulk_verification)
                            <i class="ph-duotone ph-check-circle text-success" aria-hidden="true"></i><span class="visually-hidden">{{ __('Included') }}</span>
                            @else
                            <i class="ph-duotone ph-x-circle text-muted" aria-hidden="true"></i><span class="visually-hidden">{{ __('Not included') }}</span>
                            @endif
                        </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">{{ __('nacvs.api_access') }}</th>
                        @foreach($plans as $plan)
                        <td class="text-center">
                            @if($plan->api_access)
                            <i class="ph-duotone ph-check-circle text-success" aria-hidden="true"></i><span class="visually-hidden">{{ __('Included') }}</span>
                            @else
                            <i class="ph-duotone ph-x-circle text-muted" aria-hidden="true"></i><span class="visually-hidden">{{ __('Not included') }}</span>
                            @endif
                        </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">{{ __('nacvs.detailed_reports') }}</th>
                        @foreach($plans as $plan)
                        <td class="text-center">
                            @if($plan->detailed_reports)
                            <i class="ph-duotone ph-check-circle text-success" aria-hidden="true"></i><span class="visually-hidden">{{ __('Included') }}</span>
                            @else
                            <i class="ph-duotone ph-x-circle text-muted" aria-hidden="true"></i><span class="visually-hidden">{{ __('Not included') }}</span>
                            @endif
                        </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">{{ __('nacvs.fraud_alerts') }}</th>
                        @foreach($plans as $plan)
                        <td class="text-center">
                            @if($plan->fraud_alerts)
                            <i class="ph-duotone ph-check-circle text-success" aria-hidden="true"></i><span class="visually-hidden">{{ __('Included') }}</span>
                            @else
                            <i class="ph-duotone ph-x-circle text-muted" aria-hidden="true"></i><span class="visually-hidden">{{ __('Not included') }}</span>
                            @endif
                        </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row">{{ __('nacvs.priority_support') }}</th>
                        @foreach($plans as $plan)
                        <td class="text-center">
                            @if($plan->priority_support)
                            <i class="ph-duotone ph-check-circle text-success" aria-hidden="true"></i><span class="visually-hidden">{{ __('Included') }}</span>
                            @else
                            <i class="ph-duotone ph-x-circle text-muted" aria-hidden="true"></i><span class="visually-hidden">{{ __('Not included') }}</span>
                            @endif
                        </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Quick Links -->
<div class="row mt-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="ph-duotone ph-clock-counter-clockwise" aria-hidden="true"></i> {{ __('nacvs.payment_history') }}</h5>
                <p class="card-text text-muted">{{ __('nacvs.view_past_payments') }}</p>
                <a href="{{ route('employer.subscriptions.payment-history') }}" class="btn btn-outline-primary btn-sm">
                    {{ __('nacvs.view_history') }}
                </a>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="ph-duotone ph-chart-line-up" aria-hidden="true"></i> {{ __('nacvs.usage_history') }}</h5>
                <p class="card-text text-muted">{{ __('nacvs.view_verification_usage') }}</p>
                @if($activeSubscription)
                <a href="{{ route('employer.subscriptions.usage-history') }}" class="btn btn-outline-primary btn-sm">
                    {{ __('nacvs.view_usage') }}
                </a>
                @else
                <button class="btn btn-outline-secondary btn-sm" disabled>{{ __('nacvs.no_subscription') }}</button>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
