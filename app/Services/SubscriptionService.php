<?php

namespace App\Services;

use App\Models\EmployerSubscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionUsageLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubscriptionService
{
    public function __construct(private ChapaService $chapa) {}

    /**
     * Create a new subscription for a user.
     */
    public function createSubscription(
        User $user,
        string $planSlug,
        string $billingPeriod, // 'monthly' or 'annual'
        string $paymentMethod,
        ?string $paymentReference = null
    ): array {
        $plan = SubscriptionPlan::where('slug', $planSlug)->where('is_active', true)->firstOrFail();

        // Calculate price and dates
        $price = $billingPeriod === 'annual' ? $plan->annual_price : $plan->monthly_price;
        $startsAt = now();
        $expiresAt = $billingPeriod === 'annual' 
            ? now()->addYear() 
            : now()->addMonth();

        // Create subscription
        $subscription = EmployerSubscription::create([
            'user_id' => $user->id,
            'plan_type' => $plan->slug,
            'status' => EmployerSubscription::STATUS_PENDING,
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'monthly_quota' => $plan->monthly_quota,
            'quota_used' => 0,
            'price' => $price,
            'payment_reference' => $paymentReference ?? $this->generatePaymentReference(),
            'auto_renew' => false,
        ]);

        // Create payment record
        $payment = SubscriptionPayment::create([
            'employer_subscription_id' => $subscription->id,
            'amount' => $price,
            'payment_method' => $paymentMethod,
            'status' => SubscriptionPayment::STATUS_PENDING,
            'transaction_id' => $this->generateTransactionId(),
        ]);

        return [
            'subscription' => $subscription,
            'payment' => $payment,
        ];
    }

    /**
     * The one place a payment becomes "paid": completes the payment and activates
     * its subscription if it was waiting on this payment. Used by Ministry approval
     * of manual payments and by Chapa confirmation.
     *
     * @param  int|null  $verifiedBy  Ministry user who approved it; null for gateway-confirmed payments
     */
    public function completePayment(SubscriptionPayment $payment, ?int $verifiedBy): void
    {
        DB::transaction(function () use ($payment, $verifiedBy) {
            $payment->markAsCompleted($verifiedBy);

            $subscription = $payment->subscription;
            if ($subscription->status === EmployerSubscription::STATUS_PENDING) {
                $subscription->update(['last_payment_at' => now()]);
                $subscription->activate();
            }
        });
    }

    /**
     * Cancel a subscription.
     */
    public function cancelSubscription(EmployerSubscription $subscription, string $reason = null): void
    {
        $subscription->update([
            'status' => EmployerSubscription::STATUS_CANCELLED,
            'auto_renew' => false,
        ]);

        // Log the cancellation reason if provided
        if ($reason) {
            activity()
                ->performedOn($subscription)
                ->withProperties(['reason' => $reason])
                ->log('Subscription cancelled');
        }
    }

    /**
     * Renew a subscription.
     */
    public function renewSubscription(
        EmployerSubscription $subscription,
        string $paymentMethod,
        ?string $paymentReference = null
    ): SubscriptionPayment {
        $plan = $subscription->plan;

        // Calculate new expiry date (extend from current expiry or now, whichever is later)
        $baseDate = $subscription->expires_at > now() ? $subscription->expires_at : now();
        $newExpiresAt = $baseDate->copy()->addMonth();

        // Update subscription
        $subscription->update([
            'expires_at' => $newExpiresAt,
            'status' => EmployerSubscription::STATUS_PENDING,
            'payment_reference' => $paymentReference ?? $this->generatePaymentReference(),
        ]);

        // Create new payment record
        return SubscriptionPayment::create([
            'employer_subscription_id' => $subscription->id,
            'amount' => $subscription->price,
            'payment_method' => $paymentMethod,
            'status' => SubscriptionPayment::STATUS_PENDING,
            'transaction_id' => $this->generateTransactionId(),
        ]);
    }

    /**
     * Upgrade a subscription to a higher plan.
     */
    public function upgradeSubscription(
        EmployerSubscription $subscription,
        string $newPlanSlug,
        string $paymentMethod
    ): array {
        $newPlan = SubscriptionPlan::where('slug', $newPlanSlug)->where('is_active', true)->firstOrFail();

        // Calculate prorated amount (simplified - charge full new price)
        $proratedAmount = $newPlan->monthly_price;

        // Update subscription
        $subscription->update([
            'plan_type' => $newPlan->slug,
            'monthly_quota' => $newPlan->monthly_quota,
            'price' => $newPlan->monthly_price,
            'status' => EmployerSubscription::STATUS_PENDING,
        ]);

        // Create payment for upgrade
        $payment = SubscriptionPayment::create([
            'employer_subscription_id' => $subscription->id,
            'amount' => $proratedAmount,
            'payment_method' => $paymentMethod,
            'status' => SubscriptionPayment::STATUS_PENDING,
            'transaction_id' => $this->generateTransactionId(),
            'notes' => 'Upgrade from previous plan',
        ]);

        return [
            'subscription' => $subscription->fresh(),
            'payment' => $payment,
        ];
    }

    /**
     * Confirm a Chapa payment against Chapa's verify API and activate the subscription.
     * Safe to call repeatedly (return URL, callback and webhook all land here).
     */
    public function confirmChapaPayment(SubscriptionPayment $payment): bool
    {
        if ($payment->status === SubscriptionPayment::STATUS_COMPLETED) {
            return true;
        }

        if (!$payment->isPending()) {
            return false;
        }

        $result = $this->chapa->verifyPayment($payment->transaction_id);

        if (!$result['success']) {
            return false;
        }

        $paid = $result['status'] === 'success'
            && strtoupper($result['currency']) === 'ETB'
            && (float) $result['amount'] >= (float) $payment->amount;

        if (!$paid) {
            if ($result['status'] === 'failed') {
                $payment->markAsFailed('Chapa reported the payment as failed');
            }
            return false;
        }

        return DB::transaction(function () use ($payment, $result) {
            $payment = SubscriptionPayment::lockForUpdate()->find($payment->id);

            // Another request (e.g. the webhook) may have confirmed it first
            if (!$payment->isPending()) {
                return $payment->status === SubscriptionPayment::STATUS_COMPLETED;
            }

            $payment->update(['gateway_response' => json_encode($result['data'])]);
            $this->completePayment($payment, null);

            activity()
                ->performedOn($payment)
                ->withProperties(['tx_ref' => $payment->transaction_id, 'reference' => $result['reference']])
                ->log('Payment confirmed via Chapa');

            return true;
        });
    }

    /**
     * Check and expire subscriptions that have passed their expiry date.
     */
    public function expireOverdueSubscriptions(): int
    {
        $expired = EmployerSubscription::where('status', EmployerSubscription::STATUS_ACTIVE)
            ->where('expires_at', '<=', now())
            ->get();

        foreach ($expired as $subscription) {
            $subscription->expire();
        }

        return $expired->count();
    }

    /**
     * Check if a user can perform a verification (has quota available).
     */
    public function canPerformVerification(User $user): bool
    {
        $subscription = $user->activeSubscription();

        if (!$subscription) {
            return false;
        }

        return $subscription->hasQuotaAvailable();
    }

    /**
     * Record usage of verification quota.
     */
    public function recordVerificationUsage(
        EmployerSubscription $subscription,
        int $verificationId,
        int $creditsUsed = 1
    ): void {
        // Increment quota
        $subscription->incrementQuota($creditsUsed);

        // Log usage
        SubscriptionUsageLog::logVerification(
            $subscription->id,
            $verificationId,
            $creditsUsed
        );
    }

    /**
     * Record usage of bulk verification quota.
     */
    public function recordBulkVerificationUsage(
        EmployerSubscription $subscription,
        int $bulkVerificationId,
        int $recordCount
    ): void {
        // Increment quota
        $subscription->incrementQuota($recordCount);

        // Log usage
        SubscriptionUsageLog::logBulkVerification(
            $subscription->id,
            $bulkVerificationId,
            $recordCount
        );
    }

    /**
     * Get subscription analytics for a user.
     */
    public function getSubscriptionAnalytics(User $user): array
    {
        $subscription = $user->activeSubscription();

        if (!$subscription) {
            return [
                'has_subscription' => false,
                'quota_remaining' => 0,
                'quota_used' => 0,
                'quota_total' => 0,
                'days_remaining' => 0,
            ];
        }

        return [
            'has_subscription' => true,
            'subscription' => $subscription,
            'quota_remaining' => $subscription->remaining_quota,
            'quota_used' => $subscription->quota_used,
            'quota_total' => $subscription->monthly_quota,
            'quota_percentage' => $subscription->quota_usage_percent,
            'days_remaining' => $subscription->days_until_expiry,
            'expires_at' => $subscription->expires_at,
            'plan_name' => $subscription->plan->name ?? $subscription->plan_type,
        ];
    }

    /**
     * Get usage statistics for a subscription.
     */
    public function getUsageStatistics(EmployerSubscription $subscription, int $days = 30): array
    {
        $logs = $subscription->usageLogs()
            ->where('created_at', '>=', now()->subDays($days))
            ->get();

        return [
            'total_usage' => $logs->sum('credits_used'),
            'verification_count' => $logs->where('action_type', SubscriptionUsageLog::ACTION_VERIFICATION)->count(),
            'bulk_verification_count' => $logs->where('action_type', SubscriptionUsageLog::ACTION_BULK_VERIFICATION)->count(),
            'api_call_count' => $logs->where('action_type', SubscriptionUsageLog::ACTION_API_CALL)->count(),
            'daily_breakdown' => $logs->groupBy(fn($log) => $log->created_at->format('Y-m-d'))
                ->map(fn($dayLogs) => $dayLogs->sum('credits_used')),
        ];
    }

    /**
     * Reset monthly quota for a subscription (for cron job).
     */
    public function resetMonthlyQuota(EmployerSubscription $subscription): void
    {
        $subscription->resetQuota();
    }

    /**
     * Generate a unique payment reference.
     */
    private function generatePaymentReference(): string
    {
        return 'PAY-' . strtoupper(Str::random(12));
    }

    /**
     * Generate a unique transaction ID.
     */
    private function generateTransactionId(): string
    {
        return 'TXN-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(6));
    }
}
