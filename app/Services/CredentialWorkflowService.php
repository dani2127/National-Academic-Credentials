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
 *      │                  │                   │  (hei-admin sign-off)      │
 *      ▼                  ▼                   ▼                            ▼
 *  dean_rejected      vp_rejected        hei_rejected / moe_rejected   delivery tracking
 *
 * Every step writes an ApprovalWorkflow entry. Steps that don't match the
 * user's role and the record's current status throw WorkflowException.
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
        // HEI admin signs off a VP-approved record; status stays vp_approved (it is already in the Ministry queue)
        'hei-admin' => [Graduate::STATUS_VP_APPROVED, Graduate::STATUS_VP_APPROVED, ['hei_approved_by', 'hei_approved_at'], 'hei_approved', 'hei'],
    ];

    private const HEI_REJECTIONS = [
        'hei-dean'  => [Graduate::STATUS_PENDING, Graduate::STATUS_DEAN_REJECTED, 'dean_rejected', 'hei_dean'],
        'hei-vp'    => [Graduate::STATUS_DEAN_APPROVED, Graduate::STATUS_VP_REJECTED, 'vp_rejected', 'hei_vp'],
        'hei-admin' => [Graduate::STATUS_VP_APPROVED, Graduate::STATUS_HEI_REJECTED, 'hei_rejected', 'hei'],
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

                // VP approval puts the record in the Ministry queue; the HEI admin sign-off is
                // recorded but not required before the Ministry can act.
                return match ($role) {
                    'hei-dean' => 'Graduate approved by Dean and forwarded to Vice President.',
                    'hei-vp'   => 'Graduate approved by Vice President and forwarded to the Ministry of Education.',
                    default    => 'HEI Admin sign-off recorded. The record is with the Ministry of Education.',
                };
            }
        }

        if ($actor->hasRole('super-admin') && in_array($graduate->status, [Graduate::STATUS_PENDING, Graduate::STATUS_DEAN_APPROVED], true)) {
            DB::transaction(function () use ($graduate, $actor, $remarks) {
                $graduate->update([
                    'status'          => Graduate::STATUS_VP_APPROVED,
                    'hei_approved_by' => $actor->id,
                    'hei_approved_at' => now(),
                    'vp_approved_by'  => $actor->id,
                    'vp_approved_at'  => now(),
                    'remarks'         => $remarks,
                ]);
                $this->log($graduate, $actor, 'hei_approved', 'hei', $remarks);
            });

            return 'Graduate approved and forwarded to Ministry of Education.';
        }

        throw new WorkflowException('You do not have permission to approve at this stage.');
    }

    /**
     * Records waiting for this user's HEI step (Dean: pending; VP: dean-approved; HEI admin:
     * VP-approved and not yet signed off), or null for roles that don't approve.
     * Mirrors heiStepFor(); the caller limits it to an institution.
     */
    public function awaitingApproval(User $actor): ?Builder
    {
        foreach (self::HEI_APPROVALS as $role => [$from, , [$byField]]) {
            if ($actor->hasRole($role)) {
                return Graduate::where('status', $from)->whereNull($byField);
            }
        }

        return null;
    }

    /**
     * The HEI step this user can take on the record right now: 'hei-dean', 'hei-vp',
     * 'hei-admin' (sign-off), 'super-admin' (override), or null. Mirrors heiApprove(),
     * so the record page shows the Approve / Reject panel only to whoever's turn it is.
     */
    public function heiStepFor(Graduate $graduate, User $actor): ?string
    {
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

                return match ($role) {
                    'hei-dean' => 'Graduate record rejected by Dean. Registrar has been notified.',
                    'hei-vp'   => 'Graduate record rejected by Vice President. Registrar has been notified.',
                    default    => 'Graduate record rejected by HEI Admin. Registrar has been notified.',
                };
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
