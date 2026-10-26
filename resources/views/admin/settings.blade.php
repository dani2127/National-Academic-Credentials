@extends('layouts.nacvs')
@section('title', 'System Settings')
@section('page-title', '⚙️ System Settings')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Admin</a></li>
    <li class="breadcrumb-item active">Settings</li>
@endsection

@section('content')
<div class="row g-4">
    <div class="col-xl-8">
        <div class="nacvs-card mb-4">
            <div class="card-header"><i class="bi bi-gear me-2"></i>System Configuration</div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.settings.update') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-600">Certificate Number Prefix</label>
                            <input type="text" name="cert_prefix" class="form-control"
                                value="{{ $settings['cert_prefix'] ?? 'ETH' }}" maxlength="5">
                            <div class="form-text">Prefix for generated certificate numbers (e.g. ETH → ETH-2024-AAU-000001)</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600">Fraud Detection Threshold</label>
                            <input type="number" name="fraud_threshold" class="form-control" min="1" max="100"
                                value="{{ $settings['fraud_threshold'] ?? 5 }}">
                            <div class="form-text">Number of lookups per certificate per hour to trigger a fraud flag</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600">Max Bulk Verification Records</label>
                            <input type="number" name="max_bulk" class="form-control" min="10" max="5000"
                                value="{{ $settings['max_bulk'] ?? 500 }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600">System Email (From)</label>
                            <input type="email" class="form-control" disabled
                                value="{{ $settings['system_email'] ?? 'noreply@nacvs.gov.et' }}">
                            <div class="form-text">Set by MAIL_FROM_ADDRESS on the server.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-600">System Maintenance Mode</label>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="maintSwitch" disabled
                                    {{ ($settings['maintenance_mode'] ?? false) ? 'checked' : '' }}>
                                <label class="form-check-label" for="maintSwitch">Maintenance mode is {{ ($settings['maintenance_mode'] ?? false) ? 'on' : 'off' }} (controlled on the server with <code>php artisan down</code> / <code>up</code>)</label>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary px-5">
                            <i class="bi bi-save me-2"></i>Save Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="nacvs-card mb-4">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>System Info</div>
            <div class="card-body p-3">
                <dl class="row small mb-0">
                    <dt class="col-6 text-muted">PHP Version</dt>
                    <dd class="col-6">{{ phpversion() }}</dd>
                    <dt class="col-6 text-muted">Laravel Version</dt>
                    <dd class="col-6">{{ app()->version() }}</dd>
                    <dt class="col-6 text-muted">Environment</dt>
                    <dd class="col-6"><span class="badge bg-{{ app()->environment('production') ? 'success' : 'warning' }}">{{ app()->environment() }}</span></dd>
                    <dt class="col-6 text-muted">Debug Mode</dt>
                    <dd class="col-6">
                        <span class="badge {{ config('app.debug') ? 'bg-danger' : 'bg-success' }}">
                            {{ config('app.debug') ? 'ON' : 'OFF' }}
                        </span>
                    </dd>
                    <dt class="col-6 text-muted">Database</dt>
                    <dd class="col-6">{{ config('database.default') }}</dd>
                </dl>
            </div>
        </div>

        <div class="nacvs-card">
            <div class="card-header"><i class="bi bi-arrow-clockwise me-2"></i>Maintenance</div>
            <div class="card-body d-flex flex-column gap-2">
                <form method="POST" action="{{ route('admin.cache.clear') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary w-100">
                        <i class="bi bi-trash me-2"></i>Clear All Caches
                    </button>
                </form>
                <a href="{{ route('auditor.logs') }}" class="btn btn-outline-info w-100">
                    <i class="bi bi-journal-text me-2"></i>View Audit Logs
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
