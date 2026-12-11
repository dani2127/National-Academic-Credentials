<?php

namespace App\Http\Controllers\Ministry;

use App\Http\Controllers\Controller;
use App\Models\ErrorReport;

/** Ministry view of all error reports. Status changes go through Credential\ErrorReportStatusController. */
class ErrorReportController extends Controller
{
    public function index()
    {
        $reports = ErrorReport::with(['graduate.institution', 'reportedBy', 'resolvedBy'])
            ->latest()
            ->paginate(20);

        return view('ministry.error-reports.index', compact('reports'));
    }

    public function show(ErrorReport $errorReport)
    {
        $this->authorize('view', $errorReport);

        $errorReport->load(['graduate.institution', 'graduate.approvalWorkflows.actor', 'reportedBy', 'resolvedBy', 'correction']);

        return view('ministry.error-reports.show', compact('errorReport'));
    }
}
