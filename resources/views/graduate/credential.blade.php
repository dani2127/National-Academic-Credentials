@extends('layouts.nacvs')

@section('title', __('My Credential'))
@section('page-title', __('My Credential'))
@section('page-icon', 'graduation-cap')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('graduate.dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active">{{ __('My Credential') }}</li>
@endsection

@section('content')

@if(!$graduate)
    {{-- No-credential state --}}
    <div class="alert alert-warning" role="alert">
        <i class="ph-duotone ph-warning me-2" aria-hidden="true"></i>
        <strong>{{ __('No Credential Found') }}</strong>
        <p class="mb-2">{{ __('We could not find a credential record linked to your account.') }}</p>
        <a href="{{ route('graduate.errors.create') }}" class="btn btn-sm btn-warning">
            {{ __('Report Data Error') }}
        </a>
    </div>
@else
    {{-- Status banner --}}
    @if($graduate->status === 'moe_approved')
        <div class="alert alert-success mb-4" role="alert">
            <i class="ph-duotone ph-check-circle me-2" aria-hidden="true"></i>
            <strong>{{ __('Credential Verified & Approved') }}</strong><br>
            <small>{{ __('Certificate Number') }}: <code class="text-dark">{{ $graduate->certificate_number }}</code></small>
            @if($graduate->moe_approved_at)
                <br><small>{{ __('Issued on') }}: {{ $graduate->moe_approved_at->format('F d, Y') }}</small>
            @endif
        </div>
    @else
        <div class="alert alert-{{ $graduate->status_color }} mb-4" role="alert">
            <x-status-badge :for="$graduate" />
        </div>
    @endif

    <div class="row">
        {{-- Main credential card --}}
        <div class="col-xl-8 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="ph-duotone ph-file-text me-2" aria-hidden="true"></i>{{ __('Credential Details') }}</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless table-pairs">
                        <tbody>
                            <tr>
                                <th scope="row">{{ __('Full Name') }}:</th>
                                <td>{{ $graduate->full_name }}</td>
                            </tr>
                            <tr>
                                <th scope="row">{{ __('Institution') }}:</th>
                                <td>{{ $graduate->institution->name }}</td>
                            </tr>
                            <tr>
                                <th scope="row">{{ __('Degree Type') }}:</th>
                                <td><span class="badge bg-secondary">{{ $graduate->degree_type }}</span></td>
                            </tr>
                            <tr>
                                <th scope="row">{{ __('Program Name') }}:</th>
                                <td>{{ $graduate->program_name }}</td>
                            </tr>
                            <tr>
                                <th scope="row">{{ __('Field of Study') }}:</th>
                                <td>{{ $graduate->field_of_study }}</td>
                            </tr>
                            <tr>
                                <th scope="row">{{ __('Graduation Year') }}:</th>
                                <td>{{ $graduate->graduation_year }}</td>
                            </tr>
                            <tr>
                                <th scope="row">{{ __('Graduation Date') }}:</th>
                                <td>{{ $graduate->graduation_date?->format('F d, Y') ?? '—' }}</td>
                            </tr>
                            <tr>
                                <th scope="row">{{ __('CGPA') }}:</th>
                                <td>{{ number_format($graduate->cgpa, 2) }}</td>
                            </tr>
                            @if($graduate->certificate_number)
                                <tr>
                                    <th scope="row">{{ __('Certificate Number') }}:</th>
                                    <td><code class="fs-6">{{ $graduate->certificate_number }}</code></td>
                                </tr>
                            @endif
                        </tbody>
                    </table>

                    @if($graduate->certificate_number)
                        {{-- Copy Verification Link --}}
                        <div class="mt-3" x-data="{ copied: false, fallback: false }">
                            <button
                                @click="
                                    navigator.clipboard.writeText('{{ route('public.verify.show', $graduate->certificate_number) }}')
                                        .then(() => { copied = true; setTimeout(() => copied = false, 2500); })
                                        .catch(() => { fallback = true; })
                                "
                                class="btn btn-outline-primary btn-sm"
                                :class="{ 'btn-success': copied }"
                            >
                                <i class="ph-duotone" :class="copied ? 'ph-check' : 'ph-clipboard-text'" x-show="!fallback"></i>
                                <span x-show="!copied">{{ __('Copy Verification Link') }}</span>
                                <span x-show="copied"><i class="ph-duotone ph-check me-2" aria-hidden="true"></i>{{ __('Copied!') }}</span>
                            </button>
                            <div x-show="fallback" class="mt-2">
                                <label for="verification-link" class="form-label small">{{ __('Verification Link') }}:</label>
                                <input
                                    id="verification-link"
                                    type="text"
                                    class="form-control form-control-sm"
                                    value="{{ route('public.verify.show', $graduate->certificate_number) }}"
                                    readonly
                                    onclick="this.select()"
                                />
                            </div>
                        </div>
                    @endif

                    {{-- Delivery status indicator --}}
                    <div class="mt-4 p-3 bg-light rounded">
                        <h6 class="mb-2"><i class="ph-duotone ph-truck me-2" aria-hidden="true"></i>{{ __('Certificate Delivery Status') }}</h6>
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
                        <span class="badge bg-{{ $deliveryBadge }}">{{ $deliveryLabel }}</span>
                        @if($graduate->certificate_dispatched_at)
                            <div class="small text-muted mt-1">
                                {{ __('Dispatched') }}: {{ $graduate->certificate_dispatched_at->format('M d, Y') }}
                            </div>
                        @endif
                        @if($graduate->certificate_delivered_at)
                            <div class="small text-muted">
                                {{ __('Delivered') }}: {{ $graduate->certificate_delivered_at->format('M d, Y') }}
                            </div>
                        @endif
                        @if($graduate->certificate_returned_at)
                            <div class="small text-muted">
                                {{ __('Returned') }}: {{ $graduate->certificate_returned_at->format('M d, Y') }}
                            </div>
                        @endif
                    </div>

                    {{-- Status progress stepper (only when NOT moe_approved) --}}
                    @if($graduate->status !== 'moe_approved')
                        <div class="mt-4">
                            <h6 class="mb-3">{{ __('Approval Progress') }}</h6>
                            <ol class="progress-steps list-unstyled mb-0" aria-label="{{ __('Approval progress') }}">
                                @php
                                    // Each step reads its own approval, so a rejection later on still shows
                                    // the steps that were passed.
                                    $past = fn (array $statuses) => in_array($graduate->status, $statuses, true);
                                    $stages = [
                                        ['label' => __('Submitted'),   'done' => true, 'rejected' => false],
                                        ['label' => __('Dean Review'), 'done' => $graduate->dean_approved_by || $past(['dean_approved', 'vp_approved', 'vp_rejected', 'moe_approved', 'moe_rejected']), 'rejected' => $graduate->status === 'dean_rejected'],
                                        ['label' => __('VP Review'),   'done' => $graduate->vp_approved_by || $past(['vp_approved', 'moe_approved', 'moe_rejected']), 'rejected' => $graduate->status === 'vp_rejected'],
                                        ['label' => __('Ministry'),    'done' => $graduate->status === 'moe_approved', 'rejected' => $graduate->status === 'moe_rejected'],
                                    ];
                                    // The step that rejected the record, otherwise the first one still waiting
                                    $currentIndex = collect($stages)->search(fn ($s) => $s['rejected'])
                                        ?: collect($stages)->search(fn ($s) => !$s['done']);
                                    // A super-admin rejection (hei_rejected) belongs to whichever step it stopped at
                                    if ($graduate->status === 'hei_rejected' && $currentIndex !== false) {
                                        $stages[$currentIndex]['rejected'] = true;
                                    }
                                @endphp
                                @foreach($stages as $index => $stage)
                                    @php $state = $stage['rejected'] ? 'is-rejected' : ($stage['done'] ? 'is-done' : ($index === $currentIndex ? 'is-current' : '')); @endphp
                                    <li class="step {{ $state }}"
                                        @if($index === $currentIndex) aria-current="step" @endif>
                                        <div class="mb-2">
                                            <span class="step-dot">
                                                @if($stage['rejected'])
                                                    <i class="ph-duotone ph-x" aria-hidden="true"></i>
                                                    <span class="visually-hidden">{{ __('Rejected') }}:</span>
                                                @elseif($stage['done'])
                                                    <i class="ph-duotone ph-check" aria-hidden="true"></i>
                                                    <span class="visually-hidden">{{ __('Done') }}:</span>
                                                @else
                                                    {{ $index + 1 }}
                                                @endif
                                            </span>
                                        </div>
                                        <div class="small {{ $stage['rejected'] ? 'fw-bold text-danger' : ($index === $currentIndex ? 'fw-bold text-primary' : '') }}">
                                            {{ $stage['label'] }}
                                        </div>
                                        @if($index === $currentIndex && !$stage['rejected'])
                                            <div class="small text-muted">{{ __('Waiting') }}</div>
                                        @endif
                                    </li>
                                    @if(!$loop->last)
                                        <li class="step-line {{ $stage['done'] && $stages[$index + 1]['done'] ? 'is-done' : '' }}" aria-hidden="true"></li>
                                    @endif
                                @endforeach
                            </ol>
                        </div>
                    @endif

                    {{-- File unavailable notice --}}
                    @if($graduate->status === 'moe_approved' && !$pdfExists)
                        <div class="alert alert-warning mt-4" role="alert">
                            <i class="ph-duotone ph-warning me-2" aria-hidden="true"></i>
                            {{ __('File Temporarily Unavailable') }}
                        </div>
                    @endif

                    {{-- Approval timeline --}}
                    @if($graduate->approvalWorkflows->count() > 0)
                        <div class="mt-4">
                            <h6 class="mb-3">{{ __('Approval Timeline') }}</h6>
                            <div class="timeline">
                                @foreach($graduate->approvalWorkflows->sortBy('created_at') as $workflow)
                                    <div class="timeline-item mb-3">
                                        <div class="d-flex">
                                            <div class="me-3">
                                                <x-workflow-icon :workflow="$workflow" />
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="fw-bold">{{ $workflow->action_label }}</div>
                                                <div class="small text-muted">
                                                    {{ __('By') }}: {{ $workflow->actor->name ?? __('System') }} |
                                                    {{ __('Stage') }}: {{ $workflow->stage_label }} |
                                                    {{ $workflow->created_at->format('M d, Y H:i') }}
                                                </div>
                                                @if($workflow->remarks)
                                                    <div class="small mt-1">{{ $workflow->remarks }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right sidebar: Actions panel --}}
        <div class="col-xl-4">
            <div class="card mb-4">
                <div class="card-header bg-secondary text-white">
                    <h6 class="mb-0"><i class="ph-duotone ph-dots-nine me-2" aria-hidden="true"></i>{{ __('Actions') }}</h6>
                </div>
                <div class="card-body">
                    @if($graduate->hasPdf() && $pdfExists)
                        <a href="{{ route('graduate.credential.pdf') }}" class="btn btn-success w-100 mb-2">
                            <i class="ph-duotone ph-file-pdf me-2" aria-hidden="true"></i>{{ __('Download Certificate PDF') }}
                        </a>
                    @endif

                    @if($graduate->hasQrCode())
                        <a href="{{ route('graduate.credential.qr') }}" target="_blank" class="btn btn-outline-secondary w-100 mb-2">
                            <i class="ph-duotone ph-qr-code me-2" aria-hidden="true"></i>{{ __('View QR Code') }}
                        </a>
                    @endif

                    <a href="{{ route('graduate.errors.create') }}" class="btn btn-outline-warning w-100 mb-2">
                        <i class="ph-duotone ph-warning me-2" aria-hidden="true"></i>{{ __('Report Data Error') }}
                    </a>

                    <a href="{{ route('public.verify') }}" target="_blank" class="btn btn-outline-info w-100">
                        <i class="ph-duotone ph-shield-check me-2" aria-hidden="true"></i>{{ __('Verify My Credential (Public)') }}
                    </a>
                </div>
            </div>

            {{-- QR Code display --}}
            @if($qrSvg && $graduate->hasQrCode())
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">{{ __('QR Code') }}</h6>
                    </div>
                    <div class="card-body text-center">
                        {!! $qrSvg !!}
                    </div>
                </div>
            @endif
        </div>
    </div>
@endif

@endsection
