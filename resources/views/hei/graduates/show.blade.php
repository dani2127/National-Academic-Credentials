@extends('layouts.nacvs')
@section('title', $graduate->full_name)
@section('page-title', __('Graduate Record Detail'))
@section('page-icon', 'file-text')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('hei.graduates.index') }}">Graduates</a></li>
    <li class="breadcrumb-item active">{{ $graduate->full_name }}</li>
@endsection

@section('content')
<div class="row g-4">
    {{-- Main Details --}}
    <div class="col-xl-8">

        {{-- Status Banner --}}
        <div class="alert alert-{{ $graduate->status_color }} mb-4 d-flex align-items-center gap-2">
            <i class="ph-duotone ph-info fs-5" aria-hidden="true"></i>
            <div>
                <strong>{{ $graduate->status_label }}</strong>
                @if($graduate->remarks) · <em>{{ $graduate->remarks }}</em>@endif
            </div>
        </div>

        {{-- Personal --}}
        <div class="nacvs-card mb-4">
            <div class="card-header d-flex justify-content-between">
                <span><i class="ph-duotone ph-user me-2" aria-hidden="true"></i>Personal Information</span>
                @can('update', $graduate)
                <a href="{{ route('hei.graduates.edit', $graduate) }}" class="btn btn-sm btn-outline-secondary">
                    @if(in_array($graduate->status, \App\Models\Graduate::REJECTED_STATUSES, true))
                        <i class="ph-duotone ph-arrows-clockwise me-1" aria-hidden="true"></i>{{ __('Correct & resubmit') }}
                    @else
                        <i class="ph-duotone ph-pencil-simple me-1" aria-hidden="true"></i>{{ __('Edit') }}
                    @endif
                </a>
                @endcan
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <dl class="row small mb-0">
                            <dt class="col-5 text-muted">Full Name</dt><dd class="col-7 fw-semibold">{{ $graduate->full_name }}</dd>
                            <dt class="col-5 text-muted">Date of Birth</dt><dd class="col-7">{{ $graduate->date_of_birth?->format('d M Y') ?? '—' }}</dd>
                            <dt class="col-5 text-muted">Gender</dt><dd class="col-7">{{ $graduate->gender ?? '—' }}</dd>
                            <dt class="col-5 text-muted">Fayda ID</dt><dd class="col-7"><code>{{ $graduate->fayda_national_id ?? '—' }}</code></dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <dl class="row small mb-0">
                            <dt class="col-5 text-muted">Email</dt><dd class="col-7">{{ $graduate->email ?? '—' }}</dd>
                            <dt class="col-5 text-muted">Phone</dt><dd class="col-7">{{ $graduate->phone ?? '—' }}</dd>
                            <dt class="col-5 text-muted">Student ID</dt><dd class="col-7"><code>{{ $graduate->student_id_number }}</code></dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        {{-- Academic --}}
        <div class="nacvs-card mb-4">
            <div class="card-header"><i class="ph-duotone ph-graduation-cap me-2" aria-hidden="true"></i>Academic Information</div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <dl class="row small mb-0">
                            <dt class="col-5 text-muted">Institution</dt><dd class="col-7">{{ $graduate->institution?->name }}</dd>
                            <dt class="col-5 text-muted">Program</dt><dd class="col-7">{{ $graduate->program_name }}</dd>
                            <dt class="col-5 text-muted">Field</dt><dd class="col-7">{{ $graduate->field_of_study }}</dd>
                            <dt class="col-5 text-muted">Degree</dt><dd class="col-7"><span class="badge bg-primary">{{ $graduate->degree_type }}</span></dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <dl class="row small mb-0">
                            <dt class="col-5 text-muted">Grad Year</dt><dd class="col-7">{{ $graduate->graduation_year }}</dd>
                            <dt class="col-5 text-muted">Grad Date</dt><dd class="col-7">{{ $graduate->graduation_date?->format('d M Y') }}</dd>
                            <dt class="col-5 text-muted">CGPA</dt><dd class="col-7">{{ $graduate->cgpa ? $graduate->cgpa . ' / 4.00' : '—' }}</dd>
                            <dt class="col-5 text-muted">Cert. No.</dt><dd class="col-7"><code>{{ $graduate->certificate_number ?? '—' }}</code></dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        @if($heiBlocked)
        <div class="alert alert-info mb-4">
            <i class="ph-duotone ph-users-three me-1" aria-hidden="true"></i>
            {{ $heiBlocked }}
        </div>
        @endif

        {{-- Approve / Reject: shown only to whoever's turn it is (CredentialWorkflowService::heiStepFor) --}}
        @if($heiStep)
        @php
            [$stepTitle, $approveLabel] = match ($heiStep) {
                'hei-dean'  => ['Dean Review', 'Approve & Forward to Vice President'],
                'hei-vp'    => ['Vice President Review', 'Approve & Forward to Ministry'],
                default     => ['Super Admin Override', 'Approve & Forward to Ministry'],
            };
        @endphp
        <div class="nacvs-card nacvs-card--warning mb-4">
            <div class="card-header">
                <i class="ph-duotone ph-check-circle me-2" aria-hidden="true"></i>{{ __($stepTitle) }}
                <small class="text-muted ms-2 fw-normal">{{ __('Your decision is needed') }}</small>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <form method="POST" action="{{ route('hei.graduates.approve', $graduate) }}">
                            @csrf
                            <div class="mb-3">
                                <label for="field-remarks" class="form-label fw-semibold">Approval Remarks (optional)</label>
                                <textarea id="field-remarks" name="remarks" class="form-control" rows="2" placeholder="Any comments..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-success w-100">
                                <i class="ph-duotone ph-check-circle me-2" aria-hidden="true"></i>{{ __($approveLabel) }}
                            </button>
                        </form>
                    </div>
                    <div class="col-md-6">
                        <form method="POST" action="{{ route('hei.graduates.reject', $graduate) }}">
                            @csrf
                            <div class="mb-3">
                                <label for="field-remarks-2" class="form-label fw-semibold">Rejection Reason <span class="text-danger">*</span></label>
                                <textarea id="field-remarks-2" name="remarks" class="form-control" rows="2" required placeholder="Explain why..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-danger w-100">
                                <i class="ph-duotone ph-x-circle me-2" aria-hidden="true"></i>Reject Record
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Who acts next, for everyone who is not the next approver --}}
        @php
            $waitingOn = match ($graduate->status) {
                \App\Models\Graduate::STATUS_PENDING       => ['the Dean', 'The Dean reviews this record first, then the Vice President, then the Ministry of Education.'],
                \App\Models\Graduate::STATUS_DEAN_APPROVED => ['the Vice President', 'After the Vice President approves, the record goes to the Ministry of Education.'],
                \App\Models\Graduate::STATUS_VP_APPROVED   => ['the Ministry of Education', 'The Ministry gives the final approval and issues the certificate.'],
                default => null,
            };
        @endphp
        @if(!$heiStep && $waitingOn)
        <div class="alert alert-info d-flex align-items-start gap-2 mb-4">
            <i class="ph-duotone ph-info fs-5 mt-1" aria-hidden="true"></i>
            <div>
                <strong>{{ __('Waiting for') }} {{ __($waitingOn[0]) }}</strong><br>
                {{ __($waitingOn[1]) }}
            </div>
        </div>
        @endif

    </div>

    {{-- Sidebar --}}
    <div class="col-xl-4">

        {{-- Approval Timeline --}}
        <div class="nacvs-card mb-4">
            <div class="card-header"><i class="ph-duotone ph-clock-counter-clockwise me-2" aria-hidden="true"></i>Workflow History</div>
            <div class="card-body">
                @forelse($graduate->approvalWorkflows as $wf)
                <div class="d-flex gap-2 mb-3">
                    <x-workflow-icon :workflow="$wf" />
                    <div>
                        <div class="fw-semibold fs-sm">{{ $wf->action_label }}</div>
                        <div class="text-muted fs-2xs">{{ $wf->actor?->name ?? 'System' }} · {{ $wf->created_at->format('d M Y H:i') }}</div>
                        @if($wf->remarks)<div class="text-muted fst-italic fs-xs">"{{ $wf->remarks }}"</div>@endif
                    </div>
                </div>
                @empty
                <p class="text-muted small text-center py-2">No history yet.</p>
                @endforelse
            </div>
        </div>

        {{-- Quick Actions --}}
        <div class="nacvs-card">
            <div class="card-header"><i class="ph-duotone ph-lightning me-2" aria-hidden="true"></i>Actions</div>
            <div class="card-body d-flex flex-column gap-2">
                @if($graduate->hasPdf())
                <a href="#" class="btn btn-success btn-sm"><i class="ph-duotone ph-file-pdf me-2" aria-hidden="true"></i>Download PDF</a>
                @endif
                <a href="{{ route('public.verify.show', $graduate->certificate_number ?? 'pending') }}" target="_blank" class="btn btn-outline-primary btn-sm">
                    <i class="ph-duotone ph-arrow-square-out me-2" aria-hidden="true"></i>Public Verify Link
                </a>
                <a href="{{ route('hei.graduates.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="ph-duotone ph-arrow-left me-2" aria-hidden="true"></i>Back to List
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
