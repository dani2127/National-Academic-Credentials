<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A generated summary report (ReportGenerator). Reports are kept so people can open and
 * compare earlier ones.
 */
class Report extends Model
{
    public const AUDIENCE_MINISTRY = 'ministry';
    public const AUDIENCE_SUPER_ADMIN = 'super-admin';

    /** Period => [label, length in hours]. Each report compares with the period just before it. */
    public const PERIODS = [
        'daily'   => ['Daily', 24],
        'weekly'  => ['Weekly', 24 * 7],
        'monthly' => ['Monthly', 24 * 30],
    ];

    protected $fillable = [
        'audience', 'period', 'starts_at', 'ends_at', 'data', 'attention',
        'summary', 'summary_source', 'template_reason', 'generated_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'data' => 'array',
            'attention' => 'array',
        ];
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function scopeFor($query, string $audience)
    {
        return $query->where('audience', $audience);
    }

    public function periodLabel(): string
    {
        return __(self::PERIODS[$this->period][0] ?? ucfirst($this->period));
    }

    /** e.g. "22 Nov 2026, 14:00 to 29 Nov 2026, 14:00" in Ethiopian time. */
    public function rangeLabel(): string
    {
        $zone = config('nacvs.timezone');

        return $this->starts_at->copy()->timezone($zone)->format('d M Y, H:i')
            .' '.__('to').' '.$this->ends_at->copy()->timezone($zone)->format('d M Y, H:i');
    }

    public function writtenByAi(): bool
    {
        return $this->summary_source === 'ai';
    }
}
