<?php

namespace App\Services;

use App\Models\Graduate;
use App\Models\FraudFlag;
use App\Models\FraudSignal;
use App\Mail\FraudFlagRaised;
use App\Models\User;
use App\Models\Verification;
use Illuminate\Support\Facades\Mail;

class FraudDetectionService
{
    public function __construct(private SystemSettings $settings) {}

    /** A genuine certificate checked from at least this many addresses within an hour is a stronger lead. */
    public const MANY_ADDRESSES = 3;

    /** Leads the Ministry dismissed stay quiet for this long for the same number or address. */
    public const DISMISSED_QUIET_DAYS = 7;

    /**
     * Look for suspicious patterns after every verification (found or not) and leave a
     * lead for the Ministry (FraudSignal). Never marks a graduate as fraud: a person decides.
     */
    public function checkAfterVerification(?Graduate $graduate, string $query, ?string $ip): void
    {
        $now = now();

        // 1. Guessing: one address trying several numbers that don't exist, close together
        if (!$graduate && $ip) {
            $misses = Verification::where('verifier_ip', $ip)->whereNull('graduate_id')
                ->where('created_at', '>=', $now->copy()->subMinutes(PublicLookupGuard::MISS_WINDOW_MINUTES));
            $missCount = (clone $misses)->count();

            if ($missCount >= $this->settings->int('public_miss_limit')) {
                $this->signal('guessing', $ip, 'high', $missCount, 1, (clone $misses)->min('created_at'));
            }
        }

        // 2. One number checked often within an hour (Admin → Settings: fraud detection threshold)
        $recent = Verification::where('search_query', $query)->where('created_at', '>=', $now->copy()->subHour());
        $count = (clone $recent)->count();
        if ($count < $this->settings->int('fraud_lookup_threshold')) {
            return;
        }

        $addresses = (clone $recent)->whereNotNull('verifier_ip')->distinct()->count('verifier_ip');
        $since = (clone $recent)->min('created_at');

        if (!$graduate) {
            // Someone may be showing a fake certificate to several employers
            $this->signal('repeated_fake', $query, 'high', $count, $addresses, $since);
        } elseif ($addresses >= self::MANY_ADDRESSES) {
            // A genuine number used in many places: possibly someone else claiming it
            $this->signal('busy_genuine', $query, 'medium', $count, $addresses, $since, $graduate->id);
        } else {
            // Usually one employer checking again; recorded but low
            $this->signal('repeat_one_address', $query, 'low', $count, $addresses, $since, $graduate->id);
        }
    }

    /** Open a lead, or bring an open one up to date, unless the Ministry just dismissed the same one. */
    private function signal(string $kind, string $subject, string $severity, int $checks, int $addresses, $since, ?int $graduateId = null): void
    {
        $recentlyDismissed = FraudSignal::where('kind', $kind)->where('subject', $subject)
            ->where('status', FraudSignal::STATUS_DISMISSED)
            ->where('reviewed_at', '>=', now()->subDays(self::DISMISSED_QUIET_DAYS))
            ->exists();
        if ($recentlyDismissed) {
            return;
        }

        $open = FraudSignal::where('kind', $kind)->where('subject', $subject)->open()->first();
        if ($open) {
            $open->update([
                'checks_count'       => max($open->checks_count, $checks),
                'distinct_addresses' => max($open->distinct_addresses, $addresses),
                'last_seen_at'       => now(),
            ]);

            return;
        }

        FraudSignal::create([
            'kind'               => $kind,
            'subject'            => $subject,
            'graduate_id'        => $graduateId,
            'severity'           => $severity,
            'checks_count'       => $checks,
            'distinct_addresses' => $addresses,
            'first_seen_at'      => $since ?? now(),
            'last_seen_at'       => now(),
        ]);
    }

    /**
     * Check for duplicate Fayda IDs on credential approval.
     */
    public function checkForDuplicateIdentity(Graduate $graduate): void
    {
        if (!$graduate->fayda_national_id) return;

        $duplicates = Graduate::where('fayda_national_id', $graduate->fayda_national_id)
            ->where('status', Graduate::STATUS_MOE_APPROVED)
            ->where('id', '!=', $graduate->id)
            ->count();

        if ($duplicates > 0) {
            $this->createFlag(
                graduateId:  $graduate->id,
                type:        'duplicate_cert',
                description: "Fayda ID '{$graduate->fayda_national_id}' already exists on {$duplicates} approved credential(s).",
            );
        }
    }

    /**
     * Create a fraud flag and notify ministry admins.
     */
    public function createFlag(int $graduateId, string $type, string $description): FraudFlag
    {
        // Don't duplicate open flags of same type
        $existing = FraudFlag::where('graduate_id', $graduateId)
            ->where('flag_type', $type)
            ->open()
            ->first();

        if ($existing) {
            return $existing;
        }

        $flag = FraudFlag::create([
            'graduate_id' => $graduateId,
            'flagged_by'  => null, // null = system automated
            'flag_type'   => $type,
            'description' => $description,
            'status'      => FraudFlag::STATUS_OPEN,
        ]);

        // Mark graduate as flagged
        Graduate::where('id', $graduateId)->update([
            'is_flagged_for_fraud' => true,
            'fraud_flag_reason'    => $description,
        ]);

        activity('fraud')
            ->withProperties(['flag_id' => $flag->id, 'type' => $type])
            ->log("Fraud flag created: {$type} for graduate #{$graduateId}");

        // Email active Ministry admins (queued, so verification isn't slowed down)
        $recipients = User::role('ministry-admin')->where('is_active', true)->pluck('email');
        if ($recipients->isNotEmpty()) {
            Mail::to($recipients->all())->queue(new FraudFlagRaised($flag));
        }

        return $flag;
    }
}
