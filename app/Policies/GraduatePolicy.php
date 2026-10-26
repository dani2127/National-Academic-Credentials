<?php

namespace App\Policies;

use App\Models\Graduate;
use App\Models\User;

/**
 * Who may see or act on a graduate record. HEI staff are limited to their own
 * institution; whether a step is allowed at the record's current status is
 * decided by CredentialWorkflowService. Super-admin passes via Gate::before
 * in AppServiceProvider.
 */
class GraduatePolicy
{
    private const HEI_ROLES = ['hei-admin', 'hei-dean', 'hei-vp', 'hei-registrar'];

    /** Records that can no longer be edited by the institution. */
    private const LOCKED_STATUSES = [Graduate::STATUS_MOE_APPROVED, Graduate::STATUS_REVOKED];

    public function view(User $user, Graduate $graduate): bool
    {
        return $user->hasRole('ministry-admin') || $this->isOwnInstitutionStaff($user, $graduate);
    }

    public function update(User $user, Graduate $graduate): bool
    {
        return $this->isOwnInstitutionStaff($user, $graduate)
            && !in_array($graduate->status, self::LOCKED_STATUSES, true);
    }

    /** Dean / VP / HEI-admin approve or reject steps. */
    public function review(User $user, Graduate $graduate): bool
    {
        return $user->hasAnyRole(['hei-dean', 'hei-vp', 'hei-admin'])
            && $user->belongsToInstitution($graduate->institution_id);
    }

    public function trackDelivery(User $user, Graduate $graduate): bool
    {
        return $user->hasRole('ministry-admin')
            || ($user->hasRole('hei-admin') && $user->belongsToInstitution($graduate->institution_id));
    }

    private function isOwnInstitutionStaff(User $user, Graduate $graduate): bool
    {
        return $user->hasAnyRole(self::HEI_ROLES) && $user->belongsToInstitution($graduate->institution_id);
    }
}
