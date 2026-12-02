@extends('layouts.nacvs')
@section('title', __('Find Graduates'))
@section('page-title', __('Find verified graduates'))
@section('page-icon', 'users-three')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="nacvs-card p-5 text-center">
            <i class="ph-duotone ph-users-three fs-1 text-primary d-block mb-3" aria-hidden="true"></i>
            <h5 class="fw-bold">{{ __('Find graduates whose credentials the Ministry has verified') }}</h5>
            <p class="text-muted">{{ __('Search graduates who chose to be found by employers, by university, program, degree, year and CGPA, and send them a request. This is part of the Premium and Enterprise plans.') }}</p>
            <a href="{{ route('employer.subscriptions.index') }}" class="btn btn-primary mt-2">{{ __('See the plans') }}</a>
        </div>
    </div>
</div>
@endsection
