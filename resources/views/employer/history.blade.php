@extends('layouts.nacvs')

@section('title', __('Bulk Verification History'))
@section('page-title', __('Bulk Verification History'))
@section('page-icon', 'chart-line')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('employer.verify') }}">{{ __('Verify') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Bulk Verification History') }}</li>
@endsection

@section('content')

<div class="mb-3">
    <a href="{{ route('employer.verify') }}" class="btn btn-outline-primary">
        <i class="ph-duotone ph-arrow-left me-2" aria-hidden="true"></i>{{ __('Back to Verify') }}
    </a>
</div>

<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="ph-duotone ph-clock-counter-clockwise me-2" aria-hidden="true"></i>{{ __('Bulk Verification History') }}</h6>
        <span class="badge bg-info text-dark">{{ $uploads->total() }} {{ __('total') }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-stack">
            <thead>
                <tr>
                    <th>{{ __('Original Filename') }}</th>
                    <th>{{ __('Uploaded At') }}</th>
                    <th>{{ __('Total Records') }}</th>
                    <th>{{ __('Found') }}</th>
                    <th>{{ __('Not Found') }}</th>
                    <th>{{ __('Success Rate') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($uploads as $upload)
                    <tr>
                        <td data-label="{{ __('Original Filename') }}">
                            <div class="fw-semibold">{{ $upload->original_filename }}</div>
                            <small class="text-muted">#{{ $upload->id }}</small>
                        </td>
                        <td data-label="{{ __('Uploaded At') }}">{{ $upload->created_at->format('M d, Y H:i') }}</td>
                        <td data-label="{{ __('Total Records') }}">{{ $upload->total_records ?? 0 }}</td>
                        <td data-label="{{ __('Found') }}">
                            @if($upload->found_count !== null)
                                <span class="badge bg-success">{{ $upload->found_count }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td data-label="{{ __('Not Found') }}">
                            @if($upload->not_found_count !== null)
                                <span class="badge bg-secondary">{{ $upload->not_found_count }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td data-label="{{ __('Success Rate') }}">
                            @if($upload->status === 'completed' && $upload->total_records > 0)
                                @php
                                    $rate = round(($upload->found_count / $upload->total_records) * 100);
                                    $rateColor = $rate >= 80 ? 'success' : ($rate >= 50 ? 'warning' : 'danger');
                                @endphp
                                <span class="badge bg-{{ $rateColor }}">{{ $rate }}%</span>
                            @else
                                —
                            @endif
                        </td>
                        <td data-label="{{ __('Status') }}">
                            @if($upload->status === 'completed')
                                <span class="badge bg-success">{{ __('Completed') }}</span>
                            @elseif($upload->status === 'processing')
                                <span class="badge bg-info">
                                    <span class="spinner-border spinner-border-sm me-1" role="status"></span>
                                    {{ __('Processing...') }}
                                </span>
                            @elseif($upload->status === 'failed')
                                <span class="badge bg-danger">{{ __('Failed') }}</span>
                                @if($upload->error_message)
                                    <div class="small text-danger mt-1">{{ $upload->error_message }}</div>
                                @endif
                            @else
                                <span class="badge bg-secondary">{{ ucfirst($upload->status) }}</span>
                            @endif
                        </td>
                        <td data-label="{{ __('Actions') }}">
                            @if($upload->status === 'completed' && $upload->result_file_path)
                                <a href="{{ route('employer.verify.download', $upload) }}" class="btn btn-sm btn-success">
                                    <i class="ph-duotone ph-download-simple me-1" aria-hidden="true"></i>{{ __('Download Results') }}
                                </a>
                            @elseif($upload->status === 'processing')
                                <button class="btn btn-sm btn-secondary" disabled>
                                    {{ __('Processing...') }}
                                </button>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="ph-duotone ph-tray fs-1 d-block mb-2" aria-hidden="true"></i>
                            {{ __('No bulk uploads yet.') }}
                            <div class="mt-2">
                                <a href="{{ route('employer.verify') }}" class="btn btn-sm btn-primary">
                                    {{ __('Upload Your First File') }}
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 pb-3">{{ $uploads->links() }}</div>
</div>

@endsection
