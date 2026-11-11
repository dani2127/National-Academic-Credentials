@extends('layouts.auth')
@section('title', __('Register'))
@section('heading', __('Create Account'))
@section('subheading', __('Register for NACVS access'))

@section('content')
<form method="POST" action="{{ route('register') }}" enctype="multipart/form-data">
    @csrf

    <div class="mb-3">
        <label for="name" class="form-label">{{ __('Full Name') }}</label>
        <div class="input-icon">
            <i class="ph-duotone ph-user" aria-hidden="true"></i>
            <input id="name" type="text" class="form-control" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="{{ __('Enter your full name') }}">
        </div>
    </div>

    <div class="mb-3">
        <label for="email" class="form-label">{{ __('Email Address') }}</label>
        <div class="input-icon">
            <i class="ph-duotone ph-envelope-simple" aria-hidden="true"></i>
            <input id="email" type="email" class="form-control" name="email" value="{{ old('email') }}" required autocomplete="username" placeholder="{{ __('Enter your email') }}">
        </div>
    </div>

    <div class="mb-3">
        <label for="role" class="form-label">{{ __('I am a') }}</label>
        <div class="input-icon">
            <i class="ph-duotone ph-identification-badge" aria-hidden="true"></i>
            <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                <option value="" disabled @selected(!old('role'))>{{ __('Choose…') }}</option>
                <option value="graduate" @selected(old('role') === 'graduate')>{{ __('Graduate') }}</option>
                <option value="employer" @selected(old('role') === 'employer')>{{ __('Employer') }}</option>
                <option value="hei-registrar" @selected(old('role') === 'hei-registrar')>{{ __('University Registrar') }}</option>
                <option value="hei-dean" @selected(old('role') === 'hei-dean')>{{ __('Dean') }}</option>
                <option value="hei-vp" @selected(old('role') === 'hei-vp')>{{ __('Vice President') }}</option>
            </select>
        </div>
        @error('role')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3" id="institution-field" @if(!in_array(old('role'), \App\Models\User::STAFF_SIGNUP_ROLES, true)) hidden @endif>
        <label for="institution_id" class="form-label">{{ __('Your university') }}</label>
        <div class="input-icon">
            <i class="ph-duotone ph-bank" aria-hidden="true"></i>
            <select id="institution_id" name="institution_id" class="form-select @error('institution_id') is-invalid @enderror">
                <option value="" disabled @selected(!old('institution_id'))>{{ __('Choose your university…') }}</option>
                @foreach($institutions as $institution)
                    <option value="{{ $institution->id }}" @selected((string) old('institution_id') === (string) $institution->id)>{{ $institution->name }}</option>
                @endforeach
            </select>
        </div>
        @error('institution_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        <div class="form-text">{{ __('Your university admin approves staff accounts after you confirm your email.') }}</div>
    </div>

    {{-- Employers: the Ministry checks the organisation before the account is switched on --}}
    <fieldset id="employer-fields" class="mb-3" @if(old('role') !== 'employer') hidden disabled @endif>
        <legend class="form-label fw-semibold mb-1 fs-6">{{ __('Your organisation') }}</legend>
        <p class="form-text mt-0 mb-3">{{ __('The Ministry of Education checks these details before your account is switched on. Your full name above is the contact person.') }}</p>

        <div class="mb-3">
            <label for="organization_name" class="form-label">{{ __('Organisation name') }}</label>
            <div class="input-icon">
                <i class="ph-duotone ph-buildings" aria-hidden="true"></i>
                <input id="organization_name" type="text" name="organization_name" value="{{ old('organization_name') }}" maxlength="200" class="form-control @error('organization_name') is-invalid @enderror" placeholder="{{ __('e.g. Awash Bank S.C.') }}">
            </div>
            @error('organization_name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="organization_type" class="form-label">{{ __('Type of organisation') }}</label>
            <div class="input-icon">
                <i class="ph-duotone ph-briefcase" aria-hidden="true"></i>
                <select id="organization_type" name="organization_type" class="form-select @error('organization_type') is-invalid @enderror">
                    <option value="" disabled @selected(!old('organization_type'))>{{ __('Choose…') }}</option>
                    @foreach(\App\Models\EmployerProfile::ORGANIZATION_TYPES as $value => $label)
                        <option value="{{ $value }}" @selected(old('organization_type') === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>
            @error('organization_type')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="tin" class="form-label">{{ __('TIN (Taxpayer Identification Number)') }}</label>
            <div class="input-icon">
                <i class="ph-duotone ph-hash" aria-hidden="true"></i>
                <input id="tin" type="text" name="tin" value="{{ old('tin') }}" inputmode="numeric" maxlength="10" pattern="\d{10}" class="form-control @error('tin') is-invalid @enderror" placeholder="{{ __('10 digits') }}">
            </div>
            @error('tin')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>

        <div class="row g-3 mb-3">
            <div class="col-sm-6">
                <label for="contact_title" class="form-label">{{ __('Your job title') }}</label>
                <div class="input-icon">
                    <i class="ph-duotone ph-identification-badge" aria-hidden="true"></i>
                    <input id="contact_title" type="text" name="contact_title" value="{{ old('contact_title') }}" maxlength="120" class="form-control @error('contact_title') is-invalid @enderror" placeholder="{{ __('HR Manager') }}">
                </div>
                @error('contact_title')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6">
                <label for="contact_phone" class="form-label">{{ __('Work phone') }}</label>
                <div class="input-icon">
                    <i class="ph-duotone ph-phone" aria-hidden="true"></i>
                    <input id="contact_phone" type="tel" name="contact_phone" value="{{ old('contact_phone') }}" maxlength="30" class="form-control @error('contact_phone') is-invalid @enderror" placeholder="+251 9…">
                </div>
                @error('contact_phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>

        <div>
            <label for="license" class="form-label">{{ __('Trade license') }}</label>
            <input id="license" type="file" name="license" accept=".pdf,.jpg,.jpeg,.png" class="form-control @error('license') is-invalid @enderror">
            <div class="form-text">{{ __('A PDF or photo of your valid trade license (NGOs: registration certificate; government offices: an official letter). Up to 2 MB.') }}</div>
            @error('license')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
    </fieldset>

    <div class="mb-3">
        <label for="password" class="form-label">{{ __('Password') }}</label>
        <div class="input-icon">
            <i class="ph-duotone ph-lock" aria-hidden="true"></i>
            <input id="password" type="password" class="form-control" name="password" required autocomplete="new-password" placeholder="{{ __('Create a password') }}">
        </div>
    </div>

    <div class="mb-4">
        <label for="password_confirmation" class="form-label">{{ __('Confirm Password') }}</label>
        <div class="input-icon">
            <i class="ph-duotone ph-lock" aria-hidden="true"></i>
            <input id="password_confirmation" type="password" class="form-control" name="password_confirmation" required autocomplete="new-password" placeholder="{{ __('Confirm your password') }}">
        </div>
    </div>

    <button type="submit" class="btn btn-login">
        <i class="ph-duotone ph-user-plus me-2" aria-hidden="true"></i>{{ __('Create Account') }}
    </button>
</form>

<script>
    // Staff roles need a university; employers need their organisation's details
    (() => {
        const role = document.getElementById('role');
        const field = document.getElementById('institution-field');
        const employer = document.getElementById('employer-fields');
        const staffRoles = @json(\App\Models\User::STAFF_SIGNUP_ROLES);
        const sync = () => {
            const isStaff = staffRoles.includes(role.value);
            field.hidden = !isStaff;
            document.getElementById('institution_id').required = isStaff;

            const isEmployer = role.value === 'employer';
            employer.hidden = employer.disabled = !isEmployer;
            employer.querySelectorAll('input, select').forEach((el) => { el.required = isEmployer; });
        };
        role.addEventListener('change', sync);
        sync();
    })();
</script>
@endsection

@section('footer')
    <a href="{{ route('login') }}"><i class="ph-duotone ph-sign-in me-1" aria-hidden="true"></i>{{ __('Already have an account? Sign In') }}</a>
@endsection
