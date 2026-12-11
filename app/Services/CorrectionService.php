<?php

namespace App\Services;

use App\Exceptions\WorkflowException;
use App\Models\ApprovalWorkflow;
use App\Models\ErrorReport;
use App\Models\Graduate;
use App\Models\GraduateCorrection;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Turning a graduate's error report into a fix.
 *
 *  Report ─▶ registrar / HEI Admin checks it
 *     ├─ Dismiss: the graduate is told why.
 *     └─ Accept and correct:
 *          · record not approved yet (pending or rejected): fixed now, the normal approval follows;
 *          · approved by the Dean or VP but not issued: fixed now and sent back to the Dean;
 *          · issued: a correction waits for the Dean, then the VP, then the Ministry
 *            (different people at each step), then the record is fixed, the certificate
 *            is made again with the same number, and the graduate is told.
 */
class CorrectionService
{
    public function __construct(private PdfService $pdf, private QrCodeService $qr) {}

    /** Returns a message saying what happened. */
    public function accept(ErrorReport $report, User $actor, string $field, string $newValue, string $reason): string
    {
        $this->ensureOpen($report);
        $graduate = $report->graduate;
        $old = GraduateCorrection::valueOf($graduate, $field);

        if ($old !== null && $this->normalise($field, $old) === $this->normalise($field, $newValue)) {
            throw new WorkflowException(__('The record already shows this value. Dismiss the report if nothing needs to change.'));
        }

        return match (true) {
            $graduate->status === Graduate::STATUS_REVOKED
                => throw new WorkflowException(__('This credential was revoked, so it cannot be corrected.')),

            $graduate->status === Graduate::STATUS_PENDING, in_array($graduate->status, Graduate::REJECTED_STATUSES, true)
                => $this->fixNow($report, $actor, $field, $old, $newValue, $reason, false),

            in_array($graduate->status, [Graduate::STATUS_DEAN_APPROVED, Graduate::STATUS_VP_APPROVED], true)
                => $this->fixNow($report, $actor, $field, $old, $newValue, $reason, true),

            default => $this->request($report, $actor, $field, $old, $newValue, $reason),
        };
    }

    public function dismiss(ErrorReport $report, User $actor, string $note): void
    {
        $this->ensureOpen($report);
        $this->close($report, $actor, ErrorReport::STATUS_DISMISSED, $note);
        activity('error_report')->causedBy($actor)->performedOn($report)->log('Error report dismissed');

        $this->tellGraduate($report->graduate, __('NACVS: your error report was reviewed'), __(
            'Your university reviewed your report about ":field" and did not change your record. Their reason: :note',
            ['field' => __($report->field_label), 'note' => $note]
        ));
    }

    /** The Dean, the VP or the Ministry approves their step; the Ministry's step applies it. */
    public function approve(GraduateCorrection $correction, User $actor): string
    {
        $this->ensureCanDecide($correction, $actor);

        [$next, $byField, $atField] = match ($correction->status) {
            GraduateCorrection::AWAITING_DEAN => [GraduateCorrection::AWAITING_VP, 'dean_approved_by', 'dean_approved_at'],
            GraduateCorrection::AWAITING_VP => [GraduateCorrection::AWAITING_MINISTRY, 'vp_approved_by', 'vp_approved_at'],
            GraduateCorrection::AWAITING_MINISTRY => [GraduateCorrection::APPLIED, 'moe_approved_by', 'moe_approved_at'],
        };

        if ($next !== GraduateCorrection::APPLIED) {
            $correction->forceFill(['status' => $next, $byField => $actor->id, $atField => now()])->save();
            activity('credential')->causedBy($actor)->performedOn($correction->graduate)
                ->withProperties(['correction_id' => $correction->id])->log('Correction approved: '.$correction->status_label);

            return $next === GraduateCorrection::AWAITING_VP
                ? __('Approved. The correction now goes to the Vice President.')
                : __('Approved. The correction now goes to the Ministry.');
        }

        $graduate = $correction->graduate;
        $previousPdf = $graduate->pdf_path ? \Illuminate\Support\Facades\Storage::disk('local')->get($graduate->pdf_path) : null;

        try {
            DB::transaction(function () use ($correction, $actor, $graduate) {
                $correction->forceFill(['status' => GraduateCorrection::APPLIED, 'moe_approved_by' => $actor->id, 'moe_approved_at' => now()])->save();
                $this->apply($graduate, $correction->field, $correction->new_value);
                $graduate->forceFill(['corrected_at' => now()])->save();

                // Same certificate number, so the QR code and old links keep working;
                // the PDF is made again with the corrected data
                $graduate->update([
                    'qr_code_path' => $this->qr->generate($graduate),
                    'pdf_path' => $this->pdf->generateCertificate($graduate),
                ]);

                $this->logWorkflow($graduate, $actor, 'moe', $correction);

                if ($correction->errorReport && ! $correction->errorReport->isClosed()) {
                    $this->close($correction->errorReport, $actor, ErrorReport::STATUS_RESOLVED, $this->fixedNote($correction));
                }
            });
        } catch (\Throwable $e) {
            // Put the previous certificate back if the new one was half written
            if ($previousPdf !== null && $graduate->pdf_path) {
                \Illuminate\Support\Facades\Storage::disk('local')->put($graduate->pdf_path, $previousPdf);
            }
            throw $e;
        }

        $this->tellGraduate($graduate, __('NACVS: your credential was corrected'), __(
            'Your credential was corrected: :field is now ":value". The Dean, the Vice President and the Ministry approved the change. Your certificate number stays the same; download the updated certificate from your NACVS dashboard.',
            ['field' => $correction->field_label, 'value' => $correction->new_value]
        ));

        return __('Correction approved. The record is fixed, the certificate was made again and the graduate was told.');
    }

