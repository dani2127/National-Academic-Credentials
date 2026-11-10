<?php

namespace App\Services;

use App\Models\HigherEducationInstitution;
use App\Models\InstitutionProgram;

/**
 * The programs and fields of study offered on the graduate form, as
 * [college => [program => [fields]]]. A university that has its own list (Programs page)
 * sees only that; one without a list sees the national list in config/academic_programs.php.
 */
class ProgramCatalog
{
    /** College heading for programs saved without one (e.g. from the graduate form). */
    public const UNGROUPED = 'Other programs';

    public function national(): array
    {
        return config('academic_programs', []);
    }

    public function for(?HigherEducationInstitution $institution): array
    {
        $programs = $institution?->programs()->orderBy('college')->orderBy('name')->get() ?? collect();

        if ($programs->isEmpty()) {
            return $this->national();
        }

        return $programs->groupBy(fn ($p) => $p->college ?: self::UNGROUPED)
            ->map(fn ($group) => $group->mapWithKeys(fn ($p) => [$p->name => $p->fields])->all())
            ->all();
    }

    /** Copies the national list into the university's own list, skipping programs it already has. Returns how many were added. */
    public function importNational(HigherEducationInstitution $institution): int
    {
        $existing = $institution->programs()->pluck('name')->map(fn ($n) => mb_strtolower($n))->all();
        $added = 0;

        foreach ($this->national() as $college => $programs) {
            foreach ($programs as $name => $fields) {
                if (in_array(mb_strtolower($name), $existing, true)) {
                    continue;
                }
                $institution->programs()->create(['college' => $college, 'name' => $name, 'fields' => $fields]);
                $added++;
            }
        }

        return $added;
    }

    /**
     * Adds a program typed under "Other" on the graduate form to the university's list,
     * or a new field to a program it already has.
     */
    public function remember(HigherEducationInstitution $institution, string $program, string $field): void
    {
        $program = trim($program);
        $field = trim($field);
        if ($program === '') {
            return;
        }

        $existing = $institution->programs()->whereRaw('LOWER(name) = ?', [mb_strtolower($program)])->first();

        if (!$existing) {
            // A first entry would hide the national list from this university, so start
            // from it: the university keeps every program it saw before, plus the new one
            if (!$institution->programs()->exists()) {
                $this->importNational($institution);
                $existing = $institution->programs()->whereRaw('LOWER(name) = ?', [mb_strtolower($program)])->first();
            }
        }

        if (!$existing) {
            $institution->programs()->create(['college' => null, 'name' => $program, 'fields' => $field !== '' ? [$field] : [$program]]);

            return;
        }

        $fields = $existing->fields ?: [];
        if ($field !== '' && !in_array(mb_strtolower($field), array_map('mb_strtolower', $fields), true)) {
            $existing->update(['fields' => [...$fields, $field]]);
        }
    }
}
