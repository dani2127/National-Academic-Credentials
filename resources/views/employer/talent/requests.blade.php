@extends('layouts.nacvs')
@section('title', __('My requests'))
@section('page-title', __('My requests to graduates'))
@section('page-icon', 'envelope-simple')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.talent.index') }}">{{ __('Find Graduates') }}</a></li>
    <li class="breadcrumb-item active">{{ __('My requests') }}</li>
@endsection

@section('content')
<div class="nacvs-table">
    <div class="table-header"><h6><i class="ph-duotone ph-envelope-simple me-2 text-primary" aria-hidden="true"></i>{{ __('Requests you sent') }}</h6></div>
    <div class="table-responsive">
        <table class="table table-hover table-stack mb-0">
            <thead><tr><th>{{ __('Graduate') }}</th><th>{{ __('Sent') }}</th><th>{{ __('Status') }}</th><th>{{ __('Contact') }}</th></tr></thead>
            <tbody>
                @forelse($requests as $request)
                @php($g = $request->profile?->graduate)
                <tr>
                    <td data-label="{{ __('Graduate') }}">
                        @if($g)
                            <div class="fw-semibold">{{ $g->program_name }}</div>
                            <small class="text-muted">{{ $g->institution->name }} · {{ $g->graduation_year }}</small>
                        @else - @endif
                    </td>
                    <td data-label="{{ __('Sent') }}"><small>{{ $request->created_at->diffForHumans() }}</small></td>
                    <td data-label="{{ __('Status') }}">
                        @if($request->status === 'pending') <span class="badge bg-warning text-dark">{{ __('Waiting for the graduate') }}</span>
                        @elseif($request->isAccepted()) <span class="badge bg-success">{{ __('Accepted') }}</span>
                        @else <span class="badge bg-secondary">{{ __('Declined') }}</span>
                        @endif
                    </td>
                    <td data-label="{{ __('Contact') }}">
                        @if($request->isAccepted() && $g)
                            <div class="fw-semibold">{{ $g->full_name }}</div>
                            <small>{{ $request->profile->user->email }}@if($g->phone) · {{ $g->phone }}@endif</small>
                        @else
                            <small class="text-muted">{{ __('Shown if the graduate accepts') }}</small>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center py-5 text-muted">{{ __('You have not sent any requests yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $requests->links() }}</div>
@endsection
