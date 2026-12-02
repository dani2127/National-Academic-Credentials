<?php

namespace App\Services\Talent;

use App\Models\Graduate;
use App\Models\HigherEducationInstitution;
use App\Models\TalentProfile;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Searches graduates who chose to be listed (TalentProfile::visibleToEmployers).
 *
 * Results are filtered, never scored or ranked by the AI: the newest listings come first.
 * A CGPA filter only matches graduates who chose to show their CGPA.
 */
class TalentSearch
{
    public const PER_PAGE = 12;

    /** The filters a search accepts, read from the request and cleaned. */
    public function filters(Request $request): array
    {
        $year = (int) now()->year;

        return [
            'universities' => collect((array) $request->input('universities', []))
                ->map(fn ($id) => (int) $id)->filter()->unique()->values()->all(),
            'q' => mb_substr(trim((string) $request->input('q', '')), 0, 80),
            'degree' => mb_substr(trim((string) $request->input('degree', '')), 0, 40),
            'year_from' => $this->between($request->input('year_from'), 1950, $year + 1),
            'year_to' => $this->between($request->input('year_to'), 1950, $year + 1),
            'min_cgpa' => is_numeric($request->input('min_cgpa')) ? max(0, min(4, round((float) $request->input('min_cgpa'), 2))) : null,
        ];
    }

    public function search(array $filters): LengthAwarePaginator
    {
        return $this->query($filters)
            ->with('graduate.institution')
            ->latest('listed_at')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    public function query(array $filters): Builder
    {
        return TalentProfile::visibleToEmployers()
            ->whereHas('graduate', function (Builder $g) use ($filters) {
                if ($filters['universities']) {
                    $g->whereIn('institution_id', $filters['universities']);
                }
                if ($filters['q'] !== '') {
                    // Wildcards are removed from the keyword (works the same on MySQL and SQLite)
                    $like = '%'.str_replace(['%', '_', '\\'], '', $filters['q']).'%';
                    $g->where(fn ($w) => $w->where('program_name', 'like', $like)->orWhere('field_of_study', 'like', $like));
                }
                if ($filters['degree'] !== '') {
                    $g->where('degree_type', $filters['degree']);
                }
                if ($filters['year_from']) {
                    $g->where('graduation_year', '>=', $filters['year_from']);
                }
                if ($filters['year_to']) {
                    $g->where('graduation_year', '<=', $filters['year_to']);
                }
                if ($filters['min_cgpa'] !== null) {
                    $g->where('cgpa', '>=', $filters['min_cgpa']);
                }
            })
            // Only graduates who chose to show their CGPA can match a CGPA filter
            ->when($filters['min_cgpa'] !== null, fn ($q) => $q->where('show_cgpa', true));
    }

    /** Choices for the filter form: only universities and degrees that listed graduates have. */
    public function options(): array
    {
        $graduates = Graduate::whereIn('id', TalentProfile::visibleToEmployers()->select('graduate_id'));

        return [
            'universities' => HigherEducationInstitution::whereIn('id', (clone $graduates)->select('institution_id'))
                ->orderBy('name')->pluck('name', 'id')->all(),
            'degrees' => (clone $graduates)->distinct()->orderBy('degree_type')->pluck('degree_type')->filter()->values()->all(),
        ];
    }

    private function between(mixed $value, int $min, int $max): ?int
    {
        return is_numeric($value) && (int) $value >= $min && (int) $value <= $max ? (int) $value : null;
    }
}
