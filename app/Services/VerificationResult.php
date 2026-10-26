<?php

namespace App\Services;

use App\Models\Graduate;
use App\Models\Verification;

final class VerificationResult
{
    public function __construct(
        public readonly ?Graduate $graduate,
        public readonly Verification $log,
    ) {}

    public function found(): bool
    {
        return $this->graduate !== null;
    }

    public function valid(): bool
    {
        return $this->graduate?->isVerified() ?? false;
    }

    /** Short outcome for reports and exports: Verified / Not Valid (<status>) / Not Found. */
    public function label(): string
    {
        return match (true) {
            $this->valid()  => 'Verified',
            $this->found()  => 'Not Valid (' . $this->graduate->status_label . ')',
            default         => 'Not Found',
        };
    }
}
