{{--
    Program Name + Field of Study, picked from the university's list (ProgramCatalog,
    grouped by college), with "Other" for anything not listed. The submitted values are the
    two text inputs (program_name, field_of_study); the dropdowns only fill them in, so the
    form still works without JavaScript. "Save to list" (save_to_list) adds an Other value
    to the university's list.
--}}
@props(['program' => '', 'field' => '', 'catalog' => null])

@php
    $catalog = $catalog ?? app(\App\Services\ProgramCatalog::class)->national();
    $fieldsByProgram = collect($catalog)->collapse()->all();   // program => [fields]
    $programListed = array_key_exists($program, $fieldsByProgram);
    $fieldListed = $programListed && in_array($field, $fieldsByProgram[$program] ?: [$program], true);
@endphp

<div class="col-12">
    <label for="program-pick" class="form-label fw-semibold">{{ __('Program Name') }} <span class="text-danger">*</span></label>
    <select id="program-pick" class="form-select" aria-describedby="program-help" required>
        <option value="" @selected($program === '')>{{ __('— Select a program —') }}</option>
        @foreach($catalog as $college => $programs)
            <optgroup label="{{ $college }}">
                @foreach(array_keys($programs) as $name)
                    <option value="{{ $name }}" @selected($programListed && $program === $name)>{{ $name }}</option>
                @endforeach
            </optgroup>
        @endforeach
        <option value="__other" @selected($program !== '' && !$programListed)>{{ __('Other (type it)…') }}</option>
    </select>
    <input id="field-program-name" type="text" name="program_name" maxlength="200" required
           class="form-control mt-2 @error('program_name') is-invalid @enderror"
           value="{{ $program }}" placeholder="{{ __('Type the program name') }}"
           @if($programListed) hidden @endif>
    @error('program_name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    <div id="program-help" class="form-text">{{ __('Not in the list? Choose "Other" and type it.') }}</div>
</div>

<div class="col-12">
    <label for="field-pick" class="form-label fw-semibold">{{ __('Field of Study') }} <span class="text-danger">*</span></label>
    <select id="field-pick" class="form-select" @if(!$programListed) hidden @endif>
        @if($programListed)
            @foreach($fieldsByProgram[$program] ?: [$program] as $name)
                <option value="{{ $name }}" @selected($field === $name)>{{ $name }}</option>
            @endforeach
            <option value="__other" @selected($field !== '' && !$fieldListed)>{{ __('Other (type it)…') }}</option>
        @endif
    </select>
    <input id="field-field-of-study" type="text" name="field_of_study" maxlength="200" required
           class="form-control mt-2 @error('field_of_study') is-invalid @enderror"
           value="{{ $field }}" placeholder="{{ __('Type the field of study (specialisation)') }}"
           @if($fieldListed) hidden @endif>
    @error('field_of_study')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    <div class="form-text">{{ __('The specialisation printed on the certificate, e.g. "Power Engineering".') }}</div>
    <div class="form-check mt-2" id="save-to-list-row" @if($program === '' || ($programListed && $fieldListed)) hidden @endif>
        <input class="form-check-input" type="checkbox" name="save_to_list" value="1" id="save-to-list" @checked(old('save_to_list'))>
        <label class="form-check-label small" for="save-to-list">{{ __('Save this program / field to our university\'s list, so it can be picked next time') }}</label>
    </div>
</div>

@push('scripts')
<script>
(() => {
    const fieldsByProgram = @json($fieldsByProgram);
    const otherText = @json(__('Other (type it)…'));
    const programPick = document.getElementById('program-pick');
    const programInput = document.getElementById('field-program-name');
    const fieldPick = document.getElementById('field-pick');
    const fieldInput = document.getElementById('field-field-of-study');

    const saveRow = document.getElementById('save-to-list-row');
    const syncSave = () => { saveRow.hidden = programPick.value !== '__other' && fieldPick.value !== '__other'; };
    const showInput = (input, show) => { input.hidden = !show; if (show) input.focus(); syncSave(); };

    function fillFields(program) {
        const fields = fieldsByProgram[program]?.length ? fieldsByProgram[program] : [program];
        fieldPick.replaceChildren(...fields.map(f => new Option(f, f)), new Option(otherText, '__other'));
        fieldPick.hidden = false;
        fieldInput.value = fields[0];
        fieldInput.hidden = true;
        syncSave();
    }

    programPick.addEventListener('change', () => {
        const value = programPick.value;
        if (value === '__other' || value === '') {
            programInput.value = '';
            showInput(programInput, value === '__other');
            fieldPick.hidden = true;
            fieldInput.value = '';
            fieldInput.hidden = value === '';
            return;
        }
        programInput.value = value;
        programInput.hidden = true;
        fillFields(value);
    });

    fieldPick.addEventListener('change', () => {
        const other = fieldPick.value === '__other';
        fieldInput.value = other ? '' : fieldPick.value;
        showInput(fieldInput, other);
    });

    // Nothing chosen yet: hide the typing boxes until a program is picked
    if (programPick.value === '') { programInput.hidden = true; fieldInput.hidden = true; }
})();
</script>
@endpush
