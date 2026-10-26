<?php

namespace App\Http\Controllers\HEI;

use App\Http\Controllers\Controller;
use App\Models\ErrorReport;

/** Error reports on the signed-in HEI admin's own graduates. Status changes go through Credential\ErrorReportStatusController. */
class ErrorReportController extends Controller
{
    public function index()
    {
        $institution = auth()->user()->institution;

        $reports = $institution
            ? ErrorReport::forHei($institution->id)
                ->with(['graduate.institution', 'reportedBy', 'resolvedBy'])
                ->latest()
                ->paginate(20)
            : collect();

        return view('hei.error-reports.index', compact('reports', 'institution'));
    }

    public function show(ErrorReport $errorReport)
    {
        $this->authorize('view', $errorReport);

        $errorReport->load(['graduate.institution', 'graduate.approvalWorkflows.actor', 'reportedBy', 'resolvedBy']);

        return view('hei.error-reports.show', compact('errorReport'));
    }
}
