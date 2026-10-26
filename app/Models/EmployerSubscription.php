<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class EmployerSubscription extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    const STATUS_ACTIVE = 'active';
    const STATUS_EXPIRED = 'expired';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_PENDING = 'pending';

    const PLAN_BASIC = 'basic';
    const PLAN_PREMIUM = 'premium';
    const PLAN_ENTERPRISE = 'enterprise';

    protected $fillable = [
        'user_id',
        'plan_type',
        'status',
        'starts_at',
        'expires_at',
        'monthly_quota',
        'quota_used',
        'quota_reset_at',
        'price',
        'payment_reference',
        'last_payment_at',
        'auto_renew',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'last_payment_at' => 'datetime',
        'quota_reset_at' => 'datetime',
        'monthly_quota' => 'integer',
        'quota_used' => 'integer',
        'price' => 'decimal:2',
        'auto_renew' => 'boolean',
    ];

    /**
     * Get the user that owns this subscription.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the plan details.
     */
    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_type', 'slug');
    }

    /**
     * Get payments for this subscription.
     */
    public function payments()
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    /**
     * Get usage logs for this subscription.
     */
    public function usageLogs()
    {
        return $this->hasMany(SubscriptionUsageLog::class);
    }

    /**
     * Get verifications using this subscription.
     */
    public function verifications()
    {
        return $this->hasMany(Verification::class, 'subscription_id');
    }

    /**
     * Get bulk verifications using this subscription.
     */
    public function bulkVerifications()
    {
        return $this->hasMany(BulkVerification::class, 'subscription_id');
    }

    /**
     * Scope to get active subscriptions.
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)
                     ->where('expires_at', '>', now());
    }

    /**
     * Scope to get expired subscriptions.
     */
    public function scopeExpired($query)
    {
        return $query->where('status', self::STATUS_EXPIRED)
                     ->orWhere(function ($q) {
                         $q->where('status', self::STATUS_ACTIVE)
                           ->where('expires_at', '<=', now());
                     });
    }

    /**
     * Scope to get subscriptions for a specific user.
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Check if subscription is currently active.
     */
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE && $this->expires_at > now();
    }

    /**
     * Check if subscription has expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at <= now();
    }

    /**
     * Check if quota is available.
     */
    public function hasQuotaAvailable(): bool
    {
        return $this->quota_used < $this->monthly_quota;
    }

    /**
     * Get remaining quota.
     */
    public function getRemainingQuotaAttribute(): int
    {
        return max(0, $this->monthly_quota - $this->quota_used);
    }

    /**
     * Get quota usage percentage.
     */
    public function getQuotaUsagePercentAttribute(): int
    {
        if ($this->monthly_quota == 0) {
            return 0;
        }

        return (int) round(($this->quota_used / $this->monthly_quota) * 100);
    }

    /**
     * Get days until expiry.
     */
    public function getDaysUntilExpiryAttribute(): int
    {
        // Carbon 3 returns a float here; round up so "expires in 0.5 days" shows as 1
        return max(0, (int) ceil(now()->diffInDays($this->expires_at, false)));
    }

    /**
     * Get status label for display.
     */
    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_EXPIRED => 'Expired',
            self::STATUS_CANCELLED => 'Cancelled',
            self::STATUS_PENDING => 'Pending',
            default => 'Unknown',
        };
    }

    /**
     * Get status badge class.
     */
    public function getStatusBadgeClassAttribute(): string
    {
        return match($this->status) {
            self::STATUS_ACTIVE => 'bg-success',
            self::STATUS_EXPIRED => 'bg-danger',
            self::STATUS_CANCELLED => 'bg-secondary',
            self::STATUS_PENDING => 'bg-warning',
            default => 'bg-secondary',
        };
    }

    /**
     * Increment quota used.
     */
    public function incrementQuota(int $amount = 1): void
    {
        $this->increment('quota_used', $amount);
    }

    /**
     * Reset monthly quota usage.
     */
    public function resetQuota(): void
    {
        $this->update(['quota_used' => 0, 'quota_reset_at' => now()]);
    }

    /** True when a month has passed since the quota was last reset (or since the subscription started). */
    public function isQuotaResetDue(): bool
    {
        return ($this->quota_reset_at ?? $this->starts_at)->lte(now()->subMonth());
    }

    /**
     * Activate subscription.
     */
    public function activate(): void
    {
        $this->update(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Expire subscription.
     */
    public function expire(): void
    {
        $this->update(['status' => self::STATUS_EXPIRED]);
    }

    /**
     * Cancel subscription.
     */
    public function cancel(): void
    {
        $this->update(['status' => self::STATUS_CANCELLED]);
    }

    /**
     * Activity log options.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['plan_type', 'status', 'starts_at', 'expires_at', 'monthly_quota', 'quota_used', 'price'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
