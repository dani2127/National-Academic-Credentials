<?php

namespace App\Services;

use App\Exceptions\WorkflowException;
use App\Mail\CertificateIssued;
use App\Models\ApprovalWorkflow;
use App\Models\Graduate;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * The single place that changes a credential's status.
 *
 *   pending ──dean──▶ dean_approved ──vp──▶ vp_approved ──ministry──▶ moe_approved ──▶ revoked
 *      │                  │                   │                            │
 *      ▼                  ▼                   ▼                            ▼
 *  dean_rejected      vp_rejected         moe_rejected               delivery tracking
 *
 * The HEI admin manages the university (staff, programs, records) but does not approve;
 * hei_rejected is only set by a super-admin override.
 *
 * Every step writes an ApprovalWorkflow entry. Steps that don't match the
 * user's role and the record's current status throw WorkflowException.
 *
 * Separation of duties (approvalBlockReason): whoever entered a record cannot approve it,
 * the Dean and Vice President steps need two different people, a newly invited staff
 * account waits a while before approving, and nobody who took part in the university's
 * steps can give the Ministry approval.
 */
class CredentialWorkflowService
{
    /**
     * HEI approval steps: role => [required status, new status, approver fields, workflow action, stage].
     * Order matters when a user holds several roles.
     */
    private const HEI_APPROVALS = [
        'hei-dean'  => [Graduate::STATUS_PENDING, Graduate::STATUS_DEAN_APPROVED, ['dean_approved_by', 'dean_approved_at'], 'dean_approved', 'hei_dean'],
        'hei-vp'    => [Graduate::STATUS_DEAN_APPROVED, Graduate::STATUS_VP_APPROVED, ['vp_approved_by', 'vp_approved_at'], 'vp_approved', 'hei_vp'],
    ];

    private const HEI_REJECTIONS = [
        'hei-dean'  => [Graduate::STATUS_PENDING, Graduate::STATUS_DEAN_REJECTED, 'dean_rejected', 'hei_dean'],
        'hei-vp'    => [Graduate::STATUS_DEAN_APPROVED, Graduate::STATUS_VP_REJECTED, 'vp_rejected', 'hei_vp'],
    ];

    /** Statuses a super-admin may push through or reject on the HEI side. */
    private const OVERRIDABLE = [Graduate::STATUS_PENDING, Graduate::STATUS_DEAN_APPROVED, Graduate::STATUS_VP_APPROVED];

    private const DELIVERY_FIELDS = [
        'dispatch' => ['certificate_dispatched_at', 'certificate_dispatched', 'Certificate marked as dispatched'],
        'deliver'  => ['certificate_delivered_at', 'certificate_delivered', 'Certificate marked as delivered'],
        'return'   => ['certificate_returned_at', 'certificate_returned', 'Certificate marked as returned'],
    ];

    public function __construct(
        private CertificateNumberService $certService,
        private QrCodeService $qrCodeService,
        private PdfService $pdfService,
    ) {}

    public function submit(Graduate $graduate, User $actor): void
    {
        $this->log($graduate, $actor, 'submitted', 'hei');
    }

    /**
     * A rejected record that has been corrected goes back to the Dean and through every step
     * again; earlier approvals no longer count because the data changed.
     */
    public function resubmit(Graduate $graduate, User $actor): void
    {
        if (!in_array($graduate->status, Graduate::REJECTED_STATUSES, true)) {
            return;
        }

        DB::transaction(function () use ($graduate, $actor) {
            $graduate->update([
                'status' => Graduate::STATUS_PENDING,
                'dean_approved_by' => null, 'dean_approved_at' => null,
                'vp_approved_by' => null, 'vp_approved_at' => null,
                'hei_approved_by' => null, 'hei_approved_at' => null,
            ]);
            $this->log($graduate, $actor, 'resubmitted', 'hei');
        });
    }

