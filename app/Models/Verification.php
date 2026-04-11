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
        'user_agent', 'verified_by',
    ];

    protected $casts = [
        'was_found' => 'boolean',
        'was_valid' => 'boolean',
    ];

    public function graduate(): BelongsTo
    {
        return $this->belongsTo(Graduate::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
