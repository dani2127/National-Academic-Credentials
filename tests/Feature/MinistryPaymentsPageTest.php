<?php

namespace Tests\Feature;

use App\Models\SubscriptionPayment;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/** The Ministry payments page: the waiting count matches the list, longest waiting first. */
class MinistryPaymentsPageTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->seedPlans();
        $this->travelTo('2026-11-18 09:00:00');
    }

    private function payment(string $organisation, string $method, ?string $receiptSent, float $amount): SubscriptionPayment
    {
        $employer = $this->makeUser('employer');
        $employer->employerProfile->update(['organization_name' => $organisation]);
        $payment = app(SubscriptionService::class)->createSubscription($employer, 'basic', 'monthly', $method)['payment'];

        if ($receiptSent) {
            $payment->forceFill(['payment_proof_path' => 'receipt.jpg', 'payment_proof_data' => base64_encode('jpg'),
                'paid_at' => $receiptSent, 'amount' => $amount])->saveQuietly();
        }

        return $payment;
    }

    public function test_waiting_card_matches_the_receipts_in_the_list(): void
    {
        $this->payment('Newer Bank', 'bank_transfer', '2026-11-18 07:00:00', 500);
        $this->payment('Older Airline', 'telebirr', '2026-11-14 07:00:00', 1500);
        $this->payment('Not Paid Yet PLC', 'cbe_birr', null, 500);      // no receipt: nothing to check
        $this->payment('Online Payer', 'chapa', null, 5000);             // Chapa confirms itself

        $response = $this->actingAs($this->makeUser('ministry-admin'))->get(route('ministry.payments.index'))->assertOk();

        $this->assertSame(['count' => 2, 'amount' => 2000.0], $response->viewData('waiting'));
        $response->assertSee('2,000.00 ETB in total')
            ->assertDontSee('Not Paid Yet PLC')
            ->assertDontSee('Online Payer')
            ->assertSeeInOrder(['Older Airline', 'Newer Bank'])     // longest waiting first
            ->assertSee('waiting 4 days');
    }

    public function test_an_empty_queue_says_so(): void
    {
        $this->actingAs($this->makeUser('ministry-admin'))->get(route('ministry.payments.index'))
            ->assertOk()
            ->assertSee('No receipts waiting');
    }
}
