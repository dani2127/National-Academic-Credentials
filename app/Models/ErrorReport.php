<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErrorReport extends Model
{
    protected $fillable = [
        'graduate_id', 'reported_by', 'field_in_error',
        'description', 'expected_value', 'status',
        'resolved_by', 'resolution_note', 'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    const STATUS_OPEN         = 'open';
    const STATUS_UNDER_REVIEW = 'under_review';
    const STATUS_RESOLVED     = 'resolved';
    const STATUS_DISMISSED    = 'dismissed';

    const STATUSES = [self::STATUS_OPEN, self::STATUS_UNDER_REVIEW, self::STATUS_RESOLVED, self::STATUS_DISMISSED];

    /** Once closed, a report can no longer change status. */
    const CLOSED_STATUSES = [self::STATUS_RESOLVED, self::STATUS_DISMISSED];

    const FIELDS = [
        'first_name'      => 'First Name',
        'last_name'       => 'Father\'s Name (Last Name)',
        'grandfather_name'=> 'Grandfather\'s Name',
        'date_of_birth'   => 'Date of Birth',
        'fayda_national_id' => 'Fayda National ID',
        'program_name'    => 'Program Name',
        'field_of_study'  => 'Field of Study',
        'degree_type'     => 'Degree Type',
        'graduation_year' => 'Graduation Year',
        'graduation_date' => 'Graduation Date',
        'cgpa'            => 'CGPA',
        'student_id_number' => 'Student ID Number',
        'other'           => 'Other',
    ];

    public function graduate(): BelongsTo
    {
        return $this->belongsTo(Graduate::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function getFieldLabelAttribute(): string
    {
        return self::FIELDS[$this->field_in_error] ?? $this->field_in_error;
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            self::STATUS_OPEN         => 'warning',
            self::STATUS_UNDER_REVIEW => 'info',
            self::STATUS_RESOLVED     => 'success',
            self::STATUS_DISMISSED    => 'secondary',
            default                   => 'secondary',
        };
    }

    public function isClosed(): bool
    {
        return in_array($this->status, self::CLOSED_STATUSES, true);
    }

    public function scopeOpen($query) { return $query->where('status', self::STATUS_OPEN); }

    /** The correction made from this report, if any (CorrectionService). */
    public function correction(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(GraduateCorrection::class)->latestOfMany();
    }

    /**
     * Reports nobody has acted on yet (menu badge): still open or under review, with no
     * correction on its way. Limited to the user's university unless they are Ministry.
     */
    public function scopeNeedsAction($query, ?User $user = null)
    {
        $query->whereNotIn('status', self::CLOSED_STATUSES)
            ->whereDoesntHave('correction', fn ($c) => $c->whereIn('status', GraduateCorrection::PENDING));

        if ($user && ! $user->hasAnyRole(['ministry-admin', 'super-admin'])) {
            $query->whereHas('graduate', fn ($g) => $g->whereIn('institution_id', $user->institutions->pluck('id')));
        }

        return $query;
    }
    public function scopeForHei($query, int $institutionId)
    {
        return $query->whereHas('graduate', fn($q) => $q->where('institution_id', $institutionId));
    }
}
