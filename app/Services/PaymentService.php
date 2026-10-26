<?php

namespace App\Services;

use App\Models\SubscriptionPayment;
use App\Models\EmployerSubscription;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PaymentService
{
    /**
     * Process a bank transfer payment with proof upload.
     */
    public function processBankTransferPayment(
        SubscriptionPayment $payment,
        UploadedFile $proofFile,
        array $paymentDetails
    ): void {
        // Store payment proof
        $path = $proofFile->store('payment-proofs', 'private');

        // Update payment record
        $payment->update([
            'payment_proof_path' => $path,
            'transaction_id' => $paymentDetails['transaction_id'] ?? $payment->transaction_id,
            'paid_at' => now(),
            'notes' => $paymentDetails['notes'] ?? null,
        ]);

        activity()
            ->performedOn($payment)
            ->withProperties($paymentDetails)
            ->log('Bank transfer payment proof uploaded');
    }

    /**
     * Process TeleBirr payment.
     */
    public function processTeleBirrPayment(
        SubscriptionPayment $payment,
        array $teleBirrResponse
    ): void {
        // In production, this would integrate with TeleBirr API
        // For now, we'll simulate the process
        
        $payment->update([
            'gateway_response' => json_encode($teleBirrResponse),
            'transaction_id' => $teleBirrResponse['transaction_id'] ?? $payment->transaction_id,
            'paid_at' => now(),
            'status' => $teleBirrResponse['status'] === 'success' 
                ? SubscriptionPayment::STATUS_COMPLETED 
                : SubscriptionPayment::STATUS_PENDING,
        ]);

        activity()
            ->performedOn($payment)
            ->withProperties($teleBirrResponse)
            ->log('TeleBirr payment processed');
    }

    /**
     * Process CBE Birr payment.
     */
    public function processCbeBirrPayment(
        SubscriptionPayment $payment,
        array $cbeBirrResponse
    ): void {
        // In production, this would integrate with CBE Birr API
        
        $payment->update([
            'gateway_response' => json_encode($cbeBirrResponse),
            'transaction_id' => $cbeBirrResponse['transaction_id'] ?? $payment->transaction_id,
            'paid_at' => now(),
            'status' => $cbeBirrResponse['status'] === 'success' 
                ? SubscriptionPayment::STATUS_COMPLETED 
                : SubscriptionPayment::STATUS_PENDING,
        ]);

        activity()
            ->performedOn($payment)
            ->withProperties($cbeBirrResponse)
            ->log('CBE Birr payment processed');
    }

    /**
     * Process M-Pesa payment.
     */
    public function processMpesaPayment(
        SubscriptionPayment $payment,
        array $mpesaResponse
    ): void {
        // In production, this would integrate with M-Pesa API
        
        $payment->update([
            'gateway_response' => json_encode($mpesaResponse),
            'transaction_id' => $mpesaResponse['transaction_id'] ?? $payment->transaction_id,
            'paid_at' => now(),
            'status' => $mpesaResponse['status'] === 'success' 
                ? SubscriptionPayment::STATUS_COMPLETED 
                : SubscriptionPayment::STATUS_PENDING,
        ]);

        activity()
            ->performedOn($payment)
            ->withProperties($mpesaResponse)
            ->log('M-Pesa payment processed');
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
            $payment->markAsCompleted($verifiedBy);
            
            // Activate the subscription
            $subscription = $payment->subscription;
            if ($subscription->status === EmployerSubscription::STATUS_PENDING) {
                $subscription->activate();
            }

            activity()
                ->performedOn($payment)
                ->causedBy($verifiedBy)
                ->withProperties(['notes' => $notes])
                ->log('Payment verified and approved');
        } else {
            $payment->markAsFailed($notes ?? 'Payment verification failed');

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
        $payment->markAsRefunded($reason);

        // Update subscription status if needed
        $subscription = $payment->subscription;
        if ($subscription->status === EmployerSubscription::STATUS_ACTIVE) {
            $subscription->cancel();
        }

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

        if (!Storage::disk('private')->exists($payment->payment_proof_path)) {
            return null;
        }

        return $payment->payment_proof_path;
    }

    /**
     * Download payment proof file.
     */
    public function downloadPaymentProof(SubscriptionPayment $payment)
    {
        $path = $this->getPaymentProofPath($payment);

        if (!$path) {
            abort(404, 'Payment proof not found');
        }

        return Storage::disk('private')->download($path);
    }

    /**
     * Get pending payments for admin review.
     */
    public function getPendingPayments()
    {
        return SubscriptionPayment::with(['subscription.user', 'subscription.plan'])
            ->where('status', SubscriptionPayment::STATUS_PENDING)
            ->where('payment_method', SubscriptionPayment::METHOD_BANK_TRANSFER)
            ->whereNotNull('payment_proof_path')
            ->orderBy('created_at', 'desc')
            ->paginate(20);
    }

    /**
     * Get payment statistics for analytics.
     */
    public function getPaymentStatistics(int $days = 30): array
    {
        $startDate = now()->subDays($days);

        $payments = SubscriptionPayment::where('created_at', '>=', $startDate)->get();

        return [
            'total_revenue' => $payments->where('status', SubscriptionPayment::STATUS_COMPLETED)->sum('amount'),
            'pending_revenue' => $payments->where('status', SubscriptionPayment::STATUS_PENDING)->sum('amount'),
            'completed_count' => $payments->where('status', SubscriptionPayment::STATUS_COMPLETED)->count(),
            'pending_count' => $payments->where('status', SubscriptionPayment::STATUS_PENDING)->count(),
            'failed_count' => $payments->where('status', SubscriptionPayment::STATUS_FAILED)->count(),
            'refunded_amount' => $payments->where('status', SubscriptionPayment::STATUS_REFUNDED)->sum('amount'),
            'by_method' => $payments->groupBy('payment_method')->map(fn($group) => [
                'count' => $group->count(),
                'amount' => $group->where('status', SubscriptionPayment::STATUS_COMPLETED)->sum('amount'),
            ]),
            'daily_revenue' => $payments
                ->where('status', SubscriptionPayment::STATUS_COMPLETED)
                ->groupBy(fn($payment) => $payment->paid_at?->format('Y-m-d') ?? 'unknown')
                ->map(fn($dayPayments) => $dayPayments->sum('amount')),
        ];
    }

    /**
     * Generate payment instructions for a given method.
     */
    public function getPaymentInstructions(string $paymentMethod): array
    {
        return match($paymentMethod) {
            SubscriptionPayment::METHOD_BANK_TRANSFER => [
                'title' => 'Bank Transfer Instructions',
                'steps' => [
                    'Transfer the amount to:',
                    'Bank: Commercial Bank of Ethiopia',
                    'Account Name: Ministry of Education - NACVS',
                    'Account Number: 1000123456789',
                    'Branch: Main Branch, Addis Ababa',
                    'After payment, upload the bank receipt as proof',
                ],
            ],
            SubscriptionPayment::METHOD_TELEBIRR => [
                'title' => 'TeleBirr Payment Instructions',
                'steps' => [
                    'Open your TeleBirr app',
                    'Select "Pay Merchant"',
                    'Enter merchant code: NACVS2024',
                    'Enter the payment amount',
                    'Confirm and complete the payment',
                ],
            ],
            SubscriptionPayment::METHOD_CBE_BIRR => [
                'title' => 'CBE Birr Payment Instructions',
                'steps' => [
                    'Open CBE Birr app',
                    'Select "Pay to Merchant"',
                    'Search for "NACVS - Ministry of Education"',
                    'Enter payment amount',
                    'Confirm transaction with your PIN',
                ],
            ],
            SubscriptionPayment::METHOD_MPESA => [
                'title' => 'M-Pesa Payment Instructions',
                'steps' => [
                    'Dial *185#',
                    'Select "Pay Bill"',
                    'Enter Business Number: 888777',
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
