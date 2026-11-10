@extends('layouts.nacvs')
@section('title', $graduate->full_name . ' — MoE Review')
@section('page-title', __('Ministry Review') . ' — ' . $graduate->full_name)
@section('page-icon', 'bank')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('ministry.credentials.pending') }}">Pending</a></li>
    <li class="breadcrumb-item active">Review</li>
@endsection

@section('content')
<div class="row g-4">
    <div class="col-xl-8">

        @if($graduate->is_flagged_for_fraud)
        <div class="alert alert-danger d-flex gap-2 align-items-center mb-4">
            <i class="bi bi-shield-exclamation fs-4" aria-hidden="true"></i>
            <div><strong><i class="bi bi-exclamation-triangle me-2" aria-hidden="true"></i>Fraud Flag Active!</strong> {{ $graduate->fraud_flag_reason }}</div>
        </div>
        @endif

        {{-- Personal & Academic Summary --}}
        <div class="nacvs-card mb-4">
            <div class="card-header">
                <i class="bi bi-person-badge me-2" aria-hidden="true"></i>Graduate Summary
                <x-status-badge :for="$graduate" class="ms-2" />
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-md-6">
                        <h6 class="text-muted text-uppercase fw-bold fs-2xs ls-wide">Personal</h6>
                        <dl class="row small mb-0">
                            <dt class="col-5 text-muted">Full Name</dt><dd class="col-7 fw-semibold">{{ $graduate->full_name }}</dd>
                            <dt class="col-5 text-muted">Date of Birth</dt><dd class="col-7">{{ $graduate->date_of_birth?->format('d M Y') ?? '—' }}</dd>
                            <dt class="col-5 text-muted">Gender</dt><dd class="col-7">{{ $graduate->gender ?? '—' }}</dd>
                            <dt class="col-5 text-muted">Fayda ID</dt><dd class="col-7"><code>{{ $graduate->fayda_national_id ?? '—' }}</code></dd>
                            <dt class="col-5 text-muted">Student ID</dt><dd class="col-7"><code>{{ $graduate->student_id_number }}</code></dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted text-uppercase fw-bold fs-2xs ls-wide">Academic</h6>
                        <dl class="row small mb-0">
                            <dt class="col-5 text-muted">Institution</dt><dd class="col-7"><strong>{{ $graduate->institution?->name }}</strong></dd>
                            <dt class="col-5 text-muted">Program</dt><dd class="col-7">{{ $graduate->program_name }}</dd>
                            <dt class="col-5 text-muted">Field</dt><dd class="col-7">{{ $graduate->field_of_study }}</dd>
                            <dt class="col-5 text-muted">Degree</dt><dd class="col-7"><span class="badge bg-primary">{{ $graduate->degree_type }}</span></dd>
                            <dt class="col-5 text-muted">Grad Year</dt><dd class="col-7">{{ $graduate->graduation_year }}</dd>
                            <dt class="col-5 text-muted">CGPA</dt><dd class="col-7">{{ $graduate->cgpa ? $graduate->cgpa . ' / 4.00' : '—' }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        {{-- HEI Approval Info --}}
        <div class="nacvs-card mb-4">
            <div class="card-header"><i class="bi bi-building me-2" aria-hidden="true"></i>HEI Approval Trail</div>
            <div class="card-body">
                <dl class="row small mb-0">
                    <dt class="col-4 text-muted">Submitted By</dt><dd class="col-8">{{ $graduate->submittedBy?->name }} ({{ $graduate->submittedBy?->email }})</dd>
                    @foreach([
                        ['Dean', $graduate->deanApprovedBy, $graduate->dean_approved_at],
                        ['Vice President', $graduate->vpApprovedBy, $graduate->vp_approved_at],
                        ['HEI Admin sign-off', $graduate->heiApprovedBy, $graduate->hei_approved_at],
                    ] as [$step, $by, $at])
                        <dt class="col-4 text-muted">{{ __($step) }}</dt>
                        <dd class="col-8">
                            @if($by)
                                {{ $by->name }} <span class="text-muted">· {{ $at?->format('d F Y, H:i') }}</span>
                            @else
                                <span class="text-muted">{{ $step === 'HEI Admin sign-off' ? __('Not recorded (optional)') : '—' }}</span>
                            @endif
                        </dd>
                    @endforeach
                    <dt class="col-4 text-muted">HEI Remarks</dt><dd class="col-8">{{ $graduate->remarks ?? '—' }}</dd>
                </dl>
            </div>
        </div>

        {{-- MoE Decision Panel --}}
        @if($graduate->status === \App\Models\Graduate::STATUS_VP_APPROVED)
        <div class="nacvs-card nacvs-card--primary">
            <div class="card-header"><i class="bi bi-patch-check me-2 text-primary" aria-hidden="true"></i>Ministry Decision</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <form method="POST" action="{{ route('ministry.credentials.approve', $graduate) }}" id="approveForm">
                            @csrf
                            <div class="mb-3">
                                <label for="field-remarks" class="form-label fw-semibold">Approval Remarks <small class="text-muted">(optional)</small></label>
                                <textarea id="field-remarks" name="remarks" class="form-control" rows="3" placeholder="Any notes for record..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-success w-100 fw-bold"
                                {{-- @js escapes the name for JavaScript ({{ }} only escapes HTML, which the browser undoes inside onclick) --}}
                                onclick="return confirm('Approve and issue certificate for ' + @js($graduate->full_name) + '?')">
                                <i class="bi bi-patch-check-fill me-2" aria-hidden="true"></i>Approve & Issue Certificate
                            </button>
                            <small class="text-muted mt-1 d-block text-center">QR code + PDF will be auto-generated</small>
                        </form>
                    </div>
                    <div class="col-md-6">
                        <form method="POST" action="{{ route('ministry.credentials.reject', $graduate) }}">
                            @csrf
                            <div class="mb-3">
                                <label for="field-remarks-2" class="form-label fw-semibold">Rejection Reason <span class="text-danger">*</span></label>
                                <textarea id="field-remarks-2" name="remarks" class="form-control" rows="3" required placeholder="Provide detailed reason..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-danger w-100 fw-bold">
                                <i class="bi bi-x-circle me-2" aria-hidden="true"></i>Reject Credential
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Certificate Delivery Tracking --}}
        @if($graduate->status === 'moe_approved')
        <div class="nacvs-card nacvs-card--success mt-4">
            <div class="card-header bg-success text-white">
                <i class="bi bi-truck me-2" aria-hidden="true"></i>{{ __('Certificate Delivery') }}
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6>{{ __('Current Delivery Status') }}:</h6>
                    @php
                        $deliveryStatus = $graduate->delivery_status;
                        $deliveryBadge = match($deliveryStatus) {
                            'returned' => 'warning',
                            'delivered' => 'success',
                            'dispatched' => 'info',
                            default => 'secondary',
                        };
                        $deliveryLabel = match($deliveryStatus) {
                            'returned' => __('Certificate Returned'),
                            'delivered' => __('Certificate Delivered'),
                            'dispatched' => __('Certificate Dispatched'),
                            default => __('Certificate Not Yet Dispatched'),
                        };
                    @endphp
                    <span class="badge bg-{{ $deliveryBadge }} fs-6">{{ $deliveryLabel }}</span>

                    @if($graduate->certificate_dispatched_at)
                        <div class="small text-muted mt-2">
                            <i class="bi bi-calendar" aria-hidden="true"></i> {{ __('Dispatched') }}: {{ $graduate->certificate_dispatched_at->format('F d, Y H:i') }}
                        </div>
                    @endif
                    @if($graduate->certificate_delivered_at)
                        <div class="small text-muted">
                            <i class="bi bi-calendar-check" aria-hidden="true"></i> {{ __('Delivered') }}: {{ $graduate->certificate_delivered_at->format('F d, Y H:i') }}
                        </div>
                    @endif
                    @if($graduate->certificate_returned_at)
                        <div class="small text-muted">
                            <i class="bi bi-arrow-return-left" aria-hidden="true"></i> {{ __('Returned') }}: {{ $graduate->certificate_returned_at->format('F d, Y H:i') }}
                        </div>
                    @endif
                </div>

                <div class="btn-group d-flex gap-2 mt-3" role="group">
                    @if(!$graduate->certificate_dispatched_at)
                        <form method="POST" action="{{ route('ministry.credentials.delivery.dispatch', $graduate) }}" class="flex-fill">
                            @csrf
                            <button type="submit" class="btn btn-primary w-100" onclick="return confirm('{{ __('Mark certificate as dispatched?') }}')">
                                <i class="bi bi-box-seam me-2" aria-hidden="true"></i>{{ __('Mark as Dispatched') }}
                            </button>
                        </form>
                    @endif

                    @if($graduate->certificate_dispatched_at && !$graduate->certificate_delivered_at && !$graduate->certificate_returned_at)
                        <form method="POST" action="{{ route('ministry.credentials.delivery.deliver', $graduate) }}" class="flex-fill">
                            @csrf
                            <button type="submit" class="btn btn-success w-100" onclick="return confirm('{{ __('Mark certificate as delivered?') }}')">
                                <i class="bi bi-check-circle me-2" aria-hidden="true"></i>{{ __('Mark as Delivered') }}
                            </button>
                        </form>

                        <form method="POST" action="{{ route('ministry.credentials.delivery.return', $graduate) }}" class="flex-fill">
                            @csrf
                            <button type="submit" class="btn btn-warning w-100" onclick="return confirm('{{ __('Mark certificate as returned?') }}')">
                                <i class="bi bi-arrow-return-left me-2" aria-hidden="true"></i>{{ __('Mark as Returned') }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
        @endif

        @if($graduate->status === 'moe_approved')
        <div class="nacvs-card nacvs-card--success">
            <div class="card-body p-3 d-flex align-items-center gap-3">
                <i class="bi bi-patch-check-fill text-success fs-2" aria-hidden="true"></i>
                <div>
                    <div class="fw-bold text-success">Approved · Certificate: {{ $graduate->certificate_number }}</div>
                    <div class="text-muted small">Approved by {{ $graduate->moeApprovedBy?->name }} on {{ $graduate->moe_approved_at?->format('d M Y') }}</div>
                </div>
                <form method="POST" action="{{ route('ministry.credentials.revoke', $graduate) }}" class="ms-auto">
                    @csrf
                    <input type="hidden" name="remarks" value="Revoked via Ministry Dashboard">
                    <button type="submit" class="btn btn-outline-danger btn-sm"
                        onclick="return confirm('Revoke this credential?')">Revoke</button>
                </form>
            </div>
        </div>
        @endif
    </div>

    {{-- Sidebar --}}
    <div class="col-xl-4">
        <div class="nacvs-card mb-4">
            <div class="card-header"><i class="bi bi-clock-history me-2" aria-hidden="true"></i>Workflow History</div>
            <div class="card-body">
                @forelse($graduate->approvalWorkflows as $wf)
                <div class="d-flex gap-2 mb-3">
                    <div class="fs-5">{{ $wf->action_icon }}</div>
                    <div>
                        <div class="fw-semibold fs-sm">{{ $wf->action_label }}</div>
                        <div class="text-muted fs-2xs">{{ $wf->actor?->name ?? 'System' }} · {{ $wf->created_at->format('d M Y H:i') }}</div>
                        @if($wf->remarks)<div class="fst-italic text-muted fs-xs">"{{ $wf->remarks }}"</div>@endif
                    </div>
                </div>
                @empty
                <p class="text-muted small text-center">No history.</p>
                @endforelse
            </div>
        </div>
        <div class="nacvs-card">
            <div class="card-header"><i class="bi bi-file-earmark me-2" aria-hidden="true"></i>Documents</div>
            <div class="list-group list-group-flush">
                @forelse($graduate->documents as $doc)
                <div class="list-group-item d-flex justify-content-between align-items-center py-2">
                    <div>
                        <div class="fw-semibold small">{{ $doc->type_label }}</div>
                        <small class="text-muted">{{ $doc->file_size_formatted }}</small>
                    </div>
                    <a href="{{ Storage::url($doc->file_path) }}" target="_blank" class="btn btn-xs btn-outline-secondary btn-sm">
                        <i class="bi bi-download" aria-hidden="true"></i>
                    </a>
                </div>
                @empty
                <div class="list-group-item text-muted small text-center py-3">No documents uploaded.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
