<?php

namespace App\Services;

use App\Models\Graduate;
use App\Models\FraudFlag;
use App\Mail\FraudFlagRaised;
use App\Models\User;
use App\Models\Verification;
use Illuminate\Support\Facades\Mail;

class FraudDetectionService
{
    public function __construct(private SystemSettings $settings) {}

    /**
     * Run fraud checks after every public verification.
     */
    public function checkAfterVerification(string $query, string $ip): void
    {
        // Check: too many lookups for same query in past hour
        $recentCount = Verification::where('search_query', $query)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        // Lookups per certificate per hour (Admin → Settings, default NACVS_FRAUD_THRESHOLD)
        if ($recentCount >= $this->settings->int('fraud_lookup_threshold')) {
            $graduate = Graduate::where('certificate_number', $query)
                ->orWhere('fayda_national_id', $query)->first();

            if ($graduate) {
                $this->createFlag(
                    graduateId: $graduate->id,
                    type:        'suspicious_pattern',
                    description: "Certificate/ID '{$query}' was searched {$recentCount} times in the last hour from multiple IPs.",
                );
            }
        }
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
