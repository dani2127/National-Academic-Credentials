<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class SubscriptionPayment extends Model
{
    use HasFactory, LogsActivity;

    const STATUS_PENDING = 'pending';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';
    const STATUS_REFUNDED = 'refunded';

    const METHOD_BANK_TRANSFER = 'bank_transfer';
    const METHOD_TELEBIRR = 'telebirr';
    const METHOD_CBE_BIRR = 'cbe_birr';
    const METHOD_MPESA = 'mpesa';
    const METHOD_CHAPA = 'chapa';

    /** Methods where the employer pays outside the app and uploads proof for the Ministry to check. */
    const MANUAL_METHODS = [self::METHOD_BANK_TRANSFER, self::METHOD_TELEBIRR, self::METHOD_CBE_BIRR, self::METHOD_MPESA];

    /** What the payment is for; the change is applied only once the payment completes. */
    const PURPOSE_NEW     = 'new';
    const PURPOSE_RENEW   = 'renew';
    const PURPOSE_UPGRADE = 'upgrade';

    /** The receipt file is large; never send it along with the payment. */
    protected $hidden = ['payment_proof_data'];

    protected $fillable = [
        'employer_subscription_id',
        'amount',
        'payment_method',
        'purpose',
        'target_plan',
        'period_months',
        'status',
        'transaction_id',
        'payment_proof_path',
        'payment_proof_mime',
        'payment_proof_data',
        'gateway_response',
        'paid_at',
        'verified_at',
        'verified_by',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'period_months' => 'integer',
        'paid_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    /**
     * Get the subscription this payment belongs to.
     */
    public function subscription()
    {
        return $this->belongsTo(EmployerSubscription::class, 'employer_subscription_id');
    }

    /**
     * Get the user who verified this payment.
     */
    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Scope to get pending payments.
     */
    /**
     * Manual payments (bank transfer, Telebirr, CBE Birr, M-Pesa) whose receipt the employer
     * has uploaded and the Ministry has not decided yet. Same rule as the Payments page
     * (PaymentService::getPendingPayments) and the Payments menu badge.
     */
    public function scopeAwaitingVerification($query)
    {
        return $query->where('status', self::STATUS_PENDING)
            ->whereIn('payment_method', self::MANUAL_METHODS)
            ->whereNotNull('payment_proof_path');
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope to get completed payments.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /**
     * Scope to get failed payments.
     */
    public function scopeFailed($query)
    {
        return $query->where('status', self::STATUS_FAILED);
    }

    /**
     * Check if payment is pending.
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if payment is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Check if payment is failed.
     */
    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    /**
     * Check if payment is refunded.
     */
    public function isRefunded(): bool
    {
        return $this->status === self::STATUS_REFUNDED;
    }

    /**
     * Get status label for display.
     */
    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            self::STATUS_PENDING => 'Pending',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_FAILED => 'Failed',
            self::STATUS_REFUNDED => 'Refunded',
            default => 'Unknown',
        };
    }

    /**
     * Get status badge class.
     */
    public function getStatusBadgeClassAttribute(): string
    {
        return match($this->status) {
            self::STATUS_PENDING => 'bg-warning',
            self::STATUS_COMPLETED => 'bg-success',
            self::STATUS_FAILED => 'bg-danger',
            self::STATUS_REFUNDED => 'bg-info',
            default => 'bg-secondary',
        };
    }

    /**
     * Get payment method label.
     */
    public function getPaymentMethodLabelAttribute(): string
    {
        return match($this->payment_method) {
            self::METHOD_BANK_TRANSFER => 'Bank Transfer',
            self::METHOD_TELEBIRR => 'TeleBirr',
            self::METHOD_CBE_BIRR => 'CBE Birr',
            self::METHOD_MPESA => 'M-Pesa',
            self::METHOD_CHAPA => 'Chapa',
            default => 'Unknown',
        };
    }

    /**
     * Get formatted amount.
     */
    public function getFormattedAmountAttribute(): string
    {
        return number_format($this->amount, 2) . ' ETB';
    }

    /**
     * Mark payment as completed.
     */
    public function markAsCompleted(?int $verifiedBy): void
    {
        $this->update([
            'status' => self::STATUS_COMPLETED,
            'verified_at' => now(),
            'verified_by' => $verifiedBy,
            'paid_at' => $this->paid_at ?? now(),
        ]);
    }

    /**
     * Mark payment as failed.
     */
    public function markAsFailed(?string $reason = null): void
    {
        $this->update([
            'status' => self::STATUS_FAILED,
            'notes' => $reason,
        ]);
    }

    /**
     * Mark payment as refunded.
     */
    public function markAsRefunded(?string $reason = null): void
    {
        $this->update([
            'status' => self::STATUS_REFUNDED,
            'notes' => $reason,
        ]);
    }

    /**
     * Activity log options.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['amount', 'payment_method', 'status', 'transaction_id', 'verified_at', 'verified_by'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
