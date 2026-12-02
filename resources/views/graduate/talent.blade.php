@extends('layouts.nacvs')
@section('title', __('Let employers find me'))
@section('page-title', __('Let employers find me'))
@section('page-icon', 'briefcase')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('graduate.dashboard') }}">{{ __('My Dashboard') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Let employers find me') }}</li>
@endsection

@section('content')
@if(!$graduate)
    <div class="nacvs-card p-5 text-center">
        <i class="ph-duotone ph-briefcase fs-1 text-muted d-block mb-2" aria-hidden="true"></i>
        <p class="mb-0">{{ __('This is available once your graduate record is linked to your account.') }}</p>
    </div>
@else
<div class="row g-4">
    <div class="col-xl-7">
        {{-- Status --}}
        <div class="nacvs-card mb-4">
            <div class="card-body p-4 d-flex align-items-center gap-3">
                @if($profile->is_listed)
                    <i class="ph-duotone ph-eye fs-1 text-success" aria-hidden="true"></i>
                    <div>
                        <div class="fw-bold fs-5">{{ __('On: approved employers can find you') }}</div>
                        <div class="text-muted small">{{ __('Since :date', ['date' => $profile->listed_at?->timezone(config('nacvs.timezone'))->format('d M Y')]) }}
                            · {{ trans_choice(':count employer viewed your profile in the last 30 days|:count employers viewed your profile in the last 30 days', $viewers, ['count' => $viewers]) }}</div>
                    </div>
                @else
                    <i class="ph-duotone ph-eye-slash fs-1 text-muted" aria-hidden="true"></i>
                    <div>
                        <div class="fw-bold fs-5">{{ __('Off: employers cannot find you') }}</div>
                        <div class="text-muted small">{{ __('This is off until you turn it on.') }}</div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Requests from employers: the graduate decides whether to share who they are --}}
        @if($requests->isNotEmpty())
        <div class="nacvs-card mb-4">
            <div class="card-header"><i class="ph-duotone ph-envelope-simple me-2" aria-hidden="true"></i>{{ __('Requests from employers') }}</div>
            <div class="card-body p-3 d-flex flex-column gap-3">
                @foreach($requests as $request)
                <div class="border rounded p-3">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <span class="fw-semibold">{{ $request->employer?->employerProfile?->organization_name ?? $request->employer?->name }}</span>
                        @if($request->status === 'pending') <span class="badge bg-warning text-dark">{{ __('Waiting for you') }}</span>
                        @elseif($request->isAccepted()) <span class="badge bg-success">{{ __('You shared your contact details') }}</span>
                        @else <span class="badge bg-secondary">{{ __('Declined') }}</span>
                        @endif
                    </div>
                    <p class="small mb-2">{{ $request->message }}</p>
                    @if($request->status === 'pending')
                    <div class="d-flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('graduate.talent.respond', $request) }}">
                            @csrf <input type="hidden" name="answer" value="accept">
                            <button type="submit" class="btn btn-sm btn-success">{{ __('Share my name and contact details') }}</button>
                        </form>
                        <form method="POST" action="{{ route('graduate.talent.respond', $request) }}">
                            @csrf <input type="hidden" name="answer" value="decline">
                            <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Decline') }}</button>
                        </form>
                    </div>
                    <div class="form-text">{{ __('Sharing shows this employer your name, email and phone number. Declining shows them nothing.') }}</div>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Choices --}}
        <div class="nacvs-card">
            <div class="card-header"><i class="ph-duotone ph-sliders-horizontal me-2" aria-hidden="true"></i>{{ __('What employers see') }}</div>
            <div class="card-body p-4">
                @unless($eligible)
                    <div class="alert alert-warning small">
                        <i class="ph-duotone ph-hourglass-medium me-1" aria-hidden="true"></i>
                        {{ __('You can turn this on once the Ministry has issued your credential. Employers only see verified credentials.') }}
                    </div>
                @endunless

                <form method="POST" action="{{ route('graduate.talent.update') }}" id="talentForm">
                    @csrf
                    <p class="fw-semibold mb-2">{{ __('Always shown when this is on:') }}</p>
                    <ul class="mb-3">
                        <li>{{ __('University') }}: <strong>{{ $graduate->institution->name }}</strong></li>
                        <li>{{ __('Program and field of study') }}: <strong>{{ $graduate->program_name }}</strong>@if($graduate->field_of_study), {{ $graduate->field_of_study }}@endif</li>
                        <li>{{ __('Degree') }}: <strong>{{ $graduate->degree_type }}</strong></li>
                        <li>{{ __('Graduation year') }}: <strong>{{ $graduate->graduation_year }}</strong></li>
                        <li>{{ __('A "Ministry-verified" badge') }}</li>
                    </ul>

                    <p class="fw-semibold mb-2">{{ __('You choose:') }}</p>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="show_cgpa" value="1" id="show_cgpa" @checked(old('show_cgpa', $profile->show_cgpa))>
                        <label class="form-check-label" for="show_cgpa">{{ __('Show my CGPA') }}@if($graduate->cgpa) ({{ $graduate->cgpa }})@endif</label>
                    </div>
                    <div class="mb-3">
                        <label for="about" class="form-label">{{ __('About me (optional, up to 280 characters)') }}</label>
                        <textarea id="about" name="about" class="form-control @error('about') is-invalid @enderror" rows="3" maxlength="280" placeholder="{{ __('e.g. Interested in software jobs in Addis Ababa. Experienced with Laravel and React.') }}">{{ old('about', $profile->about) }}</textarea>
                        @error('about')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">{{ __('Do not write your phone number or email here.') }}</div>
                    </div>

                    <p class="small text-muted mb-3"><i class="ph-duotone ph-lock-simple me-1" aria-hidden="true"></i>{{ __('Never shown: your name, email, phone, Fayda ID and certificate number.') }}</p>

                    @if($profile->is_listed)
                        <button type="submit" name="action" value="save" class="btn btn-primary">{{ __('Save changes') }}</button>
                    @else
                        <div class="mb-3 p-3 border rounded">
                            <div class="d-flex gap-2 align-items-start">
                                <input class="form-check-input flex-shrink-0 mt-1 @error('agree') is-invalid @enderror" type="checkbox" name="agree" value="1" id="agree" @disabled(!$eligible)>
                                <label class="form-check-label" for="agree">{{ __('I agree that NACVS shows the information above to approved employers so they can contact me about jobs. I can turn this off at any time.') }}</label>
                            </div>
                            @error('agree')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" name="action" value="on" class="btn btn-success" @disabled(!$eligible)><i class="ph-duotone ph-eye me-1" aria-hidden="true"></i>{{ __('Turn on') }}</button>
                            <button type="submit" name="action" value="save" class="btn btn-outline-secondary">{{ __('Save my choices only') }}</button>
                        </div>
                    @endif
                </form>

                @if($profile->is_listed)
                <form method="POST" action="{{ route('graduate.talent.update') }}" class="mt-3 pt-3 border-top">
                    @csrf
                    <input type="hidden" name="action" value="off">
                    <button type="submit" class="btn btn-outline-danger"><i class="ph-duotone ph-eye-slash me-1" aria-hidden="true"></i>{{ __('Turn off') }}</button>
                    <span class="small text-muted ms-2">{{ __('Employers stop finding you at once.') }}</span>
                </form>
                @endif
            </div>
        </div>
    </div>

    {{-- The explanation the graduate agrees to (TalentProfile::NOTICE_VERSION) --}}
    <div class="col-xl-5">
        <div class="nacvs-card nacvs-card--primary">
            <div class="card-header"><i class="ph-duotone ph-info me-2" aria-hidden="true"></i>{{ __('Before you decide') }}</div>
            <div class="card-body p-4 small">
                <dl class="mb-0 d-flex flex-column gap-2">
                    <div><dt>{{ __('Who can see it') }}</dt><dd class="mb-0">{{ __('Only employers the Ministry has approved, on a premium plan.') }}</dd></div>
                    <div><dt>{{ __('Why') }}</dt><dd class="mb-0">{{ __('So employers looking for graduates like you can find you and send a request.') }}</dd></div>
                    <div><dt>{{ __('Your contact details') }}</dt><dd class="mb-0">{{ __('Employers send a request through NACVS. You decide whether to share your name and contact details.') }}</dd></div>
                    <div><dt>{{ __('Turning it off') }}</dt><dd class="mb-0">{{ __('You can turn it off at any time and employers stop finding you at once. It cannot make employers forget what they already saw.') }}</dd></div>
                    <div><dt>{{ __('Nothing else changes') }}</dt><dd class="mb-0">{{ __('Your certificate, QR code and verification work the same whether this is on or off.') }}</dd></div>
                    <div><dt>{{ __('Your record of this choice') }}</dt><dd class="mb-0">{{ __('NACVS keeps a record of when you turned this on or off and what you chose to show, as the data protection law requires.') }}</dd></div>
                </dl>
                <p class="text-muted mt-3 mb-0">{{ __('Explanation version :version', ['version' => \App\Models\TalentProfile::NOTICE_VERSION]) }}</p>
            </div>
        </div>
    </div>
</div>
@endif
@endsection
