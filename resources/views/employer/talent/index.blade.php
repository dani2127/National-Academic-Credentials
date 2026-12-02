@extends('layouts.nacvs')
@section('title', __('Find Graduates'))
@section('page-title', __('Find verified graduates'))
@section('page-icon', 'users-three')

@section('content')
<div class="alert alert-info small d-flex gap-2">
    <i class="ph-duotone ph-shield-check flex-shrink-0 mt-1" aria-hidden="true"></i>
    <span>{{ __('Only graduates who chose to be found are shown, and every credential is verified by the Ministry. Names and contact details stay hidden until a graduate accepts your request.') }}</span>
</div>

<div class="row g-4">
    <div class="col-xl-4">
        {{-- AI search helper --}}
        <div class="nacvs-card mb-4">
            <div class="card-header"><i class="ph-duotone ph-magic-wand me-2" aria-hidden="true"></i>{{ __('Describe who you need') }}</div>
            <div class="card-body p-3">
                @if($aiAvailable)
                <form method="POST" action="{{ route('employer.talent.ask') }}" class="d-flex flex-column gap-2">
                    @csrf
                    <label for="description" class="visually-hidden">{{ __('Describe who you need') }}</label>
                    <textarea id="description" name="description" rows="3" maxlength="300" class="form-control @error('description') is-invalid @enderror" placeholder="{{ __('e.g. Software engineers from AAU or Jimma who graduated in 2024 or later, CGPA above 3.5') }}">{{ old('description', session('ai_description')) }}</textarea>
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <button type="submit" class="btn btn-outline-primary"><i class="ph-duotone ph-magic-wand me-1" aria-hidden="true"></i>{{ __('Fill in the filters') }}</button>
                    <div class="form-text">{{ __('AI turns your words into the filters below. It never ranks or judges people.') }}</div>
                </form>
                @else
                    <p class="small text-muted mb-0">{{ __('The search helper is not available right now. Use the filters below.') }}</p>
                @endif
            </div>
        </div>

        {{-- Filters --}}
        <div class="nacvs-card">
            <div class="card-header"><i class="ph-duotone ph-funnel me-2" aria-hidden="true"></i>{{ __('Filters') }}</div>
            <div class="card-body p-3">
                <form method="GET" action="{{ route('employer.talent.index') }}" class="d-flex flex-column gap-2">
                    <label class="form-label small mb-0" for="f-universities">{{ __('University') }}</label>
                    <select id="f-universities" name="universities[]" class="form-select" multiple size="{{ min(5, max(2, count($options['universities']))) }}">
                        @foreach($options['universities'] as $id => $name)
                            <option value="{{ $id }}" @selected(in_array($id, $filters['universities']))>{{ $name }}</option>
                        @endforeach
                    </select>
                    <div class="form-text mt-0">{{ __('Hold Ctrl to choose more than one.') }}</div>

                    <label class="form-label small mb-0" for="f-q">{{ __('Program or field of study') }}</label>
                    <input id="f-q" name="q" class="form-control" value="{{ $filters['q'] }}" placeholder="{{ __('e.g. Software') }}" maxlength="80">

                    <label class="form-label small mb-0" for="f-degree">{{ __('Degree') }}</label>
                    <select id="f-degree" name="degree" class="form-select">
                        <option value="">{{ __('Any') }}</option>
                        @foreach($options['degrees'] as $degree)
                            <option value="{{ $degree }}" @selected($filters['degree'] === $degree)>{{ $degree }}</option>
                        @endforeach
                    </select>

                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small mb-0" for="f-from">{{ __('Graduated from') }}</label>
                            <input id="f-from" type="number" name="year_from" class="form-control" value="{{ $filters['year_from'] }}" min="1950" max="{{ now()->year + 1 }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-0" for="f-to">{{ __('to') }}</label>
                            <input id="f-to" type="number" name="year_to" class="form-control" value="{{ $filters['year_to'] }}" min="1950" max="{{ now()->year + 1 }}">
                        </div>
                    </div>

                    <label class="form-label small mb-0" for="f-cgpa">{{ __('Minimum CGPA') }}</label>
                    <input id="f-cgpa" type="number" step="0.01" min="0" max="4" name="min_cgpa" class="form-control" value="{{ $filters['min_cgpa'] }}">
                    <div class="form-text mt-0">{{ __('Only graduates who chose to show their CGPA can match this.') }}</div>

                    <div class="d-flex gap-2 mt-1">
                        <button type="submit" class="btn btn-primary flex-grow-1">{{ __('Search') }}</button>
                        <a href="{{ route('employer.talent.index') }}" class="btn btn-outline-secondary">{{ __('Clear') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="mb-0">
                @if($results)
                    {{ trans_choice(':count graduate found|:count graduates found', $results->total(), ['count' => $results->total()]) }}
                @endif
            </h6>
            <a href="{{ route('employer.talent.requests') }}" class="btn btn-sm btn-outline-primary"><i class="ph-duotone ph-envelope-simple me-1" aria-hidden="true"></i>{{ __('My requests') }}</a>
        </div>

        @if($limited)
            <div class="alert alert-warning">{{ __('You have reached today\'s search limit. Please try again tomorrow.') }}</div>
        @elseif($results->isEmpty())
            <div class="nacvs-card p-5 text-center text-muted">
                <i class="ph-duotone ph-magnifying-glass fs-1 d-block mb-2" aria-hidden="true"></i>
                {{ __('No listed graduates match these filters. Try fewer filters.') }}
            </div>
        @else
            <div class="row g-3">
                @foreach($results as $profile)
                @php($g = $profile->graduate)
                <div class="col-md-6">
                    <div class="nacvs-card h-100">
                        <div class="card-body p-3 d-flex flex-column gap-2">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="fw-bold">{{ $g->program_name }}</div>
                                    <div class="small text-muted">{{ $g->field_of_study }}</div>
                                </div>
                                <span class="badge bg-success flex-shrink-0"><i class="ph-duotone ph-seal-check me-1" aria-hidden="true"></i>{{ __('Verified') }}</span>
                            </div>
                            <div class="small">
                                <i class="ph-duotone ph-buildings me-1" aria-hidden="true"></i>{{ $g->institution->name }}<br>
                                <i class="ph-duotone ph-graduation-cap me-1" aria-hidden="true"></i>{{ $g->degree_type }} · {{ $g->graduation_year }}
                                @if($profile->show_cgpa && $g->cgpa) · {{ __('CGPA') }} <strong>{{ $g->cgpa }}</strong>@endif
                            </div>
                            @if($profile->about)
                                <p class="small text-muted mb-0">{{ \Illuminate\Support\Str::limit($profile->about, 120) }}</p>
                            @endif
                            <a href="{{ route('employer.talent.show', $profile->id) }}" class="btn btn-sm btn-outline-primary mt-auto align-self-start">{{ __('View and contact') }}</a>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
            <div class="mt-3">{{ $results->links() }}</div>
        @endif
    </div>
</div>
@endsection
