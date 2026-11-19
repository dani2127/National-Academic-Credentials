<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A suspicious pattern in the verification log, for a Ministry officer to review.
 * A signal is a lead, never a verdict: it does not mark any graduate as fraud.
 */
class FraudSignal extends Model
{
    public const STATUS_OPEN      = 'open';
    public const STATUS_DISMISSED = 'dismissed';
    public const STATUS_CONFIRMED = 'confirmed';

    public const KINDS = [
        'guessing'           => 'Guessing numbers',
        'repeated_fake'      => 'Fake number checked again and again',
        'busy_genuine'       => 'Genuine certificate checked from many places',
        'repeat_one_address' => 'One address re-checking a certificate',
    ];

    protected $fillable = [
        'kind', 'subject', 'graduate_id', 'severity', 'checks_count', 'distinct_addresses',
        'first_seen_at', 'last_seen_at', 'status', 'reviewed_by', 'review_notes', 'reviewed_at',
    ];

    protected $casts = [
        'first_seen_at' => 'datetime',
        'last_seen_at'  => 'datetime',
        'reviewed_at'   => 'datetime',
    ];

    public function scopeOpen($query) { return $query->where('status', self::STATUS_OPEN); }

    public function graduate(): BelongsTo { return $this->belongsTo(Graduate::class); }

    public function reviewedBy(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }

    public function getKindLabelAttribute(): string { return __(self::KINDS[$this->kind] ?? $this->kind); }

    /** One plain sentence for the Ministry: what was seen, from how many places, over what time. */
    public function getSummaryAttribute(): string
    {
        $span = $this->first_seen_at->diffInMinutes($this->last_seen_at, true) < 1
            ? __('under a minute')
            : $this->first_seen_at->diffForHumans($this->last_seen_at, ['syntax' => CarbonInterface::DIFF_ABSOLUTE]);
        $values = [
            'n'       => $this->checks_count,
            'from'    => trans_choice('one address|:count different addresses', $this->distinct_addresses, ['count' => $this->distinct_addresses]),
            'subject' => $this->subject,
            'span'    => $span,
        ];

        return match ($this->kind) {
            'guessing'      => __(':n numbers that do not exist were tried from address :subject in :span.', $values),
            'repeated_fake' => __('The non-existent number :subject was checked :n times from :from in :span. Someone may be showing a fake certificate.', $values),
            'busy_genuine'  => __('Genuine certificate :subject was checked :n times from :from in :span.', $values),
            default         => __('Certificate :subject was checked :n times from :from in :span. Usually an employer checking again.', $values),
        };
    }
}
