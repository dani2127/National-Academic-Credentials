@extends('layouts.nacvs')
@section('title', __('Profile'))
@section('page-title', __('Profile'))
@section('page-icon', 'person')
@section('breadcrumb')
    <li class="breadcrumb-item active">{{ __('Profile') }}</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-7">
        @if (session('role_notice'))
            <div class="alert alert-warning">
                <i class="bi bi-info-circle me-2" aria-hidden="true"></i>{{ session('role_notice') }}
            </div>
        @endif

        <div class="nacvs-card mb-4">
            <div class="card-body p-4">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="nacvs-card mb-4">
            <div class="card-body p-4">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="nacvs-card mb-4 border border-danger-subtle">
            <div class="card-body p-4">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</div>
@endsection
