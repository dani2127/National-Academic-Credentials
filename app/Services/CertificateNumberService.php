<?php

namespace App\Services;

use App\Models\Graduate;
use App\Models\HigherEducationInstitution;

class CertificateNumberService
{
    public function __construct(private SystemSettings $settings) {}

    /**
     * Generate a unique certificate number.
     * Format: ETH-{YEAR}-{HEI_SHORT}-{PADDED_SEQUENCE}
     * Example: ETH-2024-AAU-000042
     */
    public function generate(Graduate $graduate): string
    {
        $prefix     = $this->settings->get('cert_prefix') ?: 'ETH';
        $year       = $graduate->graduation_year ?? now()->year;
        $heiCode    = $graduate->institution->short_name ?? 'ETH';
        $base       = "{$prefix}-{$year}-{$heiCode}-";

        // Next number after the highest one already issued for this prefix/year/HEI.
        // Counting records was wrong once a graduate was soft-deleted (the count drops but
        // the number stays taken), so look at the numbers themselves, deleted rows included.
        // Called inside CredentialWorkflowService's transaction; the row lock serialises
        // concurrent approvals on databases that support it.
        $highest = Graduate::withTrashed()
            ->where('certificate_number', 'like', $base . '%')
            ->lockForUpdate()
            ->pluck('certificate_number')
            ->map(fn (string $number) => (int) substr($number, strlen($base)))
            ->max() ?? 0;

        return $base . str_pad((string) ($highest + 1), 6, '0', STR_PAD_LEFT);
    }
}
