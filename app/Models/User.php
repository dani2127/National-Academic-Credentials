<?php

namespace App\Models;

use App\Support\PersonName;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles, LogsActivity;

    /**
     * Roles a person can ask for on the public sign-up form. University staff are not here:
     * registrars, deans and vice presidents hold sensitive roles, so their accounts come from
     * their university, never from a public form.
     */
    public const SELF_SIGNUP_ROLES = ['graduate', 'employer'];

    /**
     * Staff roles that could be requested on the sign-up form before it was closed to staff.
     * Requests already waiting can still be approved or rejected on the Staff Requests page.
     */
    public const STAFF_SIGNUP_ROLES = ['hei-registrar', 'hei-dean', 'hei-vp'];

    /**
     * Staff roles a university's HEI Admin may create. Vice presidents and HEI Admins are
     * created by the super admin, so nobody at a university can create someone above them.
     */
    public const STAFF_INVITE_ROLES = ['hei-registrar', 'hei-dean'];

    /** Why a staff account was switched off (Hei\StaffController::switchOff). */
    public const SWITCH_OFF_REASONS = ['left', 'role_changed', 'misuse', 'other'];

    /** How long an invitation link works. */
    public const INVITATION_DAYS = 7;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'fayda_national_id',
        'phone',
        'preferred_language',
        'is_active',
        'requested_role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     */
    /**
     * Words typed all in small letters get a capital ("haramaya dean" -> "Haramaya Dean").
     * Capitals are kept, since account names can be acronyms ("AAU Registrar").
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => PersonName::format($value),
            set: fn (?string $value) => PersonName::format($value),
        );
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'invited_at' => 'datetime',
            'staff_confirmed_at' => 'datetime',
            'ministry_check_required' => 'boolean',
            'ministry_approved_at' => 'datetime',
            'switched_off_at' => 'datetime',
        ];
    }

    // --- Activity Log ---
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'is_active'])
            ->logOnlyDirty()
            ->useLogName('user');
    }

    // --- Relationships ---

    /**
     * Institutions this user belongs to (HEI staff)
     */
    public function institutions(): BelongsToMany
    {
        return $this->belongsToMany(HigherEducationInstitution::class, 'user_institution', 'user_id', 'institution_id')
            ->withPivot('role_in_hei')
            ->withTimestamps();
    }

    /**
     * Get the user's primary institution (first one).
     */
    public function getInstitutionAttribute(): ?HigherEducationInstitution
    {
        return $this->institutions->first();
    }

    /**
     * Graduate records submitted by this user (registrar).
     */
    public function submittedGraduates(): HasMany
    {
        return $this->hasMany(Graduate::class, 'submitted_by');
    }

    /**
     * Graduate record linked to this user (if they are a graduate).
     */
    public function graduateRecord(): HasMany
    {
        return $this->hasMany(Graduate::class, 'user_id');
    }

    /**
     * Error reports filed by this user.
     */
    public function errorReports(): HasMany
    {
        return $this->hasMany(ErrorReport::class, 'reported_by');
    }

    /**
     * Bulk verifications requested by this user.
     */
    public function bulkVerifications(): HasMany
    {
        return $this->hasMany(BulkVerification::class);
    }

    /**
     * Subscriptions for this user (employer).
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(EmployerSubscription::class);
    }

    /**
     * Get the active subscription for this user.
     */
    public function activeSubscription(): ?EmployerSubscription
    {
        return $this->subscriptions()
            ->where('status', EmployerSubscription::STATUS_ACTIVE)
            ->where('expires_at', '>', now())
            ->first();
    }

    /**
     * Check if user has an active subscription.
     */
    public function hasActiveSubscription(): bool
    {
        return $this->activeSubscription() !== null;
    }

    // --- Helpers ---

    /**
     * Get the user's dashboard route based on their role.
     */
    public function getDashboardRoute(): string
    {
        if ($this->hasRole('super-admin'))     return 'admin.dashboard';
        if ($this->hasRole('ministry-admin'))  return 'ministry.dashboard';
        if ($this->hasAnyRole(['hei-admin', 'hei-dean', 'hei-vp', 'hei-registrar'])) return 'hei.dashboard';
        if ($this->hasRole('graduate'))        return 'graduate.dashboard';
        if ($this->hasRole('employer'))        return 'employer.dashboard';
        if ($this->hasRole('auditor'))         return 'auditor.dashboard';
        if ($this->hasRole('chatbot-admin'))   return 'chatbot.admin.dashboard';
        // No role yet (e.g. self-registered, awaiting an administrator). Never return
        // 'dashboard' here: /dashboard redirects to this route, which would loop forever.
        return 'profile.edit';
    }

    /**
     * Check if user belongs to a specific institution.
     */
    public function belongsToInstitution(int $institutionId): bool
    {
        return $this->institutions()->where('higher_education_institutions.id', $institutionId)->exists();
    }

    /**
     * Check if user is an HEI staff member.
     */
    /**
     * Fayda National ID lookups reveal a person's education history, so only signed-in
     * employers (whose lookups are logged against their subscription) may use them.
     * Everyone else verifies by certificate number.
     */
    public function canLookupByFayda(): bool
    {
        return $this->isApprovedEmployer();
    }

    /** An employer whose organisation the Ministry has approved (EnsureEmployerApproved). */
    public function isApprovedEmployer(): bool
    {
        return $this->hasRole('employer') && (bool) $this->employerProfile?->isApproved();
    }

    /**
     * May search graduates who chose to be listed: an approved employer whose active plan
     * includes "Find verified graduates" (Premium and Enterprise).
     */
    public function canSearchTalent(): bool
    {
        return $this->isApprovedEmployer() && (bool) $this->activeSubscription()?->plan?->talent_search;
    }

    /** The organisation behind a self-registered employer account. */
    public function employerProfile(): HasOne
    {
        return $this->hasOne(EmployerProfile::class);
    }

    /** Signed up as an employer and still waiting for the Ministry to check the organisation's documents. */
    public function awaitsMinistryApproval(): bool
    {
        return $this->requested_role === 'employer';
    }

    /** Signed up as a registrar, dean or vice president and still waiting for the university admin. */
    public function awaitsStaffApproval(): bool
    {
        return in_array($this->requested_role, self::STAFF_SIGNUP_ROLES, true);
    }

    /**
     * Called once the email is confirmed. Graduates start right away; staff keep waiting for
     * their university admin and employers for the Ministry (grantRequestedRole).
     */
    public function activateAfterEmailConfirmed(): void
    {
        if ($this->requested_role === 'graduate') {
            $this->grantRequestedRole();
        }
    }

    /** Gives the requested role and switches the account on. */
    public function grantRequestedRole(): void
    {
        $this->assignRole($this->requested_role);
        $this->forceFill(['is_active' => true, 'requested_role' => null])->save();
    }

    /** Who switched this staff account off (null while it is on). */
    public function switchedOffBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'switched_off_by');
    }

    /** Switched off by the university (as opposed to never switched on yet). */
    public function isSwitchedOff(): bool
    {
        return ! $this->is_active && $this->switched_off_at !== null;
    }

    public static function switchOffReasonLabels(): array
    {
        return [
            'left' => __('Left the university'),
            'role_changed' => __('Moved to another role'),
            'misuse' => __('Account may be misused'),
            'other' => __('Other'),
        ];
    }

    /** The HEI Admin who added this staff member. */
    public function inviter(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /**
     * Added by the HEI Admin and waiting for the Vice President to confirm. No invitation
     * has been sent yet (invited_at is set when it is).
     */
    public function awaitsVpConfirmation(): bool
    {
        return $this->invited_by !== null && $this->staff_confirmed_at === null
            && $this->invited_at === null && $this->email_verified_at === null;
    }

    /**
     * Confirmed by the Vice President at a university without an official email domain, and
     * waiting for the Ministry to approve before the invitation is sent.
     */
    public function awaitsMinistryStaffCheck(): bool
    {
        return $this->ministry_check_required && $this->staff_confirmed_at !== null
            && $this->ministry_approved_at === null && $this->invited_at === null && $this->email_verified_at === null;
    }

    /** Same as awaitsMinistryStaffCheck(), as a query (Ministry menu counter). */
    public function scopeAwaitingMinistryStaffCheck($query)
    {
        return $query->where('ministry_check_required', true)->whereNotNull('staff_confirmed_at')
            ->whereNull('ministry_approved_at')->whereNull('invited_at')->whereNull('email_verified_at');
    }

    /** Invited by their university and has not yet used the link to set a password. */
    public function awaitsInvitation(): bool
    {
        return $this->invited_at !== null && $this->email_verified_at === null;
    }

    /**
     * The link in the invitation email. It is signed, expires after INVITATION_DAYS, and
     * carries a fingerprint of the current password, so it stops working once the person
     * sets a password or the HEI Admin sends a new invitation.
     */
    public function invitationUrl(): string
    {
        return \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'staff-invitation.show',
            now()->addDays(self::INVITATION_DAYS),
            ['user' => $this->id, 'hash' => $this->invitationFingerprint()]
        );
    }

    public function invitationFingerprint(): string
    {
        return sha1((string) $this->password);
    }

    public function isHeiStaff(): bool
    {
        return $this->hasAnyRole(['hei-admin', 'hei-registrar']);
    }
}
