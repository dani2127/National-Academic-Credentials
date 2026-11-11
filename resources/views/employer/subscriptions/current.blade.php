@extends('layouts.nacvs')

@section('title', __('nacvs.current_subscription'))

@section('page-title', __('nacvs.current_subscription'))
@section('page-icon', 'credit-card')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">{{ __('nacvs.dashboard') }}</a></li>
<li class="breadcrumb-item"><a href="{{ route('employer.subscriptions.index') }}">{{ __('nacvs.subscriptions') }}</a></li>
<li class="breadcrumb-item active">{{ __('nacvs.current') }}</li>
@endsection

@section('content')
<div class="row">
    <!-- Subscription Overview -->
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="ph-duotone ph-package" aria-hidden="true"></i> {{ $subscription->plan->name ?? ucfirst($subscription->plan_type) }} {{ __('nacvs.plan') }}
                    </h5>
                    <x-status-badge :for="$subscription" />
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <p class="text-muted mb-1">{{ __('nacvs.started') }}</p>
                        <h6>{{ $subscription->starts_at->format('M d, Y') }}</h6>
                    </div>
                    <div class="col-md-6 mb-3">
                        <p class="text-muted mb-1">{{ __('nacvs.expires') }}</p>
                        <h6>{{ $subscription->expires_at->format('M d, Y') }}</h6>
                    </div>
                    <div class="col-md-6 mb-3">
                        <p class="text-muted mb-1">{{ __('nacvs.monthly_price') }}</p>
                        <h5 class="text-success mb-0">{{ number_format($subscription->price, 2) }} ETB</h5>
                    </div>
                    <div class="col-md-6 mb-3">
                        <p class="text-muted mb-1">{{ __('nacvs.auto_renew') }}</p>
                        <p class="mb-0">
                            @if($subscription->auto_renew)
                            <span class="badge bg-success">{{ __('nacvs.enabled') }}</span>
                            @else
                            <span class="badge bg-secondary">{{ __('nacvs.disabled') }}</span>
                            @endif
                        </p>
                    </div>
                </div>

                @if($subscription->days_until_expiry <= 7)
                <div class="alert alert-warning mb-0">
                    <i class="ph-duotone ph-warning" aria-hidden="true"></i>
                    <strong>{{ __('nacvs.subscription_expiring_soon') }}</strong>
                    {{ __('nacvs.expires_in_days', ['days' => $subscription->days_until_expiry]) }}
                    <a href="{{ route('employer.subscriptions.renew') }}" class="alert-link">{{ __('nacvs.renew_now') }}</a>
                </div>
                @endif
            </div>
        </div>

        <!-- Quota Usage -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="ph-duotone ph-chart-line-up" aria-hidden="true"></i> {{ __('nacvs.quota_usage') }}</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span class="fw-bold">{{ __('nacvs.verifications_used') }}</span>
                    <span class="text-muted">{{ $subscription->quota_used }} / {{ $subscription->monthly_quota }}</span>
                </div>
                <div class="progress mb-3" style="height: 25px;">
                    <div class="progress-bar @if($subscription->quota_usage_percent >= 90) bg-danger @elseif($subscription->quota_usage_percent >= 75) bg-warning @else bg-success @endif" 
                         role="progressbar" 
                         style="width: {{ $subscription->quota_usage_percent }}%"
                         aria-valuenow="{{ $subscription->quota_usage_percent }}" 
                         aria-valuemin="0" 
                         aria-valuemax="100">
                        {{ $subscription->quota_usage_percent }}%
                    </div>
                </div>

                <div class="row text-center">
                    <div class="col-6">
                        <h3 class="text-success mb-0">{{ $subscription->remaining_quota }}</h3>
                        <p class="text-muted small mb-0">{{ __('nacvs.remaining') }}</p>
                    </div>
                    <div class="col-6">
                        <h3 class="text-primary mb-0">{{ $subscription->quota_used }}</h3>
                        <p class="text-muted small mb-0">{{ __('nacvs.used') }}</p>
                    </div>
                </div>

                @if($subscription->quota_usage_percent >= 80)
                <div class="alert alert-warning mt-3 mb-0">
                    <i class="ph-duotone ph-warning-circle" aria-hidden="true"></i>
                    {{ __('nacvs.quota_running_low') }}
                    <a href="{{ route('employer.subscriptions.upgrade') }}" class="alert-link">{{ __('nacvs.upgrade_plan') }}</a>
                </div>
                @endif
            </div>
        </div>

        <!-- Usage Statistics -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="ph-duotone ph-chart-bar" aria-hidden="true"></i> {{ __('nacvs.usage_statistics_30_days') }}</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-4 mb-3">
                        <h4 class="mb-0">{{ $usageStats['verification_count'] }}</h4>
                        <p class="text-muted small mb-0">{{ __('nacvs.single_verifications') }}</p>
                    </div>
                    <div class="col-md-4 mb-3">
                        <h4 class="mb-0">{{ $usageStats['bulk_verification_count'] }}</h4>
                        <p class="text-muted small mb-0">{{ __('nacvs.bulk_verifications') }}</p>
                    </div>
                    <div class="col-md-4 mb-3">
                        <h4 class="mb-0">{{ $usageStats['total_usage'] }}</h4>
                        <p class="text-muted small mb-0">{{ __('nacvs.total_credits_used') }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Payments -->
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="ph-duotone ph-receipt" aria-hidden="true"></i> {{ __('nacvs.recent_payments') }}</h5>
                    <a href="{{ route('employer.subscriptions.payment-history') }}" class="btn btn-sm btn-outline-primary">
                        {{ __('nacvs.view_all') }}
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                @if($payments->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover mb-0 table-stack">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('nacvs.date') }}</th>
                                <th>{{ __('nacvs.amount') }}</th>
                                <th>{{ __('nacvs.method') }}</th>
                                <th>{{ __('nacvs.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($payments as $payment)
                            <tr>
                                <td data-label="{{ __('nacvs.date') }}">{{ $payment->created_at->format('M d, Y') }}</td>
                                <td data-label="{{ __('nacvs.amount') }}"><strong>{{ $payment->formatted_amount }}</strong></td>
                                <td data-label="{{ __('nacvs.method') }}">{{ $payment->payment_method_label }}</td>
                                <td data-label="{{ __('nacvs.status') }}"><x-status-badge :for="$payment" /></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <p class="text-center text-muted py-3 mb-0">{{ __('nacvs.no_payments_yet') }}</p>
                @endif
            </div>
        </div>
    </div>

    <!-- Actions Sidebar -->
    <div class="col-lg-4">
        <!-- Quick Actions -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">{{ __('nacvs.quick_actions') }}</h6>
            </div>
            <div class="list-group list-group-flush">
                <a href="{{ route('employer.subscriptions.renew') }}" class="list-group-item list-group-item-action">
                    <i class="ph-duotone ph-arrow-clockwise text-primary" aria-hidden="true"></i> {{ __('nacvs.renew_subscription') }}
                </a>
                <a href="{{ route('employer.subscriptions.upgrade') }}" class="list-group-item list-group-item-action">
                    <i class="ph-duotone ph-arrow-circle-up text-success" aria-hidden="true"></i> {{ __('nacvs.upgrade_plan') }}
                </a>
                <a href="{{ route('employer.subscriptions.usage-history') }}" class="list-group-item list-group-item-action">
                    <i class="ph-duotone ph-clock-counter-clockwise text-info" aria-hidden="true"></i> {{ __('nacvs.usage_history') }}
                </a>
                <a href="{{ route('employer.subscriptions.payment-history') }}" class="list-group-item list-group-item-action">
                    <i class="ph-duotone ph-receipt text-warning" aria-hidden="true"></i> {{ __('nacvs.payment_history') }}
                </a>
            </div>
        </div>

        <!-- Plan Features -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">{{ __('nacvs.your_plan_includes') }}</h6>
            </div>
            <div class="card-body">
                @if($subscription->plan)
                <ul class="list-unstyled mb-0">
                    @foreach($subscription->plan->features as $feature)
                    <li class="mb-2">
                        <i class="ph-duotone ph-check-circle text-success" aria-hidden="true"></i> {{ $feature }}
                    </li>
                    @endforeach
                </ul>
                @else
                <p class="text-muted mb-0">{{ __('nacvs.plan_details_unavailable') }}</p>
                @endif
            </div>
        </div>

        <!-- Cancel Subscription -->
        <div class="card border-danger">
            <div class="card-header bg-danger text-white">
                <h6 class="mb-0">{{ __('nacvs.cancel_subscription') }}</h6>
            </div>
            <div class="card-body">
                <p class="text-muted small">{{ __('nacvs.cancel_subscription_warning') }}</p>
                <button type="button" class="btn btn-outline-danger btn-sm w-100" 
                        data-bs-toggle="modal" data-bs-target="#cancelModal">
                    {{ __('nacvs.cancel_subscription') }}
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Cancel Confirmation Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">{{ __('nacvs.confirm_cancellation') }}</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <form action="{{ route('employer.subscriptions.cancel') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <p><strong>{{ __('nacvs.are_you_sure_cancel') }}</strong></p>
                    <ul class="text-muted">
                        <li>{{ __('nacvs.cancel_effect_1') }}</li>
                        <li>{{ __('nacvs.cancel_effect_2') }}</li>
                        <li>{{ __('nacvs.cancel_effect_3') }}</li>
                    </ul>

                    <div class="mb-3">
                        <label for="cancellation_reason" class="form-label">
                            {{ __('nacvs.reason_for_cancellation') }} <span class="text-muted">({{ __('nacvs.optional') }})</span>
                        </label>
                        <textarea class="form-control" id="cancellation_reason" name="cancellation_reason" 
                                  rows="3" placeholder="{{ __('nacvs.tell_us_why') }}"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        {{ __('nacvs.keep_subscription') }}
                    </button>
                    <button type="submit" class="btn btn-danger">
                        {{ __('nacvs.yes_cancel') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