    /**
     * Dean / VP / HEI-admin approval. Returns a message describing what happened.
     */
    public function heiApprove(Graduate $graduate, User $actor, ?string $remarks = null): string
    {
        foreach (self::HEI_APPROVALS as $role => [$from, $to, [$byField, $atField], $action, $stage]) {
            if ($actor->hasRole($role) && $graduate->status === $from && !$graduate->{$byField}) {
                if ($reason = $this->approvalBlockReason($graduate, $actor, $role)) {
                    throw new WorkflowException($reason);
                }

                DB::transaction(function () use ($graduate, $actor, $remarks, $to, $byField, $atField, $action, $stage) {
                    $graduate->update([
                        'status'  => $to,
                        $byField  => $actor->id,
                        $atField  => now(),
                        // A step without a remark keeps the previous one (each step's remark is
                        // also kept in the workflow history)
                        'remarks' => filled($remarks) ? $remarks : $graduate->remarks,
                    ]);
                    $this->log($graduate, $actor, $action, $stage, $remarks);
                });

                // VP approval puts the record in the Ministry queue
                return $role === 'hei-dean'
                    ? 'Graduate approved by Dean and forwarded to Vice President.'
                    : 'Graduate approved by Vice President and forwarded to the Ministry of Education.';
            }
        }

        if ($actor->hasRole('super-admin') && in_array($graduate->status, [Graduate::STATUS_PENDING, Graduate::STATUS_DEAN_APPROVED], true)) {
            if ($reason = $this->approvalBlockReason($graduate, $actor, 'super-admin')) {
                throw new WorkflowException($reason);
            }

            DB::transaction(function () use ($graduate, $actor, $remarks) {
                $graduate->update([
                    'status'         => Graduate::STATUS_VP_APPROVED,
                    'vp_approved_by' => $actor->id,
                    'vp_approved_at' => now(),
                    'remarks'        => $remarks,
                ]);
                $this->log($graduate, $actor, 'vp_approved', 'hei', $remarks);
            });

            return 'Graduate approved and forwarded to Ministry of Education.';
        }

        throw new WorkflowException('You do not have permission to approve at this stage.');
    }

    /**
     * Records waiting for this user's HEI step (Dean: pending; VP: dean-approved), or null
     * for roles that don't approve.
     * Mirrors heiStepFor(); the caller limits it to an institution.
     */
    public function awaitingApproval(User $actor): ?Builder
    {
        foreach (self::HEI_APPROVALS as $role => [$from, , [$byField]]) {
            if ($actor->hasRole($role)) {
                return Graduate::where('status', $from)->whereNull($byField)
                    // Records this person entered, or already approved as Dean, are someone else's
                    ->where(fn ($q) => $q->whereNull('submitted_by')->orWhere('submitted_by', '!=', $actor->id))
                    ->where(fn ($q) => $q->whereNull('dean_approved_by')->orWhere('dean_approved_by', '!=', $actor->id));
            }
        }

        return null;
    }

    /**
     * Why this person may not approve the record at this step, or null when they may.
     * $role is the step: 'hei-dean', 'hei-vp', 'super-admin' (override) or 'ministry'.
     */
    public function approvalBlockReason(Graduate $graduate, User $actor, string $role): ?string
    {
        if (self::same($graduate->submitted_by, $actor->id)) {
            return __('You entered this record, so someone else must approve it.');
        }

        if ($role === 'ministry') {
            if (self::same($graduate->dean_approved_by, $actor->id) || self::same($graduate->vp_approved_by, $actor->id)) {
                return __('You approved this record at the university, so another Ministry officer must give the final approval.');
            }

            return null;
        }

        if ($role !== 'hei-dean' && self::same($graduate->dean_approved_by, $actor->id)) {
            return __('You approved this record as Dean, so a different person must approve it as Vice President.');
        }

        if ($until = $this->newStaffWaitUntil($actor)) {
            return __('New staff accounts can approve records from :time.', ['time' => $until->timezone(config('nacvs.timezone'))->format('d M Y, H:i')]);
        }

        return null;
    }

    /** Two user ids (database values may come back as strings) refer to the same person. */
    private static function same(mixed $userId, int $actorId): bool
    {
        return $userId !== null && (int) $userId === $actorId;
    }

