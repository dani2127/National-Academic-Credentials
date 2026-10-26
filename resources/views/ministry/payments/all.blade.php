@extends('layouts.nacvs')

@section('title', __('nacvs.all_payments'))
@section('page-title', __('nacvs.all_payments'))

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('ministry.dashboard') }}">{{ __('nacvs.dashboard') }}</a></li>
<li class="breadcrumb-item"><a href="{{ route('ministry.payments.index') }}">{{ __('nacvs.pending_payments') }}</a></li>
<li class="breadcrumb-item active">{{ __('nacvs.all_payments') }}</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0">{{ __('nacvs.all_payments') }}</h5>
            <div class="d-flex gap-2">
                <a href="{{ route('ministry.payments.index') }}" class="btn btn-sm btn-outline-warning">{{ __('nacvs.pending_payments') }}</a>
                <a href="{{ route('ministry.payments.analytics') }}" class="btn btn-sm btn-outline-primary">{{ __('nacvs.payment_analytics') }}</a>
            </div>
        </div>
    </div>
    <div class="card-body">
        @if($payments->count() > 0)
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('nacvs.date') }}</th>
                        <th>{{ __('nacvs.employer') }}</th>
                        <th>{{ __('nacvs.plan') }}</th>
                        <th>{{ __('nacvs.amount') }}</th>
                        <th>{{ __('nacvs.method') }}</th>
                        <th>{{ __('nacvs.status') }}</th>
                        <th>{{ __('nacvs.verified_by') }}</th>
                        <th>{{ __('nacvs.transaction_id') }}</th>
                        <th>{{ __('nacvs.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payments as $payment)
                    <tr>
                        <td>{{ $payment->created_at->format('M d, Y') }}</td>
                        <td>{{ $payment->subscription->user->name ?? '—' }}</td>
                        <td>{{ $payment->subscription->plan->name ?? ucfirst($payment->subscription->plan_type ?? '') }}</td>
                        <td><strong>{{ $payment->formatted_amount }}</strong></td>
                        <td>{{ $payment->payment_method_label }}</td>
                        <td><span class="badge {{ $payment->status_badge_class }}">{{ __('nacvs.' . $payment->status) }}</span></td>
                        <td>
                            @if($payment->verifier)
                                {{ $payment->verifier->name }}
                            @elseif($payment->isCompleted() && $payment->payment_method === 'chapa')
                                <span class="text-muted">Chapa</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td><code>{{ $payment->transaction_id }}</code></td>
                        <td>
                            <a href="{{ route('ministry.payments.show', $payment) }}" class="btn btn-sm {{ $payment->isPending() ? 'btn-primary' : 'btn-outline-secondary' }}">
                                {{ $payment->isPending() ? __('nacvs.review') : __('nacvs.view_details') }}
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
        <p class="text-center text-muted py-5">{{ __('nacvs.no_payments_yet') }}</p>
        @endif
    </div>
</div>
@endsection
