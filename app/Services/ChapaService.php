<?php

namespace App\Services;

use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Chapa Payment Gateway Service
 * 
 * Integrates with Chapa (chapa.co) for Ethiopian payment methods:
 * - TeleBirr
 * - CBE Birr
 * - M-Pesa
 * - Card payments
 */
class ChapaService
{
    private string $secretKey;
    private string $baseUrl;

    public function __construct()
    {
        $this->secretKey = (string) config('services.chapa.secret_key');
        $this->baseUrl = rtrim((string) config('services.chapa.base_url', 'https://api.chapa.co/v1'), '/');
    }

    /**
     * What the payer sees on Chapa's checkout. An upgrade is still attached to the old
     * subscription until it's paid, so name the plan being bought (target_plan).
     */
    private function describe(SubscriptionPayment $payment): string
    {
        if ($payment->target_plan) {
            $plan = SubscriptionPlan::where('slug', $payment->target_plan)->value('name') ?? $payment->target_plan;

            return "Upgrade to {$plan}";
        }

        return 'Payment for ' . ($payment->subscription->plan->name ?? 'subscription');
    }

    /**
     * Initialize Chapa payment
     */
    public function initializePayment(SubscriptionPayment $payment, string $returnUrl): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'error' => 'Chapa is not configured (missing key, or a live key without CHAPA_ALLOW_LIVE=true)',
            ];
        }

        $txRef = $this->generateTxRef($payment);
        
        $data = [
            'amount' => (string) $payment->amount,
            'currency' => 'ETB',
            'email' => $payment->subscription->user->email,
            'first_name' => $this->getFirstName($payment->subscription->user->name),
            'last_name' => $this->getLastName($payment->subscription->user->name),
            'tx_ref' => $txRef,
            'callback_url' => route('chapa.callback'),
            'return_url' => $returnUrl,
            'customization' => [
                // Chapa limits the title to 16 chars and the description to letters, numbers, spaces, - _ .
                'title' => 'NACVS Payment',
                'description' => preg_replace('/[^A-Za-z0-9 ._-]/', '', $this->describe($payment)),
            ],
        ];

        // Chapa rejects an empty phone number, so only send it when we have one
        if (!empty($payment->subscription->user->phone)) {
            $data['phone_number'] = $payment->subscription->user->phone;
        }

        try {
            $response = $this->postInitialize($data);

            // Email is optional for Chapa; if it rejects the address (e.g. a domain that doesn't exist), retry without it
            if (!$response->successful() && isset($response->json()['message']['email'])) {
                unset($data['email']);
                $response = $this->postInitialize($data);
            }

            if ($response->successful()) {
                $result = $response->json();
                
                // Update payment with Chapa transaction reference
                $payment->update([
                    'transaction_id' => $txRef,
                    'gateway_response' => json_encode($result),
                ]);

                return [
                    'success' => true,
                    'checkout_url' => $result['data']['checkout_url'] ?? null,
                    'tx_ref' => $txRef,
                    'message' => $result['message'] ?? 'Payment initialized',
                ];
            }

            Log::warning('Chapa rejected payment initialization', [
                'payment_id' => $payment->id,
                'response' => $response->json(),
            ]);

            return [
                'success' => false,
                'error' => $this->errorMessage($response->json()['message'] ?? null, 'Payment initialization failed'),
            ];
        } catch (\Exception $e) {
            Log::error('Chapa payment initialization failed: ' . $e->getMessage(), [
                'payment_id' => $payment->id,
                'exception' => $e,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    private function postInitialize(array $data)
    {
        return $this->client()->post($this->baseUrl . '/transaction/initialize', $data);
    }

    /**
     * Shared HTTP client: an employer waits on these calls (checkout, return page),
     * so fail fast instead of hanging for the 30-second default, and retry only
     * when the connection itself failed (never on an error answer from Chapa).
     */
    private function client(): PendingRequest
    {
        return Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->secretKey,
                'Content-Type' => 'application/json',
            ])
            ->connectTimeout(5)
            ->timeout(15)
            ->retry(2, 500, fn ($exception) => $exception instanceof ConnectionException, throw: false);
    }

    /**
     * Chapa returns either a string or a field => [errors] array as its message.
     */
    private function errorMessage(mixed $message, string $fallback): string
    {
        if (is_array($message)) {
            return collect($message)
                ->map(fn ($errors, $field) => $field . ': ' . implode(', ', (array) $errors))
                ->implode('; ');
        }

        return $message ?: $fallback;
    }

    /**
     * Verify payment status
     */
    public function verifyPayment(string $txRef): array
    {
        try {
            $response = $this->client()->get($this->baseUrl . '/transaction/verify/' . rawurlencode($txRef));

            if ($response->successful()) {
                $result = $response->json();
                
                return [
                    'success' => true,
                    'status' => $result['data']['status'] ?? 'failed',
                    'amount' => $result['data']['amount'] ?? 0,
                    'currency' => $result['data']['currency'] ?? 'ETB',
                    'reference' => $result['data']['reference'] ?? $txRef,
                    'data' => $result['data'] ?? [],
                ];
            }

            return [
                'success' => false,
                'error' => $this->errorMessage($response->json()['message'] ?? null, 'Verification failed'),
            ];
        } catch (\Exception $e) {
            Log::error('Chapa payment verification failed: ' . $e->getMessage(), [
                'tx_ref' => $txRef,
                'exception' => $e,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Validate webhook signature
     */
    public function validateWebhook($request): bool
    {
        $webhookSecret = config('services.chapa.webhook_secret');

        if (empty($webhookSecret)) {
            return false;
        }

        // x-chapa-signature: HMAC of the raw body; Chapa-Signature: HMAC of the secret itself
        $bodySignature = $request->header('x-chapa-signature');
        if ($bodySignature && hash_equals(hash_hmac('sha256', $request->getContent(), $webhookSecret), $bodySignature)) {
            return true;
        }

        $secretSignature = $request->header('Chapa-Signature');
        if ($secretSignature && hash_equals(hash_hmac('sha256', $webhookSecret, $webhookSecret), $secretSignature)) {
            return true;
        }

        return false;
    }

    /**
     * Get list of available banks (for bank transfers)
     */
    public function getBanks(): array
    {
        try {
            $response = $this->client()->get($this->baseUrl . '/banks');

            if ($response->successful()) {
                return [
                    'success' => true,
                    'banks' => $response->json()['data'] ?? [],
                ];
            }

            return [
                'success' => false,
                'error' => 'Failed to fetch banks',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Create a subaccount (for split payments - future feature)
     */
    public function createSubaccount(array $data): array
    {
        try {
            $response = $this->client()->post($this->baseUrl . '/subaccount', $data);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json()['data'] ?? [],
                ];
            }

            return [
                'success' => false,
                'error' => $response->json()['message'] ?? 'Subaccount creation failed',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Generate unique transaction reference
     */
    private function generateTxRef(SubscriptionPayment $payment): string
    {
        return 'NACVS-' . $payment->id . '-' . time();
    }

    /**
     * Extract first name from full name
     */
    private function getFirstName(string $fullName): string
    {
        $parts = explode(' ', trim($fullName));
        return $parts[0] ?? 'User';
    }

    /**
     * Extract last name from full name
     */
    private function getLastName(string $fullName): string
    {
        $parts = explode(' ', trim($fullName));
        return isset($parts[1]) ? implode(' ', array_slice($parts, 1)) : '';
    }

    /**
     * Check if Chapa is properly configured.
     * Live keys are refused unless CHAPA_ALLOW_LIVE=true, so a deployment
     * can't take real money by accident while the account is test-only.
     */
    public function isConfigured(): bool
    {
        if (empty($this->secretKey)) {
            return false;
        }

        if (!$this->isTestKey() && !config('services.chapa.allow_live')) {
            Log::warning('Chapa live key ignored: set CHAPA_ALLOW_LIVE=true to accept real payments');
            return false;
        }

        return true;
    }

    public function isTestKey(): bool
    {
        return str_starts_with($this->secretKey, 'CHASECK_TEST-');
    }
}