    public function reject(GraduateCorrection $correction, User $actor, string $note): void
    {
        $this->ensureCanDecide($correction, $actor);

        DB::transaction(function () use ($correction, $actor, $note) {
            $correction->forceFill([
                'status' => GraduateCorrection::REJECTED, 'rejected_by' => $actor->id, 'rejected_at' => now(), 'rejection_note' => $note,
            ])->save();

            if ($correction->errorReport && ! $correction->errorReport->isClosed()) {
                $this->close($correction->errorReport, $actor, ErrorReport::STATUS_DISMISSED,
                    __('The correction was not approved: :note', ['note' => $note]));
            }
        });

        activity('credential')->causedBy($actor)->performedOn($correction->graduate)
            ->withProperties(['correction_id' => $correction->id, 'note' => $note])->log('Correction not approved');

        $this->tellGraduate($correction->graduate, __('NACVS: your error report was reviewed'), __(
            'The correction to ":field" on your credential was not approved, so your record stays as it is. Reason: :note',
            ['field' => $correction->field_label, 'note' => $note]
        ));
    }

    /**
     * Who may decide this step: the step's role, at the graduate's university for the Dean
     * and VP, and never someone who already took part in this correction.
     */
    public function blockReason(GraduateCorrection $correction, User $actor): ?string
    {
        if (! $correction->isPending()) {
            return __('This correction was already decided.');
        }

        $role = GraduateCorrection::STEP_ROLES[$correction->status];
        $isMinistryStep = $role === 'ministry-admin';
        $allowed = $actor->hasRole($role)
            || ($actor->hasRole('super-admin') && ! $isMinistryStep);
        if (! $allowed || (! $isMinistryStep && ! $actor->hasRole('super-admin') && ! $actor->belongsToInstitution($correction->graduate->institution_id))) {
            return __('This step is for the :role.', ['role' => $correction->status_label]);
        }

        $involved = array_filter([$correction->requested_by, $correction->dean_approved_by, $correction->vp_approved_by]);
        if (in_array($actor->id, $involved, true)) {
            return __('You already took part in this correction, so someone else must decide this step.');
        }

        return null;
    }

    private function ensureCanDecide(GraduateCorrection $correction, User $actor): void
    {
        if ($reason = $this->blockReason($correction, $actor)) {
            throw new WorkflowException($reason);
        }
    }

