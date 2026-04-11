@extends('layouts.nacvs')
@section('title', 'Audit Logs')
@section('page-title', '📋 Full Audit Log')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('auditor.dashboard') }}">Audit</a></li>
    <li class="breadcrumb-item active">All Logs</li>
@endsection

@section('content')
<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="bi bi-journal-text me-2"></i>System Activity Log</h6>
        <span class="text-muted small">{{ $logs->total() }} records</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr><th>Time</th><th>Actor</th><th>Event</th><th>Description</th><th>Model</th><th>Log</th></tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td style="white-space:nowrap;">
                        <div style="font-size:.83rem;">{{ $log->created_at->format('d M Y') }}</div>
                        <small class="text-muted">{{ $log->created_at->format('H:i:s') }}</small>
                    </td>
                    <td>
                        @if($log->causer)
                            <div class="fw-600" style="font-size:.85rem;">{{ $log->causer->name }}</div>
                            <small class="text-muted">{{ $log->causer->email }}</small>
                        @else
                            <span class="text-muted">System</span>
                        @endif
                    </td>
                    <td>
                        <code class="bg-light px-2 py-1 rounded" style="font-size:.72rem;">
                            {{ $log->event ?? 'N/A' }}
                        </code>
                    </td>
                    <td style="max-width:280px;font-size:.83rem;">{{ Str::limit($log->description, 80) }}</td>
                    <td>
                        @if($log->subject_type)
                        <span class="badge bg-light text-dark border" style="font-size:.7rem;">
                            {{ class_basename($log->subject_type) }}
                            @if($log->subject_id) #{{ $log->subject_id }}@endif
                        </span>
                        @else <span class="text-muted">—</span> @endif
                    </td>
                    <td><span class="badge bg-secondary">{{ $log->log_name }}</span></td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-5 text-muted">
                    <i class="bi bi-journal-x fs-1 d-block mb-2 opacity-25"></i>No activity logged yet.
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3">{{ $logs->links() }}</div>
</div>
@endsection
