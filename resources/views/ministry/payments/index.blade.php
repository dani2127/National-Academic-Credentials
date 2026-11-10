@extends('layouts.nacvs')

@section('title', __('nacvs.pending_payments'))
@section('page-title', __('nacvs.pending_payments'))
@section('page-icon', 'hourglass-medium')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('ministry.dashboard') }}">{{ __('nacvs.dashboard') }}</a></li>
<li class="breadcrumb-item active">{{ __('nacvs.pending_payments') }}</li>
@endsection

@section('content')
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <h6 class="card-title">{{ __('nacvs.pending') }}</h6>
                <h3 class="mb-0">{{ $statistics['pending_count'] }}</h3>
                <small>{{ number_format($statistics['pending_revenue'], 2) }} ETB</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h6 class="card-title">{{ __('nacvs.completed') }}</h6>
                <h3 class="mb-0">{{ $statistics['completed_count'] }}</h3>
                <small>{{ number_format($statistics['total_revenue'], 2) }} ETB</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-danger text-white">
            <div class="card-body">
                <h6 class="card-title">{{ __('nacvs.failed') }}</h6>
                <h3 class="mb-0">{{ $statistics['failed_count'] }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h6 class="card-title">{{ __('nacvs.total_revenue_30_days') }}</h6>
                <h3 class="mb-0">{{ number_format($statistics['total_revenue'], 2) }} ETB</h3>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">{{ __('nacvs.payments_awaiting_verification') }}</h5>
            <a href="{{ route('ministry.payments.all') }}" class="btn btn-sm btn-outline-primary">{{ __('nacvs.view_all_payments') }}</a>
        </div>
    </div>
    <div class="card-body">
        @if($payments->count() > 0)
        <div class="table-responsive">
            <table class="table table-hover table-stack">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('nacvs.date') }}</th>
                        <th>{{ __('nacvs.employer') }}</th>
                        <th>{{ __('nacvs.plan') }}</th>
                        <th>{{ __('nacvs.amount') }}</th>
                        <th>{{ __('nacvs.method') }}</th>
                        <th>{{ __('nacvs.transaction_id') }}</th>
                        <th>{{ __('nacvs.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payments as $payment)
                    <tr>
                        <td data-label="{{ __('nacvs.date') }}">{{ $payment->created_at->format('M d, Y') }}</td>
                        <td data-label="{{ __('nacvs.employer') }}">{{ $payment->subscription->user->name }}</td>
                        <td data-label="{{ __('nacvs.plan') }}">{{ $payment->subscription->plan->name ?? ucfirst($payment->subscription->plan_type) }}</td>
                        <td data-label="{{ __('nacvs.amount') }}"><strong>{{ $payment->formatted_amount }}</strong></td>
                        <td data-label="{{ __('nacvs.method') }}">{{ $payment->payment_method_label }}</td>
                        <td data-label="{{ __('nacvs.transaction_id') }}"><code>{{ $payment->transaction_id }}</code></td>
                        <td data-label="{{ __('nacvs.actions') }}">
                            <a href="{{ route('ministry.payments.show', $payment) }}" class="btn btn-sm btn-primary">
                                {{ __('nacvs.review') }}
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $payments->links() }}
        </div>
        @else
        <p class="text-center text-muted py-5">{{ __('nacvs.no_pending_payments') }}</p>
        @endif
    </div>
</div>
@endsection
