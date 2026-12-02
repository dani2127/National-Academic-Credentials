@extends('layouts.nacvs')
@section('title', __('Graduate profile'))
@section('page-title', __('Graduate profile'))
@section('page-icon', 'user-circle')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('employer.talent.index') }}">{{ __('Find Graduates') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Profile') }}</li>
@endsection

@php($g = $profile->graduate)

@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="nacvs-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="ph-duotone ph-graduation-cap me-2" aria-hidden="true"></i>{{ __('Verified graduate') }}</span>
                <span class="badge bg-success"><i class="ph-duotone ph-seal-check me-1" aria-hidden="true"></i>{{ __('Ministry-verified credential') }}</span>
            </div>
            <div class="card-body p-4">
                <dl class="row mb-0">
                    <dt class="col-sm-4">{{ __('University') }}</dt><dd class="col-sm-8">{{ $g->institution->name }}</dd>
                    <dt class="col-sm-4">{{ __('Program') }}</dt><dd class="col-sm-8">{{ $g->program_name }}</dd>
                    <dt class="col-sm-4">{{ __('Field of study') }}</dt><dd class="col-sm-8">{{ $g->field_of_study ?: '-' }}</dd>
                    <dt class="col-sm-4">{{ __('Degree') }}</dt><dd class="col-sm-8">{{ $g->degree_type }}</dd>
                    <dt class="col-sm-4">{{ __('Graduation year') }}</dt><dd class="col-sm-8">{{ $g->graduation_year }}</dd>
                    @if($profile->show_cgpa && $g->cgpa)
                        <dt class="col-sm-4">{{ __('CGPA') }}</dt><dd class="col-sm-8">{{ $g->cgpa }}</dd>
                    @endif
                    @if($profile->about)
                        <dt class="col-sm-4">{{ __('About') }}</dt><dd class="col-sm-8">{{ $profile->about }}</dd>
                    @endif
                </dl>
                <p class="small text-muted mt-3 mb-0"><i class="ph-duotone ph-lock-simple me-1" aria-hidden="true"></i>{{ __('The graduate\'s name and contact details are shown only if they accept your request.') }}</p>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="nacvs-card">
            <div class="card-header"><i class="ph-duotone ph-envelope-simple me-2" aria-hidden="true"></i>{{ __('Contact this graduate') }}</div>
            <div class="card-body p-3">
                @if($existing)
                    <p class="mb-2">
                        {{ __('You sent a request on :date.', ['date' => $existing->created_at->timezone(config('nacvs.timezone'))->format('d M Y')]) }}
                        @if($existing->status === 'pending') <span class="badge bg-warning text-dark">{{ __('Waiting for the graduate') }}</span>
                        @elseif($existing->isAccepted()) <span class="badge bg-success">{{ __('Accepted') }}</span>
                        @else <span class="badge bg-secondary">{{ __('Declined') }}</span>
                        @endif
                    </p>
                    <a href="{{ route('employer.talent.requests') }}" class="btn btn-sm btn-outline-primary">{{ __('My requests') }}</a>
                @else
                    <form method="POST" action="{{ route('employer.talent.contact', $profile->id) }}" class="d-flex flex-column gap-2">
                        @csrf
                        <label for="message" class="form-label small mb-0">{{ __('Your message about the job') }}</label>
                        <textarea id="message" name="message" rows="5" maxlength="500" required class="form-control @error('message') is-invalid @enderror" placeholder="{{ __('e.g. We are hiring a junior software developer in Addis Ababa. Would you like to talk?') }}">{{ old('message') }}</textarea>
                        @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <button type="submit" class="btn btn-primary"><i class="ph-duotone ph-paper-plane-tilt me-1" aria-hidden="true"></i>{{ __('Send request') }}</button>
                        <div class="form-text">{{ __('The graduate gets an email and decides. Your organisation name is shown to them.') }}</div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
