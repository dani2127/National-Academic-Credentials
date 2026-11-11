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

        <x-employer-organisation-fields icons />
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
