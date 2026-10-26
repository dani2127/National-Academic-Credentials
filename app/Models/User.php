<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles, LogsActivity;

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
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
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
        return $this->hasRole('employer');
    }

    public function isHeiStaff(): bool
    {
        return $this->hasAnyRole(['hei-admin', 'hei-registrar']);
    }
}
