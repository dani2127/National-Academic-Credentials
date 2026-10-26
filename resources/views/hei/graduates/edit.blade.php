@extends('layouts.nacvs')
@section('title', 'Edit Graduate')
@section('page-title', __('Edit Graduate Record'))
@section('page-icon', 'pencil-square')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('hei.graduates.index') }}">Graduates</a></li>
    <li class="breadcrumb-item"><a href="{{ route('hei.graduates.show', $graduate) }}">{{ $graduate->full_name }}</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
<form method="POST" action="{{ route('hei.graduates.update', $graduate) }}">
    @csrf
    @method('PUT')
    <div class="row g-4">
        <div class="col-xl-6">
            <div class="nacvs-card">
                <div class="card-header"><i class="bi bi-person me-2" aria-hidden="true"></i>Personal Information</div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="field-first-name" class="form-label fw-semibold">First Name <span class="text-danger">*</span></label>
                            <input id="field-first-name" type="text" name="first_name" class="form-control @error('first_name') is-invalid @enderror"
                                value="{{ old('first_name', $graduate->first_name) }}" required>
                            @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="field-last-name" class="form-label fw-semibold">Father's Name <span class="text-danger">*</span></label>
                            <input id="field-last-name" type="text" name="last_name" class="form-control @error('last_name') is-invalid @enderror"
                                value="{{ old('last_name', $graduate->last_name) }}" required>
                            @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="field-grandfather-name" class="form-label fw-semibold">Grandfather's Name</label>
                            <input id="field-grandfather-name" type="text" name="grandfather_name" class="form-control"
                                value="{{ old('grandfather_name', $graduate->grandfather_name) }}">
                        </div>
                        <div class="col-md-4">
                            <label for="field-date-of-birth" class="form-label fw-semibold">Date of Birth</label>
                            <input id="field-date-of-birth" type="date" name="date_of_birth" class="form-control"
                                value="{{ old('date_of_birth', $graduate->date_of_birth?->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-4">
                            <label for="field-gender" class="form-label fw-semibold">Gender</label>
                            <select id="field-gender" name="gender" class="form-select">
                                <option value="">— Select —</option>
                                <option {{ old('gender', $graduate->gender) === 'Male' ? 'selected' : '' }}>Male</option>
                                <option {{ old('gender', $graduate->gender) === 'Female' ? 'selected' : '' }}>Female</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="field-fayda-national-id" class="form-label fw-semibold">Fayda National ID</label>
                            <input id="field-fayda-national-id" type="text" name="fayda_national_id" class="form-control"
                                value="{{ old('fayda_national_id', $graduate->fayda_national_id) }}">
                        </div>
                        <div class="col-md-6">
                            <label for="field-email" class="form-label fw-semibold">Email</label>
                            <input id="field-email" type="email" name="email" class="form-control"
                                value="{{ old('email', $graduate->email) }}">
                        </div>
                        <div class="col-md-6">
                            <label for="field-phone" class="form-label fw-semibold">Phone</label>
                            <input id="field-phone" type="text" name="phone" class="form-control"
                                value="{{ old('phone', $graduate->phone) }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="nacvs-card">
                <div class="card-header"><i class="bi bi-mortarboard me-2" aria-hidden="true"></i>Academic Information</div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="field-program-name" class="form-label fw-semibold">Program Name <span class="text-danger">*</span></label>
                            <input id="field-program-name" type="text" name="program_name" class="form-control @error('program_name') is-invalid @enderror"
                                value="{{ old('program_name', $graduate->program_name) }}" required>
                            @error('program_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="field-field-of-study" class="form-label fw-semibold">Field of Study <span class="text-danger">*</span></label>
                            <input id="field-field-of-study" type="text" name="field_of_study" class="form-control @error('field_of_study') is-invalid @enderror"
                                value="{{ old('field_of_study', $graduate->field_of_study) }}" required>
                            @error('field_of_study')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="field-degree-type" class="form-label fw-semibold">Degree Type <span class="text-danger">*</span></label>
                            <select id="field-degree-type" name="degree_type" class="form-select" required>
                                @foreach(\App\Models\Graduate::DEGREE_TYPES as $d)
                                    <option {{ old('degree_type', $graduate->degree_type) === $d ? 'selected' : '' }}>{{ $d }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="field-graduation-year" class="form-label fw-semibold">Graduation Year <span class="text-danger">*</span></label>
                            <input id="field-graduation-year" type="number" name="graduation_year" class="form-control"
                                value="{{ old('graduation_year', $graduate->graduation_year) }}" min="1990" max="{{ date('Y')+1 }}" required>
                        </div>
                        <div class="col-md-4">
                            <label for="field-cgpa" class="form-label fw-semibold">CGPA</label>
                            <input id="field-cgpa" type="number" name="cgpa" class="form-control" step="0.01" min="0" max="4"
                                value="{{ old('cgpa', $graduate->cgpa) }}">
                        </div>
                        <div class="col-12">
                            <label for="field-graduation-date" class="form-label fw-semibold">Graduation Date <span class="text-danger">*</span></label>
                            <input id="field-graduation-date" type="date" name="graduation_date" class="form-control"
                                value="{{ old('graduation_date', $graduate->graduation_date?->format('Y-m-d')) }}" required>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-3 mt-4 justify-content-end">
        <a href="{{ route('hei.graduates.show', $graduate) }}" class="btn btn-outline-secondary px-4">Cancel</a>
        <button type="submit" class="btn btn-primary px-5">
            <i class="bi bi-save me-2" aria-hidden="true"></i>Save Changes
        </button>
    </div>
</form>
@endsection
