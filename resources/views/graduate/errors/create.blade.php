@extends('layouts.nacvs')
@section('title', 'Report a Data Error')
@section('page-title', __('Report a Credential Error'))
@section('page-icon', 'flag')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('graduate.dashboard') }}">My Credential</a></li>
    <li class="breadcrumb-item active">Report Error</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="nacvs-card">
            <div class="card-header"><i class="ph-duotone ph-flag me-2 text-danger" aria-hidden="true"></i>Report a Data Error</div>
            <div class="card-body p-4">
                <div class="alert alert-info mb-4">
                    <i class="ph-duotone ph-info me-2" aria-hidden="true"></i>
                    {{ __('Use this form to report incorrect information on your credential (e.g. wrong name spelling, wrong CGPA, wrong graduation date).') }}
                    <div class="small mt-1">{{ __("Your report goes to your university's registrar or HEI Admin, who checks it against their records. If they agree, they correct it; if your certificate is already issued, the Dean, the Vice President and the Ministry approve the correction and you get an updated certificate. You get an email either way.") }}</div>
                </div>
                <form method="POST" action="{{ route('graduate.errors.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="field-field-name" class="form-label fw-semibold">Which field is incorrect? <span class="text-danger">*</span></label>
                        <select id="field-field-name" name="field_name" class="form-select @error('field_name') is-invalid @enderror" required>
                            <option value="">— Select the incorrect field —</option>
                            <option value="first_name">First Name</option>
                            <option value="last_name">Father's Name</option>
                            <option value="grandfather_name">Grandfather's Name</option>
                            <option value="date_of_birth">Date of Birth</option>
                            <option value="program_name">Program Name</option>
                            <option value="field_of_study">Field of Study</option>
                            <option value="degree_type">Degree Type</option>
                            <option value="graduation_year">Graduation Year</option>
                            <option value="graduation_date">Graduation Date</option>
                            <option value="cgpa">CGPA</option>
                            <option value="fayda_national_id">Fayda National ID</option>
                            <option value="student_id_number">Student ID Number</option>
                            <option value="other">Other</option>
                        </select>
                        @error('field_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="field-current-value" class="form-label fw-semibold">Current Incorrect Value</label>
                        <input id="field-current-value" type="text" name="current_value" class="form-control" placeholder="What is currently shown (incorrect)">
                    </div>
                    <div class="mb-3">
                        <label for="field-correct-value" class="form-label fw-semibold">Correct Value <span class="text-danger">*</span></label>
                        <input id="field-correct-value" type="text" name="correct_value" class="form-control @error('correct_value') is-invalid @enderror"
                            placeholder="What it should say (correct)" required>
                        @error('correct_value')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4">
                        <label for="field-description" class="form-label fw-semibold">Explanation <span class="text-danger">*</span></label>
                        <textarea id="field-description" name="description" rows="4" class="form-control @error('description') is-invalid @enderror"
                            placeholder="Explain why this value is incorrect and provide any supporting evidence..." required></textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="d-flex gap-3">
                        <a href="{{ route('graduate.dashboard') }}" class="btn btn-outline-secondary flex-fill">Cancel</a>
                        <button type="submit" class="btn btn-danger flex-fill">
                            <i class="ph-duotone ph-flag me-2" aria-hidden="true"></i>Submit Error Report
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
