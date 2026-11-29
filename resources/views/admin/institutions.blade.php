@extends('layouts.nacvs')
@section('title', 'Institutions')
@section('page-title', __('Higher Education Institutions'))
@section('page-icon', 'bank')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Admin</a></li>
    <li class="breadcrumb-item active">Institutions</li>
@endsection

@section('content')
<div class="nacvs-table">
    <div class="table-header">
        <h6><i class="ph-duotone ph-buildings me-2" aria-hidden="true"></i>Registered HEIs</h6>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addHeiModal">
            <i class="ph-duotone ph-buildings me-1" aria-hidden="true"></i>Register HEI
        </button>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-stack">
            <thead>
                <tr><th>#</th><th>Name</th><th>Short</th><th>Type</th><th>City</th><th>Region</th><th>MoE Reg #</th><th>{{ __('Staff email domain') }}</th><th>Graduates</th><th>Status</th></tr>
            </thead>
            <tbody>
                @forelse($institutions as $hei)
                <tr>
                    <td data-label="#" class="text-muted">{{ $loop->iteration }}</td>
                    <td data-label="Name">
                        <div class="fw-semibold">{{ $hei->name }}</div>
                        <small class="text-muted">{{ $hei->website ?? '' }}</small>
                    </td>
                    <td data-label="Short"><code>{{ $hei->short_name }}</code></td>
                    <td data-label="Type"><span class="badge bg-secondary">{{ $hei->institution_type }}</span></td>
                    <td data-label="City">{{ $hei->city }}</td>
                    <td data-label="Region">{{ $hei->region }}</td>
                    <td data-label="MoE Reg #"><code class="fs-xs">{{ $hei->moe_registration_number }}</code></td>
                    <td data-label="{{ __('Staff email domain') }}">
                        @if($hei->email_domain)
                            <code>{{ '@'.$hei->email_domain }}</code>
                        @else
                            <span class="badge bg-warning text-dark">{{ __('None: Ministry approves staff') }}</span>
                        @endif
                        <details class="mt-1">
                            <summary class="small text-primary">{{ __('Change') }}</summary>
                            <form method="POST" action="{{ route('admin.institutions.email-domain', $hei) }}" class="d-flex gap-1 mt-1">
                                @csrf @method('PUT')
                                <label for="domain-{{ $hei->id }}" class="visually-hidden">{{ __('Staff email domain') }}</label>
                                <input id="domain-{{ $hei->id }}" name="email_domain" class="form-control form-control-sm" value="{{ $hei->email_domain }}" placeholder="aau.edu.et" maxlength="100">
                                <button type="submit" class="btn btn-sm btn-primary">{{ __('Save') }}</button>
                            </form>
                            <div class="form-text">{{ __('Leave empty if the university has no official email.') }}</div>
                        </details>
                    </td>
                    <td data-label="Graduates">
                        <span class="badge bg-primary">{{ $hei->graduates_count ?? 0 }}</span>
                    </td>
                    <td data-label="Status">
                        <span class="badge {{ $hei->is_active ? 'bg-success' : 'bg-secondary' }}">
                            {{ $hei->is_active ? __('Active') : __('Inactive') }}
                        </span>
                    </td>
                </tr>
                @empty
                <tr><td colspan="10" class="text-center py-5 text-muted">No institutions registered yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Add HEI Modal --}}
<div class="modal fade" id="addHeiModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.institutions.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="ph-duotone ph-buildings me-2" aria-hidden="true"></i>Register New Institution</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="field-name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input id="field-name" type="text" name="name" class="form-control" placeholder="e.g. Addis Ababa University" required>
                        </div>
                        <div class="col-md-4">
                            <label for="field-short-name" class="form-label fw-semibold">Short Name / Acronym <span class="text-danger">*</span></label>
                            <input id="field-short-name" type="text" name="short_name" class="form-control" placeholder="AAU" required maxlength="10">
                        </div>
                        <div class="col-md-4">
                            <label for="field-institution-type" class="form-label fw-semibold">Type <span class="text-danger">*</span></label>
                            <select id="field-institution-type" name="institution_type" class="form-select" required>
                                <option>University</option>
                                <option>University of Applied Sciences</option>
                                <option>College</option>
                                <option>Institute</option>
                                <option>Private University</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="field-moe-registration-number" class="form-label fw-semibold">MoE Registration # <span class="text-danger">*</span></label>
                            <input id="field-moe-registration-number" type="text" name="moe_registration_number" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label for="field-established-year" class="form-label fw-semibold">Year Established</label>
                            <input id="field-established-year" type="number" name="established_year" class="form-control" min="1900" max="{{ date('Y') }}">
                        </div>
                        <div class="col-md-6">
                            <label for="field-city" class="form-label fw-semibold">City <span class="text-danger">*</span></label>
                            <input id="field-city" type="text" name="city" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label for="field-region" class="form-label fw-semibold">Region <span class="text-danger">*</span></label>
                            <select id="field-region" name="region" class="form-select" required>
                                <option>Addis Ababa</option>
                                <option>Oromia</option>
                                <option>Amhara</option>
                                <option>Tigray</option>
                                <option>SNNPR</option>
                                <option>Sidama</option>
                                <option>Somali</option>
                                <option>Afar</option>
                                <option>Benishangul-Gumuz</option>
                                <option>Gambella</option>
                                <option>Harari</option>
                                <option>Dire Dawa</option>
                                <option>Central Ethiopia</option>
                                <option>South Ethiopia</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="field-website" class="form-label fw-semibold">Website</label>
                            <input id="field-website" type="url" name="website" class="form-control" placeholder="https://...">
                        </div>
                        <div class="col-12">
                            <label for="field-email-domain" class="form-label fw-semibold">{{ __('Official staff email domain') }}</label>
                            <div class="input-group">
                                <span class="input-group-text">@</span>
                                <input id="field-email-domain" type="text" name="email_domain" class="form-control" placeholder="aau.edu.et" maxlength="100">
                            </div>
                            <div class="form-text">{{ __('Staff accounts must use this domain. Leave empty if the university has no official email; the Ministry then approves each staff account.') }}</div>
                        </div>
                        <div class="col-12">
                            <label for="field-address" class="form-label fw-semibold">Address</label>
                            <input id="field-address" type="text" name="address" class="form-control" placeholder="P.O. Box, Street...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Register Institution</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
