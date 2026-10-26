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
        
        $user = auth()->user();
        
        // Dean approval: pending → dean_approved
        if ($user->hasRole('hei-dean') && $graduate->status === Graduate::STATUS_PENDING) {
            $graduate->update([
                'status'           => Graduate::STATUS_DEAN_APPROVED,
                'dean_approved_by' => auth()->id(),
                'dean_approved_at' => now(),
                'remarks'          => $request->remarks,
            ]);

            ApprovalWorkflow::create([
                'graduate_id' => $graduate->id,
                'actor_id'    => auth()->id(),
                'action'      => 'dean_approved',
                'stage'       => 'hei_dean',
                'remarks'     => $request->remarks,
                'ip_address'  => $request->ip(),
            ]);

            return back()->with('success', "Graduate approved by Dean and forwarded to Vice President.");
        }
        
        // VP approval: dean_approved → vp_approved
        if ($user->hasRole('hei-vp') && $graduate->status === Graduate::STATUS_DEAN_APPROVED) {
            $graduate->update([
                'status'         => Graduate::STATUS_VP_APPROVED,
                'vp_approved_by' => auth()->id(),
                'vp_approved_at' => now(),
                'remarks'        => $request->remarks,
            ]);

            ApprovalWorkflow::create([
                'graduate_id' => $graduate->id,
                'actor_id'    => auth()->id(),
                'action'      => 'vp_approved',
                'stage'       => 'hei_vp',
                'remarks'     => $request->remarks,
                'ip_address'  => $request->ip(),
            ]);

            return back()->with('success', "Graduate approved by Vice President and forwarded to HEI Admin.");
        }
        
        // HEI Admin approval: vp_approved → remains vp_approved (feeds Ministry queue)
        if ($user->hasRole('hei-admin') && $graduate->status === Graduate::STATUS_VP_APPROVED) {
            $graduate->update([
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

            return back()->with('success', "Graduate approved by HEI Admin and forwarded to Ministry of Education.");
        }
        
        // Legacy support for super-admin
        if ($user->hasRole('super-admin')) {
            $graduate->update([
                'status'           => Graduate::STATUS_VP_APPROVED,
                'hei_approved_by'  => auth()->id(),
                'hei_approved_at'  => now(),
                'vp_approved_by'   => auth()->id(),
                'vp_approved_at'   => now(),
                'remarks'          => $request->remarks,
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

        return back()->with('error', 'You do not have permission to approve at this stage.');
    }

    public function heiReject(Request $request, Graduate $graduate)
    {
        $this->authorizeInstitution($graduate);
        $request->validate(['remarks' => 'required|string|min:1|max:1000']);
        
        $user = auth()->user();
        
        // Dean rejection
        if ($user->hasRole('hei-dean') && $graduate->status === Graduate::STATUS_PENDING) {
            $graduate->update([
                'status'  => Graduate::STATUS_DEAN_REJECTED,
                'remarks' => $request->remarks,
            ]);

            ApprovalWorkflow::create([
                'graduate_id' => $graduate->id,
                'actor_id'    => auth()->id(),
                'action'      => 'dean_rejected',
                'stage'       => 'hei_dean',
                'remarks'     => $request->remarks,
                'ip_address'  => $request->ip(),
            ]);

            return back()->with('success', "Graduate record rejected by Dean. Registrar has been notified.");
        }
        
        // VP rejection
        if ($user->hasRole('hei-vp') && $graduate->status === Graduate::STATUS_DEAN_APPROVED) {
            $graduate->update([
                'status'  => Graduate::STATUS_VP_REJECTED,
                'remarks' => $request->remarks,
            ]);

            ApprovalWorkflow::create([
                'graduate_id' => $graduate->id,
                'actor_id'    => auth()->id(),
                'action'      => 'vp_rejected',
                'stage'       => 'hei_vp',
                'remarks'     => $request->remarks,
                'ip_address'  => $request->ip(),
            ]);

            return back()->with('success', "Graduate record rejected by Vice President. Registrar has been notified.");
        }
        
        // HEI Admin rejection
        if ($user->hasRole('hei-admin') && $graduate->status === Graduate::STATUS_VP_APPROVED) {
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

            return back()->with('success', "Graduate record rejected by HEI Admin. Registrar has been notified.");
        }

        // Anyone else rejecting at the wrong stage (e.g. a Dean on an already VP-approved
        // or Ministry-approved record) must not change the status. Only super-admin may override.
        if (!$user->hasRole('super-admin') || $graduate->status === Graduate::STATUS_MOE_APPROVED) {
            return back()->with('error', 'You do not have permission to reject at this stage.');
        }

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
