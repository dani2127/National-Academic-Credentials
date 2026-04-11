@extends('layouts.nacvs')
@section('title', 'Report a Data Error')
@section('page-title', '🚩 Report a Credential Error')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('graduate.dashboard') }}">My Credential</a></li>
    <li class="breadcrumb-item active">Report Error</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="nacvs-card">
            <div class="card-header"><i class="bi bi-flag me-2 text-danger"></i>Report a Data Error</div>
            <div class="card-body p-4">
                <div class="alert alert-info mb-4">
                    <i class="bi bi-info-circle me-2"></i>
                    Use this form to report incorrect information on your credential (e.g. wrong name spelling, wrong CGPA, wrong graduation date).
                </div>
                <form method="POST" action="{{ route('graduate.errors.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-600">Which field is incorrect? <span class="text-danger">*</span></label>
                        <select name="field_name" class="form-select @error('field_name') is-invalid @enderror" required>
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
                        <label class="form-label fw-600">Current Incorrect Value</label>
                        <input type="text" name="current_value" class="form-control" placeholder="What is currently shown (incorrect)">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-600">Correct Value <span class="text-danger">*</span></label>
                        <input type="text" name="correct_value" class="form-control @error('correct_value') is-invalid @enderror"
                            placeholder="What it should say (correct)" required>
                        @error('correct_value')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-600">Explanation <span class="text-danger">*</span></label>
                        <textarea name="description" rows="4" class="form-control @error('description') is-invalid @enderror"
                            placeholder="Explain why this value is incorrect and provide any supporting evidence..." required></textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="d-flex gap-3">
                        <a href="{{ route('graduate.dashboard') }}" class="btn btn-outline-secondary flex-fill">Cancel</a>
                        <button type="submit" class="btn btn-danger flex-fill">
                            <i class="bi bi-flag me-2"></i>Submit Error Report
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
