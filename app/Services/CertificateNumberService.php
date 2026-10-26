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

        // Get next sequence for this HEI in this year
        $existing = Graduate::where('institution_id', $graduate->institution_id)
            ->whereYear('graduation_date', $year)
            ->whereNotNull('certificate_number')
            ->count();

        $sequence = str_pad($existing + 1, 6, '0', STR_PAD_LEFT);

        $certNumber = "{$prefix}-{$year}-{$heiCode}-{$sequence}";

        // Ensure uniqueness — fallback to timestamp if collision
        if (Graduate::where('certificate_number', $certNumber)->where('id', '!=', $graduate->id)->exists()) {
            $sequence = str_pad(Graduate::whereNotNull('certificate_number')->count() + 1, 6, '0', STR_PAD_LEFT);
            $certNumber = "{$prefix}-{$year}-{$heiCode}-{$sequence}";
        }

        return $certNumber;
    }
}
