@extends('layouts.nacvs')
@section('title', 'Employer Verification Portal')
@section('page-title', __('Credential Verification Portal'))
@section('page-icon', 'magnifying-glass')
@section('breadcrumb')
    <li class="breadcrumb-item active">Employer Dashboard</li>
@endsection

@section('content')
<!-- Subscription Status Banner -->
@if(isset($subscriptionAnalytics) && $subscriptionAnalytics['has_subscription'])
<div class="alert alert-{{ $subscriptionAnalytics['days_remaining'] <= 7 ? 'warning' : 'success' }} mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <strong>{{ __('nacvs.active_subscription') }}:</strong> {{ $subscriptionAnalytics['plan_name'] }}
            | <strong>{{ __('nacvs.quota') }}:</strong> {{ $subscriptionAnalytics['quota_remaining'] }} / {{ $subscriptionAnalytics['quota_total'] }} {{ __('nacvs.remaining') }}
            | <strong>{{ __('nacvs.expires') }}:</strong> {{ $subscriptionAnalytics['expires_at']->format('M d, Y') }}
        </div>
        <a href="{{ route('employer.subscriptions.current') }}" class="btn btn-sm btn-light">{{ __('nacvs.manage') }}</a>
    </div>
</div>
@else
<div class="alert alert-info mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <strong>{{ __('nacvs.no_active_subscription') }}</strong> — {{ __('nacvs.subscribe_to_access_features') }}
        </div>
        <a href="{{ route('employer.subscriptions.index') }}" class="btn btn-sm btn-primary">{{ __('nacvs.view_plans') }}</a>
    </div>
</div>
@endif

<div class="row g-4">
    {{-- Quick Single Verify --}}
    <div class="col-xl-7">
        <div class="nacvs-card">
            <div class="card-header"><i class="ph-duotone ph-magnifying-glass me-2" aria-hidden="true"></i>Instant Credential Verification</div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('public.verify.search') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="field-search-type" class="form-label fw-semibold">Search By</label>
                            <select id="field-search-type" name="search_type" class="form-select">
                                <option value="certificate_number">Certificate Number</option>
                                <option value="fayda_id">Fayda National ID</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label for="field-search-query" class="form-label fw-semibold">Search Query</label>
                            <div class="input-group">
                                <input id="field-search-query" type="text" name="search_query" class="form-control form-control-lg"
                                    placeholder="e.g. ETH-2024-AAU-000001" required>
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="ph-duotone ph-magnifying-glass me-1" aria-hidden="true"></i> Verify
                                </button>
                            </div>
                        </div>
                        <div class="col-12">
                            <input type="text" name="verifier_name" class="form-control" placeholder="Your Name / Organization (optional)">
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Bulk Upload --}}
        <div class="nacvs-card mt-4">
            <div class="card-header"><i class="ph-duotone ph-file-xls me-2" aria-hidden="true"></i>Bulk Verification (Excel Upload)</div>
            <div class="card-body">
                <p class="text-muted small">Upload an Excel file with certificate numbers to verify multiple credentials at once. Max 500 records.</p>
                <form method="POST" action="{{ route('employer.verify.bulk') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="input-group">
                        <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                        <button type="submit" class="btn btn-success"><i class="ph-duotone ph-upload-simple me-1" aria-hidden="true"></i>Upload</button>
                    </div>
                    <div class="form-text mt-2">
                        <a href="{{ asset('templates/nacvs-bulk-verification-template.xlsx') }}" class="text-primary" download><i class="ph-duotone ph-download-simple me-1" aria-hidden="true"></i>Download template</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Verification History + Info --}}
    <div class="col-xl-5">
        <div class="nacvs-banner mb-4">
            <div class="card-body p-4 text-white">
                <h5 class="fw-bold mb-2"><i class="ph-duotone ph-shield-check me-2" aria-hidden="true"></i>Why NACVS?</h5>
                <ul class="small mb-0">
                    <li class="mb-1"><i class="ph-duotone ph-check-circle text-success me-2" aria-hidden="true"></i>Real-time verification from the national database</li>
                    <li class="mb-1"><i class="ph-duotone ph-check-circle text-success me-2" aria-hidden="true"></i>Tamper-proof QR codes on every certificate</li>
                    <li class="mb-1"><i class="ph-duotone ph-check-circle text-success me-2" aria-hidden="true"></i>Covers all registered Ethiopian universities</li>
                    <li class="mb-1"><i class="ph-duotone ph-check-circle text-success me-2" aria-hidden="true"></i>Bulk verification for HR teams</li>
                    <li><i class="ph-duotone ph-check-circle text-success me-2" aria-hidden="true"></i>All searches are logged for audit</li>
                </ul>
            </div>
        </div>

        @if($history->count())
        <div class="nacvs-card">
            <div class="card-header"><i class="ph-duotone ph-clock-counter-clockwise me-2" aria-hidden="true"></i>Recent Bulk Jobs</div>
            <div class="list-group list-group-flush">
                @foreach($history as $job)
                <div class="list-group-item">
                    <div class="d-flex justify-content-between">
                        <div class="fw-semibold small">{{ $job->original_filename }}</div>
                        <span class="badge bg-{{ $job->status === 'completed' ? 'success' : 'warning' }}">{{ $job->status }}</span>
                    </div>
                    <small class="text-muted">{{ $job->total_records }} records · {{ $job->created_at->diffForHumans() }}</small>
                </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
