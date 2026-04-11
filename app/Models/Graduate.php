<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Graduate extends Model
{
    use SoftDeletes, LogsActivity;

    protected $fillable = [
        'user_id', 'institution_id',
        'first_name', 'last_name', 'grandfather_name',
        'date_of_birth', 'gender', 'fayda_national_id', 'student_id_number',
        'phone', 'email',
        'program_name', 'field_of_study', 'degree_type',
        'graduation_year', 'graduation_date', 'cgpa',
        'certificate_number', 'status',
        'qr_code_path', 'pdf_path',
        'is_flagged_for_fraud', 'fraud_flag_reason',
        'submitted_by', 'hei_approved_by', 'moe_approved_by',
        'hei_approved_at', 'moe_approved_at', 'remarks',
    ];

    protected $casts = [
        'date_of_birth'    => 'date',
        'graduation_date'  => 'date',
        'hei_approved_at'  => 'datetime',
        'moe_approved_at'  => 'datetime',
        'is_flagged_for_fraud' => 'boolean',
        'cgpa'             => 'float',
    ];

    // Spatie Activity Log — track status changes
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'certificate_number', 'is_flagged_for_fraud'])
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn (string $event) => "Graduate record was {$event}")
            ->useLogName('credential');
    }

    // ---- STATUS CONSTANTS ----
    const STATUS_PENDING       = 'pending';
    const STATUS_HEI_APPROVED  = 'hei_approved';
    const STATUS_MOE_APPROVED  = 'moe_approved';
    const STATUS_HEI_REJECTED  = 'hei_rejected';
    const STATUS_MOE_REJECTED  = 'moe_rejected';
    const STATUS_REVOKED       = 'revoked';

    const STATUSES = [
        self::STATUS_PENDING      => 'Pending HEI Review',
        self::STATUS_HEI_APPROVED => 'HEI Approved (Pending MoE)',
        self::STATUS_MOE_APPROVED => 'Verified & Approved',
        self::STATUS_HEI_REJECTED => 'Rejected by HEI',
        self::STATUS_MOE_REJECTED => 'Rejected by Ministry',
        self::STATUS_REVOKED      => 'Revoked',
    ];

    const DEGREE_TYPES = ['Diploma', 'BSc', 'BA', 'MSc', 'MA', 'MBA', 'PhD', 'Certificate'];

    // --- Relationships ---

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(HigherEducationInstitution::class, 'institution_id');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function heiApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hei_approved_by');
    }

    public function moeApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moe_approved_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CredentialDocument::class);
    }

    public function approvalWorkflows(): HasMany
    {
        return $this->hasMany(ApprovalWorkflow::class)->latest();
    }

    public function errorReports(): HasMany
    {
        return $this->hasMany(ErrorReport::class);
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(Verification::class);
    }

    public function fraudFlags(): HasMany
    {
        return $this->hasMany(FraudFlag::class);
    }

    // --- Scopes ---

    public function scopePending($query)       { return $query->where('status', self::STATUS_PENDING); }
    public function scopeHeiApproved($query)   { return $query->where('status', self::STATUS_HEI_APPROVED); }
    public function scopeMoeApproved($query)   { return $query->where('status', self::STATUS_MOE_APPROVED); }
    public function scopeFlagged($query)       { return $query->where('is_flagged_for_fraud', true); }

    public function scopeForInstitution($query, int $institutionId)
    {
        return $query->where('institution_id', $institutionId);
    }

    // --- Accessors ---

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name} {$this->grandfather_name}");
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            self::STATUS_MOE_APPROVED  => 'success',
            self::STATUS_HEI_APPROVED  => 'info',
            self::STATUS_PENDING       => 'warning',
            self::STATUS_HEI_REJECTED,
            self::STATUS_MOE_REJECTED  => 'danger',
            self::STATUS_REVOKED       => 'dark',
            default                    => 'secondary',
        };
    }

    public function isVerified(): bool
    {
        return $this->status === self::STATUS_MOE_APPROVED;
    }

    public function hasQrCode(): bool
    {
        return !empty($this->qr_code_path);
    }

    public function hasPdf(): bool
    {
        return !empty($this->pdf_path);
    }
}
