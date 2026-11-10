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

    /** Who enters and corrects records; deans and VPs review them but don't change the data. */
    private const EDITOR_ROLES = ['hei-admin', 'hei-registrar'];

    /**
     * Statuses in which the data may still change: before the Dean has looked at it, or after
     * a rejection (to fix it and resubmit). Once a Dean or VP has approved it, the data they
     * checked is locked.
     */
    private const EDITABLE_STATUSES = [
        Graduate::STATUS_PENDING,
        ...Graduate::REJECTED_STATUSES,
    ];

    public function view(User $user, Graduate $graduate): bool
    {
        return $user->hasRole('ministry-admin') || $this->isOwnInstitutionStaff($user, $graduate);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(self::EDITOR_ROLES);
    }

    public function update(User $user, Graduate $graduate): bool
    {
        return $user->hasAnyRole(self::EDITOR_ROLES)
            && $user->belongsToInstitution($graduate->institution_id)
            && in_array($graduate->status, self::EDITABLE_STATUSES, true);
    }

    /** Dean and VP approve or reject; the HEI admin manages the university but does not approve. */
    public function review(User $user, Graduate $graduate): bool
    {
        return $user->hasAnyRole(['hei-dean', 'hei-vp'])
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
