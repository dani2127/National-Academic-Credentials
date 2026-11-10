@extends('layouts.nacvs')

@section('title', __('Error Reports'))
@section('page-title', __('Error Reports') . ' — ' . __('All Institutions'))
@section('page-icon', 'bank')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('ministry.dashboard') }}">{{ __('Ministry') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Error Reports') }}</li>
@endsection

@section('content')

<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="ph-duotone ph-warning me-2" aria-hidden="true"></i>{{ __('Error Reports') }} — {{ __('All Institutions') }}</h6>
        <span class="badge bg-warning text-dark">{{ $reports->total() }} {{ __('total') }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-stack">
            <thead>
                <tr>
                    <th>{{ __('Graduate Name') }}</th>
                    <th>{{ __('Institution') }}</th>
                    <th>{{ __('Field') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Submitted At') }}</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reports as $report)
                    <tr>
                        <td data-label="{{ __('Graduate Name') }}">
                            <div class="fw-semibold">{{ $report->graduate->full_name }}</div>
                            <small class="text-muted">{{ $report->graduate->student_id_number }}</small>
                        </td>
                        <td data-label="{{ __('Institution') }}">{{ $report->graduate->institution->short_name }}</td>
                        <td data-label="{{ __('Field') }}">{{ $report->field_label }}</td>
                        <td data-label="{{ __('Status') }}">
                            <x-status-badge :for="$report" />
                        </td>
                        <td data-label="{{ __('Submitted At') }}">{{ $report->created_at->format('M d, Y H:i') }}</td>
                        <td data-label="{{ __('Actions') }}">
                            <a href="{{ route('ministry.error-reports.show', $report) }}" class="btn btn-sm btn-primary">
                                {{ __('View') }} <i class="ph-duotone ph-arrow-right ms-1" aria-hidden="true"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="ph-duotone ph-tray fs-1 d-block mb-2" aria-hidden="true"></i>
                            {{ __('No error reports found') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3">{{ $reports->links() }}</div>
</div>

@endsection
