@extends('layouts.nacvs')
@section('title', 'Audit Logs')
@section('page-title', __('Full Audit Log'))
@section('page-icon', 'notepad')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('auditor.dashboard') }}">Audit</a></li>
    <li class="breadcrumb-item active">All Logs</li>
@endsection

@section('content')
<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="ph-duotone ph-notepad me-2" aria-hidden="true"></i>System Activity Log</h6>
        <span class="text-muted small">{{ $logs->total() }} records</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-stack">
            <thead>
                <tr><th>Time</th><th>Actor</th><th>Event</th><th>Description</th><th>Model</th><th>Log</th></tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td data-label="Time" class="text-nowrap">
                        <div class="fs-sm">{{ $log->created_at->format('d M Y') }}</div>
                        <small class="text-muted">{{ $log->created_at->format('H:i:s') }}</small>
                    </td>
                    <td data-label="Actor">
                        @if($log->causer)
                            <div class="fw-semibold fs-sm">{{ $log->causer->name }}</div>
                            <small class="text-muted">{{ $log->causer->email }}</small>
                        @else
                            <span class="text-muted">System</span>
                        @endif
                    </td>
                    <td data-label="Event">
                        <code class="bg-light px-2 py-1 rounded fs-2xs">
                            {{ $log->event ?? 'N/A' }}
                        </code>
                    </td>
                    <td data-label="Description" class="cell-truncate fs-sm">{{ Str::limit($log->description, 80) }}</td>
                    <td data-label="Model">
                        @if($log->subject_type)
                        <span class="badge bg-light text-dark border fs-2xs">
                            {{ class_basename($log->subject_type) }}
                            @if($log->subject_id) #{{ $log->subject_id }}@endif
                        </span>
                        @else <span class="text-muted">—</span> @endif
                    </td>
                    <td data-label="Log"><span class="badge bg-secondary">{{ $log->log_name }}</span></td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-5 text-muted">
                    <i class="ph-duotone ph-file-x fs-1 d-block mb-2 opacity-25" aria-hidden="true"></i>No activity logged yet.
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3">{{ $logs->links() }}</div>
</div>
@endsection
