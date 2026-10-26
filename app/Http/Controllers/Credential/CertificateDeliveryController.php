<?php

namespace App\Http\Controllers\Credential;

use App\Exceptions\WorkflowException;
use App\Http\Controllers\Controller;
use App\Models\Graduate;
use App\Services\CredentialWorkflowService;

/**
 * Physical certificate delivery tracking. Used by both the Ministry and the
 * HEI route groups; GraduatePolicy::trackDelivery keeps HEI admins to their own institution.
 */
class CertificateDeliveryController extends Controller
{
    public function __construct(private CredentialWorkflowService $workflow) {}

    public function markDispatched(Graduate $graduate)
    {
        return $this->record($graduate, 'dispatch');
    }

    public function markDelivered(Graduate $graduate)
    {
        return $this->record($graduate, 'deliver');
    }

    public function markReturned(Graduate $graduate)
    {
        return $this->record($graduate, 'return');
    }

    private function record(Graduate $graduate, string $step)
    {
        $this->authorize('trackDelivery', $graduate);

        try {
            $message = $this->workflow->recordDelivery($graduate, auth()->user(), $step);
        } catch (WorkflowException $e) {
            return back()->with('error', __($e->getMessage()));
        }

        return back()->with('success', __($message));
    }
}
