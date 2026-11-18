@extends('layouts.nacvs')

@section('title', __('Ministry dashboard'))
@section('page-title', __('Ministry dashboard'))
@section('page-icon', 'buildings')
@section('breadcrumb')
    <li class="breadcrumb-item active">{{ __('Ministry dashboard') }}</li>
@endsection

@section('content')
{{-- Figures: what waits for the Ministry leads, the rest stays quiet --}}
<div class="ministry-figures mb-4">
    <a href="{{ route('ministry.credentials.pending') }}" class="figure figure--lead">
        <span class="figure-label">{{ __('Waiting for your approval') }}</span>
        <span class="figure-value">{{ number_format($stats['pending_moe']) }}</span>
        <span class="figure-note">{{ __('approved by their university') }}</span>
    </a>
    <a href="{{ route('ministry.fraud') }}" @class(['figure', 'figure--alert' => $stats['open_fraud'] > 0])>
        <span class="figure-label">{{ __('Open fraud flags') }}</span>
        <span class="figure-value">{{ number_format($stats['open_fraud']) }}</span>
        <span class="figure-note">{{ $stats['open_fraud'] ? __('need a decision') : __('nothing to review') }}</span>
    </a>
    <div class="figure">
        <span class="figure-label">{{ __('Approved this month') }}</span>
        <span class="figure-value">{{ number_format($stats['approved_month']) }}</span>
        <span class="figure-note">{{ trans_choice('{0} none today|[1,*] :count today', $stats['approved_today'], ['count' => $stats['approved_today']]) }}</span>
    </div>
    <div class="figure">
        <span class="figure-label">{{ __('Credentials in the register') }}</span>
        <span class="figure-value">{{ number_format($stats['total_approved']) }}</span>
        <span class="figure-note">{{ trans_choice('{1} from :count university|[2,*] from :count universities', $stats['institutions'], ['count' => $stats['institutions']]) }}</span>
    </div>
</div>

<div class="row g-4">
    {{-- The queue is the work of this page, so it gets the space --}}
    <div class="col-xl-8">
        <section class="nacvs-table" aria-labelledby="queue-title">
            <div class="table-header">
                <h2 class="h6" id="queue-title">{{ __('Approval queue') }} <span class="count">{{ $stats['pending_moe'] }}</span></h2>
                <a href="{{ route('ministry.credentials.pending') }}" class="btn btn-sm btn-outline-secondary">{{ __('See all') }}</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover table-stack mb-0">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Graduate') }}</th>
                            <th scope="col">{{ __('University') }}</th>
                            <th scope="col">{{ __('Degree') }}</th>
                            <th scope="col">{{ __('University approved') }}</th>
                            <th scope="col"><span class="visually-hidden">{{ __('Action') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendingQueue as $g)
                        <tr>
                            <td data-label="{{ __('Graduate') }}">
                                <div class="fw-medium">{{ Str::title($g->full_name) }}</div>
                                <small class="text-muted font-tabular">{{ $g->fayda_national_id }}</small>
                            </td>
                            <td data-label="{{ __('University') }}">{{ $g->institution?->short_name }}</td>
                            <td data-label="{{ __('Degree') }}">
                                <div>{{ $g->degree_type }}</div>
                                <small class="text-muted">{{ Str::title($g->program_name) }}</small>
                            </td>
                            <td data-label="{{ __('University approved') }}">
                                @if($g->vp_approved_at)
                                    <time datetime="{{ $g->vp_approved_at->toIso8601String() }}" title="{{ $g->vp_approved_at->format('d M Y H:i') }}">{{ $g->vp_approved_at->diffForHumans() }}</time>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td data-label="" class="text-end">
                                <a href="{{ route('ministry.credentials.show', $g) }}" class="btn btn-sm btn-outline-primary text-nowrap">
                                    {{ __('Review') }}<span class="visually-hidden"> {{ $g->full_name }}</span>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center py-5 text-muted">
                            <i class="ph-duotone ph-checks fs-3 d-block mb-2" aria-hidden="true"></i>{{ __('Nothing waiting. Every credential sent by the universities has been decided') }}
                        </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="col-xl-4 d-flex flex-column gap-4">
        {{-- Fraud flags --}}
        <section class="nacvs-table" aria-labelledby="fraud-title">
            <div class="table-header">
                <h2 class="h6" id="fraud-title">{{ __('Open fraud flags') }} <span class="count">{{ $stats['open_fraud'] }}</span></h2>
                <a href="{{ route('ministry.fraud') }}" @class(['btn btn-sm', 'btn-danger' => $stats['open_fraud'] > 0, 'btn-outline-secondary' => $stats['open_fraud'] === 0])>
                    {{ $stats['open_fraud'] ? __('Review flags') : __('See all') }}
                </a>
            </div>
            @if($recentFraud->isEmpty())
                <p class="text-muted text-center py-4 mb-0">
                    <i class="ph-duotone ph-shield-check fs-3 d-block mb-2" aria-hidden="true"></i>{{ __('No open fraud flags') }}
                </p>
            @else
                <ul class="list-unstyled mb-0 flag-list">
                    @foreach($recentFraud as $flag)
                    <li>
                        <div>
                            <div class="fw-medium">{{ Str::title($flag->graduate?->full_name ?? __('Unknown graduate')) }}</div>
                            <small class="text-muted">{{ $flag->graduate?->institution?->short_name }} · {{ $flag->created_at->diffForHumans() }}</small>
                        </div>
                        <span class="badge bg-danger-subtle text-danger-emphasis">{{ $flag->type_label }}</span>
                    </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- The last 7 days of approvals: how the Ministry's work is moving --}}
        <section class="nacvs-card" aria-labelledby="week-title">
            @php $total = $week->sum('count'); $max = max(1, $week->max('count')); @endphp
            <div class="card-header"><h2 class="h6 mb-0" id="week-title">{{ __('Approved in the last 7 days') }} <span class="text-muted fw-normal font-tabular">{{ $total }}</span></h2></div>
            <div class="card-body">
                @if($total === 0)
                <p class="text-muted mb-0">{{ __('No credentials approved in the last 7 days') }}</p>
                @else
                <ol class="week-bars list-unstyled mb-0" aria-label="{{ __('Credentials approved per day') }}">
                    @foreach($week as $d)
                    <li @class(['is-today' => $loop->last])>
                        <span class="bar" style="--h: {{ round($d['count'] / $max * 100) }}%"></span>
                        <span class="n font-tabular">{{ $d['count'] }}</span>
                        <span class="d">{{ $loop->last ? __('Today') : $d['day']->translatedFormat('D') }}</span>
                        <span class="visually-hidden">{{ $d['day']->translatedFormat('l j F') }}: {{ $d['count'] }}</span>
                    </li>
                    @endforeach
                </ol>
                @endif
                <a href="{{ route('ministry.analytics') }}" class="d-inline-block mt-3 small">{{ __('Full analytics') }}</a>
            </div>
        </section>
    </div>
</div>
@endsection
