<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HigherEducationInstitution extends Model
{
    protected $fillable = [
        'name', 'short_name', 'institution_type', 'established_year', 'region', 'city', 'address',
        'phone', 'email', 'email_domain', 'website', 'moe_registration_number',
        'logo_path', 'is_active', 'created_by',
    ];

    /** Free mailbox providers: never accepted as a university's official email domain. */
    public const PUBLIC_EMAIL_PROVIDERS = ['gmail.com', 'yahoo.com', 'outlook.com', 'hotmail.com', 'live.com', 'icloud.com', 'proton.me', 'protonmail.com', 'aol.com', 'mail.com', 'gmx.com', 'yandex.com'];

    /** Validation rules for an official email domain such as aau.edu.et. */
    public static function emailDomainRules(): array
    {
        return [
            'nullable', 'string', 'max:100',
            'regex:/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/i',
            \Illuminate\Validation\Rule::notIn(self::PUBLIC_EMAIL_PROVIDERS),
        ];
    }

    /**
     * Whether an address belongs to the university's official domain (or one of its
     * subdomains, e.g. staff.aau.edu.et). Always true when no domain is set.
     */
    public function acceptsStaffEmail(string $email): bool
    {
        if (! $this->email_domain) {
            return true;
        }

        $host = strtolower(substr((string) strrchr($email, '@'), 1));
        $domain = strtolower($this->email_domain);

        return $host === $domain || str_ends_with($host, '.'.$domain);
    }

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /** The chatbot caches institution names (ChatbotService::mentionedInstitutionId). */
    protected static function booted(): void
    {
        static::saved(fn () => \Illuminate\Support\Facades\Cache::forget('chatbot_institution_names'));
        static::deleted(fn () => \Illuminate\Support\Facades\Cache::forget('chatbot_institution_names'));
    }

    // --- Relationships ---

    /** Programs this university offers (its own list; see ProgramCatalog). */
    public function programs(): HasMany
    {
        return $this->hasMany(InstitutionProgram::class, 'institution_id');
    }

    public function graduates(): HasMany
    {
        return $this->hasMany(Graduate::class, 'institution_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_institution')
            ->withPivot('role_in_hei')
            ->withTimestamps();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // --- Scopes ---

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // --- Accessors ---

    public function getDisplayNameAttribute(): string
    {
        return "{$this->name} ({$this->short_name})";
    }

    public function getPendingGraduatesCountAttribute(): int
    {
        return $this->graduates()->where('status', 'pending')->count();
    }

    public function getApprovedGraduatesCountAttribute(): int
    {
        return $this->graduates()->where('status', 'moe_approved')->count();
    }
}
