@extends('layouts.nacvs')

@section('title', __('Error Report') . ' #' . $errorReport->id)
@section('page-title', __('Error Report') . ' #' . $errorReport->id)
@section('page-icon', 'bank')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('ministry.dashboard') }}">{{ __('Ministry') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('ministry.error-reports.index') }}">{{ __('Graduate Error Reports') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Report') }} #{{ $errorReport->id }}</li>
@endsection

@section('content')

<div class="row g-4">
    <div class="col-xl-8">
        {{-- Error Report Details --}}
        <div class="card mb-4">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="ph-duotone ph-warning me-2" aria-hidden="true"></i>{{ __('Error Report Details') }}</h5>
            </div>
            <div class="card-body">
                <table class="table table-borderless table-pairs">
                    <tbody>
                        <tr>
                            <th scope="row">{{ __('Graduate Name') }}:</th>
                            <td>{{ $errorReport->graduate->full_name }}</td>
                        </tr>
                        <tr>
                            <th scope="row">{{ __('Institution') }}:</th>
                            <td>{{ $errorReport->graduate->institution->name }}</td>
                        </tr>
                        <tr>
                            <th scope="row">{{ __('Field') }}:</th>
                            <td><span class="badge bg-secondary">{{ $errorReport->field_label }}</span></td>
                        </tr>
                        <tr>
                            <th scope="row">{{ __('Description') }}:</th>
                            <td>{{ $errorReport->description }}</td>
                        </tr>
                        <tr>
                            <th scope="row">{{ __('Expected Value') }}:</th>
                            <td><code>{{ $errorReport->expected_value }}</code></td>
                        </tr>
                        <tr>
                            <th scope="row">{{ __('Status') }}:</th>
                            <td>
                                <x-status-badge :for="$errorReport" class="fs-6" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">{{ __('Reported By') }}:</th>
                            <td>{{ $errorReport->reportedBy->name ?? __('Unknown') }}</td>
                        </tr>
                        <tr>
                            <th scope="row">{{ __('Submitted At') }}:</th>
                            <td>{{ $errorReport->created_at->format('F d, Y H:i') }}</td>
                        </tr>
                        @if($errorReport->resolved_by)
                            <tr>
                                <th scope="row">{{ __('Resolved By') }}:</th>
                                <td>{{ $errorReport->resolvedBy->name ?? __('Unknown') }}</td>
                            </tr>
                            <tr>
                                <th scope="row">{{ __('Resolved At') }}:</th>
                                <td>{{ $errorReport->resolved_at?->format('F d, Y H:i') }}</td>
                            </tr>
                            <tr>
                                <th scope="row">{{ __('Resolution Note') }}:</th>
                                <td>{{ $errorReport->resolution_note }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>

                {{-- Read only: the university fixes the data; the Ministry approves corrections of issued credentials --}}
                @php($correction = $errorReport->correction)
                @if($correction && $correction->isPending())
                    <div class="alert alert-info mt-4 mb-0">
                        <strong>{{ __('Correction on its way') }}:</strong>
                        {{ $correction->field_label }}: "{{ $correction->old_value ?? '-' }}" → "{{ $correction->new_value }}"
                        <span class="badge bg-warning text-dark ms-1">{{ $correction->status_label }}</span>
                        @if($correction->status === \App\Models\GraduateCorrection::AWAITING_MINISTRY)
                            <a href="{{ route('ministry.corrections.index') }}" class="ms-1">{{ __('Approve or reject it under Corrections') }}</a>
                        @endif
                    </div>
                @elseif(!$errorReport->isClosed())
                    <p class="small text-muted mt-4 mb-0"><i class="ph-duotone ph-info me-1" aria-hidden="true"></i>{{ __('The university checks this report and corrects the record or dismisses it. If the credential is already issued, the correction comes to the Ministry for approval under Corrections.') }}</p>
                @endif
            </div>
        </div>

        {{-- Approval Workflow History --}}
        @if($errorReport->graduate->approvalWorkflows->count() > 0)
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="ph-duotone ph-clock-counter-clockwise me-2" aria-hidden="true"></i>{{ __('Graduate Approval History') }}</h6>
                </div>
                <div class="card-body">
                    <div class="timeline">
                        @foreach($errorReport->graduate->approvalWorkflows->sortBy('created_at') as $workflow)
                            <div class="d-flex gap-3 mb-3">
                                <div>
                                    <x-workflow-icon :workflow="$workflow" />
                                </div>
                                <div class="flex-grow-1">
                                    <div class="fw-bold">{{ $workflow->action_label }}</div>
                                    <div class="small text-muted">
                                        {{ __('By') }}: {{ $workflow->actor->name ?? __('System') }} |
                                        {{ __('Stage') }}: {{ ucfirst($workflow->stage) }} |
                                        {{ $workflow->created_at->format('M d, Y H:i') }}
                                    </div>
                                    @if($workflow->remarks)
                                        <div class="small mt-1 fst-italic">{{ $workflow->remarks }}</div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>

    <div class="col-xl-4">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0"><i class="ph-duotone ph-info me-2" aria-hidden="true"></i>{{ __('Graduate Info') }}</h6>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-5 small text-muted">{{ __('Name') }}:</dt>
                    <dd class="col-7 small">{{ $errorReport->graduate->full_name }}</dd>
                    
                    <dt class="col-5 small text-muted">{{ __('Institution') }}:</dt>
                    <dd class="col-7 small">{{ $errorReport->graduate->institution->name }}</dd>
                    
                    <dt class="col-5 small text-muted">{{ __('Program') }}:</dt>
                    <dd class="col-7 small">{{ $errorReport->graduate->program_name }}</dd>
                    
                    <dt class="col-5 small text-muted">{{ __('Status') }}:</dt>
                    <dd class="col-7 small">
                        <x-status-badge :for="$errorReport->graduate" />
                    </dd>
                </dl>
            </div>
        </div>
    </div>
</div>

@endsection
