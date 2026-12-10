<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A correction to an issued credential, waiting for (or decided by) the Dean, the Vice
 * President and the Ministry, in that order. Applied by CorrectionService.
 */
class GraduateCorrection extends Model
{
    public const AWAITING_DEAN = 'awaiting_dean';
    public const AWAITING_VP = 'awaiting_vp';
    public const AWAITING_MINISTRY = 'awaiting_ministry';
    public const APPLIED = 'applied';
    public const REJECTED = 'rejected';

    public const PENDING = [self::AWAITING_DEAN, self::AWAITING_VP, self::AWAITING_MINISTRY];

    /** Which role decides each step. */
    public const STEP_ROLES = [
        self::AWAITING_DEAN => 'hei-dean',
        self::AWAITING_VP => 'hei-vp',
        self::AWAITING_MINISTRY => 'ministry-admin',
    ];

    protected $fillable = [
        'graduate_id', 'error_report_id', 'field', 'old_value', 'new_value', 'reason', 'status', 'requested_by',
    ];

    protected $casts = [
        'dean_approved_at' => 'datetime',
        'vp_approved_at' => 'datetime',
        'moe_approved_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    /** Fields a correction may change (the error report form's fields, without "Other"). */
    public static function fields(): array
    {
        return collect(ErrorReport::FIELDS)->except('other')->map(fn ($label) => __($label))->all();
    }

    /** Validation rules for the new value of a field (same limits as adding a graduate). */
    public static function valueRules(string $field): array
    {
        return match ($field) {
            'first_name', 'last_name', 'grandfather_name' => ['required', 'string', 'max:100'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'graduation_date' => ['required', 'date'],
            'graduation_year' => ['required', 'integer', 'digits:4', 'min:1990', 'max:'.(date('Y') + 1)],
            'cgpa' => ['required', 'numeric', 'min:0', 'max:4'],
            'degree_type' => ['required', 'in:'.implode(',', Graduate::DEGREE_TYPES)],
            'fayda_national_id' => ['required', 'string', 'max:20'],
            'student_id_number' => ['required', 'string', 'max:50'],
            default => ['required', 'string', 'max:200'],
        };
    }

    /** A record's value as text, for "from ... to ..." (dates as YYYY-MM-DD). */
    public static function valueOf(Graduate $graduate, string $field): ?string
    {
        $value = $graduate->{$field};

        return $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : ($value === null ? null : (string) $value);
    }

    public function graduate(): BelongsTo
    {
        return $this->belongsTo(Graduate::class);
    }

    public function errorReport(): BelongsTo
    {
        return $this->belongsTo(ErrorReport::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function deanApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dean_approved_by');
    }

    public function vpApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vp_approved_by');
    }

    public function moeApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moe_approved_by');
    }

    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function isPending(): bool
    {
        return in_array($this->status, self::PENDING, true);
    }

    public function getFieldLabelAttribute(): string
    {
        return self::fields()[$this->field] ?? $this->field;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::AWAITING_DEAN => __('Waiting for the Dean'),
            self::AWAITING_VP => __('Waiting for the Vice President'),
            self::AWAITING_MINISTRY => __('Waiting for the Ministry'),
            self::APPLIED => __('Corrected'),
            self::REJECTED => __('Not approved'),
            default => $this->status,
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            self::APPLIED => 'success',
            self::REJECTED => 'secondary',
            default => 'warning',
        };
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->whereIn('status', self::PENDING);
    }

    /** Corrections of graduates at the given universities. */
    public function scopeForInstitutions(Builder $query, $institutionIds): Builder
    {
        return $query->whereHas('graduate', fn ($g) => $g->whereIn('institution_id', $institutionIds));
    }

    /**
     * Corrections waiting for this user's step (menu badge): the Dean and VP of the
     * graduate's university, or the Ministry.
     */
    public function scopeAwaitingStepOf(Builder $query, ?User $user = null): Builder
    {
        $statuses = $user ? collect(self::STEP_ROLES)->filter(fn ($role) => $user->hasRole($role))->keys()->all() : [];
        $query->whereIn('status', $statuses ?: ['-']);

        if ($user && ! $user->hasRole('ministry-admin')) {
            $query->forInstitutions($user->institutions->pluck('id'));
        }

        return $query;
    }
}
