<?php

namespace App\Http\Controllers\Credential;

use App\Exceptions\WorkflowException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ErrorReport\CloseErrorReportRequest;
use App\Models\ErrorReport;
use App\Services\ErrorReportService;

/**
 * Error report status changes, shared by the HEI and Ministry route groups.
 * ErrorReportPolicy limits HEI admins to reports on their own institution's graduates.
 */
class ErrorReportStatusController extends Controller
{
    public function __construct(private ErrorReportService $reports) {}

    public function markUnderReview(ErrorReport $errorReport)
    {
        $this->authorize('update', $errorReport);

        return $this->run(
            fn () => $this->reports->markUnderReview($errorReport, auth()->user()),
            'Error report marked as under review.'
        );
    }

    public function resolve(CloseErrorReportRequest $request, ErrorReport $errorReport)
    {
        return $this->run(
            fn () => $this->reports->resolve($errorReport, auth()->user(), $request->validated('resolution_note')),
            'Error report resolved successfully.'
        );
    }

    public function dismiss(CloseErrorReportRequest $request, ErrorReport $errorReport)
    {
        return $this->run(
            fn () => $this->reports->dismiss($errorReport, auth()->user(), $request->validated('resolution_note')),
            'Error report dismissed.'
        );
    }

    private function run(callable $action, string $success)
    {
        try {
            $action();
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __($success));
    }
}
