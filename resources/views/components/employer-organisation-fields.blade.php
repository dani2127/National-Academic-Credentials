{{-- Organisation fields for an employer: the register form (with icons) and the Organisation page --}}
@props(['icons' => false, 'profile' => null])
@php
    $value = fn (string $field) => old($field, $profile?->{$field});
    $open  = $icons ? '<div class="input-icon">' : '';
    $close = $icons ? '</div>' : '';
@endphp

<div class="mb-3">
    <label for="organization_name" class="form-label">{{ __('Organisation name') }}</label>
    {!! $open !!}
        @if($icons)<i class="ph-duotone ph-buildings" aria-hidden="true"></i>@endif
        <input id="organization_name" type="text" name="organization_name" value="{{ $value('organization_name') }}" maxlength="200" class="form-control @error('organization_name') is-invalid @enderror" placeholder="{{ __('e.g. Awash Bank S.C.') }}">
    {!! $close !!}
    @error('organization_name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="organization_type" class="form-label">{{ __('Type of organisation') }}</label>
    {!! $open !!}
        @if($icons)<i class="ph-duotone ph-briefcase" aria-hidden="true"></i>@endif
        <select id="organization_type" name="organization_type" class="form-select @error('organization_type') is-invalid @enderror">
            <option value="" disabled @selected(!$value('organization_type'))>{{ __('Choose…') }}</option>
            @foreach(\App\Models\EmployerProfile::ORGANIZATION_TYPES as $type => $label)
                <option value="{{ $type }}" @selected($value('organization_type') === $type)>{{ __($label) }}</option>
            @endforeach
        </select>
    {!! $close !!}
    @error('organization_type')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="tin" class="form-label">{{ __('TIN (Taxpayer Identification Number)') }}</label>
    {!! $open !!}
        @if($icons)<i class="ph-duotone ph-hash" aria-hidden="true"></i>@endif
        <input id="tin" type="text" name="tin" value="{{ $value('tin') }}" inputmode="numeric" maxlength="10" pattern="\d{10}" class="form-control @error('tin') is-invalid @enderror" placeholder="{{ __('10 digits') }}">
    {!! $close !!}
    @error('tin')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-6">
        <label for="contact_title" class="form-label">{{ __('Your job title') }}</label>
        {!! $open !!}
            @if($icons)<i class="ph-duotone ph-identification-badge" aria-hidden="true"></i>@endif
            <input id="contact_title" type="text" name="contact_title" value="{{ $value('contact_title') }}" maxlength="120" class="form-control @error('contact_title') is-invalid @enderror" placeholder="{{ __('HR Manager') }}">
        {!! $close !!}
        @error('contact_title')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-sm-6">
        <label for="contact_phone" class="form-label">{{ __('Work phone') }}</label>
        {!! $open !!}
            @if($icons)<i class="ph-duotone ph-phone" aria-hidden="true"></i>@endif
            <input id="contact_phone" type="tel" name="contact_phone" value="{{ $value('contact_phone') }}" maxlength="30" class="form-control @error('contact_phone') is-invalid @enderror" placeholder="+251 9…">
        {!! $close !!}
        @error('contact_phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
</div>

<div>
    <label for="license" class="form-label">{{ __('Trade license') }}</label>
    <input id="license" type="file" name="license" accept=".pdf,.jpg,.jpeg,.png" class="form-control @error('license') is-invalid @enderror">
    <div class="form-text">{{ __('A PDF or photo of your valid trade license (NGOs: registration certificate; government offices: an official letter). Up to 2 MB.') }}</div>
    @error('license')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