    /** Fix a record that is not issued yet. Approved steps are cleared, so the Dean checks it again. */
    private function fixNow(ErrorReport $report, User $actor, string $field, ?string $old, string $new, string $reason, bool $backToDean): string
    {
        $graduate = $report->graduate;

        DB::transaction(function () use ($report, $actor, $field, $old, $new, $reason, $backToDean, $graduate) {
            $correction = GraduateCorrection::create([
                'graduate_id' => $graduate->id, 'error_report_id' => $report->id, 'field' => $field,
                'old_value' => $old, 'new_value' => $new, 'reason' => $reason,
                'status' => GraduateCorrection::APPLIED, 'requested_by' => $actor->id,
            ]);
            $this->apply($graduate, $field, $new);

            if ($backToDean) {
                $graduate->update([
                    'status' => Graduate::STATUS_PENDING,
                    'dean_approved_by' => null, 'dean_approved_at' => null,
                    'vp_approved_by' => null, 'vp_approved_at' => null,
                    'hei_approved_by' => null, 'hei_approved_at' => null,
                ]);
            }

            $this->logWorkflow($graduate, $actor, 'hei', $correction);
            $this->close($report, $actor, ErrorReport::STATUS_RESOLVED, $this->fixedNote($correction));
        });

        $this->tellGraduate($graduate, __('NACVS: your error report was fixed'), __(
            'Your university corrected ":field" on your record to ":value". Your credential continues through the normal approval steps.',
            ['field' => GraduateCorrection::fields()[$field] ?? $field, 'value' => $new]
        ));

        return $backToDean
            ? __('The record is corrected and goes back to the Dean, because the Dean and VP must check the changed data again.')
            : __('The record is corrected. It continues through the normal approval steps.');
    }

    /** An issued credential: the correction waits for the Dean, the VP and the Ministry. */
    private function request(ErrorReport $report, User $actor, string $field, ?string $old, string $new, string $reason): string
    {
        if ($report->graduate->corrections()->pending()->exists()) {
            throw new WorkflowException(__('A correction for this graduate is already waiting for approval. Wait until it is decided.'));
        }

        DB::transaction(function () use ($report, $actor, $field, $old, $new, $reason) {
            GraduateCorrection::create([
                'graduate_id' => $report->graduate_id, 'error_report_id' => $report->id, 'field' => $field,
                'old_value' => $old, 'new_value' => $new, 'reason' => $reason,
                'status' => GraduateCorrection::AWAITING_DEAN, 'requested_by' => $actor->id,
            ]);
            $report->update(['status' => ErrorReport::STATUS_UNDER_REVIEW]);
        });

        activity('error_report')->causedBy($actor)->performedOn($report)->log('Correction sent for approval');

        return __('The correction was sent to the Dean. After the Dean, the Vice President and the Ministry approve it, the certificate is made again.');
    }

    private function apply(Graduate $graduate, string $field, string $value): void
    {
        $graduate->forceFill([$field => match ($field) {
            'graduation_year' => (int) $value,
            'cgpa' => round((float) $value, 2),
            default => trim($value),
        }])->save();
    }

    private function normalise(string $field, string $value): string
    {
        return match ($field) {
            'cgpa' => number_format((float) $value, 2),
            'date_of_birth', 'graduation_date' => rescue(fn () => \Illuminate\Support\Carbon::parse($value)->format('Y-m-d'), $value, false),
            default => mb_strtolower(trim($value)),
        };
    }

    private function close(ErrorReport $report, User $actor, string $status, string $note): void
    {
        $report->update(['status' => $status, 'resolved_by' => $actor->id, 'resolved_at' => now(), 'resolution_note' => $note]);
    }

    private function ensureOpen(ErrorReport $report): void
    {
        if ($report->isClosed()) {
            throw new WorkflowException(__('This report is already closed.'));
        }
    }

    private function fixedNote(GraduateCorrection $correction): string
    {
        return __(':field corrected from ":old" to ":new". :reason', [
            'field' => $correction->field_label, 'old' => $correction->old_value ?? '-', 'new' => $correction->new_value, 'reason' => $correction->reason,
        ]);
    }

    private function logWorkflow(Graduate $graduate, User $actor, string $stage, GraduateCorrection $correction): void
    {
        ApprovalWorkflow::create([
            'graduate_id' => $graduate->id,
            'actor_id' => $actor->id,
            'action' => 'corrected',
            'stage' => $stage,
            'remarks' => $this->fixedNote($correction),
            'snapshot' => ['field' => $correction->field, 'old' => $correction->old_value, 'new' => $correction->new_value, 'correction_id' => $correction->id],
            'ip_address' => request()?->ip(),
        ]);
    }

    private function tellGraduate(Graduate $graduate, string $subject, string $text): void
    {
        $to = $graduate->user?->email ?? $graduate->email;
        if (filter_var($to, FILTER_VALIDATE_EMAIL)) {
            rescue(fn () => Mail::raw($text, fn ($m) => $m->to($to)->subject($subject)), report: true);
        }
    }
}
