@extends('layouts.nacvs')
@section('title', 'Escalations')
@section('page-title', __('Chatbot Escalations'))
@section('page-icon', 'bell')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('chatbot.admin.dashboard') }}">Chatbot</a></li>
    <li class="breadcrumb-item active">Escalations</li>
@endsection

@section('content')

<div class="nacvs-card">
    <div class="card-header"><h6 class="mb-0">Escalation Tickets ({{ $escalations->total() }})</h6></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm mb-0 table-stack">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Type</th>
                        <th>User Question</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($escalations as $esc)
                    <tr>
                        <td data-label="ID">#{{ $esc->id }}</td>
                        <td data-label="Type"><span class="badge bg-warning text-dark">{{ $esc->type_label }}</span></td>
                        <td data-label="User Question" style="max-width:300px;" class="text-truncate" title="{{ $esc->user_question }}">{{ $esc->user_question }}</td>
                        <td data-label="Status">
                            @if($esc->status === 'open')
                                <span class="badge bg-danger">Open</span>
                            @elseif($esc->status === 'in_progress')
                                <span class="badge bg-warning text-dark">In Progress</span>
                            @else
                                <span class="badge bg-success">Resolved</span>
                            @endif
                        </td>
                        <td data-label="Created" class="text-muted small">{{ $esc->created_at->diffForHumans() }}</td>
                        <td data-label="Action">
                            @if($esc->status !== 'resolved')
                                <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#resolveModal{{ $esc->id }}">
                                    <i class="ph-duotone ph-check" aria-hidden="true"></i> Resolve
                                </button>
                            @else
                                <span class="text-muted small">
                                    By {{ $esc->resolvedBy?->name ?? 'Unknown' }}<br>
                                    <em>{{ Str::limit($esc->staff_response, 40) }}</em>
                                </span>
                            @endif
                        </td>
                    </tr>

                    {{-- Resolve Modal --}}
                    @if($esc->status !== 'resolved')
                    <div class="modal fade" id="resolveModal{{ $esc->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST" action="{{ route('chatbot.admin.escalations.resolve', $esc) }}">
                                    @csrf
                                    <div class="modal-header">
                                        <h6 class="modal-title">Resolve Escalation #{{ $esc->id }}</h6>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <p class="form-label fw-semibold mb-1">User's Question:</p>
                                            <p class="text-muted">{{ $esc->user_question }}</p>
                                        </div>
                                        <div class="mb-3">
                                            <label for="staff-response-{{ $esc->id }}" class="form-label fw-semibold">Your Response / Resolution:</label>
                                            <textarea id="staff-response-{{ $esc->id }}" name="staff_response" class="form-control" rows="3" required placeholder="Describe how this was resolved or the answer provided..."></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-success"><i class="ph-duotone ph-check-circle me-1" aria-hidden="true"></i> Mark as Resolved</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endif

                    @empty
                    <tr><td colspan="6" class="text-center text-muted py-4"><i class="ph-duotone ph-check-circle text-success me-2" aria-hidden="true"></i>No escalations — the chatbot is handling everything!</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $escalations->links() }}</div>
    </div>
</div>

@endsection
