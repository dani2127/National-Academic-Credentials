@extends('layouts.nacvs')
@section('title', 'Fraud Flags')
@section('page-title', __('Fraud Flag Management'))
@section('page-icon', 'shield-warning')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('ministry.dashboard') }}">Ministry</a></li>
    <li class="breadcrumb-item active">Fraud Flags</li>
@endsection

@section('content')
<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="ph-duotone ph-shield-warning text-danger me-2" aria-hidden="true"></i>All Fraud Flags</h6>
        <span class="badge bg-danger">{{ $openCount }} Open</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-stack">
            <thead>
                <tr><th>Graduate</th><th>Institution</th><th>Type</th><th>Description</th><th>Status</th><th>Flagged</th><th>Actions</th></tr>
            </thead>
            <tbody>
                @forelse($flags as $flag)
                <tr>
                    <td data-label="Graduate">
                        <div class="fw-semibold">{{ $flag->graduate?->full_name }}</div>
                        <small class="text-muted">{{ $flag->graduate?->certificate_number ?? 'No cert' }}</small>
                    </td>
                    <td data-label="Institution"><span class="badge bg-light text-dark border">{{ $flag->graduate?->institution?->short_name }}</span></td>
                    <td data-label="Type">
                        <span class="badge bg-danger fs-2xs">
                            {{ ucwords(str_replace('_', ' ', $flag->flag_type)) }}
                        </span>
                    </td>
                    <td data-label="Description" class="cell-truncate fs-sm">{{ Str::limit($flag->description, 70) }}</td>
                    <td data-label="Status">
                        <x-status-badge :for="$flag" />
                    </td>
                    <td data-label="Flagged"><small class="text-muted">{{ $flag->created_at->diffForHumans() }}</small></td>
                    <td data-label="Actions">
                        @if($flag->status === \App\Models\FraudFlag::STATUS_OPEN)
                        <form method="POST" action="{{ route('ministry.fraud.resolve', $flag) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-success"
                                onclick="return confirm('Mark as resolved?')">
                                <i class="ph-duotone ph-check" aria-hidden="true"></i> Resolve
                            </button>
                        </form>
                        @endif
                        <a href="{{ route('ministry.credentials.show', $flag->graduate_id) }}" class="btn btn-sm btn-outline-primary ms-1">
                            <i class="ph-duotone ph-eye" aria-hidden="true"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-5 text-muted">
                    <i class="ph-duotone ph-shield-check fs-1 d-block mb-2 text-success" aria-hidden="true"></i>
                    <strong>No fraud flags found.</strong>
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3">{{ $flags->links() }}</div>
</div>

{{-- Reports sent by the public through the chat assistant --}}
<div class="nacvs-table mt-4">
    <div class="table-header">
        <h6><i class="ph-duotone ph-chat-text text-warning me-2" aria-hidden="true"></i>{{ __('Reports from the public (chat assistant)') }}</h6>
        <span class="badge {{ $openReportCount ? 'bg-danger' : 'bg-secondary' }}">{{ $openReportCount }} {{ __('Open') }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-stack">
            <thead>
                <tr><th>{{ __('Report') }}</th><th>{{ __('Status') }}</th><th>{{ __('Received') }}</th><th>{{ __('Actions') }}</th></tr>
            </thead>
            <tbody>
                @forelse($publicReports as $report)
                <tr>
                    <td data-label="{{ __('Report') }}" class="fs-sm">
                        {{ $report->user_question }}
                        @if($report->staff_response)
                            <div class="text-muted fs-xs mt-1"><i class="ph-duotone ph-arrow-bend-up-left me-1" aria-hidden="true"></i>{{ $report->staff_response }}
                                @if($report->resolvedBy) — {{ $report->resolvedBy->name }} @endif</div>
                        @endif
                    </td>
                    <td data-label="{{ __('Status') }}">
                        <span class="badge {{ $report->status === 'open' ? 'bg-danger' : 'bg-success' }}">{{ $report->status === 'open' ? __('Open') : __('Reviewed') }}</span>
                    </td>
                    <td data-label="{{ __('Received') }}"><small class="text-muted">{{ $report->created_at->diffForHumans() }}</small></td>
                    <td data-label="{{ __('Actions') }}">
                        @if($report->status === 'open')
                        <form method="POST" action="{{ route('ministry.fraud.reports.resolve', $report) }}" class="d-flex gap-2 justify-content-end">
                            @csrf
                            <label for="report-notes-{{ $report->id }}" class="visually-hidden">{{ __('Notes') }}</label>
                            <input id="report-notes-{{ $report->id }}" type="text" name="notes" class="form-control form-control-sm" placeholder="{{ __('Notes (optional)') }}" maxlength="1000">
                            <button type="submit" class="btn btn-sm btn-success text-nowrap">
                                <i class="ph-duotone ph-check" aria-hidden="true"></i> {{ __('Mark reviewed') }}
                            </button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center py-4 text-muted">{{ __('No reports from the public yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
