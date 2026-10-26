<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionUsageLog extends Model
{
    use HasFactory;

    const ACTION_VERIFICATION = 'verification';
    const ACTION_BULK_VERIFICATION = 'bulk_verification';
    const ACTION_API_CALL = 'api_call';

    protected $fillable = [
        'employer_subscription_id',
        'action_type',
        'credits_used',
        'verification_id',
        'bulk_verification_id',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'credits_used' => 'integer',
    ];

    /**
     * Get the subscription this log belongs to.
     */
    public function subscription()
    {
        return $this->belongsTo(EmployerSubscription::class, 'employer_subscription_id');
    }

    /**
     * Get the verification if applicable.
     */
    public function verification()
    {
        return $this->belongsTo(Verification::class);
    }

    /**
     * Get the bulk verification if applicable.
     */
    public function bulkVerification()
    {
        return $this->belongsTo(BulkVerification::class);
    }

    /**
     * Scope to get logs for a specific subscription.
     */
    public function scopeForSubscription($query, $subscriptionId)
    {
        return $query->where('employer_subscription_id', $subscriptionId);
    }

    /**
     * Scope to get logs by action type.
     */
    public function scopeByActionType($query, string $actionType)
    {
        return $query->where('action_type', $actionType);
    }

    /**
     * Scope to get recent logs.
     */
    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    /**
     * Get action type label.
     */
    public function getActionTypeLabelAttribute(): string
    {
        return match($this->action_type) {
            self::ACTION_VERIFICATION => 'Verification',
            self::ACTION_BULK_VERIFICATION => 'Bulk Verification',
            self::ACTION_API_CALL => 'API Call',
            default => 'Unknown',
        };
    }

    /**
     * Log a verification usage.
     */
    public static function logVerification(
        int $subscriptionId,
        int $verificationId,
        int $creditsUsed = 1,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): self {
        return self::create([
            'employer_subscription_id' => $subscriptionId,
            'action_type' => self::ACTION_VERIFICATION,
            'credits_used' => $creditsUsed,
            'verification_id' => $verificationId,
            'ip_address' => $ipAddress ?? request()->ip(),
            'user_agent' => $userAgent ?? request()->userAgent(),
        ]);
    }

    /**
     * Log a bulk verification usage.
     */
    public static function logBulkVerification(
        int $subscriptionId,
        int $bulkVerificationId,
        int $creditsUsed,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): self {
        return self::create([
            'employer_subscription_id' => $subscriptionId,
            'action_type' => self::ACTION_BULK_VERIFICATION,
            'credits_used' => $creditsUsed,
            'bulk_verification_id' => $bulkVerificationId,
            'ip_address' => $ipAddress ?? request()->ip(),
            'user_agent' => $userAgent ?? request()->userAgent(),
        ]);
    }

    /**
     * Log an API call usage.
     */
    public static function logApiCall(
        int $subscriptionId,
        int $creditsUsed = 1,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): self {
        return self::create([
            'employer_subscription_id' => $subscriptionId,
            'action_type' => self::ACTION_API_CALL,
            'credits_used' => $creditsUsed,
            'ip_address' => $ipAddress ?? request()->ip(),
            'user_agent' => $userAgent ?? request()->userAgent(),
        ]);
    }
}
