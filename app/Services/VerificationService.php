<?php

namespace App\Services;

use App\Models\Graduate;
use App\Models\Verification;

/**
 * One definition of "verify a credential", used by the public search, QR links
 * and employer bulk uploads. A lookup finds the record whatever its status;
 * it is only *valid* when the Ministry has approved it (not revoked/rejected).
 * Every lookup is logged and checked for suspicious repeat searches.
 */
class VerificationService
{
    public const TYPE_CERTIFICATE = 'certificate_number';
    public const TYPE_FAYDA       = 'fayda_id';

    public function __construct(private FraudDetectionService $fraud) {}

    public function find(string $type, string $query): ?Graduate
    {
        $column = $type === self::TYPE_FAYDA ? 'fayda_national_id' : 'certificate_number';

        return Graduate::with('institution')->where($column, trim($query))->first();
    }

    /**
     * Look up, log and fraud-check one credential.
     *
     * @param  string  $logType  search_type stored on the log (certificate_number, fayda_id, qr_code, bulk)
     * @param  array   $context  extra Verification columns (verifier_ip, verified_by, subscription_id, ...)
     */
    public function verify(string $type, string $query, string $logType, array $context = []): VerificationResult
    {
        $query = trim($query);
        $graduate = $this->find($type, $query);

        $log = Verification::create($context + [
            'search_type'  => $logType,
            'search_query' => $query,
            'graduate_id'  => $graduate?->id,
            'was_found'    => $graduate !== null,
            'was_valid'    => $graduate?->isVerified() ?? false,
        ]);

        // Bulk lists are an employer's own hiring list, not a pattern of public checks
        if ($logType !== 'bulk') {
            $this->fraud->checkAfterVerification($graduate, $query, $context['verifier_ip'] ?? null);
        }

        return new VerificationResult($graduate, $log);
    }
}
