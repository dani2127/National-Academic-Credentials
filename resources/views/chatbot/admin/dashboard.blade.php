@extends('layouts.nacvs')
@section('title', 'Chatbot Dashboard')
@section('page-title', '🤖 AI Chatbot Dashboard')
@section('breadcrumb')
    <li class="breadcrumb-item active">Chatbot Admin</li>
@endsection

@section('content')

{{-- Performance Stats --}}
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="nacvs-card p-3 text-center">
            <div style="font-size:2rem;font-weight:800;color:var(--nacvs-primary);">{{ number_format($stats['total_conversations']) }}</div>
            <div class="text-muted small">Total Conversations</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="nacvs-card p-3 text-center">
            <div style="font-size:2rem;font-weight:800;color:#27ae60;">{{ number_format($stats['today_conversations']) }}</div>
            <div class="text-muted small">Today's Conversations</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="nacvs-card p-3 text-center">
            <div style="font-size:2rem;font-weight:800;color:#e67e22;">{{ number_format($stats['open_escalations']) }}</div>
            <div class="text-muted small">Open Escalations</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="nacvs-card p-3 text-center">
            <div style="font-size:2rem;font-weight:800;color:#8e44ad;">{{ number_format($stats['total_tokens_used']) }}</div>
            <div class="text-muted small">Total Tokens Used</div>
        </div>
    </div>
</div>

{{-- Token Efficiency Chart --}}
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="nacvs-card">
            <div class="card-header"><h6 class="mb-0">📊 Response Source Distribution</h6></div>
            <div class="card-body" style="height:250px;">
                <canvas id="layerChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="nacvs-card">
            <div class="card-header"><h6 class="mb-0">⚡ Token Efficiency</h6></div>
            <div class="card-body">
                @php
                    $total = $stats['keyword_answered'] + $stats['db_answered'] + $stats['ai_answered'] + $stats['escalated'];
                    $freePercent = $total > 0 ? round((($stats['keyword_answered'] + $stats['db_answered']) / $total) * 100) : 0;
                @endphp
                <div class="text-center mb-3">
                    <div style="font-size:3rem;font-weight:900;color:#27ae60;">{{ $freePercent }}%</div>
                    <div class="text-muted">Answered Without Using AI Tokens</div>
                </div>
                <div class="row text-center">
                    <div class="col-3">
                        <div style="font-weight:700;color:#27ae60;">{{ $stats['keyword_answered'] }}</div>
                        <div class="text-muted" style="font-size:.7rem;">Keyword</div>
                    </div>
                    <div class="col-3">
                        <div style="font-weight:700;color:#2980b9;">{{ $stats['db_answered'] }}</div>
                        <div class="text-muted" style="font-size:.7rem;">Database</div>
                    </div>
                    <div class="col-3">
                        <div style="font-weight:700;color:#8e44ad;">{{ $stats['ai_answered'] }}</div>
                        <div class="text-muted" style="font-size:.7rem;">AI (Groq)</div>
                    </div>
                    <div class="col-3">
                        <div style="font-weight:700;color:#e67e22;">{{ $stats['escalated'] }}</div>
                        <div class="text-muted" style="font-size:.7rem;">Escalated</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Open Escalations --}}
<div class="row g-3 mb-4">
    <div class="col-md-7">
        <div class="nacvs-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">🔔 Open Escalations</h6>
                <a href="{{ route('chatbot.admin.escalations') }}" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                @if($recentEscalations->isEmpty())
                    <div class="text-center text-muted py-4">✅ No open escalations — all caught up!</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Type</th><th>Question</th><th>Time</th></tr></thead>
                            <tbody>
                                @foreach($recentEscalations as $esc)
                                <tr>
                                    <td><span class="badge bg-warning text-dark">{{ $esc->type_label }}</span></td>
                                    <td style="max-width:220px;" class="text-truncate">{{ $esc->user_question }}</td>
                                    <td class="text-muted small">{{ $esc->created_at->diffForHumans() }}</td>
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
                <h6 class="mb-0">🔥 Top FAQ Questions</h6>
                <a href="{{ route('chatbot.admin.faqs') }}" class="btn btn-sm btn-outline-primary">Manage</a>
            </div>
            <div class="card-body p-0">
                @if($topFaqs->isEmpty())
                    <div class="text-center text-muted py-4">No FAQs yet. Add some to the knowledge base!</div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach($topFaqs as $faq)
                            <li class="list-group-item d-flex justify-content-between px-3 py-2">
                                <span style="font-size:.82rem;" class="text-truncate">{{ $faq->question }}</span>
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
// Chart comes from charts.js (loaded above), which has run by DOMContentLoaded
document.addEventListener('DOMContentLoaded', () => {
    new Chart(document.getElementById('layerChart'), {
        type: 'doughnut',
        data: {
            labels: ['Keyword Match', 'Database Lookup', 'AI (Groq)', 'Escalated'],
            datasets: [{
                data: [{{ $stats['keyword_answered'] }}, {{ $stats['db_answered'] }}, {{ $stats['ai_answered'] }}, {{ $stats['escalated'] }}],
                backgroundColor: ['#27ae60', '#2980b9', '#8e44ad', '#e67e22'],
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });
});
</script>
@endpush

@endsection
