<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A graduate's choice to be found by premium employers ("Let employers find me").
 * Off by default; only the graduate can turn it on or off (TalentProfileController).
 */
class TalentProfile extends Model
{
    /**
     * Version of the explanation the graduate sees before agreeing. Change it whenever that
     * text changes, so each consent record shows which wording was agreed to.
     */
    public const NOTICE_VERSION = '2026-11-30';

    /** Always shown to employers when listed. Name and contact details are not among them. */
    public const ALWAYS_SHOWN = ['university', 'program', 'field of study', 'degree', 'graduation year'];

    protected $fillable = ['graduate_id', 'user_id', 'is_listed', 'show_cgpa', 'about', 'listed_at'];

    protected function casts(): array
    {
        return [
            'is_listed' => 'boolean',
            'show_cgpa' => 'boolean',
            'listed_at' => 'datetime',
        ];
    }

    public function graduate(): BelongsTo
    {
        return $this->belongsTo(Graduate::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Profiles employers may see: switched on, and the credential is still issued by the
     * Ministry (a revoked or re-opened record disappears at once).
     */
    public function scopeVisibleToEmployers(Builder $query): Builder
    {
        return $query->where('is_listed', true)
            ->whereHas('graduate', fn ($g) => $g->where('status', Graduate::STATUS_MOE_APPROVED));
    }

    /** What the graduate has chosen to share, as stored in the consent record. */
    public function sharedFields(): array
    {
        return array_values(array_filter([
            ...self::ALWAYS_SHOWN,
            $this->show_cgpa ? 'CGPA' : null,
            filled($this->about) ? 'about me' : null,
        ]));
    }
}
