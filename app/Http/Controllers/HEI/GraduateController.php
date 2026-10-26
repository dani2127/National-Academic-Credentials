<?php

namespace App\Http\Controllers\HEI;

use App\Exceptions\WorkflowException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Credential\ApproveCredentialRequest;
use App\Http\Requests\Credential\RejectCredentialRequest;
use App\Http\Requests\Graduate\StoreGraduateRequest;
use App\Http\Requests\Graduate\UpdateGraduateRequest;
use App\Models\Graduate;
use App\Services\CredentialWorkflowService;

class GraduateController extends Controller
{
    public function __construct(private CredentialWorkflowService $workflow) {}

    public function index()
    {
        $user = auth()->user();
        $institution = $user->institution;

        // Super-admin sees all graduates across all institutions
        $query = Graduate::with('institution');
        if (!$user->hasRole('super-admin') && $institution) {
            $query->forInstitution($institution->id);
        }

        $graduates = $query->latest()->paginate(20);
        return view('hei.graduates.index', compact('graduates', 'institution'));
    }

    public function create()
    {
        $institution = auth()->user()->institution;
        return view('hei.graduates.create', compact('institution'));
    }

    public function store(StoreGraduateRequest $request)
    {
        $validated = $request->validated();

        // Super-admin may submit for any institution via the form dropdown
        $institutionId = auth()->user()->institution?->id ?? $request->input('institution_id');
        abort_if(!$institutionId, 422, 'No institution selected.');

        $graduate = Graduate::create($validated + [
            'institution_id' => $institutionId,
            'submitted_by'   => auth()->id(),
            'status'         => Graduate::STATUS_PENDING,
        ]);

        $this->workflow->submit($graduate, auth()->user());

        return redirect()->route('hei.graduates.show', $graduate)
            ->with('success', 'Graduate record submitted successfully and is pending HEI review.');
    }

    public function show(Graduate $graduate)
    {
        $this->authorize('view', $graduate);
        $graduate->load('institution', 'submittedBy', 'documents', 'approvalWorkflows.actor', 'errorReports');
        return view('hei.graduates.show', compact('graduate'));
    }

    public function edit(Graduate $graduate)
    {
        $this->authorize('update', $graduate);
        return view('hei.graduates.edit', compact('graduate'));
    }

    public function update(UpdateGraduateRequest $request, Graduate $graduate)
    {
        $graduate->update($request->validated());
        return redirect()->route('hei.graduates.show', $graduate)->with('success', 'Record updated.');
    }

    public function heiApprove(ApproveCredentialRequest $request, Graduate $graduate)
    {
        $this->authorize('review', $graduate);

        try {
            $message = $this->workflow->heiApprove($graduate, auth()->user(), $request->validated('remarks'));
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }

    public function heiReject(RejectCredentialRequest $request, Graduate $graduate)
    {
        $this->authorize('review', $graduate);

        try {
            $message = $this->workflow->heiReject($graduate, auth()->user(), $request->validated('remarks'));
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }
}
