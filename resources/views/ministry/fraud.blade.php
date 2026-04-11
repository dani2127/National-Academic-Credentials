@extends('layouts.nacvs')
@section('title', 'Fraud Flags')
@section('page-title', '🚨 Fraud Flag Management')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('ministry.dashboard') }}">Ministry</a></li>
    <li class="breadcrumb-item active">Fraud Flags</li>
@endsection

@section('content')
<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="bi bi-shield-exclamation text-danger me-2"></i>All Fraud Flags</h6>
        <span class="badge bg-danger">{{ $flags->where('status','open')->count() }} Open</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr><th>Graduate</th><th>Institution</th><th>Type</th><th>Description</th><th>Status</th><th>Flagged</th><th>Actions</th></tr>
            </thead>
            <tbody>
                @forelse($flags as $flag)
                <tr>
                    <td>
                        <div class="fw-600">{{ $flag->graduate?->full_name }}</div>
                        <small class="text-muted">{{ $flag->graduate?->certificate_number ?? 'No cert' }}</small>
                    </td>
                    <td><span class="badge bg-light text-dark border">{{ $flag->graduate?->institution?->short_name }}</span></td>
                    <td>
                        <span class="badge bg-danger" style="font-size:.72rem;">
                            {{ ucwords(str_replace('_', ' ', $flag->flag_type)) }}
                        </span>
                    </td>
                    <td style="max-width:250px;font-size:.83rem;">{{ Str::limit($flag->description, 70) }}</td>
                    <td>
                        <span class="badge {{ $flag->status === 'open' ? 'bg-danger' : 'bg-success' }}">
                            {{ ucfirst($flag->status) }}
                        </span>
                    </td>
                    <td><small class="text-muted">{{ $flag->created_at->diffForHumans() }}</small></td>
                    <td>
                        @if($flag->status === 'open')
                        <form method="POST" action="{{ route('ministry.fraud.resolve', $flag) }}" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-success"
                                onclick="return confirm('Mark as resolved?')">
                                <i class="bi bi-check"></i> Resolve
                            </button>
                        </form>
                        @endif
                        <a href="{{ route('ministry.credentials.show', $flag->graduate_id) }}" class="btn btn-sm btn-outline-primary ms-1">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-5 text-muted">
                    <i class="bi bi-shield-check fs-1 d-block mb-2 text-success"></i>
                    <strong>No fraud flags found.</strong>
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3">{{ $flags->links() }}</div>
</div>
@endsection
