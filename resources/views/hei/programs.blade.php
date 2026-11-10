@extends('layouts.nacvs')
@section('title', __('Programs'))
@section('page-title', __('Programs & Fields of Study'))
@section('page-icon', 'book-bookmark')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('hei.dashboard') }}">{{ __('HEI') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Programs') }}</li>
@endsection

@section('content')
<datalist id="college-list">
    @foreach($colleges as $college)<option value="{{ $college }}">@endforeach
</datalist>

<div class="row g-4">
    <div class="col-xl-8">
        @if($programs->isEmpty())
            <div class="nacvs-card mb-4">
                <div class="card-body p-4 text-center">
                    <i class="ph-duotone ph-note-pencil fs-1 text-primary d-block mb-2" aria-hidden="true"></i>
                    <h5 class="fw-bold">{{ __(':name has no program list yet', ['name' => $institution->name]) }}</h5>
                    <p class="text-muted mb-3">
                        {{ __('Until you add one, your registrars see the national list (:count programs). Start from it, then remove what you don\'t teach and add what is missing.', ['count' => $nationalCount]) }}
                    </p>
                    <form method="POST" action="{{ route('hei.programs.import') }}">
                        @csrf
                        <button type="submit" class="btn btn-primary">
                            <i class="ph-duotone ph-download-simple me-2" aria-hidden="true"></i>{{ __('Start from the national list') }}
                        </button>
                    </form>
                </div>
            </div>
        @else
            <div class="alert alert-info small">
                <i class="ph-duotone ph-info me-1" aria-hidden="true"></i>
                {{ __('Your registrars see exactly this list on the graduate form, plus "Other". Removing a program does not change existing graduate records.') }}
            </div>

            @foreach($programs as $college => $items)
            <div class="nacvs-table mb-4">
                <div class="table-header">
                    <h6><i class="ph-duotone ph-buildings me-2 text-primary" aria-hidden="true"></i>{{ $college }}</h6>
                    <span class="badge bg-secondary">{{ $items->count() }}</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-stack mb-0">
                        <thead>
                            <tr><th>{{ __('Program') }}</th><th>{{ __('Fields of study') }}</th><th class="text-end">{{ __('Action') }}</th></tr>
                        </thead>
                        <tbody>
                            @foreach($items as $program)
                            <tr>
                                <td data-label="{{ __('Program') }}" class="fw-semibold">{{ $program->name }}</td>
                                <td data-label="{{ __('Fields of study') }}">
                                    @foreach($program->fields as $field)
                                        <span class="badge bg-light text-dark border me-1 mb-1">{{ $field }}</span>
                                    @endforeach
                                </td>
                                <td data-label="{{ __('Action') }}" class="text-end">
                                    <details class="text-start">
                                        <summary class="btn btn-sm btn-outline-primary">{{ __('Edit') }}</summary>
                                        <form method="POST" action="{{ route('hei.programs.update', $program) }}" class="mt-2 d-flex flex-column gap-2">
                                            @csrf @method('PUT')
                                            <input name="college" class="form-control form-control-sm" list="college-list" value="{{ $program->college }}" placeholder="{{ __('College / faculty') }}">
                                            <input name="name" class="form-control form-control-sm" value="{{ $program->name }}" required maxlength="200">
                                            <textarea name="fields" class="form-control form-control-sm" rows="3" placeholder="{{ __('One field of study per line') }}">{{ implode("\n", $program->fields) }}</textarea>
                                            <button type="submit" class="btn btn-sm btn-primary">{{ __('Save') }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('hei.programs.destroy', $program) }}" class="mt-2"
                                              onsubmit="return confirm(@js(__('Remove :name from the list?', ['name' => $program->name])))">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger w-100">{{ __('Remove') }}</button>
                                        </form>
                                    </details>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endforeach
        @endif
    </div>

    <div class="col-xl-4">
        <div class="nacvs-card mb-4">
            <div class="card-header"><i class="ph-duotone ph-plus-circle me-2" aria-hidden="true"></i>{{ __('Add a program') }}</div>
            <div class="card-body p-3">
                <form method="POST" action="{{ route('hei.programs.store') }}" class="d-flex flex-column gap-2">
                    @csrf
                    <label for="new-college" class="form-label small mb-0">{{ __('College / faculty') }}</label>
                    <input id="new-college" name="college" class="form-control" list="college-list" value="{{ old('college') }}" placeholder="{{ __('e.g. College of Agriculture') }}">
                    <label for="new-name" class="form-label small mb-0">{{ __('Program name') }} <span class="text-danger">*</span></label>
                    <input id="new-name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required maxlength="200" placeholder="{{ __('e.g. Plant Science') }}">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <label for="new-fields" class="form-label small mb-0">{{ __('Fields of study (one per line)') }}</label>
                    <textarea id="new-fields" name="fields" class="form-control" rows="4" placeholder="{{ __("e.g.\nCrop Protection\nSoil Science") }}">{{ old('fields') }}</textarea>
                    <div class="form-text">{{ __('Leave empty if the program has no specialisations: the program name is used.') }}</div>
                    <button type="submit" class="btn btn-primary"><i class="ph-duotone ph-plus me-1" aria-hidden="true"></i>{{ __('Add') }}</button>
                </form>
            </div>
        </div>

        @if($programs->isNotEmpty())
        <div class="nacvs-card">
            <div class="card-body p-3">
                <p class="small text-muted mb-2">{{ __('Missing something? Add any national programs you don\'t have yet (existing ones are kept).') }}</p>
                <form method="POST" action="{{ route('hei.programs.import') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary w-100">
                        <i class="ph-duotone ph-download-simple me-2" aria-hidden="true"></i>{{ __('Add from the national list') }}
                    </button>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
