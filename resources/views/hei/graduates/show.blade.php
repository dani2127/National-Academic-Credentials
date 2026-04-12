@extends('layouts.nacvs')
@section('title', $graduate->full_name)
@section('page-title', '📄 Graduate Record Detail')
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
            <i class="bi bi-info-circle-fill fs-5"></i>
            <div>
                <strong>{{ $graduate->status_label }}</strong>
                @if($graduate->remarks) · <em>{{ $graduate->remarks }}</em>@endif
            </div>
        </div>

        {{-- Personal --}}
        <div class="nacvs-card mb-4">
            <div class="card-header d-flex justify-content-between">
                <span><i class="bi bi-person me-2"></i>Personal Information</span>
                @if(!in_array($graduate->status, ['moe_approved','revoked']))
                <a href="{{ route('hei.graduates.edit', $graduate) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-pencil me-1"></i>Edit
                </a>
                @endif
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <dl class="row small mb-0">
                            <dt class="col-5 text-muted">Full Name</dt><dd class="col-7 fw-600">{{ $graduate->full_name }}</dd>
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
            <div class="card-header"><i class="bi bi-mortarboard me-2"></i>Academic Information</div>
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

        {{-- ✅ FIX: Was only showing for 'hei-admin', now also shows for 'super-admin' --}}
        @if(auth()->user()->hasAnyRole(['hei-admin','super-admin']) && $graduate->status === 'pending')
        <div class="nacvs-card mb-4" style="border: 2px solid #fbbf24;">
            <div class="card-header" style="background:#fef9c3;">
                <i class="bi bi-check-circle me-2"></i>HEI Review Action
                <small class="text-muted ms-2 fw-normal">(HEI Admin / Super Admin)</small>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <form method="POST" action="{{ route('hei.graduates.approve', $graduate) }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label fw-600">Approval Remarks (optional)</label>
                                <textarea name="remarks" class="form-control" rows="2" placeholder="Any comments..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-success w-100">
                                <i class="bi bi-check-circle me-2"></i>Approve &amp; Forward to MoE
                            </button>
                        </form>
                    </div>
                    <div class="col-md-6">
                        <form method="POST" action="{{ route('hei.graduates.reject', $graduate) }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label fw-600">Rejection Reason <span class="text-danger">*</span></label>
                                <textarea name="remarks" class="form-control" rows="2" required placeholder="Explain why..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-danger w-100">
                                <i class="bi bi-x-circle me-2"></i>Reject Record
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Info notice for registrar role --}}
        @if(auth()->user()->hasRole('hei-registrar') && $graduate->status === 'pending')
        <div class="alert alert-info d-flex align-items-start gap-2 mb-4">
            <i class="bi bi-info-circle-fill fs-5 mt-1"></i>
            <div>
                <strong>Awaiting HEI Admin Review</strong><br>
                A <strong>HEI Admin</strong> must approve this record before it is forwarded to the Ministry of Education.
            </div>
        </div>
        @endif

    </div>

    {{-- Sidebar --}}
    <div class="col-xl-4">

        {{-- Approval Timeline --}}
        <div class="nacvs-card mb-4">
            <div class="card-header"><i class="bi bi-clock-history me-2"></i>Workflow History</div>
            <div class="card-body">
                @forelse($graduate->approvalWorkflows as $wf)
                <div class="d-flex gap-2 mb-3">
                    <div style="font-size:1.3rem;">{{ $wf->action_icon }}</div>
                    <div>
                        <div class="fw-600" style="font-size:.85rem;">{{ $wf->action_label }}</div>
                        <div class="text-muted" style="font-size:.72rem;">{{ $wf->actor?->name ?? 'System' }} · {{ $wf->created_at->format('d M Y H:i') }}</div>
                        @if($wf->remarks)<div class="text-muted fst-italic" style="font-size:.75rem;">"{{ $wf->remarks }}"</div>@endif
                    </div>
                </div>
                @empty
                <p class="text-muted small text-center py-2">No history yet.</p>
                @endforelse
            </div>
        </div>

        {{-- Quick Actions --}}
        <div class="nacvs-card">
            <div class="card-header"><i class="bi bi-lightning-charge me-2"></i>Actions</div>
            <div class="card-body d-flex flex-column gap-2">
                @if($graduate->hasPdf())
                <a href="#" class="btn btn-success btn-sm"><i class="bi bi-file-pdf me-2"></i>Download PDF</a>
                @endif
                <a href="{{ route('public.verify.show', $graduate->certificate_number ?? 'pending') }}" target="_blank" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-box-arrow-up-right me-2"></i>Public Verify Link
                </a>
                <a href="{{ route('hei.graduates.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-2"></i>Back to List
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
