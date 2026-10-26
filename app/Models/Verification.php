<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Verification extends Model
{
    protected $fillable = [
        'verifier_name', 'verifier_organization', 'verifier_email',
        'verifier_ip', 'search_type', 'search_query',
        'graduate_id', 'was_found', 'was_valid',
        'user_agent', 'verified_by', 'subscription_id', 'is_premium',
    ];

    protected $casts = [
        'was_found' => 'boolean',
        'was_valid' => 'boolean',
        'is_premium' => 'boolean',
    ];

    public function graduate(): BelongsTo
    {
        return $this->belongsTo(Graduate::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(EmployerSubscription::class, 'subscription_id');
    }

    /** Outcome for display: verified, invalid (found but not approved/revoked) or not_found. */
    public function getResultAttribute(): string
    {
        return match (true) {
            $this->was_valid => 'verified',
            $this->was_found => 'invalid',
            default          => 'not_found',
        };
    }
}
