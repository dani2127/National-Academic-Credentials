@extends('layouts.nacvs')
@section('title', 'Add Graduate')
@section('page-title', '➕ Add New Graduate Record')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('hei.graduates.index') }}">Graduates</a></li>
    <li class="breadcrumb-item active">Add New</li>
@endsection

@section('content')
<form method="POST" action="{{ route('hei.graduates.store') }}" autocomplete="off">
    @csrf
    <div class="row g-4">

        {{-- Personal Info --}}
        <div class="col-xl-6">
            <div class="nacvs-card">
                <div class="card-header"><i class="bi bi-person me-2"></i>Personal Information</div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-600">First Name <span class="text-danger">*</span></label>
                            <input type="text" name="first_name" class="form-control @error('first_name') is-invalid @enderror"
                                value="{{ old('first_name') }}" required>
                            @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600">Father's Name <span class="text-danger">*</span></label>
                            <input type="text" name="last_name" class="form-control @error('last_name') is-invalid @enderror"
                                value="{{ old('last_name') }}" required>
                            @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600">Grandfather's Name</label>
                            <input type="text" name="grandfather_name" class="form-control" value="{{ old('grandfather_name') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="form-control" value="{{ old('date_of_birth') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600">Gender</label>
                            <select name="gender" class="form-select">
                                <option value="">— Select —</option>
                                <option {{ old('gender') == 'Male' ? 'selected' : '' }}>Male</option>
                                <option {{ old('gender') == 'Female' ? 'selected' : '' }}>Female</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600">
                                Fayda National ID
                                <i class="bi bi-info-circle text-muted" title="Ethiopian national digital ID"></i>
                            </label>
                            <input type="text" name="fayda_national_id" class="form-control @error('fayda_national_id') is-invalid @enderror"
                                value="{{ old('fayda_national_id') }}" placeholder="FID-XXXXXX">
                            @error('fayda_national_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600">Email</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600">Phone</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="+251...">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Academic Info --}}
        <div class="col-xl-6">
            <div class="nacvs-card">
                <div class="card-header"><i class="bi bi-mortarboard me-2"></i>Academic Information</div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-600">Student ID Number <span class="text-danger">*</span></label>
                            <input type="text" name="student_id_number" class="form-control @error('student_id_number') is-invalid @enderror"
                                value="{{ old('student_id_number') }}"
                                placeholder="{{ $institution?->short_name ?? 'HEI' }}/YEAR/0001" required>
                            @error('student_id_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-600">Program Name <span class="text-danger">*</span></label>
                            <input type="text" name="program_name" class="form-control @error('program_name') is-invalid @enderror"
                                value="{{ old('program_name') }}" placeholder="e.g. Computer Science" required>
                            @error('program_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-600">Field of Study <span class="text-danger">*</span></label>
                            <input type="text" name="field_of_study" class="form-control @error('field_of_study') is-invalid @enderror"
                                value="{{ old('field_of_study') }}" placeholder="e.g. Software Engineering" required>
                            @error('field_of_study')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600">Degree Type <span class="text-danger">*</span></label>
                            <select name="degree_type" class="form-select @error('degree_type') is-invalid @enderror" required>
                                <option value="">— Select —</option>
                                @foreach(\App\Models\Graduate::DEGREE_TYPES as $d)
                                    <option {{ old('degree_type') == $d ? 'selected' : '' }}>{{ $d }}</option>
                                @endforeach
                            </select>
                            @error('degree_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600">Graduation Year <span class="text-danger">*</span></label>
                            <input type="number" name="graduation_year" class="form-control @error('graduation_year') is-invalid @enderror"
                                value="{{ old('graduation_year', date('Y')) }}" min="1990" max="{{ date('Y')+1 }}" required>
                            @error('graduation_year')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-600">CGPA</label>
                            <input type="number" name="cgpa" class="form-control" step="0.01"
                                min="0" max="4" value="{{ old('cgpa') }}" placeholder="0.00 – 4.00">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-600">Graduation Date <span class="text-danger">*</span></label>
                            <input type="date" name="graduation_date" class="form-control @error('graduation_date') is-invalid @enderror"
                                value="{{ old('graduation_date') }}" required>
                            @error('graduation_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>

            @if($institution)
            {{-- Institution Info (readonly for HEI staff) --}}
            <div class="nacvs-card mt-4">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div style="font-size:1.4rem;">🏛️</div>
                    <div>
                        <div class="fw-700">{{ $institution->name }}</div>
                        <small class="text-muted">{{ $institution->short_name }} · MoE Reg: {{ $institution->moe_registration_number }}</small>
                    </div>
                </div>
            </div>
            @else
            {{-- Super-admin: pick institution --}}
            <div class="nacvs-card mt-4">
                <div class="card-header">🏛️ Select Institution</div>
                <div class="card-body p-3">
                    <select name="institution_id" class="form-select" required>
                        <option value="">— Select Institution —</option>
                        @foreach(\App\Models\HigherEducationInstitution::orderBy('name')->get() as $hei)
                            <option value="{{ $hei->id }}">{{ $hei->name }} ({{ $hei->short_name }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @endif
        </div>

    </div>

    <div class="d-flex gap-3 mt-4 justify-content-end">
        <a href="{{ route('hei.graduates.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
        <button type="submit" class="btn btn-primary px-5">
            <i class="bi bi-check-circle me-2"></i>Submit Graduate Record
        </button>
    </div>
</form>
@endsection
