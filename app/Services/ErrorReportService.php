<?php

namespace App\Services;

use App\Exceptions\WorkflowException;
use App\Models\ErrorReport;
use App\Models\User;

/**
 * Status changes for graduate error reports, shared by the HEI and Ministry screens.
 *   open ──▶ under_review ──▶ resolved | dismissed   (open may also close directly)
 */
class ErrorReportService
{
    public function markUnderReview(ErrorReport $report, User $actor): void
    {
        $this->ensureOpen($report);

        $report->update(['status' => ErrorReport::STATUS_UNDER_REVIEW]);
        $this->log($report, $actor, 'Error report marked as under review');
    }

    public function resolve(ErrorReport $report, User $actor, string $note): void
    {
        $this->close($report, $actor, ErrorReport::STATUS_RESOLVED, $note);
        $this->log($report, $actor, 'Error report resolved');
    }

    public function dismiss(ErrorReport $report, User $actor, string $note): void
    {
        $this->close($report, $actor, ErrorReport::STATUS_DISMISSED, $note);
        $this->log($report, $actor, 'Error report dismissed');
    }

    private function close(ErrorReport $report, User $actor, string $status, string $note): void
    {
        $this->ensureOpen($report);

        $report->update([
            'status'          => $status,
            'resolved_by'     => $actor->id,
            'resolved_at'     => now(),
            'resolution_note' => $note,
        ]);
    }

    private function ensureOpen(ErrorReport $report): void
    {
        if ($report->isClosed()) {
            throw new WorkflowException('Cannot modify a resolved or dismissed report.');
        }
    }

    private function log(ErrorReport $report, User $actor, string $message): void
    {
        activity('error_report')->causedBy($actor)->performedOn($report)->log($message);
    }
}
