@extends('layouts.nacvs')
@section('title', __('Corrections'))
@section('page-title', __('Corrections to issued credentials'))
@section('page-icon', 'pencil-simple-line')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route($prefix.'.dashboard') }}">{{ $prefix === 'ministry' ? __('Ministry') : __('HEI') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Corrections') }}</li>
@endsection

@section('content')
<div class="alert alert-info d-flex gap-2 align-items-start" role="note">
    <i class="ph-duotone ph-info fs-5 flex-shrink-0" aria-hidden="true"></i>
    <div>
        <strong>{{ __('How a correction works') }}</strong>
        {{ __('A graduate reports a mistake on an issued credential. The registrar or HEI Admin checks it and asks for the correction. Then the Dean, the Vice President and the Ministry approve it, each a different person. After the Ministry approves, the record is fixed, the certificate is made again with the same number and the graduate is told.') }}
        @if($mine->isNotEmpty())
            <div class="fw-semibold mt-1">{{ trans_choice(':count correction is waiting for you.|:count corrections are waiting for you.', $mine->count(), ['count' => $mine->count()]) }}</div>
        @endif
    </div>
</div>

<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="ph-duotone ph-pencil-simple-line me-2 text-primary" aria-hidden="true"></i>{{ __('Corrections') }}</h6>
        <span class="badge bg-secondary">{{ $corrections->total() }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-stack mb-0">
            <thead>
                <tr><th>{{ __('Graduate') }}</th><th>{{ __('Change') }}</th><th>{{ __('Approvals') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Action') }}</th></tr>
            </thead>
            <tbody>
                @forelse($corrections as $c)
                @php($block = $c->isPending() ? $blockReason($c) : null)
                @php($canDecide = $c->isPending() && $block === null)
                <tr @class(['table-warning' => $mine->contains($c->id)])>
                    <td data-label="{{ __('Graduate') }}">
                        <div class="fw-semibold">{{ $c->graduate->full_name }}</div>
                        <small class="text-muted">{{ $c->graduate->institution->short_name }} · {{ $c->graduate->certificate_number ?? $c->graduate->student_id_number }}</small>
                    </td>
                    <td data-label="{{ __('Change') }}">
                        <div class="fw-semibold">{{ $c->field_label }}</div>
                        <div class="small"><span class="text-decoration-line-through text-muted">{{ $c->old_value ?? '-' }}</span> → <strong>{{ $c->new_value }}</strong></div>
                        <div class="small text-muted">{{ $c->reason }}</div>
                        <div class="small text-muted">{{ __('Asked by :name, :time', ['name' => $c->requestedBy?->name ?? '-', 'time' => $c->created_at->diffForHumans()]) }}</div>
                    </td>
                    <td data-label="{{ __('Approvals') }}">
                        <ul class="list-unstyled small mb-0">
                            @foreach([[__('Dean'), $c->deanApprovedBy], [__('Vice President'), $c->vpApprovedBy], [__('Ministry'), $c->moeApprovedBy]] as [$step, $by])
                                <li>
                                    @if($by)<i class="ph-duotone ph-check-circle text-success" aria-hidden="true"></i>@else<i class="ph-duotone ph-circle text-muted" aria-hidden="true"></i>@endif
                                    {{ $step }}@if($by): {{ $by->name }}@endif
                                </li>
                            @endforeach
                        </ul>
                        @if($c->status === \App\Models\GraduateCorrection::APPLIED && !$c->dean_approved_by)
                            <small class="text-muted">{{ __('Fixed before the credential was issued') }}</small>
                        @endif
                    </td>
                    <td data-label="{{ __('Status') }}">
                        <span class="badge bg-{{ $c->status_color }} @if($c->status_color === 'warning') text-dark @endif">{{ $c->status_label }}</span>
                        @if($c->status === \App\Models\GraduateCorrection::REJECTED)
                            <small class="d-block text-muted">{{ __(':name: :note', ['name' => $c->rejectedBy?->name ?? '-', 'note' => $c->rejection_note]) }}</small>
                        @endif
                    </td>
                    <td data-label="{{ __('Action') }}" class="text-end">
                        @if($canDecide)
                            <div class="d-flex flex-column align-items-end gap-2">
                                <form method="POST" action="{{ route($prefix.'.corrections.approve', $c) }}"
                                      onsubmit="return confirm(@js(__('Approve this correction?')))">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success"><i class="ph-duotone ph-check me-1" aria-hidden="true"></i>{{ __('Approve') }}</button>
                                </form>
                                <details class="staff-switch text-start">
                                    <summary class="btn btn-sm btn-outline-danger">{{ __('Reject') }}</summary>
                                    <form method="POST" action="{{ route($prefix.'.corrections.reject', $c) }}" class="d-flex flex-column gap-2 mt-2">
                                        @csrf
                                        <label for="note-{{ $c->id }}" class="form-label small mb-0">{{ __('Reason (the graduate gets this by email)') }}</label>
                                        <textarea id="note-{{ $c->id }}" name="note" rows="2" maxlength="1000" required class="form-control form-control-sm"></textarea>
                                        <button type="submit" class="btn btn-sm btn-danger">{{ __('Reject correction') }}</button>
                                    </form>
                                </details>
                            </div>
                        @elseif($c->isPending() && $mine->contains($c->id))
                            <small class="text-muted">{{ $block }}</small>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center py-5 text-muted">
                    <i class="ph-duotone ph-pencil-simple-line fs-1 d-block mb-2" aria-hidden="true"></i>
                    {{ __('No corrections yet.') }}
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $corrections->links() }}</div>
@endsection
