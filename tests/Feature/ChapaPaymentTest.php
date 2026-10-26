<?php

namespace Tests\Feature;

use App\Models\EmployerSubscription;
use App\Models\SubscriptionPayment;
use App\Services\ChapaService;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

class ChapaPaymentTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    private const TX_REF = 'NACVS-TEST-1';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->seedPlans();
        config([
            'services.chapa.secret_key' => 'CHASECK_TEST-fake-key',
            'services.chapa.webhook_secret' => 'test-webhook-secret',
            'services.chapa.allow_live' => false,
        ]);
    }

    private function pendingChapaPayment(): SubscriptionPayment
    {
        $employer = $this->makeUser('employer');
        $result = app(SubscriptionService::class)->createSubscription($employer, 'basic', 'monthly', 'chapa');
        $result['payment']->update(['transaction_id' => self::TX_REF]);

        return $result['payment']->fresh();
    }

    private function fakeChapaVerify(string $status, float $amount, string $currency = 'ETB'): void
    {
        Http::fake([
            'api.chapa.co/v1/transaction/verify/*' => Http::response([
                'message' => 'Payment details',
                'status' => 'success',
                'data' => [
                    'status' => $status,
                    'amount' => $amount,
                    'currency' => $currency,
                    'reference' => 'CHAPA-REF-1',
                    'tx_ref' => self::TX_REF,
                ],
            ]),
        ]);
    }

    public function test_successful_payment_activates_the_subscription(): void
    {
        $payment = $this->pendingChapaPayment();
        $this->fakeChapaVerify('success', 500);

        $this->assertTrue(app(SubscriptionService::class)->confirmChapaPayment($payment));

        $payment->refresh();
        $this->assertSame(SubscriptionPayment::STATUS_COMPLETED, $payment->status);
        $this->assertNotNull($payment->gateway_response);
        $this->assertSame(EmployerSubscription::STATUS_ACTIVE, $payment->subscription->status);
    }

    public function test_confirming_twice_does_not_call_chapa_again(): void
    {
        $payment = $this->pendingChapaPayment();
        $this->fakeChapaVerify('success', 500);
        $service = app(SubscriptionService::class);

        $service->confirmChapaPayment($payment);
        $this->assertTrue($service->confirmChapaPayment($payment->fresh()));

        Http::assertSentCount(1);
    }

    public function test_underpayment_is_not_accepted(): void
    {
        $payment = $this->pendingChapaPayment();
        $this->fakeChapaVerify('success', 100);

        $this->assertFalse(app(SubscriptionService::class)->confirmChapaPayment($payment));

        $payment->refresh();
        $this->assertSame(SubscriptionPayment::STATUS_PENDING, $payment->status);
        $this->assertSame(EmployerSubscription::STATUS_PENDING, $payment->subscription->status);
    }

    public function test_failed_payment_is_marked_failed(): void
    {
        $payment = $this->pendingChapaPayment();
        $this->fakeChapaVerify('failed', 500);

        $this->assertFalse(app(SubscriptionService::class)->confirmChapaPayment($payment));
        $this->assertSame(SubscriptionPayment::STATUS_FAILED, $payment->fresh()->status);
    }

    public function test_unsigned_webhook_is_rejected(): void
    {
        $payment = $this->pendingChapaPayment();
        $this->fakeChapaVerify('success', 500);

        $this->postJson(route('chapa.webhook'), ['tx_ref' => self::TX_REF])->assertStatus(401);

        $this->assertSame(SubscriptionPayment::STATUS_PENDING, $payment->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_signed_webhook_confirms_the_payment(): void
    {
        $payment = $this->pendingChapaPayment();
        $this->fakeChapaVerify('success', 500);
        $body = json_encode(['tx_ref' => self::TX_REF, 'status' => 'success']);

        $this->call('POST', route('chapa.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CHAPA_SIGNATURE' => hash_hmac('sha256', $body, 'test-webhook-secret'),
        ], $body)->assertOk();

        $this->assertSame(SubscriptionPayment::STATUS_COMPLETED, $payment->fresh()->status);
    }

    public function test_live_key_is_ignored_unless_live_payments_are_allowed(): void
    {
        config(['services.chapa.secret_key' => 'CHASECK-live-key']);
        $this->assertFalse(app(ChapaService::class)->isConfigured());

        config(['services.chapa.allow_live' => true]);
        $this->assertTrue(app(ChapaService::class)->isConfigured());
    }

    public function test_test_key_works_in_test_mode(): void
    {
        $this->assertTrue(app(ChapaService::class)->isConfigured());
    }
}
