@extends('layouts.nacvs')
@section('title', __('Reports'))
@section('page-title', __('Reports'))
@section('page-icon', 'file-text')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route($audience === 'super-admin' ? 'admin.dashboard' : 'ministry.dashboard') }}">{{ $audience === 'super-admin' ? __('Admin') : __('Ministry') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Reports') }}</li>
@endsection

@section('content')
<div class="nacvs-card mb-4">
    <div class="card-body p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <h5 class="fw-bold mb-1">{{ __('Summary reports') }}</h5>
            <p class="text-muted mb-0">{{ __('A written summary of what happened in NACVS, with the numbers behind it. The numbers are counted by the system; the AI only writes the text.') }}</p>
        </div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#generateReportModal">
            <i class="ph-duotone ph-magic-wand me-1" aria-hidden="true"></i>{{ __('Generate report') }}
        </button>
    </div>
</div>

<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="ph-duotone ph-clock-counter-clockwise me-2 text-primary" aria-hidden="true"></i>{{ __('Past reports') }}</h6>
        <span class="badge bg-secondary">{{ $reports->count() }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-stack mb-0">
            <thead>
                <tr><th>{{ __('Report') }}</th><th>{{ __('Covers') }}</th><th>{{ __('Summary by') }}</th><th>{{ __('Made by') }}</th><th class="text-end">{{ __('Action') }}</th></tr>
            </thead>
            <tbody>
                @forelse($reports as $report)
                <tr>
                    <td data-label="{{ __('Report') }}" class="fw-semibold">{{ __(':period report', ['period' => $report->periodLabel()]) }}</td>
                    <td data-label="{{ __('Covers') }}"><small>{{ $report->rangeLabel() }}</small></td>
                    <td data-label="{{ __('Summary by') }}">
                        @if($report->writtenByAi())
                            <span class="badge bg-info text-dark">{{ __('AI') }}</span>
                        @else
                            <span class="badge bg-secondary">{{ __('Standard text') }}</span>
                        @endif
                    </td>
                    <td data-label="{{ __('Made by') }}"><small>{{ $report->generatedBy?->name ?? '-' }}<br><span class="text-muted">{{ $report->created_at->diffForHumans() }}</span></small></td>
                    <td data-label="{{ __('Action') }}" class="text-end">
                        <div class="d-flex gap-2 justify-content-end">
                            <a href="{{ route($routePrefix.'.show', $report) }}" class="btn btn-sm btn-outline-primary">{{ __('Open') }}</a>
                            <a href="{{ route($routePrefix.'.pdf', $report) }}" class="btn btn-sm btn-outline-secondary"><i class="ph-duotone ph-download-simple me-1" aria-hidden="true"></i>{{ __('PDF') }}</a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center py-5 text-muted">
                    <i class="ph-duotone ph-file-text fs-1 d-block mb-2" aria-hidden="true"></i>
                    {{ __('No reports yet. Use "Generate report" to make the first one.') }}
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Generate: pick the period, then the report is made --}}
<div class="modal fade" id="generateReportModal" tabindex="-1" aria-labelledby="generateReportTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route($routePrefix.'.store') }}" id="generateReportForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="generateReportTitle"><i class="ph-duotone ph-magic-wand me-2" aria-hidden="true"></i>{{ __('Generate report') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-3">{{ __('Which period should the report cover? It is compared with the period just before it.') }}</p>
                    <div class="d-grid gap-2">
                        @foreach([
                            'daily' => ['ph-calendar-blank', __('Last 24 hours')],
                            'weekly' => ['ph-calendar', __('Last 7 days')],
                            'monthly' => ['ph-calendar-check', __('Last 30 days')],
                        ] as $value => [$icon, $hint])
                        <button type="submit" name="period" value="{{ $value }}" class="btn btn-outline-primary text-start d-flex align-items-center gap-3 py-3">
                            <i class="ph-duotone {{ $icon }} fs-3" aria-hidden="true"></i>
                            <span><span class="fw-bold d-block">{{ __($periods[$value][0]) }}</span><small class="text-muted">{{ $hint }}</small></span>
                        </button>
                        @endforeach
                    </div>
                    <p class="small text-muted mt-3 mb-0" id="generateReportWait" hidden>
                        <span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>{{ __('Counting and writing the report. This takes a few seconds.') }}
                    </p>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Show progress and stop double clicks while the report is being made
    document.getElementById('generateReportForm')?.addEventListener('submit', (event) => {
        const form = event.currentTarget;
        setTimeout(() => form.querySelectorAll('button[type=submit]').forEach((b) => { b.disabled = true; }), 0);
        document.getElementById('generateReportWait').hidden = false;
    });
</script>
@endpush
