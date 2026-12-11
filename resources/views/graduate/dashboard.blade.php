@extends('layouts.nacvs')
@section('title', 'My Credential')
@section('page-title', __('Graduate Self-Service Portal'))
@section('page-icon', 'graduation-cap')
@section('breadcrumb')
    <li class="breadcrumb-item active">My Dashboard</li>
@endsection

@section('content')
@if(!$graduate)
{{-- No record found --}}
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="nacvs-card text-center p-5">
            <div class="mb-3 fs-1 opacity-25"><i class="ph-duotone ph-graduation-cap ms-1" aria-hidden="true"></i></div>
            <h5 class="fw-bold">No Credential Found</h5>
            <p class="text-muted">Your Fayda National ID or email has not been linked to a graduate record yet.</p>
            <p class="text-muted small">Please contact your university registrar to submit your credential.</p>
            <a href="{{ route('public.verify') }}" class="btn btn-outline-primary mt-2">
                <i class="ph-duotone ph-magnifying-glass me-2" aria-hidden="true"></i>Check via Public Verification
            </a>
        </div>
    </div>
</div>
@else

{{-- Status Banner --}}
@if($graduate->status === 'moe_approved')
<div class="alert alert-success d-flex align-items-center gap-3 mb-4 p-4 rounded-3">
    <i class="ph-duotone ph-seal-check fs-2" aria-hidden="true"></i>
    <div>
        <div class="fw-bold fs-5">Your credential is VERIFIED <i class="ph-duotone ph-check-circle text-success ms-1" aria-hidden="true"></i></div>
        <div class="small">Certificate No: <strong>{{ $graduate->certificate_number }}</strong> · Issued {{ $graduate->moe_approved_at?->format('d F Y') }}</div>
    </div>
    <div class="ms-auto d-flex gap-2">
        @if($graduate->hasPdf())
        <a href="{{ route('graduate.credential.pdf') }}" class="btn btn-success"><i class="ph-duotone ph-download-simple me-1" aria-hidden="true"></i>PDF</a>
        @endif
        <a href="{{ route('graduate.credential.qr') }}" class="btn btn-outline-success"><i class="ph-duotone ph-qr-code me-1" aria-hidden="true"></i>QR</a>
    </div>
</div>
@elseif($graduate->status === 'pending')
<div class="alert alert-warning mb-4 rounded-3">
    <i class="ph-duotone ph-hourglass-medium me-2" aria-hidden="true"></i><strong>Awaiting HEI Review</strong> — Your record has been submitted and is pending approval from your institution.
</div>
@elseif($graduate->status === \App\Models\Graduate::STATUS_DEAN_APPROVED)
<div class="alert alert-info mb-4 rounded-3">
    <i class="ph-duotone ph-paper-plane-tilt me-2" aria-hidden="true"></i><strong>Approved by Dean</strong> — Your record is now with the Vice President for review.
</div>
@elseif($graduate->status === \App\Models\Graduate::STATUS_VP_APPROVED)
<div class="alert alert-info mb-4 rounded-3">
    <i class="ph-duotone ph-paper-plane-tilt me-2" aria-hidden="true"></i><strong>Approved by your institution</strong> — Your credential has been forwarded to the Ministry of Education for final verification.
</div>
@elseif(in_array($graduate->status, \App\Models\Graduate::REJECTED_STATUSES))
<div class="alert alert-danger mb-4 rounded-3">
    <i class="ph-duotone ph-x-circle me-2" aria-hidden="true"></i><strong>{{ $graduate->status_label }}</strong> — Reason: {{ $graduate->remarks }}
    <a href="{{ route('graduate.errors.create') }}" class="btn btn-sm btn-danger ms-3">Report Error</a>
</div>
@endif

