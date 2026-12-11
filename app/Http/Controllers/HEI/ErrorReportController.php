<?php

namespace App\Http\Controllers\HEI;

use App\Exceptions\WorkflowException;
use App\Http\Controllers\Controller;
use App\Models\ErrorReport;
use App\Models\GraduateCorrection;
use App\Services\CorrectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Graduate error reports for the registrar and HEI Admin of the graduate's own university:
 * check the report, then accept and correct the record, or dismiss it (CorrectionService).
 */
class ErrorReportController extends Controller
{
    public function __construct(private CorrectionService $corrections) {}

    public function index()
    {
        $institution = auth()->user()->institution;

        $reports = $institution
            ? ErrorReport::forHei($institution->id)
                ->with(['graduate.institution', 'reportedBy', 'resolvedBy', 'correction'])
                // Reports waiting for someone come first
                ->orderByRaw("case when status in ('open', 'under_review') then 0 else 1 end")
                ->latest()
                ->paginate(20)
            : collect();

        return view('hei.error-reports.index', compact('reports', 'institution'));
    }

    public function show(ErrorReport $errorReport)
    {
        $this->authorize('view', $errorReport);

        $errorReport->load(['graduate.institution', 'graduate.approvalWorkflows.actor', 'reportedBy', 'resolvedBy', 'correction.requestedBy']);

        return view('hei.error-reports.show', [
            'errorReport' => $errorReport,
            'fields' => GraduateCorrection::fields(),
            'currentValue' => fn (string $field) => GraduateCorrection::valueOf($errorReport->graduate, $field),
        ]);
    }

    public function markUnderReview(ErrorReport $errorReport): RedirectResponse
    {
        $this->authorize('update', $errorReport);
        abort_unless($errorReport->status === ErrorReport::STATUS_OPEN, 404);

        $errorReport->update(['status' => ErrorReport::STATUS_UNDER_REVIEW]);
        activity('error_report')->causedBy(auth()->user())->performedOn($errorReport)->log('Error report marked as under review');

        return back()->with('success', __('Marked as under review.'));
    }

    /** The report is right: correct the record (CorrectionService decides who must approve). */
    public function correct(Request $request, ErrorReport $errorReport): RedirectResponse
    {
        $this->authorize('update', $errorReport);

        $field = $request->validate(['field' => ['required', Rule::in(array_keys(GraduateCorrection::fields()))]])['field'];
        $data = $request->validate([
            'new_value' => GraduateCorrection::valueRules($field),
            'reason' => ['required', 'string', 'max:500'],
        ], [], ['new_value' => __('correct value'), 'reason' => __('how you checked it')]);

        try {
            $message = $this->corrections->accept($errorReport, $request->user(), $field, (string) $data['new_value'], $data['reason']);
        } catch (WorkflowException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }

    /** The record was already right: close the report and tell the graduate why. */
    public function dismiss(Request $request, ErrorReport $errorReport): RedirectResponse
    {
        $this->authorize('update', $errorReport);
        $note = $request->validate(['resolution_note' => ['required', 'string', 'max:1000']])['resolution_note'];

        try {
            $this->corrections->dismiss($errorReport, $request->user(), $note);
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Report dismissed. The graduate was told why.'));
    }
}
