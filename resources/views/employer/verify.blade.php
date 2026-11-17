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
                {{-- Same fields as the public Verify page (VerificationController::search); each lookup uses one check from the plan --}}
                <form method="POST" action="{{ route('public.verify.search') }}">
                    @csrf
                    <input type="hidden" name="verifier_name" value="{{ auth()->user()->employerProfile?->organization_name }}">
                    <div class="mb-3">
                        <label for="search_type" class="form-label fw-semibold">{{ __('Search by') }}</label>
                        <select id="search_type" name="search_type" class="form-select">
                            <option value="certificate_number" @selected(old('search_type') !== 'fayda_id')>{{ __('Certificate Number') }}</option>
                            @if(auth()->user()->canLookupByFayda())
                                <option value="fayda_id" @selected(old('search_type') === 'fayda_id')>{{ __('Fayda National ID') }}</option>
                            @endif
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="search_query" class="form-label fw-semibold">{{ __('Certificate number or Fayda ID') }}</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-white"><i class="ph-duotone ph-barcode text-primary" aria-hidden="true"></i></span>
                            <input id="search_query" type="text" name="search_query" value="{{ old('search_query') }}" minlength="3" maxlength="100"
                                class="form-control @error('search_query') is-invalid @enderror" placeholder="ETH-2024-AAU-000123" required>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="ph-duotone ph-magnifying-glass me-1" aria-hidden="true"></i>{{ __('Verify') }}
                            </button>
                        </div>
                        <div class="form-text">{{ __('Each lookup uses one verification from your plan.') }}</div>
                    </div>
                    @if($errors->has('search_query') || $errors->has('search_type'))
                        <div class="alert alert-danger">{{ $errors->first('search_query') ?: $errors->first('search_type') }}</div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif
                </form>
            </div>
        </div>

        <div class="nacvs-card">
            <div class="card-header"><i class="ph-duotone ph-file-xls me-2 text-success" aria-hidden="true"></i>Bulk Verification (Excel Upload)</div>
            <div class="card-body p-4">
                <p class="text-muted mb-3">{{ __('Upload an Excel file with a header row, then one certificate number per row in a column named "Certificate Number" (or a "Fayda ID" column). Results appear under Bulk History within a minute or two.') }}</p>
                <form method="POST" action="{{ route('employer.verify.bulk') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label for="field-file" class="form-label fw-semibold">{{ __('Excel file') }}</label>
                        <input id="field-file" type="file" name="file" class="form-control @error('file') is-invalid @enderror" accept=".xlsx,.xls" required>
                        <div class="form-text">{{ __('Up to :max rows and 5 MB. Each row uses one verification from your plan.', ['max' => app(\App\Services\SystemSettings::class)->int('max_bulk_records')]) }}</div>
                        @error('file')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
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
