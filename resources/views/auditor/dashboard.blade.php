@extends('layouts.nacvs')
@section('title', 'Audit Dashboard')
@section('page-title', '📋 National Audit Dashboard')
@section('breadcrumb')
    <li class="breadcrumb-item active">Audit Logs</li>
@endsection

@section('content')
<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="bi bi-journal-text me-2"></i>Recent System Activity</h6>
        <a href="{{ route('auditor.logs') }}" class="btn btn-sm btn-outline-primary">Full Audit Log</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr><th>When</th><th>Actor</th><th>Event</th><th>Description</th><th>Log Name</th></tr>
            </thead>
            <tbody>
                @forelse($recentLogs as $log)
                <tr>
                    <td><small class="text-muted">{{ $log->created_at->format('d M H:i') }}</small></td>
                    <td>
                        @if($log->causer)
                            <div class="fw-600" style="font-size:.85rem;">{{ $log->causer->name }}</div>
                            <small class="text-muted">{{ $log->causer->email }}</small>
                        @else
                            <span class="text-muted">System</span>
                        @endif
                    </td>
                    <td><code class="bg-light px-2 py-1 rounded" style="font-size:.75rem;">{{ $log->event }}</code></td>
                    <td style="max-width:300px;font-size:.85rem;">{{ Str::limit($log->description, 80) }}</td>
                    <td><span class="badge bg-secondary">{{ $log->log_name }}</span></td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center py-5 text-muted">
                    <i class="bi bi-journal-x fs-1 d-block mb-2 opacity-25"></i>No activity logged yet.
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
