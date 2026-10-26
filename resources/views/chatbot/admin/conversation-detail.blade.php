@extends('layouts.nacvs')
@section('title', 'Conversation #' . $conversation->id)
@section('page-title', '💬 Conversation #' . $conversation->id)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('chatbot.admin.dashboard') }}">Chatbot</a></li>
    <li class="breadcrumb-item"><a href="{{ route('chatbot.admin.conversations') }}">Conversations</a></li>
    <li class="breadcrumb-item active">#{{ $conversation->id }}</li>
@endsection

@section('content')

{{-- Conversation Info --}}
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="nacvs-card p-3">
            <div class="text-muted small">User</div>
            <div class="fw-700">{{ $conversation->user?->name ?? 'Guest (Anonymous)' }}</div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="nacvs-card p-3">
            <div class="text-muted small">Role</div>
            <div class="fw-700">{{ $conversation->user_role ?? 'guest' }}</div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="nacvs-card p-3">
            <div class="text-muted small">Language</div>
            <div class="fw-700">{{ $conversation->language === 'am' ? '🇪🇹 Amharic' : '🇬🇧 English' }}</div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="nacvs-card p-3">
            <div class="text-muted small">Tokens Used</div>
            <div class="fw-700">{{ number_format($conversation->tokens_used) }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="nacvs-card p-3">
            <div class="text-muted small">Started</div>
            <div class="fw-700">{{ $conversation->created_at->format('M d, Y H:i') }}</div>
        </div>
    </div>
</div>

{{-- Chat Transcript --}}
<div class="nacvs-card mb-4">
    <div class="card-header"><h6 class="mb-0">📝 Full Transcript ({{ $conversation->messages->count() }} messages)</h6></div>
    <div class="card-body" style="max-height:500px; overflow-y:auto; background:#f8fafc;">
        @foreach($conversation->messages as $msg)
            <div class="d-flex mb-3 {{ $msg->sender === 'user' ? 'justify-content-end' : '' }}">
                <div style="max-width:75%; padding:10px 14px; border-radius:14px; font-size:.85rem;
                    {{ $msg->sender === 'user' ? 'background:#0a3d62;color:#fff;border-bottom-right-radius:4px;' : 'background:#e8ecf1;color:#0a3d62;border-bottom-left-radius:4px;' }}">
                    {!! nl2br(e($msg->content)) !!}
                    <div style="font-size:.65rem;opacity:.6;margin-top:4px;">
                        {{ $msg->sender === 'bot' ? '🤖' : '👤' }}
                        {{ $msg->created_at->format('H:i') }}
                        @if($msg->sender === 'bot')
                            · <span class="badge bg-{{ $msg->layer === 'keyword' ? 'success' : ($msg->layer === 'database' ? 'info' : ($msg->layer === 'ai' ? 'purple' : 'warning')) }}" style="font-size:.6rem;">{{ $msg->layer }}</span>
                            @if($msg->tokens_used > 0) · {{ $msg->tokens_used }} tokens @endif
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- Escalations for this conversation --}}
@if($conversation->escalations->isNotEmpty())
<div class="nacvs-card">
    <div class="card-header"><h6 class="mb-0">🔔 Escalations from this Conversation</h6></div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0">
            <thead><tr><th>Type</th><th>Question</th><th>Status</th><th>Response</th></tr></thead>
            <tbody>
                @foreach($conversation->escalations as $esc)
                <tr>
                    <td><span class="badge bg-warning text-dark">{{ $esc->type_label }}</span></td>
                    <td>{{ Str::limit($esc->user_question, 60) }}</td>
                    <td>
                        <span class="badge bg-{{ $esc->status === 'resolved' ? 'success' : ($esc->status === 'open' ? 'danger' : 'warning') }}">
                            {{ ucfirst($esc->status) }}
                        </span>
                    </td>
                    <td>{{ $esc->staff_response ?? '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

@endsection