<div class="row g-4">
    {{-- Credential card --}}
    <div class="col-xl-7">
        <div class="nacvs-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="ph-duotone ph-medal me-2" aria-hidden="true"></i>Credential Details</span>
                <x-status-badge :for="$graduate" class="badge-status" />
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4 text-muted">Full Name</dt>
                    <dd class="col-sm-8 fw-semibold">{{ $graduate->full_name }}</dd>

                    <dt class="col-sm-4 text-muted">Institution</dt>
                    <dd class="col-sm-8">{{ $graduate->institution?->name }}</dd>

                    <dt class="col-sm-4 text-muted">Program</dt>
                    <dd class="col-sm-8">{{ $graduate->program_name }}</dd>

                    <dt class="col-sm-4 text-muted">Field of Study</dt>
                    <dd class="col-sm-8">{{ $graduate->field_of_study }}</dd>

                    <dt class="col-sm-4 text-muted">Degree</dt>
                    <dd class="col-sm-8"><span class="badge bg-primary">{{ $graduate->degree_type }}</span></dd>

                    <dt class="col-sm-4 text-muted">Graduation Year</dt>
                    <dd class="col-sm-8">{{ $graduate->graduation_year }}</dd>

                    @if($graduate->cgpa)
                    <dt class="col-sm-4 text-muted">CGPA</dt>
                    <dd class="col-sm-8"><strong>{{ $graduate->cgpa }}</strong> / 4.00</dd>
                    @endif

                    @if($graduate->certificate_number)
                    <dt class="col-sm-4 text-muted">Certificate No.</dt>
                    <dd class="col-sm-8">
                        <code class="bg-light px-2 py-1 rounded">{{ $graduate->certificate_number }}</code>
                    </dd>
                    @endif
                </dl>
            </div>
        </div>

        {{-- Error reports --}}
        @if($graduate->errorReports->count())
        <div class="nacvs-card mt-4">
            <div class="card-header"><i class="ph-duotone ph-flag me-2" aria-hidden="true"></i>My Error Reports</div>
            <div class="list-group list-group-flush">
                @foreach($graduate->errorReports as $report)
                <div class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-semibold small">{{ $report->field_label }}</div>
                        <div class="text-muted small">{{ Str::limit($report->description, 60) }}</div>
                        @if($report->resolution_note && $report->isClosed())
                            <div class="small mt-1"><strong>{{ __('University\'s answer') }}:</strong> {{ $report->resolution_note }}</div>
                        @elseif($report->correction?->isPending())
                            <div class="small mt-1 text-info">{{ __('Your university accepted it. The correction is waiting for approval: :step.', ['step' => $report->correction->status_label]) }}</div>
                        @endif
                    </div>
                    <x-status-badge :for="$report" />
                </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>

    {{-- Approval Timeline --}}
    <div class="col-xl-5">
        <div class="nacvs-card">
            <div class="card-header"><i class="ph-duotone ph-clock-counter-clockwise me-2" aria-hidden="true"></i>Approval Timeline</div>
            <div class="card-body">
                @forelse($graduate->approvalWorkflows as $wf)
                <div class="d-flex gap-3 mb-3">
                    <x-workflow-icon :workflow="$wf" />
                    <div>
                        <div class="fw-semibold small">{{ $wf->action_label }}</div>
                        <div class="text-muted fs-xs">
                            {{ $wf->actor?->name ?? 'System' }} · {{ $wf->created_at->format('d M Y H:i') }}
                        </div>
                        @if($wf->remarks)<div class="text-muted small mt-1 fst-italic">"{{ $wf->remarks }}"</div>@endif
                    </div>
                </div>
                @empty
                <div class="text-muted small text-center py-3">No workflow history yet.</div>
                @endforelse
            </div>
        </div>

        <div class="nacvs-card mt-4">
            <div class="card-header"><i class="ph-duotone ph-wrench me-2" aria-hidden="true"></i>Actions</div>
            <div class="card-body d-flex flex-column gap-2">
                @if($graduate->hasPdf())
                <a href="{{ route('graduate.credential.pdf') }}" class="btn btn-success"><i class="ph-duotone ph-file-pdf me-2" aria-hidden="true"></i>Download Certificate PDF</a>
                @endif
                @if($graduate->hasQrCode())
                <a href="{{ route('graduate.credential.qr') }}" class="btn btn-outline-secondary"><i class="ph-duotone ph-qr-code me-2" aria-hidden="true"></i>View QR Code</a>
                @endif
                <a href="{{ route('graduate.errors.create') }}" class="btn btn-outline-danger"><i class="ph-duotone ph-flag me-2" aria-hidden="true"></i>Report Data Error</a>
                <a href="{{ route('graduate.talent') }}" class="btn btn-outline-success"><i class="ph-duotone ph-briefcase me-2" aria-hidden="true"></i>{{ __('Let employers find me') }}</a>
                <a href="{{ route('public.verify') }}" class="btn btn-outline-primary"><i class="ph-duotone ph-magnifying-glass me-2" aria-hidden="true"></i>Public Verify My Credential</a>
            </div>
        </div>
    </div>
</div>
@endif
@endsection
