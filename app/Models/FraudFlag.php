<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FraudFlag extends Model
{
    protected $fillable = [
        'graduate_id', 'flagged_by', 'flag_type', 'description',
        'status', 'investigated_by', 'investigation_notes', 'investigated_at',
    ];

    protected $casts = [
        'investigated_at' => 'datetime',
    ];

    const FLAG_TYPES = [
        'duplicate_cert'     => 'Duplicate Certificate Number',
        'mismatched_data'    => 'Data Mismatch / Inconsistency',
        'suspicious_pattern' => 'Suspicious Verification Pattern',
        'phantom_cert'       => 'Phantom Certificate (Not in DB)',
        'reported'           => 'Reported by User',
    ];

    const STATUSES = ['open', 'investigated', 'cleared', 'confirmed_fraud'];

    public function graduate(): BelongsTo
    {
        return $this->belongsTo(Graduate::class);
    }

    public function flaggedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'flagged_by');
    }

    public function investigatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'investigated_by');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::FLAG_TYPES[$this->flag_type] ?? $this->flag_type;
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'open'            => 'danger',
            'investigated'    => 'info',
            'cleared'         => 'success',
            'confirmed_fraud' => 'dark',
            default           => 'secondary',
        };
    }
}
