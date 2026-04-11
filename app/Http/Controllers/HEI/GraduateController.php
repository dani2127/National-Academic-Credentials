<?php

namespace App\Http\Controllers\HEI;

use App\Http\Controllers\Controller;
use App\Models\Graduate;
use App\Models\ApprovalWorkflow;
use Illuminate\Http\Request;

class GraduateController extends Controller
{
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

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name'        => 'required|string|max:100',
            'last_name'         => 'required|string|max:100',
            'grandfather_name'  => 'nullable|string|max:100',
            'date_of_birth'     => 'nullable|date',
            'gender'            => 'nullable|in:Male,Female',
            'fayda_national_id' => 'nullable|string|max:20',
            'student_id_number' => 'required|string|max:50',
            'email'             => 'nullable|email',
            'phone'             => 'nullable|string|max:20',
            'program_name'      => 'required|string|max:200',
            'field_of_study'    => 'required|string|max:200',
            'degree_type'       => 'required|in:' . implode(',', Graduate::DEGREE_TYPES),
            'graduation_year'   => 'required|digits:4|integer|min:1990|max:' . (date('Y') + 1),
            'graduation_date'   => 'required|date',
            'cgpa'              => 'nullable|numeric|min:0|max:4',
        ]);

        $institution = auth()->user()->institution;

        // Super-admin may submit for any institution via the form dropdown
        $institutionId = $institution?->id ?? $request->input('institution_id');
        abort_if(!$institutionId, 422, 'No institution selected.');

        $validated['institution_id'] = $institutionId;
        $validated['submitted_by']   = auth()->id();
        $validated['status']         = Graduate::STATUS_PENDING;

        $graduate = Graduate::create($validated);

        // Log the workflow
        ApprovalWorkflow::create([
            'graduate_id' => $graduate->id,
            'actor_id'    => auth()->id(),
            'action'      => 'submitted',
            'stage'       => 'hei',
            'ip_address'  => $request->ip(),
        ]);

        return redirect()->route('hei.graduates.show', $graduate)
            ->with('success', 'Graduate record submitted successfully and is pending HEI review.');
    }

    public function show(Graduate $graduate)
    {
        $this->authorizeInstitution($graduate);
        $graduate->load('institution', 'submittedBy', 'documents', 'approvalWorkflows.actor', 'errorReports');
        return view('hei.graduates.show', compact('graduate'));
    }

    public function edit(Graduate $graduate)
    {
        $this->authorizeInstitution($graduate);
        abort_if($graduate->status === Graduate::STATUS_MOE_APPROVED, 403, 'Cannot edit an approved credential.');
        return view('hei.graduates.edit', compact('graduate'));
    }

    public function update(Request $request, Graduate $graduate)
    {
        $this->authorizeInstitution($graduate);
        $validated = $request->validate([
            'first_name'       => 'required|string|max:100',
            'last_name'        => 'required|string|max:100',
            'grandfather_name' => 'nullable|string|max:100',
            'program_name'     => 'required|string|max:200',
            'field_of_study'   => 'required|string|max:200',
            'degree_type'      => 'required|in:' . implode(',', Graduate::DEGREE_TYPES),
            'graduation_year'  => 'required|digits:4',
            'graduation_date'  => 'required|date',
            'cgpa'             => 'nullable|numeric|min:0|max:4',
        ]);
        $graduate->update($validated);
        return redirect()->route('hei.graduates.show', $graduate)->with('success', 'Record updated.');
    }

    public function heiApprove(Request $request, Graduate $graduate)
    {
        $this->authorizeInstitution($graduate);
        $request->validate(['remarks' => 'nullable|string|max:500']);

        $graduate->update([
            'status'          => Graduate::STATUS_HEI_APPROVED,
            'hei_approved_by' => auth()->id(),
            'hei_approved_at' => now(),
            'remarks'         => $request->remarks,
        ]);

        ApprovalWorkflow::create([
            'graduate_id' => $graduate->id,
            'actor_id'    => auth()->id(),
            'action'      => 'hei_approved',
            'stage'       => 'hei',
            'remarks'     => $request->remarks,
            'ip_address'  => $request->ip(),
        ]);

        return back()->with('success', "Graduate approved and forwarded to Ministry of Education.");
    }

    public function heiReject(Request $request, Graduate $graduate)
    {
        $this->authorizeInstitution($graduate);
        $request->validate(['remarks' => 'required|string|max:500']);

        $graduate->update([
            'status'  => Graduate::STATUS_HEI_REJECTED,
            'remarks' => $request->remarks,
        ]);

        ApprovalWorkflow::create([
            'graduate_id' => $graduate->id,
            'actor_id'    => auth()->id(),
            'action'      => 'hei_rejected',
            'stage'       => 'hei',
            'remarks'     => $request->remarks,
            'ip_address'  => $request->ip(),
        ]);

        return back()->with('success', "Graduate record rejected. Registrar has been notified.");
    }

    private function authorizeInstitution(Graduate $graduate): void
    {
        $user = auth()->user();
        if ($user->hasRole('super-admin')) return;
        abort_if(!$user->belongsToInstitution($graduate->institution_id), 403);
    }
}
