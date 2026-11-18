<?php

namespace App\Services;

use App\Exceptions\WorkflowException;
use App\Models\SubscriptionPayment;
use App\Models\EmployerSubscription;
use App\Support\LocalDay;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(private SubscriptionService $subscriptions) {}

    /**
     * Record proof of a manual payment (bank transfer, Telebirr, CBE Birr or M-Pesa paid
     * outside the app). The Ministry then checks it and approves via verifyPayment().
     * Automated mobile-money payments go through Chapa instead.
     */
    public function processManualPayment(
        SubscriptionPayment $payment,
        UploadedFile $proofFile,
        array $paymentDetails
    ): void {
        // Kept in the database: the free host wipes uploaded files on every restart.
        // payment_proof_path keeps the original name (the Ministry list filters on it).
        $payment->update([
            'payment_proof_path' => $proofFile->getClientOriginalName(),
            'payment_proof_mime' => $proofFile->getMimeType(),
            'payment_proof_data' => base64_encode($proofFile->get()),
            'transaction_id' => $paymentDetails['transaction_id'] ?? $payment->transaction_id,
            'paid_at' => now(),
            'notes' => $paymentDetails['notes'] ?? null,
        ]);

        activity()
            ->performedOn($payment)
            ->withProperties($paymentDetails)
            ->log("Payment proof uploaded ({$payment->payment_method_label})");
    }

    /**
     * Verify and approve a pending payment (Ministry admin action).
     */
    public function verifyPayment(
        SubscriptionPayment $payment,
        int $verifiedBy,
        bool $approved,
        ?string $notes = null
    ): void {
        if ($approved) {
            // Throws WorkflowException if the payment isn't pending any more
            $this->subscriptions->completePayment($payment, $verifiedBy);

            activity()
                ->performedOn($payment)
                ->causedBy($verifiedBy)
                ->withProperties(['notes' => $notes])
                ->log('Payment verified and approved');
        } else {
            DB::transaction(function () use ($payment, $notes) {
                $locked = SubscriptionPayment::lockForUpdate()->findOrFail($payment->id);
                if (!$locked->isPending()) {
                    throw new WorkflowException('This payment has already been processed.');
                }
                $locked->markAsFailed($notes ?? 'Payment verification failed');
            });
            $payment->refresh();

            activity()
                ->performedOn($payment)
                ->causedBy($verifiedBy)
                ->withProperties(['notes' => $notes])
                ->log('Payment rejected');
        }
    }

    /**
     * Process a refund for a payment.
     */
    public function refundPayment(
        SubscriptionPayment $payment,
        string $reason,
        int $processedBy
    ): void {
        DB::transaction(function () use ($payment, $reason) {
            $locked = SubscriptionPayment::lockForUpdate()->findOrFail($payment->id);
            if ($locked->status !== SubscriptionPayment::STATUS_COMPLETED) {
                throw new WorkflowException('Only completed payments can be refunded.');
            }

            $locked->markAsRefunded($reason);

            // Update subscription status if needed
            $subscription = $locked->subscription;
            if ($subscription->status === EmployerSubscription::STATUS_ACTIVE) {
                $subscription->cancel();
            }
        });
        $payment->refresh();

        activity()
            ->performedOn($payment)
            ->causedBy($processedBy)
            ->withProperties(['reason' => $reason])
            ->log('Payment refunded');
    }

    /**
     * Get payment proof file path for download.
     */
    public function getPaymentProofPath(SubscriptionPayment $payment): ?string
    {
        if (!$payment->payment_proof_path) {
            return null;
        }

        if (!Storage::disk('local')->exists($payment->payment_proof_path)) {
            return null;
        }

        return $payment->payment_proof_path;
    }

    /**
     * Download payment proof file.
     */
    public function downloadPaymentProof(SubscriptionPayment $payment)
    {
        $payment->makeVisible('payment_proof_data');

        if ($payment->payment_proof_data) {
            // Only a safe name and type: both come from the uploader
            $mime = in_array($payment->payment_proof_mime, ['application/pdf', 'image/jpeg', 'image/png'], true)
                ? $payment->payment_proof_mime : 'application/octet-stream';
            $name = preg_replace('/[^A-Za-z0-9._-]/', '_', $payment->payment_proof_path ?: 'receipt');

            return response(base64_decode($payment->payment_proof_data), 200, [
                'Content-Type'           => $mime,
                'Content-Disposition'    => 'attachment; filename="'.$name.'"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        // Receipts uploaded before they were kept in the database
        $path = $this->getPaymentProofPath($payment);

        if (!$path) {
            abort(404, 'Payment proof not found');
        }

        return Storage::disk('local')->download($path);
    }

    /**
     * Get pending payments for admin review.
     */
    public function getPendingPayments()
    {
        return SubscriptionPayment::with(['subscription.user.employerProfile', 'subscription.plan'])
            // Every manual method uploads proof for the Ministry to check, not just bank transfer
            ->awaitingVerification()
            // Longest waiting first: paid_at is when the employer sent the receipt
            ->orderByRaw('COALESCE(paid_at, created_at) asc')
            ->paginate(20);
    }

    /**
     * Get payment statistics for analytics.
     */
    public function getPaymentStatistics(int $days = 30): array
    {
        // Aggregated in the database (a few grouped rows) instead of loading every
        // payment in the period into memory. The period is whole Ethiopian days ending today.
        $from = LocalDay::utc(LocalDay::today()->subDays($days - 1));
        $recent = fn () => SubscriptionPayment::where('created_at', '>=', $from);
        $completed = SubscriptionPayment::STATUS_COMPLETED;

        // Money counts when it was paid, not when the payment was started: a payment started
        // 40 days ago and paid yesterday is yesterday's revenue
        $paid = fn () => SubscriptionPayment::where('status', $completed)->whereNotNull('paid_at')->where('paid_at', '>=', $from);

        $byStatus = $recent()
            ->selectRaw('status, COUNT(*) as payments, COALESCE(SUM(amount), 0) as total')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $count = fn (string $status) => (int) ($byStatus[$status]->payments ?? 0);
        $sum   = fn (string $status) => (float) ($byStatus[$status]->total ?? 0);

        return [
            'total_revenue'   => (float) $paid()->sum('amount'),
            'pending_revenue' => $sum(SubscriptionPayment::STATUS_PENDING),
            'completed_count' => $paid()->count(),
            'pending_count'   => $count(SubscriptionPayment::STATUS_PENDING),
            'failed_count'    => $count(SubscriptionPayment::STATUS_FAILED),
            'refunded_amount' => $sum(SubscriptionPayment::STATUS_REFUNDED),
            'by_method' => $recent()
                ->selectRaw('payment_method, COUNT(*) as payments, COALESCE(SUM(CASE WHEN status = ? THEN amount ELSE 0 END), 0) as revenue', [$completed])
                ->groupBy('payment_method')
                ->get()
                ->mapWithKeys(fn ($row) => [$row->payment_method => ['count' => (int) $row->payments, 'amount' => (float) $row->revenue]]),
            'daily_revenue' => $paid()
                ->selectRaw(LocalDay::dateSql('paid_at') . ' as day, SUM(amount) as revenue')
                ->groupBy('day')
                ->pluck('revenue', 'day')
                ->map(fn ($revenue) => (float) $revenue),
        ];
    }

    /**
     * Generate payment instructions for a given method.
     */
    public function getPaymentInstructions(string $paymentMethod): array
    {
        $accounts = config('nacvs.payment_accounts');

        return match($paymentMethod) {
            SubscriptionPayment::METHOD_BANK_TRANSFER => [
                'title' => 'Bank Transfer Instructions',
                'steps' => [
                    'Transfer the amount to:',
                    "Bank: {$accounts['bank_name']}",
                    "Account Name: {$accounts['bank_account_name']}",
                    "Account Number: {$accounts['bank_account']}",
                    "Branch: {$accounts['bank_branch']}",
                    'After payment, upload the bank receipt as proof',
                ],
            ],
            SubscriptionPayment::METHOD_TELEBIRR => [
                'title' => 'TeleBirr Payment Instructions',
                'steps' => [
                    'Open your TeleBirr app',
                    'Select "Pay Merchant"',
                    "Enter merchant code: {$accounts['telebirr_merchant']}",
                    'Enter the payment amount',
                    'Confirm and complete the payment',
                ],
            ],
            SubscriptionPayment::METHOD_CBE_BIRR => [
                'title' => 'CBE Birr Payment Instructions',
                'steps' => [
                    'Open CBE Birr app',
                    'Select "Pay to Merchant"',
                    "Search for \"{$accounts['cbe_birr_merchant']}\"",
                    'Enter payment amount',
                    'Confirm transaction with your PIN',
                ],
            ],
            SubscriptionPayment::METHOD_MPESA => [
                'title' => 'M-Pesa Payment Instructions',
                'steps' => [
                    'Dial *185#',
                    'Select "Pay Bill"',
                    "Enter Business Number: {$accounts['mpesa_business']}",
                    'Enter Account Number: Your Email',
                    'Enter Amount',
                    'Enter M-Pesa PIN and confirm',
                ],
            ],
            SubscriptionPayment::METHOD_CHAPA => [
                'title' => 'Chapa Online Payment',
                'steps' => [
                    'Click "Continue to Chapa" to open the secure Chapa checkout',
                    'Pay with Telebirr, CBE Birr, M-Pesa or card',
                    'You will be returned here and your subscription activates automatically',
                ],
            ],
            default => [
                'title' => 'Payment Instructions',
                'steps' => ['Please contact support for payment instructions.'],
            ],
        };
    }

    /**
     * Validate payment proof file.
     */
    public function validatePaymentProof(UploadedFile $file): array
    {
        $errors = [];

        // Check file size (max 5MB)
        if ($file->getSize() > 5 * 1024 * 1024) {
            $errors[] = 'File size must not exceed 5MB';
        }

        // Check file type
        $allowedMimes = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
        if (!in_array($file->getMimeType(), $allowedMimes)) {
            $errors[] = 'File must be an image (JPEG, PNG) or PDF';
        }

        return $errors;
    }
}
