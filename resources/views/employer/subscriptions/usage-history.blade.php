@extends('layouts.nacvs')

@section('title', __('nacvs.usage_history'))
@section('page-title', __('nacvs.usage_history'))
@section('page-icon', 'clock-counter-clockwise')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">{{ __('nacvs.dashboard') }}</a></li>
<li class="breadcrumb-item"><a href="{{ route('employer.subscriptions.index') }}">{{ __('nacvs.subscriptions') }}</a></li>
<li class="breadcrumb-item active">{{ __('nacvs.usage_history') }}</li>
@endsection

@section('content')
<div class="card mb-4">
    <div class="card-body">
        <div class="row text-center">
            <div class="col-md-4">
                <h4 class="mb-0">{{ $subscription->quota_used }}</h4>
                <p class="text-muted small mb-0">{{ __('nacvs.total_used') }}</p>
            </div>
            <div class="col-md-4">
                <h4 class="mb-0">{{ $subscription->remaining_quota }}</h4>
                <p class="text-muted small mb-0">{{ __('nacvs.remaining') }}</p>
            </div>
            <div class="col-md-4">
                <h4 class="mb-0">{{ $subscription->monthly_quota }}</h4>
                <p class="text-muted small mb-0">{{ __('nacvs.monthly_quota') }}</p>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        @if($usageLogs->count() > 0)
        <div class="table-responsive">
            <table class="table table-sm table-hover table-stack">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('nacvs.date') }}</th>
                        <th>{{ __('nacvs.action_type') }}</th>
                        <th>{{ __('nacvs.credits_used') }}</th>
                        <th>{{ __('nacvs.details') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($usageLogs as $log)
                    <tr>
                        <td data-label="{{ __('nacvs.date') }}">{{ $log->created_at->format('M d, Y H:i') }}</td>
                        <td data-label="{{ __('nacvs.action_type') }}"><span class="badge bg-info">{{ $log->action_type_label }}</span></td>
                        <td data-label="{{ __('nacvs.credits_used') }}">{{ $log->credits_used }}</td>
                        <td data-label="{{ __('nacvs.details') }}" class="text-muted small">
                            @if($log->verification_id)
                            {{ __('nacvs.verification_id') }}: {{ $log->verification_id }}
                            @elseif($log->bulk_verification_id)
                            {{ __('nacvs.bulk_verification_id') }}: {{ $log->bulk_verification_id }}
                            @else
                            —
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $usageLogs->links() }}
        </div>
        @else
        <p class="text-center text-muted py-5">{{ __('nacvs.no_usage_yet') }}</p>
        @endif
    </div>
</div>
@endsection
