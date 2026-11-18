@extends('layouts.nacvs')
@section('title', __('Analytics'))
@section('page-title', __('National credential analytics'))
@section('page-icon', 'chart-line')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('ministry.dashboard') }}">{{ __('Ministry') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Analytics') }}</li>
@endsection

@section('content')
{{-- The four facts people ask first --}}
<div class="row g-4 mb-4">
    <div class="col-6 col-xl-3">
        <x-stat-card icon="seal-check" tone="success" :value="number_format($stats['in_register'])" label="Verified credentials in the register" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card icon="hourglass-medium" tone="warning" :value="number_format($stats['waiting'])" label="Waiting for Ministry approval" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card icon="magnifying-glass" tone="primary" :value="number_format($stats['lookups'])" label="Verification lookups, last 30 days" />
    </div>
    <div class="col-6 col-xl-3">
        <x-stat-card icon="buildings" tone="info" :value="number_format($stats['universities'])" label="Registered universities" />
    </div>
</div>

{{-- Main chart: how often credentials are checked, every day of the last 30 --}}
<section class="nacvs-card mb-4" aria-labelledby="lookups-title">
    <div class="card-header analytics-head">
        <h2 class="h6 mb-0" id="lookups-title"><i class="ph-duotone ph-magnifying-glass me-2" aria-hidden="true"></i>{{ __('Verification lookups per day') }}</h2>
        <span class="analytics-sub">{{ __('Last 30 days · today highlighted') }}</span>
    </div>
    <div class="card-body">
        @if($stats['lookups'] === 0)
            <p class="analytics-empty">{{ __('No credentials were looked up in the last 30 days') }}</p>
        @else
            <div class="chart-box"><canvas id="lookupsChart" role="img" aria-label="{{ __('Bar chart of verification lookups per day for the last 30 days; the table below has the same numbers') }}"></canvas></div>
            <details class="analytics-table mt-3">
                <summary>{{ __('Show as a table') }}</summary>
                <table class="table table-sm mb-0">
                    <thead><tr><th scope="col">{{ __('Day') }}</th><th scope="col" class="text-end">{{ __('Lookups') }}</th></tr></thead>
                    <tbody>
                        @foreach($daily->reverse() as $d)
                            <tr><td>{{ $d['label'] }}</td><td class="text-end font-tabular">{{ $d['count'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        @endif
    </div>
</section>

<div class="row g-4">
    {{-- Where every credential is in the approval process --}}
    <div class="col-xl-6">
        <section class="nacvs-card h-100" aria-labelledby="pipeline-title">
            <div class="card-header analytics-head">
                <h2 class="h6 mb-0" id="pipeline-title"><i class="ph-duotone ph-list-checks me-2" aria-hidden="true"></i>{{ __('Approval pipeline') }}</h2>
                <span class="analytics-sub">{{ __('All credentials, by step') }}</span>
            </div>
            <div class="card-body">
                @php $pipeMax = max(1, collect($pipeline)->max('count'), collect($stopped)->max('count')); @endphp
                <ol class="pipeline list-unstyled mb-0">
                    @foreach($pipeline as $step)
                    <li class="pipeline-row pipeline-row--{{ $step['tone'] }}">
                        <span class="pipeline-step" aria-hidden="true">{{ $loop->iteration }}</span>
                        <span class="pipeline-label">{{ $step['label'] }}</span>
                        <span class="pipeline-bar"><span style="--w: {{ $step['count'] ? max(2, round($step['count'] / $pipeMax * 100)) : 0 }}%"></span></span>
                        <span class="pipeline-count">{{ number_format($step['count']) }}</span>
                    </li>
                    @endforeach
                </ol>
                <ul class="pipeline pipeline--stopped list-unstyled mb-0">
                    @foreach($stopped as $row)
                    <li class="pipeline-row pipeline-row--stopped">
                        <span class="pipeline-step" aria-hidden="true"><i class="ph-duotone ph-x"></i></span>
                        <span class="pipeline-label">{{ $row['label'] }}</span>
                        <span class="pipeline-bar"><span style="--w: {{ $row['count'] ? max(2, round($row['count'] / $pipeMax * 100)) : 0 }}%"></span></span>
                        <span class="pipeline-count">{{ number_format($row['count']) }}</span>
                    </li>
                    @endforeach
                </ul>
            </div>
        </section>
    </div>

    {{-- Universities by number of records --}}
    <div class="col-xl-6">
        <section class="nacvs-card h-100" aria-labelledby="universities-title">
            <div class="card-header analytics-head">
                <h2 class="h6 mb-0" id="universities-title"><i class="ph-duotone ph-buildings me-2" aria-hidden="true"></i>{{ __('Universities by records') }}</h2>
                <span class="analytics-sub"><span class="uni-key uni-key--done" aria-hidden="true"></span>{{ __('Verified') }} <span class="uni-key" aria-hidden="true"></span>{{ __('In progress') }}</span>
            </div>
            <div class="card-body">
                @if($universities->isEmpty())
                    <p class="analytics-empty">{{ __('No university has sent records yet') }}</p>
                @else
                    @php $uniMax = max(1, $universities->max('graduates_count')); @endphp
                    <ol class="uni-list list-unstyled mb-0">
                        @foreach($universities as $u)
                        @php
                            $width = $u->graduates_count ? max(2, round($u->graduates_count / $uniMax * 100)) : 0;
                            // Share verified: floor, so 99.6% never reads as a finished 100%
                            $verifiedPct = $u->graduates_count ? (int) floor($u->verified_count / $u->graduates_count * 100) : 0;
                        @endphp
                        <li>
                            <span class="uni-rank">{{ $loop->iteration }}</span>
                            <span class="uni-name" title="{{ $u->name }}">{{ $u->short_name ?: $u->name }}</span>
                            {{-- Bar length = records sent; the darker part = the share already verified --}}
                            <span class="pipeline-bar uni-bar" title="{{ __(':verified of :total verified', ['verified' => number_format($u->verified_count), 'total' => number_format($u->graduates_count)]) }}">
                                <span style="--w: {{ $width }}%"><span class="uni-bar-done" style="--v: {{ $verifiedPct }}%"></span></span>
                            </span>
                            <span class="uni-count">
                                <strong>{{ trans_choice('{1} :count record|[0,*] :count records', $u->graduates_count, ['count' => number_format($u->graduates_count)]) }}</strong>
                                <small>{{ __(':percent% verified', ['percent' => $verifiedPct]) }}</small>
                            </span>
                        </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </section>
    </div>

    {{-- Records sent in by the universities per month --}}
    <div class="col-12">
        <section class="nacvs-card" aria-labelledby="monthly-title">
            <div class="card-header analytics-head">
                <h2 class="h6 mb-0" id="monthly-title"><i class="ph-duotone ph-chart-bar me-2" aria-hidden="true"></i>{{ __('Records sent in per month') }}</h2>
                <span class="analytics-sub">{{ __('Last 12 months · this month highlighted') }}</span>
            </div>
            <div class="card-body">
                @if($monthly->sum('count') === 0)
                    <p class="analytics-empty">{{ __('No records were sent in the last 12 months') }}</p>
                @else
                    <div class="chart-box chart-box--sm"><canvas id="monthlyChart" role="img" aria-label="{{ __('Bar chart of records sent in per month for the last 12 months') }}: {{ $monthly->map(fn ($m) => $m['title'].' '.$m['count'])->implode(', ') }}"></canvas></div>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
@vite('resources/js/charts.js')
<script>
// nacvsChart comes from charts.js (loaded above), which has run by DOMContentLoaded.
// One colour per chart; only "today" / "this month" stands out, in gold.
document.addEventListener('DOMContentLoaded', () => {
    const daily = @json($daily->values());
    const monthly = @json($monthly->values());
    const gold = getComputedStyle(document.documentElement).getPropertyValue('--nacvs-gold').trim() || '#f1c40f';

    const bars = (canvas, rows, tooltipTitle) => nacvsChart(canvas, (colors) => ({
        type: 'bar',
        data: {
            labels: rows.map(r => r.label),
            datasets: [{
                data: rows.map(r => r.count),
                backgroundColor: rows.map((_, i) => i === rows.length - 1 ? gold : colors[0]),
                borderRadius: 3,
                maxBarThickness: 32,
            }],
        },
        options: {
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { title: (items) => tooltipTitle(rows[items[0].dataIndex]) } },
            },
            scales: {
                x: { grid: { display: false }, ticks: { autoSkip: true, maxRotation: 0 } },
                y: { beginAtZero: true, ticks: { precision: 0 } },
            },
        },
    }));

    bars(document.getElementById('lookupsChart'), daily, (r) => r.date);
    bars(document.getElementById('monthlyChart'), monthly, (r) => r.title);
});
</script>
@endpush
