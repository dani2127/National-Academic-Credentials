@extends('layouts.nacvs')
@section('title', 'Analytics')
@section('page-title', '📊 National Credential Analytics')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('ministry.dashboard') }}">Ministry</a></li>
    <li class="breadcrumb-item active">Analytics</li>
@endsection

@push('styles')
<style>
    .chart-card { background:#fff; border-radius:12px; padding:24px; box-shadow:0 1px 4px rgba(0,0,0,.07); }
</style>
@endpush

@section('content')
<div class="row g-4 mb-4">
    <div class="col-xl-6">
        <div class="chart-card">
            <h6 class="fw-700 mb-3"><i class="bi bi-pie-chart me-2 text-primary"></i>Credentials by Status</h6>
            <canvas id="statusChart" height="250"></canvas>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="chart-card">
            <h6 class="fw-700 mb-3"><i class="bi bi-bar-chart me-2 text-success"></i>Top 10 Institutions by Volume</h6>
            <canvas id="institutionChart" height="250"></canvas>
        </div>
    </div>
    <div class="col-12">
        <div class="chart-card">
            <h6 class="fw-700 mb-3"><i class="bi bi-graph-up me-2 text-info"></i>Monthly Credential Submissions ({{ now()->year }})</h6>
            <canvas id="monthlyChart" height="100"></canvas>
        </div>
    </div>
    <div class="col-12">
        <div class="chart-card">
            <h6 class="fw-700 mb-3"><i class="bi bi-search me-2 text-warning"></i>Daily Verification Lookups (Last 30 Days)</h6>
            <canvas id="verifyChart" height="100"></canvas>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@vite('resources/js/charts.js')
<script>
async function loadCharts() {
    const res  = await fetch('{{ route("ministry.analytics.data") }}');
    const data = await res.json();

    const MONTHS = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    const COLORS  = ['#0a3d62','#27ae60','#e74c3c','#f39c12','#8e44ad','#2980b9'];

    // Status pie
    const statusKeys = Object.keys(data.by_status);
    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: {
            labels: statusKeys.map(k => k.replace(/_/g,' ').replace(/\b\w/g,c=>c.toUpperCase())),
            datasets: [{ data: Object.values(data.by_status), backgroundColor: COLORS, borderWidth: 0 }]
        },
        options: { plugins: { legend: { position: 'right' } }, cutout: '60%' }
    });

    // Institution bar
    new Chart(document.getElementById('institutionChart'), {
        type: 'bar',
        data: {
            labels: data.by_institution.map(i => i.name),
            datasets: [{ label: 'Graduates', data: data.by_institution.map(i => i.count),
                backgroundColor: '#0a3d62', borderRadius: 6 }]
        },
        options: { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true } } }
    });

    // Monthly line
    const monthlyArr = MONTHS.map((_, i) => data.monthly[i+1] || 0);
    new Chart(document.getElementById('monthlyChart'), {
        type: 'line',
        data: {
            labels: MONTHS,
            datasets: [{ label: 'Submissions', data: monthlyArr, borderColor: '#0a3d62',
                backgroundColor: 'rgba(10,61,98,.08)', fill: true, tension: 0.4, pointRadius: 5 }]
        },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });

    // Verifications line
    const vKeys = Object.keys(data.verifications_daily).sort();
    new Chart(document.getElementById('verifyChart'), {
        type: 'bar',
        data: {
            labels: vKeys,
            datasets: [{ label: 'Lookups', data: vKeys.map(k => data.verifications_daily[k]),
                backgroundColor: '#f1c40f', borderRadius: 4 }]
        },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
}
document.addEventListener('DOMContentLoaded', loadCharts); // Chart comes from charts.js, loaded just above
</script>
@endpush
