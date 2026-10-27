<?php

namespace App\Http\Controllers\Ministry;

use App\Exceptions\WorkflowException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Credential\ApproveCredentialRequest;
use App\Http\Requests\Credential\RejectCredentialRequest;
use App\Models\Graduate;
use App\Services\CredentialWorkflowService;

/** Ministry review queue and final decisions on credentials. */
class CredentialController extends Controller
{
    public function __construct(private CredentialWorkflowService $workflow) {}

    public function pending()
    {
        $graduates = Graduate::with('institution', 'submittedBy', 'deanApprovedBy', 'vpApprovedBy')
            ->vpApproved()
            ->latest('vp_approved_at')
            ->paginate(20);
        return view('ministry.pending', compact('graduates'));
    }

    public function index()
    {
        $graduates = Graduate::with('institution')
            ->latest()
            ->paginate(20);
        return view('ministry.credentials', compact('graduates'));
    }

    public function show(Graduate $graduate)
    {
        $graduate->load('institution', 'submittedBy', 'deanApprovedBy', 'vpApprovedBy', 'heiApprovedBy', 'documents', 'approvalWorkflows.actor');
        return view('ministry.show', compact('graduate'));
    }

    public function approve(ApproveCredentialRequest $request, Graduate $graduate)
    {
        try {
            $message = $this->workflow->ministryApprove($graduate, auth()->user(), $request->validated('remarks'));
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('ministry.credentials.pending')->with('success', $message);
    }

    public function reject(RejectCredentialRequest $request, Graduate $graduate)
    {
        try {
            $this->workflow->ministryReject($graduate, auth()->user(), $request->validated('remarks'));
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('ministry.credentials.pending')->with('success', 'Credential rejected with remarks.');
    }

    public function revoke(RejectCredentialRequest $request, Graduate $graduate)
    {
        try {
            $this->workflow->revoke($graduate, auth()->user(), $request->validated('remarks'));
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Credential revoked.');
    }
}
