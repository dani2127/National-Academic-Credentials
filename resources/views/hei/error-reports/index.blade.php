@extends('layouts.nacvs')

@section('title', __('Error Reports'))
@section('page-title', __('Error Reports'))
@section('page-icon', 'exclamation-triangle')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('hei.dashboard') }}">{{ __('HEI') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Error Reports') }}</li>
@endsection

@section('content')

@if(!$institution)
    <div class="alert alert-warning" role="alert">
        <i class="bi bi-exclamation-triangle me-2" aria-hidden="true"></i>
        <strong>{{ __('No institution linked') }}</strong>
        <p class="mb-0">{{ __('Your account is not linked to any institution.') }}</p>
    </div>
@else
    <div class="nacvs-table">
        <div class="table-header">
            <h6><i class="bi bi-exclamation-triangle me-2" aria-hidden="true"></i>{{ __('Error Reports') }}</h6>
            <span class="badge bg-warning text-dark">{{ $reports->total() }} {{ __('total') }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-stack">
                <thead>
                    <tr>
                        <th>{{ __('Graduate Name') }}</th>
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
                            <td data-label="{{ __('Field') }}">{{ $report->field_label }}</td>
                            <td data-label="{{ __('Status') }}">
                                <x-status-badge :for="$report" />
                            </td>
                            <td data-label="{{ __('Submitted At') }}">{{ $report->created_at->format('M d, Y H:i') }}</td>
                            <td data-label="{{ __('Actions') }}">
                                <a href="{{ route('hei.error-reports.show', $report) }}" class="btn btn-sm btn-primary">
                                    {{ __('View') }} <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2" aria-hidden="true"></i>
                                {{ __('No error reports found') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-3 pb-3">{{ $reports->links() }}</div>
    </div>
@endif

@endsection
