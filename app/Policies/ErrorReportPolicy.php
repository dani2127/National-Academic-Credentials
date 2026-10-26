<?php

namespace App\Policies;

use App\Models\ErrorReport;
use App\Models\User;

/**
 * Error reports are handled by the Ministry, or by the HEI admin of the
 * graduate's own institution. Super-admin passes via Gate::before in AppServiceProvider.
 */
class ErrorReportPolicy
{
    public function view(User $user, ErrorReport $errorReport): bool
    {
        return $user->hasRole('ministry-admin')
            || ($user->hasRole('hei-admin') && $user->belongsToInstitution($errorReport->graduate->institution_id));
    }

    public function update(User $user, ErrorReport $errorReport): bool
    {
        return $this->view($user, $errorReport);
    }
}
