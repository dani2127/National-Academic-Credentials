<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\EmployerSubscription;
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

        // Re-use an unpaid subscription instead of creating another one
        $unpaid = SubscriptionPayment::where('status', SubscriptionPayment::STATUS_PENDING)
            ->whereHas('subscription', fn ($q) => $q->where('user_id', $user->id)
                ->where('status', EmployerSubscription::STATUS_PENDING))
            ->latest()
            ->first();

        if ($unpaid) {
            return redirect()->route('employer.subscriptions.payment', $unpaid)
                ->with('error', __('You already have a subscription waiting for payment.'));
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
     * Upload payment proof for a manual payment (bank transfer, Telebirr, CBE Birr, M-Pesa).
     */
    public function uploadProof(Request $request, SubscriptionPayment $payment)
    {
        // Verify payment belongs to current user
        if ($payment->subscription->user_id !== Auth::id()) {
            abort(403);
        }

        abort_unless(
            $payment->isPending() && in_array($payment->payment_method, SubscriptionPayment::MANUAL_METHODS, true),
            422,
            'Proof can only be uploaded for a pending manual payment.'
        );

        $request->validate([
            'payment_proof' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            // Stored in a unique column, so a reused receipt number must fail validation, not the database
            'transaction_id' => 'required|string|max:100|unique:subscription_payments,transaction_id,' . $payment->id,
            'notes' => 'nullable|string|max:500',
        ]);

        $errors = $this->paymentService->validatePaymentProof($request->file('payment_proof'));
        if (!empty($errors)) {
            return back()->withErrors(['payment_proof' => $errors]);
        }

        $this->paymentService->processManualPayment(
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

        if ($pending = $this->subscriptionService->pendingChangePayment($subscription)) {
            return redirect()->route('employer.subscriptions.payment', $pending)
                ->with('error', __('You already have a renewal or upgrade waiting for payment.'));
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

        // What each plan would cost today, after credit for the unused part of the current plan
        $quotes = $plans->mapWithKeys(fn ($plan) => [
            $plan->slug => $this->subscriptionService->upgradeQuote($currentSubscription, $plan),
        ]);

        return view('employer.subscriptions.upgrade', compact('currentSubscription', 'plans', 'quotes'));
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

        if ($pending = $this->subscriptionService->pendingChangePayment($subscription)) {
            return redirect()->route('employer.subscriptions.payment', $pending)
                ->with('error', __('You already have a renewal or upgrade waiting for payment.'));
        }

        $result = $this->subscriptionService->upgradeSubscription(
            $subscription,
            $request->plan_slug,
            $request->payment_method
        );

        // A cheaper plan costs nothing after credit, so it was switched straight away
        if ($result['applied']) {
            return redirect()->route('employer.subscriptions.current')
                ->with('success', __('Your plan has been changed. Nothing to pay: your credit covers it.'));
        }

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

        // A checkout was already started for this payment (another tab, back button, retry).
        // Starting a new one would replace the reference we confirm against, so a payment
        // made in the earlier checkout would never be matched. Check it first, then reuse it.
        $previousCheckout = json_decode((string) $payment->gateway_response, true)['data']['checkout_url'] ?? null;
        if ($previousCheckout) {
            if ($this->subscriptionService->confirmChapaPayment($payment)) {
                return redirect()->route('employer.subscriptions.current')
                    ->with('success', __('Payment confirmed. Your subscription is now active.'));
            }

            // Chapa checkout links stay usable for a while; after an hour start a fresh one
            if ($payment->updated_at->gt(now()->subHour())) {
                return redirect()->away($previousCheckout);
            }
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
