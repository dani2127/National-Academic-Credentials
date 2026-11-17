<?php

namespace Tests\Feature;

use App\Models\SubscriptionPayment;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/** The Ministry's Payments menu item counts receipts waiting to be checked, like Pending Approval does. */
class PaymentsMenuBadgeTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->seedPlans();
    }

    private function payment(string $method, bool $withReceipt): SubscriptionPayment
    {
        $payment = app(SubscriptionService::class)
            ->createSubscription($this->makeUser('employer'), 'basic', 'monthly', $method)['payment'];

        if ($withReceipt) {
            $payment->update(['payment_proof_path' => 'receipt.jpg', 'payment_proof_data' => base64_encode('jpg')]);
        }

        return $payment;
    }

    public function test_only_uploaded_manual_receipts_are_counted(): void
    {
        $this->payment('bank_transfer', withReceipt: true);
        $this->payment('telebirr', withReceipt: true);
        $this->payment('cbe_birr', withReceipt: false);   // not paid yet: nothing to check
        $this->payment('chapa', withReceipt: false);      // Chapa confirms itself

        $this->assertSame(2, SubscriptionPayment::awaitingVerification()->count());

        $this->actingAs($this->makeUser('ministry-admin'))->get(route('ministry.dashboard'))
            ->assertOk()
            ->assertSeeInOrder([route('ministry.payments.index'), 'Payments', '>2<'], false);
    }

    public function test_an_approved_payment_leaves_the_count(): void
    {
        $payment = $this->payment('bank_transfer', withReceipt: true);
        app(SubscriptionService::class)->completePayment($payment, null);

        $this->assertSame(0, SubscriptionPayment::awaitingVerification()->count());
    }
}
