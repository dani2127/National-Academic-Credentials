@extends('layouts.nacvs')

@section('title', __('Payments'))
@section('page-title', __('Payments'))
@section('page-icon', 'credit-card')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('ministry.dashboard') }}">{{ __('nacvs.dashboard') }}</a></li>
<li class="breadcrumb-item active">{{ __('Payments') }}</li>
@endsection

@section('content')
{{-- Same card style as the dashboards. "Waiting" matches the list below and the menu badge;
     the other three cover the last 30 days, money counted on the day it was paid. --}}
<div class="row g-4 mb-4">
    <div class="col-6 col-xl-3">
        <x-stat-card icon="receipt" tone="warning" :value="number_format($waiting['count'])" label="Receipts waiting for you" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card icon="wallet" tone="success" :value="number_format($statistics['total_revenue']) . ' ETB'" label="Received, last 30 days" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card icon="seal-check" tone="primary" :value="number_format($statistics['completed_count'])" label="Payments completed, last 30 days" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card icon="x-circle" :tone="$statistics['failed_count'] > 0 ? 'danger' : 'info'" :value="number_format($statistics['failed_count'])" label="Failed, last 30 days" />
    </div>
</div>

<section class="nacvs-table" aria-labelledby="queue-title">
    <div class="table-header">
        <h2 class="h6" id="queue-title">
            <i class="ph-duotone ph-receipt me-2" aria-hidden="true"></i>{{ __('Receipts to check') }}
            <span class="badge bg-warning text-dark ms-1">{{ number_format($waiting['count']) }}</span>
            @if($waiting['count'])
                <small class="text-muted fw-normal ms-2">{{ __(':amount ETB in total', ['amount' => number_format($waiting['amount'], 2)]) }}</small>
            @endif
        </h2>
        <div class="d-flex gap-2">
            <a href="{{ route('ministry.payments.analytics') }}" class="btn btn-sm btn-outline-secondary">
                <i class="ph-duotone ph-chart-bar me-1" aria-hidden="true"></i>{{ __('Payment analytics') }}
            </a>
            <a href="{{ route('ministry.payments.all') }}" class="btn btn-sm btn-outline-primary">
                <i class="ph-duotone ph-list me-1" aria-hidden="true"></i>{{ __('All payments') }}
            </a>
        </div>
    </div>

    @if($payments->count() > 0)
    <p class="queue-hint">{{ __('Longest waiting first. Open each one, check the receipt, then approve or reject.') }}</p>
    <div class="table-responsive">
        <table class="table table-hover table-stack mb-0">
            <thead>
                <tr>
                    <th scope="col">{{ __('Organisation') }}</th>
                    <th scope="col">{{ __('Plan') }}</th>
                    <th scope="col" class="text-end">{{ __('Amount') }}</th>
                    <th scope="col">{{ __('Method') }}</th>
                    <th scope="col">{{ __('Receipt sent') }}</th>
                    <th scope="col">{{ __('Transaction ID') }}</th>
                    <th scope="col"><span class="visually-hidden">{{ __('Action') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach($payments as $payment)
                @php
                    $employer = $payment->subscription->user;
                    $sentAt = $payment->paid_at ?? $payment->created_at;
                    $days = (int) $sentAt->diffInDays(now());
                @endphp
                <tr>
                    <td data-label="{{ __('Organisation') }}">
                        <div class="fw-semibold">{{ $employer->employerProfile?->organization_name ?? $employer->name }}</div>
                        @if($employer->employerProfile)
                            <small class="text-muted">{{ $employer->name }}</small>
                        @endif
                    </td>
                    <td data-label="{{ __('Plan') }}">{{ $payment->subscription->plan->name ?? ucfirst($payment->subscription->plan_type) }}</td>
                    <td data-label="{{ __('Amount') }}" class="text-end fw-semibold font-tabular text-nowrap">{{ number_format($payment->amount, 2) }} ETB</td>
                    <td data-label="{{ __('Method') }}">{{ $payment->payment_method_label }}</td>
                    <td data-label="{{ __('Receipt sent') }}">
                        <time datetime="{{ $sentAt->toIso8601String() }}" title="{{ $sentAt->format('d M Y H:i') }}">{{ $sentAt->diffForHumans() }}</time>
                        @if($days >= 2)
                            <span class="badge bg-warning-subtle text-warning-emphasis ms-1">{{ trans_choice('{2,*} waiting :count days', $days, ['count' => $days]) }}</span>
                        @endif
                    </td>
                    <td data-label="{{ __('Transaction ID') }}"><code>{{ $payment->transaction_id }}</code></td>
                    <td data-label="" class="text-end">
                        <a href="{{ route('ministry.payments.show', $payment) }}" class="btn btn-sm btn-primary text-nowrap">
                            {{ __('Review') }}<span class="visually-hidden"> {{ $employer->employerProfile?->organization_name ?? $employer->name }}</span>
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($payments->hasPages())
        <div class="px-3 py-3">{{ $payments->links() }}</div>
    @endif
    @else
    <div class="text-center text-muted py-5">
        <i class="ph-duotone ph-checks fs-1 d-block mb-2 text-success" aria-hidden="true"></i>
        {{ __('No receipts waiting. Every payment sent by employers has been checked') }}
    </div>
    @endif
</section>
@endsection
