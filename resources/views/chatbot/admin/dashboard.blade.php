@extends('layouts.nacvs')
@section('title', 'Chatbot Dashboard')
@section('page-title', __('AI Chatbot Dashboard'))
@section('page-icon', 'robot')
@section('breadcrumb')
    <li class="breadcrumb-item active">Chatbot Admin</li>
@endsection

@section('content')

{{-- Performance Stats --}}
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="nacvs-card p-3 text-center">
            <div class="fs-2 fw-extrabold text-tone-primary">{{ number_format($stats['total_conversations']) }}</div>
            <div class="text-muted small">Total Conversations</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="nacvs-card p-3 text-center">
            <div class="fs-2 fw-extrabold text-tone-success">{{ number_format($stats['today_conversations']) }}</div>
            <div class="text-muted small">Today's Conversations</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="nacvs-card p-3 text-center">
            <div class="fs-2 fw-extrabold text-tone-orange">{{ number_format($stats['open_escalations']) }}</div>
            <div class="text-muted small">Open Escalations</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="nacvs-card p-3 text-center">
            <div class="fs-2 fw-extrabold text-tone-purple">{{ number_format($stats['total_tokens_used']) }}</div>
            <div class="text-muted small">Total Tokens Used</div>
        </div>
    </div>
</div>

{{-- Token Efficiency Chart --}}
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="nacvs-card">
            <div class="card-header"><h6 class="mb-0"><i class="ph-duotone ph-chart-line me-2" aria-hidden="true"></i>Response Source Distribution</h6></div>
            <div class="card-body"><div class="chart-box chart-box--sm">
                <canvas id="layerChart" role="img" aria-label="Response source distribution chart"></canvas></div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="nacvs-card">
            <div class="card-header"><h6 class="mb-0"><i class="ph-duotone ph-lightning me-2" aria-hidden="true"></i>Token Efficiency</h6></div>
            <div class="card-body">
                @php
                    $total = $stats['keyword_answered'] + $stats['db_answered'] + $stats['ai_answered'] + $stats['escalated'];
                    $freePercent = $total > 0 ? round((($stats['keyword_answered'] + $stats['db_answered']) / $total) * 100) : 0;
                @endphp
                <div class="text-center mb-3">
                    <div class="big-number text-tone-success">{{ $freePercent }}%</div>
                    <div class="text-muted">Answered Without Using AI Tokens</div>
                </div>
                <div class="row text-center">
                    <div class="col-3">
                        <div class="fw-bold text-tone-success">{{ $stats['keyword_answered'] }}</div>
                        <div class="text-muted fs-2xs">Keyword</div>
                    </div>
                    <div class="col-3">
                        <div class="fw-bold text-tone-info">{{ $stats['db_answered'] }}</div>
                        <div class="text-muted fs-2xs">Database</div>
                    </div>
                    <div class="col-3">
                        <div class="fw-bold text-tone-purple">{{ $stats['ai_answered'] }}</div>
                        <div class="text-muted fs-2xs">AI (Groq)</div>
                    </div>
                    <div class="col-3">
                        <div class="fw-bold text-tone-orange">{{ $stats['escalated'] }}</div>
                        <div class="text-muted fs-2xs">Escalated</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Answer quality (visitor thumbs up/down) and today's AI spending --}}
@php
    $rated = $quality['helpful'] + $quality['not_helpful'];
    $ai = $quality['ai'];
    $budgetUsed = $ai['budget'] > 0 ? min(100, round($ai['tokens'] / $ai['budget'] * 100)) : 0;
