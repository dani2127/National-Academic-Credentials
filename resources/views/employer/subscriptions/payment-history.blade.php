@extends('layouts.nacvs')

@section('title', __('nacvs.payment_history'))
@section('page-title', __('nacvs.payment_history'))

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">{{ __('nacvs.dashboard') }}</a></li>
<li class="breadcrumb-item"><a href="{{ route('employer.subscriptions.index') }}">{{ __('nacvs.subscriptions') }}</a></li>
<li class="breadcrumb-item active">{{ __('nacvs.payment_history') }}</li>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        @if($payments->count() > 0)
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('nacvs.date') }}</th>
                        <th>{{ __('nacvs.transaction_id') }}</th>
                        <th>{{ __('nacvs.amount') }}</th>
                        <th>{{ __('nacvs.method') }}</th>
                        <th>{{ __('nacvs.status') }}</th>
                        <th>{{ __('nacvs.verified_at') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payments as $payment)
                    <tr>
                        <td>{{ $payment->created_at->format('M d, Y H:i') }}</td>
                        <td><code>{{ $payment->transaction_id }}</code></td>
                        <td><strong>{{ $payment->formatted_amount }}</strong></td>
                        <td>{{ $payment->payment_method_label }}</td>
                        <td><span class="badge {{ $payment->status_badge_class }}">{{ $payment->status_label }}</span></td>
                        <td>{{ $payment->verified_at ? $payment->verified_at->format('M d, Y') : '—' }}</td>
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
