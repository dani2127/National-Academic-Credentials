<?php

namespace App\Models;

use App\Support\PersonName;
use Illuminate\Database\Eloquent\Casts\Attribute;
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
        'certificate_emailed_at',
        'certificate_dispatched_at',
        'certificate_delivered_at',
        'certificate_returned_at',
        'is_flagged_for_fraud', 'fraud_flag_reason',
        'submitted_by', 'dean_approved_by', 'vp_approved_by', 'moe_approved_by',
        'dean_approved_at', 'vp_approved_at', 'moe_approved_at',
        // Legacy fields for backward compatibility
        'hei_approved_by', 'hei_approved_at',
        'remarks',
        'corrected_at',
    ];

    protected $casts = [
        'date_of_birth'        => 'date',
        'graduation_date'      => 'date',
        'dean_approved_at'     => 'datetime',
        'vp_approved_at'       => 'datetime',
        'hei_approved_at'      => 'datetime', // Legacy
        'moe_approved_at'      => 'datetime',
        'certificate_emailed_at' => 'datetime',
        'certificate_dispatched_at' => 'datetime',
        'certificate_delivered_at' => 'datetime',
        'certificate_returned_at' => 'datetime',
        'is_flagged_for_fraud' => 'boolean',
        'cgpa'                 => 'float',
        'corrected_at'         => 'datetime',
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
    const STATUS_PENDING           = 'pending';
    const STATUS_DEAN_APPROVED     = 'dean_approved';
    const STATUS_VP_APPROVED       = 'vp_approved';
    const STATUS_MOE_APPROVED      = 'moe_approved';
    const STATUS_DEAN_REJECTED     = 'dean_rejected';
    const STATUS_VP_REJECTED       = 'vp_rejected';
    const STATUS_HEI_REJECTED      = 'hei_rejected';
    const STATUS_MOE_REJECTED      = 'moe_rejected';
    const STATUS_REVOKED           = 'revoked';

    // Legacy constant for backward compatibility
    const STATUS_HEI_APPROVED      = 'vp_approved';

    const REJECTED_STATUSES = [
        self::STATUS_DEAN_REJECTED,
        self::STATUS_VP_REJECTED,
        self::STATUS_HEI_REJECTED,
        self::STATUS_MOE_REJECTED,
    ];

    const STATUSES = [
        self::STATUS_PENDING           => 'Pending Dean Review',
        self::STATUS_DEAN_APPROVED     => 'Dean Approved (Pending VP)',
        self::STATUS_VP_APPROVED       => 'VP Approved (Pending MoE)',
        self::STATUS_MOE_APPROVED      => 'Verified & Approved',
        self::STATUS_DEAN_REJECTED     => 'Rejected by Dean',
        self::STATUS_VP_REJECTED       => 'Rejected by Vice President',
        self::STATUS_HEI_REJECTED      => 'Rejected by University',
        self::STATUS_MOE_REJECTED      => 'Rejected by Ministry',
        self::STATUS_REVOKED           => 'Revoked',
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

    public function deanApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dean_approved_by');
    }

    public function vpApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vp_approved_by');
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

    public function corrections(): HasMany
    {
        return $this->hasMany(GraduateCorrection::class);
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

    public function scopePending($query)         { return $query->where('status', self::STATUS_PENDING); }
    public function scopeDeanApproved($query)    { return $query->where('status', self::STATUS_DEAN_APPROVED); }
    public function scopeVpApproved($query)      { return $query->where('status', self::STATUS_VP_APPROVED); }
    public function scopeHeiApproved($query)     { return $query->whereIn('status', [self::STATUS_DEAN_APPROVED, self::STATUS_VP_APPROVED]); }
    public function scopeMoeApproved($query)     { return $query->where('status', self::STATUS_MOE_APPROVED); }
    public function scopeFlagged($query)         { return $query->where('is_flagged_for_fraud', true); }

    public function scopeForInstitution($query, int $institutionId)
    {
        return $query->where('institution_id', $institutionId);
    }

    // --- Accessors ---

    /**
     * Name parts are capitalised when saved, and when read for records saved before that
     * ("dagmawit" -> "Dagmawit", "ABEBE" -> "Abebe"); see App\Support\PersonName.
     */
    protected function firstName(): Attribute
    {
        return $this->personName();
    }

    protected function lastName(): Attribute
    {
        return $this->personName();
    }

    protected function grandfatherName(): Attribute
    {
        return $this->personName();
    }

    private function personName(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => PersonName::format($value, fixAllCaps: true),
            set: fn (?string $value) => PersonName::format($value, fixAllCaps: true),
        );
    }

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
            self::STATUS_MOE_APPROVED      => 'success',
            self::STATUS_VP_APPROVED       => 'info',
            self::STATUS_DEAN_APPROVED     => 'primary',
            self::STATUS_PENDING           => 'warning',
            self::STATUS_DEAN_REJECTED,
            self::STATUS_VP_REJECTED,
            self::STATUS_HEI_REJECTED,
            self::STATUS_MOE_REJECTED      => 'danger',
            self::STATUS_REVOKED           => 'dark',
            default                        => 'secondary',
        };
    }

    public function isVerified(): bool
    {
        return $this->status === self::STATUS_MOE_APPROVED;
    }

    /** The QR code and PDF are built on demand for every verified credential (QrCodeService, PdfService). */
    public function hasQrCode(): bool
    {
        return $this->isVerified() && !empty($this->certificate_number);
    }

    public function hasPdf(): bool
    {
        return $this->hasQrCode();
    }

    public function getDeliveryStatusAttribute(): string
    {
        if ($this->certificate_returned_at) return 'returned';
        if ($this->certificate_delivered_at) return 'delivered';
        if ($this->certificate_dispatched_at) return 'dispatched';
        return 'not_dispatched';
    }
}
