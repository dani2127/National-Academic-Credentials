<?php

namespace App\Services;

use App\Exceptions\WorkflowException;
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
            // Lock and re-check: a double click, two admins, or the Chapa webhook and
            // return page arriving together must not apply the same payment twice
            // (a renewal would otherwise add two months).
            $locked = SubscriptionPayment::lockForUpdate()->findOrFail($payment->id);
            if (!$locked->isPending()) {
                throw new WorkflowException('This payment has already been processed.');
            }

            $locked->markAsCompleted($verifiedBy);

            $subscription = $locked->subscription;

            match ($locked->purpose ?? SubscriptionPayment::PURPOSE_NEW) {
                SubscriptionPayment::PURPOSE_RENEW   => $this->applyRenewal($subscription, $locked),
                SubscriptionPayment::PURPOSE_UPGRADE => $this->applyUpgrade($subscription, $locked),
                default => $subscription->status === EmployerSubscription::STATUS_PENDING
                    ? $subscription->update([
                        'status'          => EmployerSubscription::STATUS_ACTIVE,
                        'last_payment_at' => now(),
                        'quota_reset_at'  => now(),
                    ])
                    : null,
            };
        });

        $payment->refresh();
    }

    /** Paid renewal: extend from the later of now and the current expiry, and start a fresh quota. */
    private function applyRenewal(EmployerSubscription $subscription, SubscriptionPayment $payment): void
    {
        $base = $subscription->expires_at->isFuture() ? $subscription->expires_at : now();

        $subscription->update([
            'status'          => EmployerSubscription::STATUS_ACTIVE,
            'expires_at'      => $base->copy()->addMonths($payment->period_months ?: 1),
            'quota_used'      => 0,
            'quota_reset_at'  => now(),
            'last_payment_at' => now(),
        ]);
    }

    /** Paid upgrade: switch plan and quota; the expiry date is unchanged. */
    private function applyUpgrade(EmployerSubscription $subscription, SubscriptionPayment $payment): void
    {
        $plan = SubscriptionPlan::where('slug', $payment->target_plan)->firstOrFail();

        $subscription->update([
            'status'          => EmployerSubscription::STATUS_ACTIVE,
            'plan_type'       => $plan->slug,
            'monthly_quota'   => $plan->monthly_quota,
            'price'           => $plan->monthly_price,
            'last_payment_at' => now(),
        ]);
    }

    /** A renewal or upgrade already waiting for payment, so the employer isn't charged twice. */
    public function pendingChangePayment(EmployerSubscription $subscription): ?SubscriptionPayment
    {
        return $subscription->payments()
            ->where('status', SubscriptionPayment::STATUS_PENDING)
            ->whereIn('purpose', [SubscriptionPayment::PURPOSE_RENEW, SubscriptionPayment::PURPOSE_UPGRADE])
            ->latest()
            ->first();
    }

    /**
     * Use quota atomically. Returns false when there isn't enough left, so two requests
     * at the same moment can't both slip under the limit.
     */
    public function consumeQuota(EmployerSubscription $subscription, int $amount = 1): bool
    {
        $updated = EmployerSubscription::whereKey($subscription->id)
            ->whereRaw('quota_used + ? <= monthly_quota', [$amount])
            ->increment('quota_used', $amount);

        if ($updated) {
            $subscription->quota_used += $amount;
        }

        return $updated > 0;
    }

    /** Give back quota that was reserved but not used (e.g. a bulk upload that failed). */
    public function releaseQuota(EmployerSubscription $subscription, int $amount): void
    {
        if ($amount > 0) {
            EmployerSubscription::whereKey($subscription->id)
                ->update(['quota_used' => DB::raw('CASE WHEN quota_used > '.$amount.' THEN quota_used - '.$amount.' ELSE 0 END')]);
        }
    }

    /**
     * Reset the quota of every active subscription whose monthly period has rolled over.
     * Run daily by the scheduler (subscriptions:reset-quotas).
     */
    public function resetDueQuotas(): int
    {
        $count = 0;

        EmployerSubscription::active()->each(function (EmployerSubscription $subscription) use (&$count) {
            if ($subscription->isQuotaResetDue()) {
                $subscription->resetQuota();
                $count++;
            }
        });

        return $count;
    }

    /**
     * Cancel a subscription.
     */
    public function cancelSubscription(EmployerSubscription $subscription, ?string $reason = null): void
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
     * Start a one-month renewal. The subscription stays as it is (and usable)
     * until the payment completes; completePayment() then extends it.
     */
    public function renewSubscription(
        EmployerSubscription $subscription,
        string $paymentMethod,
        ?string $paymentReference = null
    ): SubscriptionPayment {
        $subscription->update(['payment_reference' => $paymentReference ?? $this->generatePaymentReference()]);

        return SubscriptionPayment::create([
            'employer_subscription_id' => $subscription->id,
            // A renewal adds one month, so it is charged at the plan's monthly price
            'amount' => $subscription->plan?->monthly_price ?? $subscription->price,
            'payment_method' => $paymentMethod,
            'purpose' => SubscriptionPayment::PURPOSE_RENEW,
            'period_months' => 1,
            'status' => SubscriptionPayment::STATUS_PENDING,
            'transaction_id' => $this->generateTransactionId(),
        ]);
    }

    /**
     * Price of switching plans for the rest of the current period, with credit for
     * the unused part of the current plan. Both plans are priced per day at their
     * monthly price / 30, for the days left until the subscription expires:
     *
     *   amount = new plan for the days left − current plan for the days left (credit)
     *
     * A cheaper plan gives no refund: the amount is 0 and the switch is free.
     *
     * @return array{remaining_days: int, credit: float, new_cost: float, amount: float}
     */
    public function upgradeQuote(EmployerSubscription $subscription, SubscriptionPlan $newPlan): array
    {
        $remainingDays = $subscription->days_until_expiry;
        $currentMonthly = (float) ($subscription->plan?->monthly_price ?? $subscription->price);

        $credit  = round($currentMonthly / 30 * $remainingDays, 2);
        $newCost = round((float) $newPlan->monthly_price / 30 * $remainingDays, 2);
        $amount  = max(0, round($newCost - $credit, 2));

        // Payment gateways can't charge a few cents; anything above zero costs at least 1 ETB
        if ($amount > 0 && $amount < 1) {
            $amount = 1.0;
        }

        return [
            'remaining_days' => $remainingDays,
            'credit'         => $credit,
            'new_cost'       => $newCost,
            'amount'         => $amount,
        ];
    }

    /**
     * Start a plan change. The current plan stays in effect until the payment
     * completes; completePayment() then switches plan and quota (expiry unchanged).
     * A change that costs nothing (a cheaper plan) is applied straight away.
     *
     * @return array{subscription: EmployerSubscription, payment: SubscriptionPayment, applied: bool}
     */
    public function upgradeSubscription(
        EmployerSubscription $subscription,
        string $newPlanSlug,
        string $paymentMethod
    ): array {
        $newPlan = SubscriptionPlan::where('slug', $newPlanSlug)->where('is_active', true)->firstOrFail();
        $quote = $this->upgradeQuote($subscription, $newPlan);

        $payment = SubscriptionPayment::create([
            'employer_subscription_id' => $subscription->id,
            'amount' => $quote['amount'],
            'payment_method' => $paymentMethod,
            'purpose' => SubscriptionPayment::PURPOSE_UPGRADE,
            'target_plan' => $newPlan->slug,
            'status' => SubscriptionPayment::STATUS_PENDING,
            'transaction_id' => $this->generateTransactionId(),
            'notes' => sprintf(
                'Change plan from %s to %s for %d remaining day(s): new plan %.2f ETB - credit %.2f ETB = %.2f ETB',
                $subscription->plan_type, $newPlan->slug, $quote['remaining_days'],
                $quote['new_cost'], $quote['credit'], $quote['amount']
            ),
        ]);

        $applied = $quote['amount'] <= 0;
        if ($applied) {
            $this->completePayment($payment, null);
        }

        return [
            'subscription' => $subscription->fresh(),
            'payment' => $payment->fresh(),
            'applied' => $applied,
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
        // Quota was already taken atomically by consumeQuota() before the lookup; only log it here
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
        // Quota was already reserved atomically at upload (consumeQuota); only log it here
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
