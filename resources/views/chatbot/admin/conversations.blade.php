@extends('layouts.nacvs')
@section('title', 'Conversations')
@section('page-title', __('Chatbot Conversations'))
@section('page-icon', 'chat-text')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('chatbot.admin.dashboard') }}">Chatbot</a></li>
    <li class="breadcrumb-item active">Conversations</li>
@endsection

@section('content')

<div class="nacvs-card">
    <div class="card-header"><h6 class="mb-0">All Conversations ({{ $conversations->total() }})</h6></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm mb-0 table-stack">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Role</th>
                        <th>Messages</th>
                        <th>Tokens</th>
                        <th>Lang</th>
                        <th>Started</th>
                        <th>View</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($conversations as $conv)
                    <tr>
                        <td data-label="ID">#{{ $conv->id }}</td>
                        <td data-label="User">{{ $conv->user?->name ?? 'Guest' }}</td>
                        <td data-label="Role"><span class="badge bg-secondary">{{ $conv->user_role ?? 'guest' }}</span></td>
                        <td data-label="Messages">{{ $conv->messages_count }}</td>
                        <td data-label="Tokens">{{ number_format($conv->tokens_used) }}</td>
                        <td data-label="Lang">{{ strtoupper($conv->language) }}</td>
                        <td data-label="Started" class="text-muted small">{{ $conv->created_at->diffForHumans() }}</td>
                        <td data-label="View">
                            <a href="{{ route('chatbot.admin.conversations.show', $conv) }}" class="btn btn-sm btn-outline-primary">
                                <i class="ph-duotone ph-eye" aria-hidden="true"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No conversations yet. The chatbot is waiting for its first user!</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $conversations->links() }}</div>
    </div>
</div>

@endsection
