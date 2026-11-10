@extends('layouts.nacvs')
@section('title', 'Audit Dashboard')
@section('page-title', __('National Audit Dashboard'))
@section('page-icon', 'notepad')
@section('breadcrumb')
    <li class="breadcrumb-item active">Audit Logs</li>
@endsection

@section('content')
<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="ph-duotone ph-notepad me-2" aria-hidden="true"></i>Recent System Activity</h6>
        <a href="{{ route('auditor.logs') }}" class="btn btn-sm btn-outline-primary">Full Audit Log</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-stack">
            <thead>
                <tr><th>When</th><th>Actor</th><th>Event</th><th>Description</th><th>Log Name</th></tr>
            </thead>
            <tbody>
                @forelse($recentLogs as $log)
                <tr>
                    <td data-label="When"><small class="text-muted">{{ $log->created_at->format('d M H:i') }}</small></td>
                    <td data-label="Actor">
                        @if($log->causer)
                            <div class="fw-semibold fs-sm">{{ $log->causer->name }}</div>
                            <small class="text-muted">{{ $log->causer->email }}</small>
                        @else
                            <span class="text-muted">System</span>
                        @endif
                    </td>
                    <td data-label="Event"><code class="bg-light px-2 py-1 rounded fs-xs">{{ $log->event }}</code></td>
                    <td data-label="Description" class="cell-truncate fs-sm">{{ Str::limit($log->description, 80) }}</td>
                    <td data-label="Log Name"><span class="badge bg-secondary">{{ $log->log_name }}</span></td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center py-5 text-muted">
                    <i class="ph-duotone ph-file-x fs-1 d-block mb-2 opacity-25" aria-hidden="true"></i>No activity logged yet.
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
