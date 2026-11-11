@extends('layouts.nacvs')
@section('title', 'Conversation #' . $conversation->id)
@section('page-title', __('Conversation') . ' #' . $conversation->id)
@section('page-icon', 'chat-text')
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
            <div class="fw-bold">{{ $conversation->user?->name ?? 'Guest (Anonymous)' }}</div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="nacvs-card p-3">
            <div class="text-muted small">Role</div>
            <div class="fw-bold">{{ $conversation->user_role ?? 'guest' }}</div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="nacvs-card p-3">
            <div class="text-muted small">Language</div>
            <div class="fw-bold">{{ $conversation->language === 'am' ? __('Amharic') : __('English') }}</div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="nacvs-card p-3">
            <div class="text-muted small">Tokens Used</div>
            <div class="fw-bold">{{ number_format($conversation->tokens_used) }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="nacvs-card p-3">
            <div class="text-muted small">Started</div>
            <div class="fw-bold">{{ $conversation->created_at->format('M d, Y H:i') }}</div>
        </div>
    </div>
</div>

{{-- Chat Transcript --}}
<div class="nacvs-card mb-4">
    <div class="card-header"><h6 class="mb-0"><i class="ph-duotone ph-notepad me-2" aria-hidden="true"></i>Full Transcript ({{ $conversation->messages->count() }} messages)</h6></div>
    <div class="card-body transcript">
        @foreach($conversation->messages as $msg)
            <div class="d-flex mb-3 {{ $msg->sender === 'user' ? 'justify-content-end' : '' }}">
                <div class="transcript-msg {{ $msg->sender === 'user' ? 'transcript-msg--user' : 'transcript-msg--bot' }}">
                    {!! nl2br(\App\Support\Emoji::icons(e($msg->content))) !!}
                    <div class="transcript-meta">
                        <i class="ph-duotone {{ $msg->sender === 'bot' ? 'ph-robot' : 'ph-user' }}" aria-hidden="true"></i>
                        {{ $msg->created_at->format('H:i') }}
                        @if($msg->sender === 'bot')
                            · <span class="badge bg-{{ $msg->layer === 'keyword' ? 'success' : ($msg->layer === 'database' ? 'info' : ($msg->layer === 'ai' ? 'purple' : 'warning')) }} fs-2xs">{{ $msg->layer }}</span>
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
    <div class="card-header"><h6 class="mb-0"><i class="ph-duotone ph-bell me-2" aria-hidden="true"></i>Escalations from this Conversation</h6></div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0 table-stack">
            <thead><tr><th>Type</th><th>Question</th><th>Status</th><th>Response</th></tr></thead>
            <tbody>
                @foreach($conversation->escalations as $esc)
                <tr>
                    <td data-label="Type"><span class="badge bg-warning text-dark">{{ $esc->type_label }}</span></td>
                    <td data-label="Question">{{ Str::limit($esc->user_question, 60) }}</td>
                    <td data-label="Status">
                        <span class="badge bg-{{ $esc->status === 'resolved' ? 'success' : ($esc->status === 'open' ? 'danger' : 'warning') }}">
                            {{ ucfirst($esc->status) }}
                        </span>
                    </td>
                    <td data-label="Response">{{ $esc->staff_response ?? '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

@endsection
