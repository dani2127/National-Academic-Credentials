@extends('layouts.nacvs')
@section('title', 'Verify a Credential')
@section('page-title', __('Credential Verification'))
@section('page-icon', 'magnifying-glass')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Verify</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="nacvs-card mb-4">
            <div class="card-header"><i class="ph-duotone ph-magnifying-glass me-2 text-primary" aria-hidden="true"></i>Single Certificate Lookup</div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('public.verify.search') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="field-certificate-number" class="form-label fw-semibold">Certificate Number or Fayda National ID</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-white"><i class="ph-duotone ph-barcode text-primary" aria-hidden="true"></i></span>
                            <input id="field-certificate-number" type="text" name="certificate_number" class="form-control"
                                placeholder="e.g. ETH-2024-AAU-000123" required>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="ph-duotone ph-magnifying-glass me-1" aria-hidden="true"></i>Verify
                            </button>
                        </div>
                    </div>
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif
                </form>
            </div>
        </div>

        <div class="nacvs-card">
            <div class="card-header"><i class="ph-duotone ph-file-xls me-2 text-success" aria-hidden="true"></i>Bulk Verification (Excel Upload)</div>
            <div class="card-body p-4">
                <p class="text-muted mb-3">Upload an Excel file with certificate numbers in column A. Results will be emailed to you.</p>
                <form method="POST" action="{{ route('employer.verify.bulk') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label for="field-file" class="form-label fw-semibold">Excel / CSV File</label>
                        <input id="field-file" type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                        <div class="form-text">Max 500 rows, max 5MB. Column A = Certificate Numbers.</div>
                    </div>
                    <button type="submit" class="btn btn-success w-100">
                        <i class="ph-duotone ph-cloud-arrow-up me-2" aria-hidden="true"></i>Upload &amp; Process
                    </button>
                </form>
                @if(session('success'))
                    <div class="alert alert-success mt-3">{{ session('success') }}</div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="nacvs-card">
            <div class="card-header"><i class="ph-duotone ph-clock-counter-clockwise me-2" aria-hidden="true"></i>Recent Verifications (This Session)</div>
            <div class="card-body p-0">
                @if($recentVerifications->count())
                    <ul class="list-group list-group-flush">
                        @foreach($recentVerifications as $v)
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                            <div>
                                <div class="fw-semibold fs-sm">{{ $v->graduate?->full_name ?? 'Unknown' }}</div>
                                <code class="text-muted fs-2xs">{{ $v->search_query }}</code>
                            </div>
                            <span class="badge rounded-pill {{ $v->result === 'verified' ? 'bg-success' : 'bg-danger' }}">
                                {{ ucfirst(str_replace('_', ' ', $v->result)) }}
                            </span>
                        </li>
                        @endforeach
                    </ul>
                @else
                    <div class="text-center py-5 text-muted">
                        <i class="ph-duotone ph-clock fs-1 d-block mb-2 opacity-25" aria-hidden="true"></i>
                        No verifications yet.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
