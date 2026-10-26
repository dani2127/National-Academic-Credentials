<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPayment;
use App\Services\ChapaService;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Server-to-server notifications from Chapa. Both endpoints re-check the
 * payment with Chapa's verify API, so the request body is never trusted on its own.
 */
class ChapaWebhookController extends Controller
{
    public function __construct(
        private ChapaService $chapaService,
        private SubscriptionService $subscriptionService
    ) {}

    /**
     * Signed webhook (POST /chapa/webhook).
     */
    public function webhook(Request $request)
    {
        if (!$this->chapaService->validateWebhook($request)) {
            Log::warning('Chapa webhook rejected: invalid signature', ['ip' => $request->ip()]);
            return response()->json(['message' => 'Invalid signature'], 401);
        }

        $this->confirm($request->input('tx_ref') ?? $request->input('trx_ref'));

        return response()->json(['message' => 'OK']);
    }

    /**
     * Callback URL hit by Chapa after checkout (GET /chapa/callback?trx_ref=...).
     */
    public function callback(Request $request)
    {
        $this->confirm($request->query('trx_ref') ?? $request->query('tx_ref'));

        return response()->json(['message' => 'OK']);
    }

    private function confirm(?string $txRef): void
    {
        if (!$txRef) {
            return;
        }

        $payment = SubscriptionPayment::where('transaction_id', $txRef)
            ->where('payment_method', SubscriptionPayment::METHOD_CHAPA)
            ->first();

        if ($payment) {
            $this->subscriptionService->confirmChapaPayment($payment);
        }
    }
}
