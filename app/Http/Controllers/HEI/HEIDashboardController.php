<?php

namespace App\Http\Controllers\HEI;

use App\Http\Controllers\Controller;
use App\Models\Graduate;
use App\Models\ApprovalWorkflow;
use Illuminate\Http\Request;

class HEIDashboardController extends Controller
{
    public function index()
    {
        $institution = auth()->user()->institution;

        if (!$institution) {
            return redirect()->route('dashboard')->with('error', 'You are not assigned to any institution.');
        }

        $stats = [
            'total'       => Graduate::forInstitution($institution->id)->count(),
            'pending'     => Graduate::forInstitution($institution->id)->pending()->count(),
            'hei_approved'=> Graduate::forInstitution($institution->id)->heiApproved()->count(),
            'approved'    => Graduate::forInstitution($institution->id)->moeApproved()->count(),
        ];

        $recentGraduates = Graduate::with('submittedBy')
            ->forInstitution($institution->id)
            ->latest()->take(10)->get();

        return view('hei.dashboard', compact('stats', 'recentGraduates', 'institution'));
    }

    public function approvals()
    {
        $institution = auth()->user()->institution;
        $user = auth()->user();
        
        $query = Graduate::with('submittedBy')
            ->forInstitution($institution->id)
            ->latest();
            
        if ($user->hasRole('hei-dean')) {
            $query->pending();
            $stageLabel = __('Dean Review');
            $expectedStatus = Graduate::STATUS_PENDING;
        } elseif ($user->hasRole('hei-vp')) {
            $query->deanApproved();
            $stageLabel = __('VP Review');
            $expectedStatus = Graduate::STATUS_DEAN_APPROVED;
        } elseif ($user->hasRole('hei-admin')) {
            $query->vpApproved();
            $stageLabel = __('HEI Admin Review');
            $expectedStatus = Graduate::STATUS_VP_APPROVED;
        } else {
            // super-admin sees all pending HEI stages
            $query->whereIn('status', [
                Graduate::STATUS_PENDING,
                Graduate::STATUS_DEAN_APPROVED,
                Graduate::STATUS_VP_APPROVED,
            ]);
            $stageLabel = __('All HEI Stages');
            $expectedStatus = null;
        }

        $pendingGraduates = $query->paginate(50);

        return view('hei.approvals', compact('pendingGraduates', 'institution', 'stageLabel', 'expectedStatus'));
    }

    public function errorReports()
    {
        $institution = auth()->user()->institution;
        
        if (!$institution) {
            $reports = collect();
            return view('hei.error-reports.index', compact('reports', 'institution'));
        }

        $reports = \App\Models\ErrorReport::where(function($query) use ($institution) {
                $query->whereHas('graduate', function($q) use ($institution) {
                    $q->where('institution_id', $institution->id);
                });
            })
            ->with(['graduate.institution', 'reportedBy', 'resolvedBy'])
            ->latest()
            ->paginate(20);

        return view('hei.error-reports.index', compact('reports', 'institution'));
    }

    public function showErrorReport(\App\Models\ErrorReport $errorReport)
    {
        $this->authorizeErrorReport($errorReport);
        
        $errorReport->load([
            'graduate.institution',
            'graduate.approvalWorkflows.actor',
            'reportedBy',
            'resolvedBy'
        ]);

        return view('hei.error-reports.show', compact('errorReport'));
    }

    public function markErrorUnderReview(Request $request, \App\Models\ErrorReport $errorReport)
    {
        $this->authorizeErrorReport($errorReport);
        
        abort_if(in_array($errorReport->status, ['resolved', 'dismissed']), 422, 'Cannot modify a resolved or dismissed report.');

        $errorReport->update(['status' => 'under_review']);

        activity('error_report')
            ->causedBy(auth()->user())
            ->performedOn($errorReport)
            ->log('Error report marked as under review');

        return redirect()->back()->with('success', __('Error report marked as under review.'));
    }

    public function resolveErrorReport(Request $request, \App\Models\ErrorReport $errorReport)
    {
        $this->authorizeErrorReport($errorReport);
        
        abort_if(in_array($errorReport->status, ['resolved', 'dismissed']), 422, 'Cannot modify a resolved or dismissed report.');

        $request->validate([
            'resolution_note' => 'required|string|min:1|max:1000',
        ]);

        $errorReport->update([
            'status'          => 'resolved',
            'resolved_by'     => auth()->id(),
            'resolved_at'     => now(),
            'resolution_note' => $request->resolution_note,
        ]);

        activity('error_report')
            ->causedBy(auth()->user())
            ->performedOn($errorReport)
            ->log('Error report resolved');

        return redirect()->back()->with('success', __('Error report resolved successfully.'));
    }

    public function dismissErrorReport(Request $request, \App\Models\ErrorReport $errorReport)
    {
        $this->authorizeErrorReport($errorReport);
        
        abort_if(in_array($errorReport->status, ['resolved', 'dismissed']), 422, 'Cannot modify a resolved or dismissed report.');

        $request->validate([
            'resolution_note' => 'required|string|min:1|max:1000',
        ]);

        $errorReport->update([
            'status'          => 'dismissed',
            'resolved_by'     => auth()->id(),
            'resolved_at'     => now(),
            'resolution_note' => $request->resolution_note,
        ]);

        activity('error_report')
            ->causedBy(auth()->user())
            ->performedOn($errorReport)
            ->log('Error report dismissed');

        return redirect()->back()->with('success', __('Error report dismissed.'));
    }

    private function authorizeErrorReport(\App\Models\ErrorReport $errorReport): void
    {
        if (auth()->user()->hasRole('super-admin')) {
            return;
        }

        $institution = auth()->user()->institution;
        abort_if(
            !$institution || $errorReport->graduate->institution_id !== $institution->id,
            403,
            'You are not authorized to access this error report.'
        );
    }
}
