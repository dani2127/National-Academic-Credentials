<?php

namespace App\Services;

use App\Models\User;
use App\Models\Verification;
use Illuminate\Support\Carbon;

/**
 * Limits for checks made without an employer account (public Verify page, QR links and
 * the chat assistant), counted per address from the verification log. Employers with an
 * active plan are limited by their subscription quota instead.
 *
 * The numbers are editable in Admin → Settings (defaults in config/nacvs.php).
 */
class PublicLookupGuard
{
    /** Misses (numbers that don't exist) count towards the wait when this close together. */
    public const MISS_WINDOW_MINUTES = 10;

    public function __construct(private SystemSettings $settings) {}

    /** Everyone except employers with an active plan (signing up is free, so the plan is what counts). */
    public function appliesTo(?User $user): bool
    {
        return !self::hasEmployerPlan($user);
    }

    public static function hasEmployerPlan(?User $user): bool
    {
        return (bool) ($user?->hasRole('employer') && $user->activeSubscription());
    }

    /** Seconds this visitor must wait before the next check; 0 when they may check now. */
    public function waitSeconds(?string $ip, ?User $user = null): int
    {
        if (!$ip || !$this->appliesTo($user)) {
            return 0;
        }

        $now = now();
        $wait = 0;

        foreach ([
            [$this->settings->int('public_checks_per_minute'), 60],
            [$this->settings->int('public_checks_per_hour'), 3600],
            [$this->settings->int('public_checks_per_day'), 86400],
        ] as [$limit, $seconds]) {
            // The limit-th most recent check in the window: once it leaves the window, one more is allowed
            $edge = $this->checks($ip)->where('created_at', '>=', $now->copy()->subSeconds($seconds))
                ->orderByDesc('created_at')->offset(max($limit, 1) - 1)->limit(1)->value('created_at');
            if ($edge) {
                $wait = max($wait, $this->secondsUntil(Carbon::parse($edge)->addSeconds($seconds), $now));
            }
        }

        // Too many numbers that don't exist close together: a longer wait, counted from the last one
        $missLimit = max($this->settings->int('public_miss_limit'), 1);
        $missWait  = $this->settings->int('public_miss_wait_minutes');
        // Far enough back to see the whole group of misses behind a wait that is still running
        $misses = $this->checks($ip)->whereNull('graduate_id')
            ->where('created_at', '>=', $now->copy()->subMinutes($missWait + self::MISS_WINDOW_MINUTES))
            ->orderByDesc('created_at')->limit($missLimit)->pluck('created_at')
            ->map(fn ($at) => Carbon::parse($at));

        if ($misses->count() === $missLimit
            && $misses->last()->diffInMinutes($misses->first(), true) <= self::MISS_WINDOW_MINUTES) {
            $until = $misses->first()->copy()->addMinutes($missWait);
            $wait = max($wait, $this->secondsUntil($until, $now));
        }

        return $wait;
    }

    /** Minutes to show the visitor, never "0 minutes". */
    public static function minutes(int $seconds): int
    {
        return max(1, (int) ceil($seconds / 60));
    }

    /** Checks from this address that count towards the public limits (not employer or bulk ones). */
    private function checks(string $ip)
    {
        return Verification::query()
            ->where('verifier_ip', $ip)
            ->whereNull('subscription_id')
            ->where('search_type', '!=', 'bulk');
    }

    private function secondsUntil(Carbon $until, Carbon $now): int
    {
        return $until->greaterThan($now) ? (int) ceil($now->diffInSeconds($until, true)) : 0;
    }
}
