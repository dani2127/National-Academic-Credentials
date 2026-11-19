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

    /** Each wait for guessing again is this many times `public_miss_wait_minutes`: 1 h, 6 h, then 24 h. */
    public const STEPS = [1, 6, 24];

    /** Earlier waits count for this long; after two quiet days an address starts again at 1 hour. */
    public const REPEAT_MEMORY_HOURS = 48;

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

        // Too many numbers that don't exist close together: a wait that grows each time it happens again
        if ($until = $this->guessingWaitEndsAt($ip, $now)) {
            $wait = max($wait, $this->secondsUntil($until, $now));
        }

        return $wait;
    }

    /**
     * When the current wait for guessing ends, or null when there is none.
     *
     * Replays this address's misses from the last REPEAT_MEMORY_HOURS: every time
     * `public_miss_limit` of them fall within MISS_WINDOW_MINUTES, the address waits, and
     * each new wait is longer (STEPS × `public_miss_wait_minutes`: 1 h, 6 h, 24 h by default).
     * Blocked tries are never logged, so retrying while waiting changes nothing.
     */
    private function guessingWaitEndsAt(string $ip, Carbon $now): ?Carbon
    {
        $missLimit = max($this->settings->int('public_miss_limit'), 1);
        $baseWait  = max($this->settings->int('public_miss_wait_minutes'), 1);

        $misses = $this->checks($ip)->whereNull('graduate_id')
            ->where('created_at', '>=', $now->copy()->subHours(self::REPEAT_MEMORY_HOURS))
            ->orderBy('created_at')->pluck('created_at')
            ->map(fn ($at) => Carbon::parse($at));

        $recent = [];      // misses since the last wait, within the window
        $strikes = 0;
        $until = null;
        foreach ($misses as $at) {
            if ($until && $at->lessThan($until)) {
                continue;  // can't normally happen (blocked tries aren't logged), but never count twice
            }
            $recent = array_values(array_filter($recent, fn (Carbon $t) => $t->diffInMinutes($at, true) <= self::MISS_WINDOW_MINUTES));
            $recent[] = $at;

            if (count($recent) >= $missLimit) {
                $step = self::STEPS[min($strikes, count(self::STEPS) - 1)];
                $until = $at->copy()->addMinutes($baseWait * $step);
                $strikes++;
                $recent = [];
            }
        }

        return $until && $until->greaterThan($now) ? $until : null;
    }

    /** Minutes to show the visitor, never "0 minutes". */
    public static function minutes(int $seconds): int
    {
        return max(1, (int) ceil($seconds / 60));
    }

    /** The wait in words: "1 minute", "58 minutes", "6 hours". */
    public static function humanWait(int $seconds, ?string $locale = null): string
    {
        $minutes = self::minutes($seconds);

        return $minutes < 120
            ? trans_choice(':count minute|:count minutes', $minutes, [], $locale)
            : trans_choice(':count hour|:count hours', (int) ceil($minutes / 60), [], $locale);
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
