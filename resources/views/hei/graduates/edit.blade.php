@extends('layouts.nacvs')
@section('title', 'Edit Graduate')
@section('page-title', '✏️ Edit Graduate Record')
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
                <div class="card-header"><i class="bi bi-person me-2"></i>Personal Information</div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-600">First Name <span class="text-danger">*</span></label>
                            <input type="text" name="first_name" class="form-control @error('first_name') is-invalid @enderror"
                                value="{{ old('first_name', $graduate->first_name) }}" required>
                            @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600">Father's Name <span class="text-danger">*</span></label>
                            <input type="text" name="last_name" class="form-control @error('last_name') is-invalid @enderror"
                                value="{{ old('last_name', $graduate->last_name) }}" required>
                            @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600">Grandfather's Name</label>
                            <input type="text" name="grandfather_name" class="form-control"
                                value="{{ old('grandfather_name', $graduate->grandfather_name) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="form-control"
                                value="{{ old('date_of_birth', $graduate->date_of_birth?->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600">Gender</label>
                            <select name="gender" class="form-select">
                                <option value="">— Select —</option>
                                <option {{ old('gender', $graduate->gender) === 'Male' ? 'selected' : '' }}>Male</option>
                                <option {{ old('gender', $graduate->gender) === 'Female' ? 'selected' : '' }}>Female</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600">Fayda National ID</label>
                            <input type="text" name="fayda_national_id" class="form-control"
                                value="{{ old('fayda_national_id', $graduate->fayda_national_id) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600">Email</label>
                            <input type="email" name="email" class="form-control"
                                value="{{ old('email', $graduate->email) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600">Phone</label>
                            <input type="text" name="phone" class="form-control"
                                value="{{ old('phone', $graduate->phone) }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="nacvs-card">
                <div class="card-header"><i class="bi bi-mortarboard me-2"></i>Academic Information</div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-600">Program Name <span class="text-danger">*</span></label>
                            <input type="text" name="program_name" class="form-control @error('program_name') is-invalid @enderror"
                                value="{{ old('program_name', $graduate->program_name) }}" required>
                            @error('program_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-600">Field of Study <span class="text-danger">*</span></label>
                            <input type="text" name="field_of_study" class="form-control @error('field_of_study') is-invalid @enderror"
                                value="{{ old('field_of_study', $graduate->field_of_study) }}" required>
                            @error('field_of_study')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600">Degree Type <span class="text-danger">*</span></label>
                            <select name="degree_type" class="form-select" required>
                                @foreach(\App\Models\Graduate::DEGREE_TYPES as $d)
                                    <option {{ old('degree_type', $graduate->degree_type) === $d ? 'selected' : '' }}>{{ $d }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600">Graduation Year <span class="text-danger">*</span></label>
                            <input type="number" name="graduation_year" class="form-control"
                                value="{{ old('graduation_year', $graduate->graduation_year) }}" min="1990" max="{{ date('Y')+1 }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600">CGPA</label>
                            <input type="number" name="cgpa" class="form-control" step="0.01" min="0" max="4"
                                value="{{ old('cgpa', $graduate->cgpa) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-600">Graduation Date <span class="text-danger">*</span></label>
                            <input type="date" name="graduation_date" class="form-control"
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
            <i class="bi bi-save me-2"></i>Save Changes
        </button>
    </div>
</form>
@endsection
