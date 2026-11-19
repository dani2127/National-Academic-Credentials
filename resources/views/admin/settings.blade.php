@extends('layouts.nacvs')
@section('title', 'System Settings')
@section('page-title', __('System Settings'))
@section('page-icon', 'gear-six')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Admin</a></li>
    <li class="breadcrumb-item active">Settings</li>
@endsection

@section('content')
<div class="row g-4">
    <div class="col-xl-8">
        <div class="nacvs-card mb-4">
            <div class="card-header"><i class="ph-duotone ph-gear-six me-2" aria-hidden="true"></i>System Configuration</div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.settings.update') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="field-cert-prefix" class="form-label fw-semibold">Certificate Number Prefix</label>
                            <input id="field-cert-prefix" type="text" name="cert_prefix" class="form-control"
                                value="{{ $settings['cert_prefix'] ?? 'ETH' }}" maxlength="5">
                            <div class="form-text">Prefix for generated certificate numbers (e.g. ETH → ETH-2024-AAU-000001)</div>
                        </div>
                        <div class="col-md-6">
                            <label for="field-fraud-threshold" class="form-label fw-semibold">Suspicious Activity Threshold</label>
                            <input id="field-fraud-threshold" type="number" name="fraud_threshold" class="form-control" min="1" max="100"
                                value="{{ $settings['fraud_threshold'] ?? 5 }}">
                            <div class="form-text">Checks of one number within an hour before the Ministry sees a suspicious-activity lead</div>
                        </div>
                        <div class="col-md-6">
                            <label for="field-max-bulk" class="form-label fw-semibold">Max Bulk Verification Records</label>
                            <input id="field-max-bulk" type="number" name="max_bulk" class="form-control" min="10" max="5000"
                                value="{{ $settings['max_bulk'] ?? 500 }}">
                        </div>
                        <div class="col-12"><h3 class="h6 fw-bold mt-2 mb-0">Public checks (visitors without an employer account)</h3></div>
                        <div class="col-md-6">
                            <label for="field-public-checks-per-minute" class="form-label fw-semibold">Public checks per minute</label>
                            <input id="field-public-checks-per-minute" type="number" name="public_checks_per_minute" class="form-control" min="1" max="60" required
                                value="{{ $settings['public_checks_per_minute'] }}" aria-describedby="field-public-checks-per-minute-hint">
                            <div id="field-public-checks-per-minute-hint" class="form-text">Per address, for visitors without an employer account</div>
                        </div>
                        <div class="col-md-6">
                            <label for="field-public-checks-per-hour" class="form-label fw-semibold">Public checks per hour</label>
                            <input id="field-public-checks-per-hour" type="number" name="public_checks_per_hour" class="form-control" min="1" max="1000" required
                                value="{{ $settings['public_checks_per_hour'] }}">
                        </div>
                        <div class="col-md-6">
                            <label for="field-public-checks-per-day" class="form-label fw-semibold">Public checks per day</label>
                            <input id="field-public-checks-per-day" type="number" name="public_checks_per_day" class="form-control" min="1" max="10000" required
                                value="{{ $settings['public_checks_per_day'] }}">
                        </div>
                        <div class="col-md-6">
                            <label for="field-public-miss-limit" class="form-label fw-semibold">“Not found” results before a wait</label>
                            <input id="field-public-miss-limit" type="number" name="public_miss_limit" class="form-control" min="1" max="50" required
                                value="{{ $settings['public_miss_limit'] }}" aria-describedby="field-public-miss-limit-hint">
                            <div id="field-public-miss-limit-hint" class="form-text">Counted within 10 minutes</div>
                        </div>
                        <div class="col-md-6">
                            <label for="field-public-miss-wait-minutes" class="form-label fw-semibold">Wait after too many “Not found” (minutes)</label>
                            <input id="field-public-miss-wait-minutes" type="number" name="public_miss_wait_minutes" class="form-control" min="1" max="1440" required
                                value="{{ $settings['public_miss_wait_minutes'] }}">
                        </div>
                        <div class="col-md-6">
                            <label for="field-fraud-reports-per-day" class="form-label fw-semibold">Fraud reports per visitor per day</label>
                            <input id="field-fraud-reports-per-day" type="number" name="fraud_reports_per_day" class="form-control" min="1" max="100" required
                                value="{{ $settings['fraud_reports_per_day'] }}">
                        </div>
                        <div class="col-md-6">
                            <label for="system-email" class="form-label fw-semibold">System Email (From)</label>
                            <input id="system-email" type="email" class="form-control" disabled
                                value="{{ $settings['system_email'] ?? 'noreply@nacvs.gov.et' }}">
                            <div class="form-text">Set by MAIL_FROM_ADDRESS on the server.</div>
                        </div>
                        <div class="col-12">
                            <p class="form-label fw-semibold mb-2">System Maintenance Mode</p>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="maintSwitch" disabled
                                    {{ ($settings['maintenance_mode'] ?? false) ? 'checked' : '' }}>
                                <label class="form-check-label" for="maintSwitch">Maintenance mode is {{ ($settings['maintenance_mode'] ?? false) ? 'on' : 'off' }} (controlled on the server with <code>php artisan down</code> / <code>up</code>)</label>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary px-5">
                            <i class="ph-duotone ph-floppy-disk me-2" aria-hidden="true"></i>Save Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="nacvs-card mb-4">
            <div class="card-header"><i class="ph-duotone ph-info me-2" aria-hidden="true"></i>System Info</div>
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

        <div class="nacvs-card mb-4">
            <div class="card-header"><i class="ph-duotone ph-envelope-simple-open me-2" aria-hidden="true"></i>Email</div>
            <div class="card-body p-3">
                <p class="small text-muted mb-2">
                    Sending with <strong>{{ config('mail.default') }}</strong> from <strong>{{ config('mail.from.address') }}</strong>.
                </p>
                <form method="POST" action="{{ route('admin.mail.test') }}" class="d-flex flex-column gap-2">
                    @csrf
                    <label for="test-email" class="form-label small mb-0">Send a test email to</label>
                    <input type="email" id="test-email" name="email" class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email', config('mail.from.address')) }}" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <button type="submit" class="btn btn-outline-primary w-100">
                        <i class="ph-duotone ph-paper-plane-tilt me-2" aria-hidden="true"></i>Send test email
                    </button>
                </form>
            </div>
        </div>

        <div class="nacvs-card">
            <div class="card-header"><i class="ph-duotone ph-arrow-clockwise me-2" aria-hidden="true"></i>Maintenance</div>
            <div class="card-body d-flex flex-column gap-2">
                <form method="POST" action="{{ route('admin.cache.clear') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary w-100">
                        <i class="ph-duotone ph-trash me-2" aria-hidden="true"></i>Clear All Caches
                    </button>
                </form>
                <a href="{{ route('auditor.logs') }}" class="btn btn-outline-info w-100">
                    <i class="ph-duotone ph-notepad me-2" aria-hidden="true"></i>View Audit Logs
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