    /**
     * When a newly invited staff account may start approving, or null when it already may.
     * Only accounts created by invitation wait; the clock starts when they set their password.
     */
    public function newStaffWaitUntil(User $actor): ?\Illuminate\Support\Carbon
    {
        $hours = (int) config('nacvs.new_staff_wait_hours');
        if ($hours <= 0 || $actor->invited_by === null || $actor->email_verified_at === null) {
            return null;
        }

        $until = $actor->email_verified_at->copy()->addHours($hours);

        return $until->isFuture() ? $until : null;
    }

    /**
     * When it is this user's turn on the record but a separation rule stops them: the reason,
     * for the record page. Null otherwise.
     */
    public function heiStepBlockedReason(Graduate $graduate, User $actor): ?string
    {
        foreach (self::HEI_APPROVALS as $role => [$from, , [$byField]]) {
            if ($actor->hasRole($role) && $graduate->status === $from && !$graduate->{$byField}) {
                return $this->approvalBlockReason($graduate, $actor, $role);
            }
        }

        if ($actor->hasRole('super-admin') && in_array($graduate->status, self::OVERRIDABLE, true)) {
            return $this->approvalBlockReason($graduate, $actor, 'super-admin');
        }

        return null;
    }

    /**
     * The HEI step this user can take on the record right now: 'hei-dean', 'hei-vp',
     * 'super-admin' (override), or null. Mirrors heiApprove(),
     * so the record page shows the Approve / Reject panel only to whoever's turn it is.
     */
    public function heiStepFor(Graduate $graduate, User $actor): ?string
    {
        if ($this->heiStepBlockedReason($graduate, $actor)) {
            return null;
        }

        foreach (self::HEI_APPROVALS as $role => [$from, , [$byField]]) {
            if ($actor->hasRole($role) && $graduate->status === $from && !$graduate->{$byField}) {
                return $role;
            }
        }

        if ($actor->hasRole('super-admin') && in_array($graduate->status, self::OVERRIDABLE, true)) {
            return 'super-admin';
        }

        return null;
    }

    public function heiReject(Graduate $graduate, User $actor, string $remarks): string
    {
        foreach (self::HEI_REJECTIONS as $role => [$from, $to, $action, $stage]) {
            if ($actor->hasRole($role) && $graduate->status === $from) {
                $this->transition($graduate, $actor, $to, $action, $stage, $remarks);

                return $role === 'hei-dean'
                    ? 'Graduate record rejected by Dean. Registrar has been notified.'
                    : 'Graduate record rejected by Vice President. Registrar has been notified.';
            }
        }

        // Only a super-admin may override, and never on a record past the HEI stages
        if ($actor->hasRole('super-admin') && in_array($graduate->status, self::OVERRIDABLE, true)) {
            $this->transition($graduate, $actor, Graduate::STATUS_HEI_REJECTED, 'hei_rejected', 'hei', $remarks);

            return 'Graduate record rejected. Registrar has been notified.';
        }

        throw new WorkflowException('You do not have permission to reject at this stage.');
    }

