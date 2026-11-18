@extends('layouts.nacvs')

@section('title', __('nacvs.payment_analytics'))
@section('page-title', __('nacvs.payment_analytics'))
@section('page-icon', 'trend-up')

@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('ministry.dashboard') }}">{{ __('nacvs.dashboard') }}</a></li>
<li class="breadcrumb-item"><a href="{{ route('ministry.payments.index') }}">{{ __('nacvs.pending_payments') }}</a></li>
<li class="breadcrumb-item active">{{ __('nacvs.payment_analytics') }}</li>
@endsection

@php
    $methodLabels = [
        'bank_transfer' => 'Bank Transfer',
        'telebirr'      => 'TeleBirr',
        'cbe_birr'      => 'CBE Birr',
        'mpesa'         => 'M-Pesa',
        'chapa'         => 'Chapa',
    ];
    // Last 30 days, oldest first, with zero-revenue days filled in
    $dailyLabels = [];
    $dailyValues = [];
    for ($i = 29; $i >= 0; $i--) {
        $date = \App\Support\LocalDay::today()->subDays($i);   // Ethiopian days, like the totals
        $day = $date->format('Y-m-d');
        $dailyLabels[] = $date->format('M d');
        $dailyValues[] = (float) ($statistics30['daily_revenue'][$day] ?? 0);
    }
@endphp

@section('content')
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h6 class="card-title">{{ __('nacvs.all_time_revenue') }}</h6>
                <h3 class="mb-0">{{ number_format($totalRevenue, 2) }} ETB</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h6 class="card-title">{{ __('nacvs.total_revenue_30_days') }}</h6>
                <h3 class="mb-0">{{ number_format($statistics30['total_revenue'], 2) }} ETB</h3>
                <small>{{ $statistics30['completed_count'] }} {{ __('nacvs.completed') }}</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h6 class="card-title">{{ __('nacvs.active_subscriptions') }}</h6>
                <h3 class="mb-0">{{ $activeSubscriptions }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-secondary text-white">
            <div class="card-body">
                <h6 class="card-title">{{ __('nacvs.expired_subscriptions') }}</h6>
                <h3 class="mb-0">{{ $expiredSubscriptions }}</h3>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0">{{ __('nacvs.daily_revenue_30_days') }}</h5>
            <a href="{{ route('ministry.payments.all') }}" class="btn btn-sm btn-outline-primary">{{ __('nacvs.view_all_payments') }}</a>
        </div>
    </div>
    <div class="card-body">
        <div class="chart-box">
            <canvas id="dailyRevenueChart"></canvas>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0">{{ __('nacvs.period_comparison') }}</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 table-stack">
                        <thead class="table-light">
                            <tr>
                                <th></th>
                                <th class="text-end">{{ __('nacvs.last_30_days') }}</th>
                                <th class="text-end">{{ __('nacvs.last_90_days') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td data-label="">{{ __('nacvs.revenue') }}</td>
                                <td data-label="{{ __('nacvs.last_30_days') }}" class="text-end"><strong>{{ number_format($statistics30['total_revenue'], 2) }} ETB</strong></td>
                                <td data-label="{{ __('nacvs.last_90_days') }}" class="text-end"><strong>{{ number_format($statistics90['total_revenue'], 2) }} ETB</strong></td>
                            </tr>
                            <tr>
                                <td data-label="">{{ __('nacvs.completed') }}</td>
                                <td data-label="{{ __('nacvs.last_30_days') }}" class="text-end">{{ $statistics30['completed_count'] }}</td>
                                <td data-label="{{ __('nacvs.last_90_days') }}" class="text-end">{{ $statistics90['completed_count'] }}</td>
                            </tr>
                            <tr>
                                <td data-label="">{{ __('nacvs.pending') }}</td>
                                <td data-label="{{ __('nacvs.last_30_days') }}" class="text-end">{{ $statistics30['pending_count'] }} <small class="text-muted">({{ number_format($statistics30['pending_revenue'], 2) }} ETB)</small></td>
                                <td data-label="{{ __('nacvs.last_90_days') }}" class="text-end">{{ $statistics90['pending_count'] }} <small class="text-muted">({{ number_format($statistics90['pending_revenue'], 2) }} ETB)</small></td>
                            </tr>
                            <tr>
                                <td data-label="">{{ __('nacvs.failed') }}</td>
                                <td data-label="{{ __('nacvs.last_30_days') }}" class="text-end">{{ $statistics30['failed_count'] }}</td>
                                <td data-label="{{ __('nacvs.last_90_days') }}" class="text-end">{{ $statistics90['failed_count'] }}</td>
                            </tr>
                            <tr>
                                <td data-label="">{{ __('nacvs.refunded') }}</td>
                                <td data-label="{{ __('nacvs.last_30_days') }}" class="text-end">{{ number_format($statistics30['refunded_amount'], 2) }} ETB</td>
                                <td data-label="{{ __('nacvs.last_90_days') }}" class="text-end">{{ number_format($statistics90['refunded_amount'], 2) }} ETB</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6 mb-4">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0">{{ __('nacvs.revenue_by_method') }} <small class="text-muted">({{ __('nacvs.last_90_days') }})</small></h5>
            </div>
            <div class="card-body">
                @if(count($statistics90['by_method']) > 0)
                <div class="table-responsive">
                    <table class="table table-hover mb-0 table-stack">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('nacvs.method') }}</th>
                                <th class="text-end">{{ __('nacvs.payments') }}</th>
                                <th class="text-end">{{ __('nacvs.revenue') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($statistics90['by_method'] as $method => $row)
                            <tr>
                                <td data-label="{{ __('nacvs.method') }}">{{ $methodLabels[$method] ?? ucfirst(str_replace('_', ' ', $method)) }}</td>
                                <td data-label="{{ __('nacvs.payments') }}" class="text-end">{{ $row['count'] }}</td>
                                <td data-label="{{ __('nacvs.revenue') }}" class="text-end"><strong>{{ number_format($row['amount'], 2) }} ETB</strong></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <p class="text-center text-muted py-5 mb-0">{{ __('nacvs.no_payments_yet') }}</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@vite('resources/js/charts.js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // nacvsChart comes from charts.js (loaded above)
    nacvsChart(document.getElementById('dailyRevenueChart'), (colors) => ({
        type: 'bar',
        data: {
            labels: @json($dailyLabels),
            datasets: [{
                label: 'ETB',
                data: @json($dailyValues),
                backgroundColor: colors[1],
                borderRadius: 4,
                maxBarThickness: 28,
            }],
        },
        options: {
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { callback: (v) => v.toLocaleString() + ' ETB' } },
                x: { grid: { display: false } },
            },
        },
    }));
});
</script>
@endpush
