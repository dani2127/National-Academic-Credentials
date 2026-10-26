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

    const STATUS_OPEN            = 'open';
    const STATUS_INVESTIGATED    = 'investigated';
    const STATUS_CLEARED         = 'cleared';
    const STATUS_CONFIRMED_FRAUD = 'confirmed_fraud';
    const STATUS_RESOLVED        = 'resolved'; // set by the Ministry "Resolve" button

    const STATUSES = [
        self::STATUS_OPEN, self::STATUS_INVESTIGATED, self::STATUS_CLEARED,
        self::STATUS_CONFIRMED_FRAUD, self::STATUS_RESOLVED,
    ];

    public function scopeOpen($query) { return $query->where('status', self::STATUS_OPEN); }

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
            self::STATUS_OPEN            => 'danger',
            self::STATUS_INVESTIGATED    => 'info',
            self::STATUS_CLEARED,
            self::STATUS_RESOLVED        => 'success',
            self::STATUS_CONFIRMED_FRAUD => 'dark',
            default                      => 'secondary',
        };
    }
}
