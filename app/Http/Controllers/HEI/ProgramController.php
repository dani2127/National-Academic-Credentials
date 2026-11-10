<?php

namespace App\Http\Controllers\HEI;

use App\Http\Controllers\Controller;
use App\Models\HigherEducationInstitution;
use App\Models\InstitutionProgram;
use App\Services\ProgramCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The university admin's list of programs and fields of study, shown to their registrars
 * on the graduate form.
 */
class ProgramController extends Controller
{
    public function __construct(private ProgramCatalog $catalog) {}

    public function index(): View
    {
        $institution = $this->institution();
        $programs = $institution->programs()->orderBy('college')->orderBy('name')->get()
            ->groupBy(fn ($p) => $p->college ?: ProgramCatalog::UNGROUPED);

        return view('hei.programs', [
            'institution' => $institution,
            'programs' => $programs,
            'nationalCount' => collect($this->catalog->national())->flatten(1)->count(),
            'colleges' => $institution->programs()->whereNotNull('college')->distinct()->orderBy('college')->pluck('college'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $institution = $this->institution();
        $data = $this->validated($request, $institution);
        $institution->programs()->create($data);

        return back()->with('success', __(':name added.', ['name' => $data['name']]));
    }

    public function update(Request $request, InstitutionProgram $program): RedirectResponse
    {
        $institution = $this->institution();
        abort_unless($program->institution_id === $institution->id, 404);

        $program->update($this->validated($request, $institution, $program));

        return back()->with('success', __(':name saved.', ['name' => $program->name]));
    }

    public function destroy(InstitutionProgram $program): RedirectResponse
    {
        abort_unless($program->institution_id === $this->institution()->id, 404);
        $program->delete();

        // Graduate records keep their program text; only the dropdown changes
        return back()->with('success', __(':name removed from the list.', ['name' => $program->name]));
    }

    public function importNational(): RedirectResponse
    {
        $added = $this->catalog->importNational($this->institution());

        return back()->with('success', trans_choice('{0} Your list already has every national program.|{1} :count program added from the national list.|[2,*] :count programs added from the national list.', $added, ['count' => $added]));
    }

    private function institution(): HigherEducationInstitution
    {
        return auth()->user()->institution
            ?? abort(403, __('Your account is not linked to a university.'));
    }

    private function validated(Request $request, HigherEducationInstitution $institution, ?InstitutionProgram $program = null): array
    {
        $data = $request->validate([
            'college' => ['nullable', 'string', 'max:150'],
            'name' => ['required', 'string', 'max:200',
                Rule::unique('institution_programs', 'name')->where('institution_id', $institution->id)->ignore($program?->id)],
            'fields' => ['nullable', 'string', 'max:3000'],
        ], ['name.unique' => __('This program is already in your list.')]);

        // One field of study per line; without any, the program name is the field
        $fields = collect(preg_split('/\r\n|\r|\n/', (string) ($data['fields'] ?? '')))
            ->map(fn ($f) => trim($f))->filter()->unique(fn ($f) => mb_strtolower($f))->values()->all();

        return [
            'college' => trim((string) ($data['college'] ?? '')) ?: null,
            'name' => trim($data['name']),
            'fields' => $fields ?: [trim($data['name'])],
        ];
    }
}
