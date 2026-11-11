@extends('layouts.nacvs')
@section('title', 'Analytics')
@section('page-title', __('National Credential Analytics'))
@section('page-icon', 'chart-line')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('ministry.dashboard') }}">Ministry</a></li>
    <li class="breadcrumb-item active">Analytics</li>
@endsection

@section('content')
<div class="row g-4 mb-4">
    <div class="col-xl-6">
        <div class="nacvs-card h-100">
            <div class="card-header"><h2 class="h6"><i class="ph-duotone ph-chart-pie me-2 text-primary" aria-hidden="true"></i>Credentials by Status</h2></div>
            <div class="card-body">
                <div class="chart-box"><canvas id="statusChart" role="img" aria-label="Credentials by status chart"></canvas></div>
            </div>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="nacvs-card h-100">
            <div class="card-header"><h2 class="h6"><i class="ph-duotone ph-chart-bar me-2 text-success" aria-hidden="true"></i>Top 10 Institutions by Volume</h2></div>
            <div class="card-body">
                <div class="chart-box"><canvas id="institutionChart" role="img" aria-label="Top institutions by volume chart"></canvas></div>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="nacvs-card">
            <div class="card-header"><h2 class="h6"><i class="ph-duotone ph-chart-line-up me-2 text-info" aria-hidden="true"></i>Monthly Credential Submissions ({{ now()->year }})</h2></div>
            <div class="card-body">
                <div class="chart-box chart-box--sm"><canvas id="monthlyChart" role="img" aria-label="Monthly credential submissions chart"></canvas></div>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="nacvs-card">
            <div class="card-header"><h2 class="h6"><i class="ph-duotone ph-magnifying-glass me-2 text-warning" aria-hidden="true"></i>Daily Verification Lookups (Last 30 Days)</h2></div>
            <div class="card-body">
                <div class="chart-box chart-box--sm"><canvas id="verifyChart" role="img" aria-label="Daily verification lookups chart"></canvas></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@vite('resources/js/charts.js')
<script>
// nacvsChart comes from charts.js (loaded above), which has run by DOMContentLoaded
document.addEventListener('DOMContentLoaded', async () => {
    const res  = await fetch('{{ route("ministry.analytics.data") }}');
    const data = await res.json();

    const MONTHS = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    const STATUS_LABELS = @json(\App\Models\Graduate::STATUSES);

    // Status doughnut
    const statusKeys = Object.keys(data.by_status);
    nacvsChart(document.getElementById('statusChart'), (colors) => ({
        type: 'doughnut',
        data: {
            labels: statusKeys.map(k => STATUS_LABELS[k] ?? k),
            datasets: [{ data: Object.values(data.by_status), backgroundColor: colors, borderWidth: 0 }]
        },
        options: { cutout: '60%', plugins: { legend: { position: 'bottom' } } }
    }));

    // Institution bar
    nacvsChart(document.getElementById('institutionChart'), (colors) => ({
        type: 'bar',
        data: {
            labels: data.by_institution.map(i => i.name),
            datasets: [{ label: 'Graduates', data: data.by_institution.map(i => i.count),
                backgroundColor: colors[0], borderRadius: 6, maxBarThickness: 36 }]
        },
        options: { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
    }));

    // Monthly line
    const monthlyArr = MONTHS.map((_, i) => data.monthly[i+1] || 0);
    nacvsChart(document.getElementById('monthlyChart'), (colors, alpha) => ({
        type: 'line',
        data: {
            labels: MONTHS,
            datasets: [{ label: 'Submissions', data: monthlyArr, borderColor: colors[0],
                backgroundColor: alpha(colors[0], .1), fill: true, tension: 0.4, pointRadius: 4 }]
        },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    }));

    // Verification lookups
    const vKeys = Object.keys(data.verifications_daily).sort();
    nacvsChart(document.getElementById('verifyChart'), (colors) => ({
        type: 'bar',
        data: {
            labels: vKeys,
            datasets: [{ label: 'Lookups', data: vKeys.map(k => data.verifications_daily[k]),
                backgroundColor: colors[2], borderRadius: 4, maxBarThickness: 28 }]
        },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    }));
});
</script>
@endpush