    /**
     * Final Ministry approval: issues certificate number, QR code and PDF, then emails the graduate.
     * Runs in a transaction so a failure (e.g. PDF rendering) leaves the record untouched.
     */
    public function ministryApprove(Graduate $graduate, User $actor, ?string $remarks = null): string
    {
        // Also stops a re-approval from issuing a new certificate number
        $this->requireStatus($graduate, Graduate::STATUS_VP_APPROVED, 'Only credentials approved by the institution can be approved by the Ministry.');

        if ($reason = $this->approvalBlockReason($graduate, $actor, 'ministry')) {
            throw new WorkflowException($reason);
        }

        $createdFiles = [];

        try {
            DB::transaction(function () use ($graduate, $actor, $remarks, &$createdFiles) {
                $graduate->update([
                    'certificate_number' => $this->certService->generate($graduate),
                    'status'             => Graduate::STATUS_MOE_APPROVED,
                    'moe_approved_by'    => $actor->id,
                    'moe_approved_at'    => now(),
                    'remarks'            => $remarks,
                ]);

                // The QR code and PDF show only an approved credential, so they come after the
                // status change; a rendering failure rolls the whole approval back
                $graduate->update(['qr_code_path' => $createdFiles[] = $this->qrCodeService->generate($graduate)]);
                $graduate->update(['pdf_path' => $createdFiles[] = $this->pdfService->generateCertificate($graduate)]);

                $this->log($graduate, $actor, 'moe_approved', 'moe', $remarks);
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete(array_filter($createdFiles));
            $graduate->refresh();
            throw $e;
        }

        $this->sendCertificate($graduate);

        return "Credential for {$graduate->full_name} approved. Certificate: {$graduate->certificate_number}";
    }

    public function ministryReject(Graduate $graduate, User $actor, string $remarks): void
    {
        // An issued credential is withdrawn with revoke, not reject
        $this->requireStatus($graduate, Graduate::STATUS_VP_APPROVED, 'Only credentials awaiting Ministry review can be rejected.');
        $this->transition($graduate, $actor, Graduate::STATUS_MOE_REJECTED, 'moe_rejected', 'moe', $remarks);
    }

    public function revoke(Graduate $graduate, User $actor, string $remarks): void
    {
        $this->requireStatus($graduate, Graduate::STATUS_MOE_APPROVED, 'Only issued credentials can be revoked.');
        $this->transition($graduate, $actor, Graduate::STATUS_REVOKED, 'revoked', 'moe', $remarks);
    }

    /**
     * Physical certificate delivery: dispatch, then deliver or return.
     */
    public function recordDelivery(Graduate $graduate, User $actor, string $step): string
    {
        [$field, $action, $message] = self::DELIVERY_FIELDS[$step]
            ?? throw new WorkflowException('Unknown delivery step.');

        $this->requireStatus($graduate, Graduate::STATUS_MOE_APPROVED, 'Credential must be approved before delivery tracking');

        $error = match (true) {
            $step === 'dispatch' && $graduate->certificate_dispatched_at !== null => 'Already dispatched',
            $step !== 'dispatch' && $graduate->certificate_dispatched_at === null => 'Certificate must be dispatched first',
            $step === 'deliver' && $graduate->certificate_delivered_at !== null   => 'Already delivered',
            $step === 'return' && $graduate->certificate_delivered_at !== null    => 'Cannot mark as returned if already delivered',
            $step === 'return' && $graduate->certificate_returned_at !== null     => 'Already returned',
            default => null,
        };

        if ($error) {
            throw new WorkflowException($error);
        }

        DB::transaction(function () use ($graduate, $actor, $field, $action) {
            $graduate->update([$field => now()]);
            $this->log($graduate, $actor, $action, 'delivery');
        });

        activity('credential')->causedBy($actor)->performedOn($graduate)
            ->withProperties(['field' => $field])
            ->log($message);

        return $message;
    }

    private function transition(Graduate $graduate, User $actor, string $to, string $action, string $stage, ?string $remarks): void
    {
        DB::transaction(function () use ($graduate, $actor, $to, $action, $stage, $remarks) {
            $graduate->update(['status' => $to, 'remarks' => $remarks]);
            $this->log($graduate, $actor, $action, $stage, $remarks);
        });
    }

    private function requireStatus(Graduate $graduate, string $status, string $message): void
    {
        if ($graduate->status !== $status) {
            throw new WorkflowException($message);
        }
    }

    private function log(Graduate $graduate, User $actor, string $action, string $stage, ?string $remarks = null): void
    {
        ApprovalWorkflow::create([
            'graduate_id' => $graduate->id,
            'actor_id'    => $actor->id,
            'action'      => $action,
            'stage'       => $stage,
            'remarks'     => $remarks,
            'ip_address'  => request()?->ip(),
        ]);
    }

    private function sendCertificate(Graduate $graduate): void
    {
        if (filter_var($graduate->email, FILTER_VALIDATE_EMAIL)) {
            Mail::to($graduate->email)->queue(new CertificateIssued($graduate->fresh(['institution'])));
            $graduate->update(['certificate_emailed_at' => now()]);
            return;
        }

        Log::warning('Approved credential has no deliverable graduate email.', [
            'graduate_id'        => $graduate->id,
            'certificate_number' => $graduate->certificate_number,
        ]);
    }
}
