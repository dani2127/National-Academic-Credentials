<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The organisation behind an employer account; the Ministry approves it before the account works. */
class EmployerProfile extends Model
{
    const STATUS_PENDING  = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';

    const ORGANIZATION_TYPES = [
        'company'    => 'Private company',
        'bank'       => 'Bank or financial institution',
        'ngo'        => 'NGO or charity',
        'government' => 'Government office',
        'embassy'    => 'Embassy or international organisation',
        'other'      => 'Other',
    ];

    protected $fillable = [
        'user_id', 'organization_name', 'organization_type', 'tin', 'contact_title', 'contact_phone',
        'license_name', 'license_mime', 'license_data',
        'status', 'reviewed_by', 'reviewed_at', 'rejection_reason',
    ];

    /** The license file is large; never send it along with the profile. */
    protected $hidden = ['license_data'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    /** Waiting for the Ministry: the email is confirmed and nobody has decided yet. */
    public function scopeAwaitingReview(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING)
            ->whereHas('user', fn ($u) => $u->whereNotNull('email_verified_at')->where('requested_role', 'employer'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function getOrganizationTypeLabelAttribute(): string
    {
        return __(self::ORGANIZATION_TYPES[$this->organization_type] ?? $this->organization_type);
    }
}
