<?php

namespace Tests\Feature;

use App\Models\SubscriptionPayment;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

class ChapaCheckoutReuseTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    private const PREVIOUS_URL = 'https://checkout.chapa.co/checkout/payment/previous';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->seedPlans();
        config(['services.chapa.secret_key' => 'CHASECK_TEST-fake-key']);
    }

    /** A Chapa payment whose checkout was already started once. */
    private function startedPayment(): array
    {
        $employer = $this->makeUser('employer');
        $payment = app(SubscriptionService::class)->createSubscription($employer, 'basic', 'monthly', 'chapa')['payment'];
        $payment->update([
            'transaction_id' => 'NACVS-1-111',
            'gateway_response' => json_encode(['data' => ['checkout_url' => self::PREVIOUS_URL]]),
        ]);

        return [$employer, $payment];
    }

    private function fakeVerify(string $status): void
    {
        Http::fake([
            'api.chapa.co/v1/transaction/verify/*' => Http::response(['data' => [
                'status' => $status, 'amount' => 500, 'currency' => 'ETB', 'reference' => 'R1',
            ]]),
            'api.chapa.co/v1/transaction/initialize' => Http::response(['data' => ['checkout_url' => 'https://checkout.chapa.co/new']]),
        ]);
    }

    public function test_reopening_checkout_reuses_the_open_one(): void
    {
        [$employer, $payment] = $this->startedPayment();
        $this->fakeVerify('pending');

        $this->actingAs($employer)->get(route('employer.subscriptions.chapa.checkout', $payment))
            ->assertRedirect(self::PREVIOUS_URL);

        $this->assertSame('NACVS-1-111', $payment->fresh()->transaction_id, 'reference not replaced');
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/transaction/initialize'));
    }

    public function test_payment_made_in_an_earlier_checkout_is_still_confirmed(): void
    {
        [$employer, $payment] = $this->startedPayment();
        $this->fakeVerify('success');

        $this->actingAs($employer)->get(route('employer.subscriptions.chapa.checkout', $payment))
            ->assertRedirect(route('employer.subscriptions.current'));

        $this->assertSame(SubscriptionPayment::STATUS_COMPLETED, $payment->fresh()->status);
    }

    public function test_an_old_checkout_is_replaced_after_an_hour(): void
    {
        [$employer, $payment] = $this->startedPayment();
        $this->fakeVerify('pending');
        $this->travel(2)->hours();

        $this->actingAs($employer)->get(route('employer.subscriptions.chapa.checkout', $payment))
            ->assertRedirect('https://checkout.chapa.co/new');
    }
}
