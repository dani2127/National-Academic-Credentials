@extends('layouts.nacvs')

@section('title', __('Error Reports'))
@section('page-title', '🏛️ ' . __('Error Reports') . ' — ' . __('All Institutions'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('ministry.dashboard') }}">{{ __('Ministry') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Error Reports') }}</li>
@endsection

@section('content')

<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="bi bi-exclamation-triangle me-2"></i>{{ __('Error Reports') }} — {{ __('All Institutions') }}</h6>
        <span class="badge bg-warning text-dark">{{ $reports->total() }} {{ __('total') }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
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
                        <td>
                            <div class="fw-600">{{ $report->graduate->full_name }}</div>
                            <small class="text-muted">{{ $report->graduate->student_id_number }}</small>
                        </td>
                        <td>{{ $report->graduate->institution->short_name }}</td>
                        <td>{{ $report->field_label }}</td>
                        <td>
                            <span class="badge bg-{{ $report->status_color }}">{{ ucfirst($report->status) }}</span>
                        </td>
                        <td>{{ $report->created_at->format('M d, Y H:i') }}</td>
                        <td>
                            <a href="{{ route('ministry.error-reports.show', $report) }}" class="btn btn-sm btn-primary">
                                {{ __('View') }} <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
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