@endphp
<div class="row g-3 mb-4">
    <div class="col-md-5">
        <div class="nacvs-card h-100">
            <div class="card-header"><h2 class="h6 mb-0"><i class="ph-duotone ph-thumbs-up me-2" aria-hidden="true"></i>Answer Ratings</h2></div>
            <div class="card-body">
                @if($rated === 0)
                    <p class="text-muted mb-0">No ratings yet. Visitors can rate each answer with <i class="ph-duotone ph-thumbs-up" aria-hidden="true"></i> or <i class="ph-duotone ph-thumbs-down" aria-hidden="true"></i>.</p>
                @else
                    <div class="d-flex align-items-baseline gap-3 mb-2">
                        <div class="big-number text-tone-success">{{ round($quality['helpful'] / $rated * 100) }}%</div>
                        <div class="text-muted">helpful ({{ $quality['helpful'] }} <i class="ph-duotone ph-thumbs-up" aria-hidden="true"></i> · {{ $quality['not_helpful'] }} <i class="ph-duotone ph-thumbs-down" aria-hidden="true"></i>)</div>
                    </div>
                    @if($unhelpfulAnswers->isNotEmpty())
                        <div class="fs-xs fw-semibold text-muted text-uppercase ls-wide mb-1">Latest <i class="ph-duotone ph-thumbs-down" aria-hidden="true"></i> answers</div>
                        <ul class="list-unstyled mb-0 fs-sm">
                            @foreach($unhelpfulAnswers as $answer)
                                <li class="text-truncate">
                                    <a href="{{ route('chatbot.admin.conversations.show', $answer->conversation_id) }}">{{ Str::limit($answer->content, 90) }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="nacvs-card h-100">
            <div class="card-header"><h2 class="h6 mb-0"><i class="ph-duotone ph-cpu me-2" aria-hidden="true"></i>AI Usage Today</h2></div>
            <div class="card-body">
                @if(!$ai['configured'])
                    <p class="text-muted mb-0">No AI key configured: questions the FAQs can't answer go to staff.</p>
                @else
                    <div class="d-flex justify-content-between fs-sm mb-1">
                        <span>{{ number_format($ai['tokens']) }} of {{ number_format($ai['budget']) }} tokens</span>
                        <span class="text-muted">{{ $budgetUsed }}%</span>
                    </div>
                    <div class="progress mb-3" role="progressbar" aria-label="AI tokens used today" aria-valuenow="{{ $budgetUsed }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar {{ $budgetUsed >= 90 ? 'bg-danger' : '' }}" style="width: {{ $budgetUsed }}%"></div>
                    </div>
                    @if($ai['paused'])
                        <div class="alert alert-warning mb-0 py-2"><i class="ph-duotone ph-pause-circle me-1" aria-hidden="true"></i>AI paused for up to a minute after repeated errors from Groq.</div>
                    @else
                        <p class="text-muted fs-sm mb-0">When the daily budget is used up, the bot keeps answering from FAQs and offers to pass questions to staff.</p>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Open Escalations --}}
<div class="row g-3 mb-4">
    <div class="col-md-7">
        <div class="nacvs-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="ph-duotone ph-bell me-2" aria-hidden="true"></i>Open Escalations</h6>
                <a href="{{ route('chatbot.admin.escalations') }}" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                @if($recentEscalations->isEmpty())
                    <div class="text-center text-muted py-4"><i class="ph-duotone ph-check-circle text-success me-2" aria-hidden="true"></i>No open escalations — all caught up!</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 table-stack">
                            <thead><tr><th>Type</th><th>Question</th><th>Time</th></tr></thead>
                            <tbody>
                                @foreach($recentEscalations as $esc)
                                <tr>
                                    <td data-label="Type"><span class="badge bg-warning text-dark">{{ $esc->type_label }}</span></td>
                                    <td data-label="Question" style="max-width:220px;" class="text-truncate">{{ $esc->user_question }}</td>
                                    <td data-label="Time" class="text-muted small">{{ $esc->created_at->diffForHumans() }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="nacvs-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="ph-duotone ph-fire me-2" aria-hidden="true"></i>Top FAQ Questions</h6>
                <a href="{{ route('chatbot.admin.faqs') }}" class="btn btn-sm btn-outline-primary">Manage</a>
            </div>
            <div class="card-body p-0">
                @if($topFaqs->isEmpty())
                    <div class="text-center text-muted py-4">No FAQs yet. Add some to the knowledge base!</div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach($topFaqs as $faq)
                            <li class="list-group-item d-flex justify-content-between px-3 py-2">
                                <span class="text-truncate fs-sm">{{ $faq->question }}</span>
                                <span class="badge bg-primary rounded-pill">{{ $faq->use_count }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>

@push('scripts')
@vite('resources/js/charts.js')
<script>
// nacvsChart comes from charts.js (loaded above), which has run by DOMContentLoaded
document.addEventListener('DOMContentLoaded', () => {
    nacvsChart(document.getElementById('layerChart'), (colors) => ({
        type: 'doughnut',
        data: {
            labels: ['Keyword Match', 'Database Lookup', 'AI (Groq)', 'Escalated'],
            datasets: [{
                data: [{{ $stats['keyword_answered'] }}, {{ $stats['db_answered'] }}, {{ $stats['ai_answered'] }}, {{ $stats['escalated'] }}],
                // Same colours as the numbers beside the chart: green, cyan, purple, amber
                backgroundColor: [colors[1], colors[5], colors[4], colors[2]],
                borderWidth: 0,
            }]
        },
        options: { plugins: { legend: { position: 'bottom' } } }
    }));
});
</script>
@endpush

@endsection
