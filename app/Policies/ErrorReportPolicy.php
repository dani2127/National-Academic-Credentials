<?php

namespace App\Policies;

use App\Models\ErrorReport;
use App\Models\User;

/**
 * Error reports are handled by the registrar or HEI Admin of the graduate's own university,
 * the people who enter graduate data. The Ministry sees every report and approves corrections
 * of issued credentials, but does not close a university's reports itself.
 * Super-admin passes via Gate::before in AppServiceProvider.
 */
class ErrorReportPolicy
{
    private const HANDLERS = ['hei-admin', 'hei-registrar'];

    public function view(User $user, ErrorReport $errorReport): bool
    {
        return $user->hasRole('ministry-admin') || $this->update($user, $errorReport);
    }

    public function update(User $user, ErrorReport $errorReport): bool
    {
        return $user->hasAnyRole(self::HANDLERS) && $user->belongsToInstitution($errorReport->graduate->institution_id);
    }
}
