@extends('layouts.nacvs')
@section('title', 'Conversations')
@section('page-title', '💬 Chatbot Conversations')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('chatbot.admin.dashboard') }}">Chatbot</a></li>
    <li class="breadcrumb-item active">Conversations</li>
@endsection

@section('content')

<div class="nacvs-card">
    <div class="card-header"><h6 class="mb-0">All Conversations ({{ $conversations->total() }})</h6></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm mb-0">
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
                        <td>#{{ $conv->id }}</td>
                        <td>{{ $conv->user?->name ?? 'Guest' }}</td>
                        <td><span class="badge bg-secondary">{{ $conv->user_role ?? 'guest' }}</span></td>
                        <td>{{ $conv->messages->count() }}</td>
                        <td>{{ number_format($conv->tokens_used) }}</td>
                        <td>{{ strtoupper($conv->language) }}</td>
                        <td class="text-muted small">{{ $conv->created_at->diffForHumans() }}</td>
                        <td>
                            <a href="{{ route('chatbot.admin.conversations.show', $conv) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye"></i>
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
