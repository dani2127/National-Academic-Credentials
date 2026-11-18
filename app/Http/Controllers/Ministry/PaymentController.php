<?php

namespace App\Http\Controllers\Ministry;

use App\Exceptions\WorkflowException;
use App\Http\Controllers\Controller;
use App\Models\SubscriptionPayment;
use App\Models\EmployerSubscription;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        private PaymentService $paymentService
    ) {}

    /**
     * Show pending payments for verification.
     */
    public function index()
    {
        $payments = $this->paymentService->getPendingPayments();
        $statistics = $this->paymentService->getPaymentStatistics(30);

        // The same receipts as the list below and the menu badge, all of them (not only 30 days)
        $waiting = [
            'count'  => SubscriptionPayment::awaitingVerification()->count(),
            'amount' => (float) SubscriptionPayment::awaitingVerification()->sum('amount'),
        ];

        return view('ministry.payments.index', compact('payments', 'statistics', 'waiting'));
    }

    /**
     * Show payment details.
     */
    public function show(SubscriptionPayment $payment)
    {
        $payment->load(['subscription.user', 'subscription.plan', 'verifier']);
        
        return view('ministry.payments.show', compact('payment'));
    }

    /**
     * Download payment proof.
     */
    public function downloadProof(SubscriptionPayment $payment)
    {
        return $this->paymentService->downloadPaymentProof($payment);
    }

    /**
     * Verify and approve/reject payment.
     */
    public function verify(Request $request, SubscriptionPayment $payment)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'notes' => 'nullable|string|max:500',
        ]);

        $approved = $request->action === 'approve';

        try {
            $this->paymentService->verifyPayment(
                $payment,
                auth()->id(),
                $approved,
                $request->notes
            );
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = $approved 
            ? __('nacvs.payment_approved_subscription_activated')
            : __('nacvs.payment_rejected');

        return redirect()
            ->route('ministry.payments.index')
            ->with('success', $message);
    }

    /**
     * Process refund.
     */
    public function refund(Request $request, SubscriptionPayment $payment)
    {
        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        if (!$payment->isCompleted()) {
            return back()->with('error', __('nacvs.only_completed_payments_can_be_refunded'));
        }

        try {
            $this->paymentService->refundPayment(
                $payment,
                $request->reason,
                auth()->id()
            );
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('ministry.payments.index')
            ->with('success', __('nacvs.payment_refunded'));
    }

    /**
     * Show all payments (completed, failed, refunded).
     */
    public function all()
    {
        $payments = SubscriptionPayment::with(['subscription.user', 'subscription.plan', 'verifier'])
            ->latest()
            ->paginate(50);

        return view('ministry.payments.all', compact('payments'));
    }

    /**
     * Show payment analytics dashboard.
     */
    public function analytics()
    {
        $statistics30 = $this->paymentService->getPaymentStatistics(30);
        $statistics90 = $this->paymentService->getPaymentStatistics(90);
        
        // Get subscription statistics
        $activeSubscriptions = EmployerSubscription::active()->count();
        $expiredSubscriptions = EmployerSubscription::expired()->count();
        $totalRevenue = SubscriptionPayment::completed()->sum('amount');

        return view('ministry.payments.analytics', compact(
            'statistics30',
            'statistics90',
            'activeSubscriptions',
            'expiredSubscriptions',
            'totalRevenue'
        ));
    }
}
