@extends('layouts.nacvs')

@section('title', __('Error Report') . ' #' . $errorReport->id)
@section('page-title', __('Error Report') . ' #' . $errorReport->id)
@section('page-icon', 'warning')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('hei.dashboard') }}">{{ __('HEI') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('hei.error-reports.index') }}">{{ __('Graduate Error Reports') }}</a></li>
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
                                <th scope="row">{{ $errorReport->status === \App\Models\ErrorReport::STATUS_DISMISSED ? __('Dismissed By') : __('Resolved By') }}:</th>
                                <td>{{ $errorReport->resolvedBy->name ?? __('Unknown') }}</td>
                            </tr>
                            <tr>
                                <th scope="row">{{ __('Closed At') }}:</th>
                                <td>{{ $errorReport->resolved_at?->format('F d, Y H:i') }}</td>
                            </tr>
                            <tr>
                                <th scope="row">{{ __('Resolution Note') }}:</th>
                                <td>{{ $errorReport->resolution_note }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>

                {{-- What happens next --}}
                @php($correction = $errorReport->correction)
                @if($correction && $correction->isPending())
                    <div class="alert alert-info mt-4 mb-0">
                        <i class="ph-duotone ph-hourglass-medium me-1" aria-hidden="true"></i>
                        <strong>{{ __('Correction waiting for approval') }}:</strong>
                        {{ $correction->field_label }}: "{{ $correction->old_value ?? '-' }}" → "{{ $correction->new_value }}".
                        <span class="badge bg-warning text-dark ms-1">{{ $correction->status_label }}</span>
                        <div class="small mt-1">{{ __('The credential is already issued, so the Dean, the Vice President and the Ministry approve the change. The report closes on its own when they decide.') }}
                            <a href="{{ route('hei.corrections.index') }}">{{ __('See corrections') }}</a></div>
                    </div>
                @elseif(!$errorReport->isClosed())
                    <div class="mt-4 p-3 bg-light rounded">
                        <h6 class="mb-1">{{ __('Check the report against your records, then choose:') }}</h6>
                        @if($errorReport->status === \App\Models\ErrorReport::STATUS_OPEN)
                            <form method="POST" action="{{ route('hei.error-reports.under-review', $errorReport) }}" class="mb-3">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-info"><i class="ph-duotone ph-eye me-1" aria-hidden="true"></i>{{ __('Mark as under review') }}</button>
                                <span class="small text-muted ms-1">{{ __('so others know you are checking it') }}</span>
                            </form>
                        @endif

                        <div class="row g-3">
                            {{-- The report is right --}}
                            <div class="col-lg-7">
                                <form method="POST" action="{{ route('hei.error-reports.correct', $errorReport) }}" class="border rounded p-3 bg-body h-100 d-flex flex-column gap-2">
                                    @csrf
                                    <div class="fw-semibold text-success"><i class="ph-duotone ph-check-circle me-1" aria-hidden="true"></i>{{ __('The report is right: correct the record') }}</div>
                                    @php($defaultField = old('field', isset($fields[$errorReport->field_in_error]) ? $errorReport->field_in_error : ''))
                                    <label for="correct-field" class="form-label small mb-0">{{ __('Field to correct') }}</label>
                                    <select id="correct-field" name="field" class="form-select form-select-sm @error('field') is-invalid @enderror" required>
                                        <option value="" disabled @selected(!$defaultField)>{{ __('Choose…') }}</option>
                                        @foreach($fields as $value => $label)
                                            <option value="{{ $value }}" data-current="{{ $currentValue($value) }}" @selected($defaultField === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('field')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <div class="small text-muted">{{ __('Now on the record:') }} <strong id="correct-current">{{ $defaultField ? ($currentValue($defaultField) ?? '-') : '-' }}</strong></div>

                                    <label for="correct-value" class="form-label small mb-0">{{ __('Correct value') }}</label>
                                    <input id="correct-value" name="new_value" class="form-control form-control-sm @error('new_value') is-invalid @enderror" value="{{ old('new_value', $errorReport->expected_value) }}" required maxlength="200">
                                    @error('new_value')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <div class="form-text mt-0">{{ __('Dates as YYYY-MM-DD, CGPA as a number like 3.45.') }}</div>

                                    <label for="correct-reason" class="form-label small mb-0">{{ __('How you checked it') }}</label>
                                    <textarea id="correct-reason" name="reason" rows="2" maxlength="500" required class="form-control form-control-sm @error('reason') is-invalid @enderror" placeholder="{{ __('e.g. Checked the student file and the final grade sheet.') }}">{{ old('reason') }}</textarea>
                                    @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror

                                    <button type="submit" class="btn btn-success btn-sm mt-1 align-self-start"><i class="ph-duotone ph-pencil-simple-line me-1" aria-hidden="true"></i>{{ __('Accept and correct') }}</button>
                                    <div class="form-text mt-0">
                                        @if($errorReport->graduate->status === \App\Models\Graduate::STATUS_MOE_APPROVED)
                                            {{ __('This credential is issued: the Dean, the Vice President and the Ministry must approve the correction. Then the certificate is made again with the same number.') }}
                                        @elseif(in_array($errorReport->graduate->status, [\App\Models\Graduate::STATUS_DEAN_APPROVED, \App\Models\Graduate::STATUS_VP_APPROVED], true))
                                            {{ __('The record is fixed now and goes back to the Dean, because the Dean and VP must check the changed data again.') }}
                                        @else
                                            {{ __('The record is fixed now and continues through the normal approval steps.') }}
                                        @endif
                                    </div>
                                </form>
                            </div>

                            {{-- The record was already right --}}
                            <div class="col-lg-5">
                                <form method="POST" action="{{ route('hei.error-reports.dismiss', $errorReport) }}" class="border rounded p-3 bg-body h-100 d-flex flex-column gap-2">
                                    @csrf
                                    <div class="fw-semibold text-secondary"><i class="ph-duotone ph-x-circle me-1" aria-hidden="true"></i>{{ __('The record is already right: dismiss') }}</div>
                                    <label for="dismiss-note" class="form-label small mb-0">{{ __('Reason (the graduate gets this by email)') }}</label>
                                    <textarea id="dismiss-note" name="resolution_note" rows="4" maxlength="1000" required class="form-control form-control-sm @error('resolution_note') is-invalid @enderror" placeholder="{{ __('e.g. Our records show 3.45; the grade sheet confirms it.') }}">{{ old('resolution_note') }}</textarea>
                                    @error('resolution_note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <button type="submit" class="btn btn-outline-secondary btn-sm mt-auto align-self-start">{{ __('Dismiss report') }}</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <script>
                        // Show what the record says now for the chosen field
                        document.getElementById('correct-field')?.addEventListener('change', (e) => {
                            document.getElementById('correct-current').textContent = e.target.selectedOptions[0]?.dataset.current || '-';
                        });
                    </script>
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
                    <dd class="col-7 small">{{ $errorReport->graduate->institution->short_name }}</dd>
                    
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
