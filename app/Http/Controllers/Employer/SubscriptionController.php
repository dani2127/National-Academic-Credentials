<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPayment;
use App\Services\SubscriptionService;
use App\Services\ChapaService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SubscriptionController extends Controller
{
    public function __construct(
        private SubscriptionService $subscriptionService,
        private PaymentService $paymentService,
        private ChapaService $chapaService
    ) {}

    /**
     * Show available subscription plans.
     */
    public function index()
    {
        $user = Auth::user();
        $activeSubscription = $user->activeSubscription();
        $plans = SubscriptionPlan::active()->ordered()->get();
        $analytics = $this->subscriptionService->getSubscriptionAnalytics($user);

        return view('employer.subscriptions.index', compact('plans', 'activeSubscription', 'analytics'));
    }

    /**
     * Show subscription plan details and purchase form.
     */
    public function show(string $planSlug)
    {
        $plan = SubscriptionPlan::where('slug', $planSlug)->where('is_active', true)->firstOrFail();
        $user = Auth::user();
        $activeSubscription = $user->activeSubscription();

        return view('employer.subscriptions.show', compact('plan', 'activeSubscription'));
    }

    /**
     * Process subscription purchase.
     */
    public function subscribe(Request $request, string $planSlug)
    {
        $request->validate([
            'billing_period' => 'required|in:monthly,annual',
            'payment_method' => 'required|in:bank_transfer,telebirr,cbe_birr,mpesa,chapa',
        ]);

        $user = Auth::user();

        // Check if user already has an active subscription
        if ($user->hasActiveSubscription()) {
            return redirect()
                ->route('employer.subscriptions.index')
                ->with('error', __('nacvs.subscription_already_active'));
        }

        $result = $this->subscriptionService->createSubscription(
            $user,
            $planSlug,
            $request->billing_period,
            $request->payment_method
        );

        return $this->redirectToPayment($result['payment'], __('nacvs.subscription_created_pending_payment'));
    }

    /**
     * Show payment page with instructions.
     */
    public function payment(SubscriptionPayment $payment)
    {
        // Verify payment belongs to current user
        if ($payment->subscription->user_id !== Auth::id()) {
            abort(403);
        }

        $instructions = $this->paymentService->getPaymentInstructions($payment->payment_method);

        return view('employer.subscriptions.payment', compact('payment', 'instructions'));
    }

    /**
     * Upload payment proof for bank transfer.
     */
    public function uploadProof(Request $request, SubscriptionPayment $payment)
    {
        // Verify payment belongs to current user
        if ($payment->subscription->user_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'payment_proof' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'transaction_id' => 'required|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        $errors = $this->paymentService->validatePaymentProof($request->file('payment_proof'));
        if (!empty($errors)) {
            return back()->withErrors(['payment_proof' => $errors]);
        }

        $this->paymentService->processBankTransferPayment(
            $payment,
            $request->file('payment_proof'),
            [
                'transaction_id' => $request->transaction_id,
                'notes' => $request->notes,
            ]
        );

        return redirect()
            ->route('employer.subscriptions.index')
            ->with('success', __('nacvs.payment_proof_uploaded'));
    }

    /**
     * Show current subscription details.
     */
    public function current()
    {
        $user = Auth::user();
        $subscription = $user->activeSubscription();

        if (!$subscription) {
            return redirect()
                ->route('employer.subscriptions.index')
                ->with('info', __('nacvs.no_active_subscription'));
        }

        $usageStats = $this->subscriptionService->getUsageStatistics($subscription, 30);
        $payments = $subscription->payments()->latest()->take(10)->get();

        return view('employer.subscriptions.current', compact('subscription', 'usageStats', 'payments'));
    }

    /**
     * Show subscription renewal form.
     */
    public function renewForm()
    {
        $user = Auth::user();
        $subscription = $user->activeSubscription();

        if (!$subscription) {
            return redirect()
                ->route('employer.subscriptions.index')
                ->with('error', __('nacvs.no_subscription_to_renew'));
        }

        return view('employer.subscriptions.renew', compact('subscription'));
    }

    /**
     * Process subscription renewal.
     */
    public function renew(Request $request)
    {
        $request->validate([
            'payment_method' => 'required|in:bank_transfer,telebirr,cbe_birr,mpesa,chapa',
        ]);

        $user = Auth::user();
        $subscription = $user->activeSubscription();

        if (!$subscription) {
            return redirect()
                ->route('employer.subscriptions.index')
                ->with('error', __('nacvs.no_subscription_to_renew'));
        }

        $payment = $this->subscriptionService->renewSubscription(
            $subscription,
            $request->payment_method
        );

        return $this->redirectToPayment($payment, __('nacvs.subscription_renewal_initiated'));
    }

    /**
     * Show subscription upgrade form.
     */
    public function upgradeForm()
    {
        $user = Auth::user();
        $currentSubscription = $user->activeSubscription();

        if (!$currentSubscription) {
            return redirect()
                ->route('employer.subscriptions.index')
                ->with('error', __('nacvs.no_active_subscription'));
        }

        $plans = SubscriptionPlan::active()
            ->where('slug', '!=', $currentSubscription->plan_type)
            ->ordered()
            ->get();

        return view('employer.subscriptions.upgrade', compact('currentSubscription', 'plans'));
    }

    /**
     * Process subscription upgrade.
     */
    public function upgrade(Request $request)
    {
        $request->validate([
            'plan_slug' => 'required|exists:subscription_plans,slug',
            'payment_method' => 'required|in:bank_transfer,telebirr,cbe_birr,mpesa,chapa',
        ]);

        $user = Auth::user();
        $subscription = $user->activeSubscription();

        if (!$subscription) {
            return redirect()
                ->route('employer.subscriptions.index')
                ->with('error', __('nacvs.no_active_subscription'));
        }

        $result = $this->subscriptionService->upgradeSubscription(
            $subscription,
            $request->plan_slug,
            $request->payment_method
        );

        return $this->redirectToPayment($result['payment'], __('nacvs.subscription_upgrade_initiated'));
    }

    /**
     * Send the employer to Chapa checkout for Chapa payments, otherwise to the instructions page.
     */
    private function redirectToPayment(SubscriptionPayment $payment, string $message)
    {
        if ($payment->payment_method === SubscriptionPayment::METHOD_CHAPA) {
            return redirect()->route('employer.subscriptions.chapa.checkout', $payment);
        }

        return redirect()
            ->route('employer.subscriptions.payment', $payment->id)
            ->with('success', $message);
    }

    /**
     * Start (or retry) a Chapa checkout for a pending payment.
     */
    public function chapaCheckout(SubscriptionPayment $payment)
    {
        if ($payment->subscription->user_id !== Auth::id()) {
            abort(403);
        }

        if (!$payment->isPending()) {
            return redirect()->route('employer.subscriptions.payment', $payment);
        }

        if (!$this->chapaService->isConfigured()) {
            return redirect()
                ->route('employer.subscriptions.payment', $payment)
                ->with('error', __('Online payment with Chapa is not configured yet.'));
        }

        $result = $this->chapaService->initializePayment(
            $payment,
            route('employer.subscriptions.chapa.return', $payment)
        );

        if (!$result['success'] || empty($result['checkout_url'])) {
            return redirect()
                ->route('employer.subscriptions.payment', $payment)
                ->with('error', __('Could not start the Chapa payment.') . ' ' . ($result['error'] ?? ''));
        }

        return redirect()->away($result['checkout_url']);
    }

    /**
     * Employer lands here after Chapa checkout; confirm the payment with Chapa.
     */
    public function chapaReturn(SubscriptionPayment $payment)
    {
        if ($payment->subscription->user_id !== Auth::id()) {
            abort(403);
        }

        if ($this->subscriptionService->confirmChapaPayment($payment)) {
            return redirect()
                ->route('employer.subscriptions.current')
                ->with('success', __('Payment confirmed. Your subscription is now active.'));
        }

        return redirect()
            ->route('employer.subscriptions.payment', $payment)
            ->with('error', __('We could not confirm your payment yet. If you completed it, check again in a moment.'));
    }

    /**
     * Cancel subscription.
     */
    public function cancel(Request $request)
    {
        $request->validate([
            'cancellation_reason' => 'nullable|string|max:500',
        ]);

        $user = Auth::user();
        $subscription = $user->activeSubscription();

        if (!$subscription) {
            return redirect()
                ->route('employer.subscriptions.index')
                ->with('error', __('nacvs.no_active_subscription'));
        }

        $this->subscriptionService->cancelSubscription(
            $subscription,
            $request->cancellation_reason
        );

        return redirect()
            ->route('employer.subscriptions.index')
            ->with('success', __('nacvs.subscription_cancelled'));
    }

    /**
     * Show payment history.
     */
    public function paymentHistory()
    {
        $user = Auth::user();
        $payments = SubscriptionPayment::whereHas('subscription', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })->with('subscription')->latest()->paginate(20);

        return view('employer.subscriptions.payment-history', compact('payments'));
    }

    /**
     * Show usage history.
     */
    public function usageHistory()
    {
        $user = Auth::user();
        $subscription = $user->activeSubscription();

        if (!$subscription) {
            return redirect()
                ->route('employer.subscriptions.index')
                ->with('info', __('nacvs.no_active_subscription'));
        }

        $usageLogs = $subscription->usageLogs()
            ->with(['verification', 'bulkVerification'])
            ->latest()
            ->paginate(50);

        return view('employer.subscriptions.usage-history', compact('subscription', 'usageLogs'));
    }
}
