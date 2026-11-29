@extends('layouts.nacvs')
@section('title', __(':period report', ['period' => $report->periodLabel()]))
@section('page-title', __(':period report', ['period' => $report->periodLabel()]))
@section('page-icon', 'file-text')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route($routePrefix.'.index') }}">{{ __('Reports') }}</a></li>
    <li class="breadcrumb-item active">{{ $report->periodLabel() }}</li>
@endsection

@php
    $fmt = fn ($n) => is_null($n) ? '' : (floor($n) == $n ? number_format($n) : number_format($n, 2));
@endphp

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="text-muted small">
        <i class="ph-duotone ph-calendar me-1" aria-hidden="true"></i>{{ $report->rangeLabel() }}
        · {{ __('made by :name, :time', ['name' => $report->generatedBy?->name ?? '-', 'time' => $report->created_at->diffForHumans()]) }}
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route($routePrefix.'.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('All reports') }}</a>
        <a href="{{ route($routePrefix.'.pdf', $report) }}" class="btn btn-sm btn-primary"><i class="ph-duotone ph-download-simple me-1" aria-hidden="true"></i>{{ __('Download PDF') }}</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="nacvs-card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="ph-duotone ph-article me-2" aria-hidden="true"></i>{{ __('Summary') }}</span>
                @if($report->writtenByAi())
                    <span class="badge bg-info text-dark">{{ __('Written by AI from the numbers below') }}</span>
                @else
                    <span class="badge bg-secondary">{{ __('Standard text (AI not used)') }}</span>
                @endif
            </div>
            @php($summary = \App\Services\Reports\ReportSummary::parse($report->summary))
            <div class="card-body p-4">
                @if($summary['headline'])
                    <p class="fs-5 fw-semibold mb-3" style="text-wrap: balance">{!! \App\Services\Reports\ReportSummary::emphasiseNumbers($summary['headline']) !!}</p>
                @endif

                @if($summary['points'])
                <ul class="list-unstyled mb-0 d-flex flex-column gap-2">
                    @foreach($summary['points'] as $point)
                    <li class="d-flex gap-2 align-items-baseline">
                        <i class="ph-duotone ph-caret-right text-primary flex-shrink-0" aria-hidden="true"></i>
                        <span>
                            @if($point['topic'])<span class="fw-semibold">{{ $point['topic'] }}:</span>@endif
                            {!! \App\Services\Reports\ReportSummary::emphasiseNumbers($point['text']) !!}
                        </span>
                    </li>
                    @endforeach
                </ul>
                @endif

                {{-- Reports made before the headline-and-points format --}}
                @foreach($summary['paragraphs'] as $paragraph)
                    <p class="mb-3">{!! \App\Services\Reports\ReportSummary::emphasiseNumbers($paragraph) !!}</p>
                @endforeach
            </div>
        </div>

        @foreach($report->data['sections'] as $section)
        <div class="nacvs-table mb-4">
            <div class="table-header"><h6>{{ __($section['title']) }}</h6></div>
            <div class="table-responsive">
                <table class="table table-hover table-stack mb-0">
                    <thead><tr><th>{{ __('Measure') }}</th><th class="text-end">{{ __('This period') }}</th><th class="text-end">{{ __('Previous period') }}</th></tr></thead>
                    <tbody>
                        @foreach($section['rows'] as [$label, $current, $previous])
                        <tr>
                            <td data-label="{{ __('Measure') }}">{{ __($label) }}</td>
                            <td data-label="{{ __('This period') }}" class="text-end fw-semibold" style="font-variant-numeric: tabular-nums">{{ $fmt($current) }}</td>
                            <td data-label="{{ __('Previous period') }}" class="text-end text-muted" style="font-variant-numeric: tabular-nums">{{ is_null($previous) ? __('(now)') : $fmt($previous) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endforeach
    </div>

    <div class="col-xl-4">
        <div class="nacvs-card nacvs-card--warning mb-4">
            <div class="card-header"><i class="ph-duotone ph-warning-circle me-2" aria-hidden="true"></i>{{ __('Needs attention') }}</div>
            <div class="card-body p-3">
                @forelse($report->attention as $item)
                    <div class="d-flex gap-2 mb-2"><i class="ph-duotone ph-arrow-right text-warning mt-1" aria-hidden="true"></i><span>{{ $item }}</span></div>
                @empty
                    <p class="mb-0 text-muted"><i class="ph-duotone ph-checks text-success me-1" aria-hidden="true"></i>{{ __('Nothing needs attention.') }}</p>
                @endforelse
            </div>
        </div>

        @if(!empty($report->data['institutions']))
        <div class="nacvs-table">
            <div class="table-header"><h6>{{ __('By university') }}</h6></div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>{{ __('University') }}</th><th class="text-end" title="{{ __('Entered this period') }}">{{ __('Entered') }}</th><th class="text-end" title="{{ __('Certificates issued this period') }}">{{ __('Issued') }}</th><th class="text-end" title="{{ __('Waiting now, at the university and at the Ministry') }}">{{ __('Waiting') }}</th></tr></thead>
                    <tbody>
                        @foreach($report->data['institutions'] as $row)
                        <tr>
                            <td><small>{{ $row['name'] }}</small></td>
                            <td class="text-end">{{ $row['entered'] }}</td>
                            <td class="text-end">{{ $row['issued'] }}</td>
                            <td class="text-end">{{ $row['waiting_university'] + $row['waiting_ministry'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
