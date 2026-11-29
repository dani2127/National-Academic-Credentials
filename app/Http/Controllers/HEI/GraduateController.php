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
use App\Services\ProgramCatalog;

class GraduateController extends Controller
{
    public function __construct(
        private CredentialWorkflowService $workflow,
        private ProgramCatalog $catalog,
    ) {}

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
        $programCatalog = $this->catalog->for($institution);

        return view('hei.graduates.create', compact('institution', 'programCatalog'));
    }

    public function store(StoreGraduateRequest $request)
    {
        $validated = $request->validated();

        // Only a super-admin may choose the institution (form dropdown); everyone else
        // always submits for their own. Before, any HEI user without a linked institution
        // could post an institution_id and create records for another university.
        $user = auth()->user();
        $institutionId = $user->hasRole('super-admin') && $request->filled('institution_id')
            ? $request->validate(['institution_id' => 'exists:higher_education_institutions,id'])['institution_id']
            : $user->institution?->id;
        abort_if(!$institutionId, 422, 'Your account is not linked to an institution.');

        $graduate = Graduate::create($validated + [
            'institution_id' => $institutionId,
            'submitted_by'   => auth()->id(),
            'status'         => Graduate::STATUS_PENDING,
        ]);

        if ($request->boolean('save_to_list')) {
            $this->catalog->remember($graduate->institution, $graduate->program_name, $graduate->field_of_study);
        }

        $this->workflow->submit($graduate, auth()->user());

        return redirect()->route('hei.graduates.show', $graduate)
            ->with('success', 'Graduate record submitted successfully and is pending HEI review.');
    }

    public function show(Graduate $graduate)
    {
        $this->authorize('view', $graduate);
        $graduate->load('institution', 'submittedBy', 'documents', 'approvalWorkflows.actor', 'errorReports');
        // Which approval step (if any) the signed-in user can take on this record now
        $heiStep = $this->workflow->heiStepFor($graduate, auth()->user());
        // Their turn, but a separation rule stops them (e.g. they entered the record)
        $heiBlocked = $this->workflow->heiStepBlockedReason($graduate, auth()->user());

        return view('hei.graduates.show', compact('graduate', 'heiStep', 'heiBlocked'));
    }

    public function edit(Graduate $graduate)
    {
        $this->authorize('update', $graduate);
        $programCatalog = $this->catalog->for($graduate->institution);

        return view('hei.graduates.edit', compact('graduate', 'programCatalog'));
    }

    public function update(UpdateGraduateRequest $request, Graduate $graduate)
    {
        $wasRejected = in_array($graduate->status, Graduate::REJECTED_STATUSES, true);
        $graduate->update($request->validated());

        if ($request->boolean('save_to_list')) {
            $this->catalog->remember($graduate->institution, $graduate->program_name, $graduate->field_of_study);
        }

        // A corrected rejected record starts the approval chain again
        if ($wasRejected) {
            $this->workflow->resubmit($graduate, auth()->user());

            return redirect()->route('hei.graduates.show', $graduate)
                ->with('success', __('Record corrected and sent back to the Dean for review.'));
        }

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
