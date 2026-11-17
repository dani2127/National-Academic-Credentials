<?php

namespace Tests\Feature;

use App\Models\EmployerSubscription;
use App\Models\SubscriptionPayment;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

class SubscriptionLifecycleTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->seedPlans();
    }

    private function service(): SubscriptionService
    {
        return app(SubscriptionService::class);
    }

    public function test_renewal_keeps_access_until_paid_then_extends_and_resets_quota(): void
    {
        $employer = $this->makeUser('employer');
        $subscription = $this->makeSubscription($employer, ['expires_at' => now()->addDays(10), 'quota_used' => 40]);
        $originalExpiry = $subscription->expires_at->copy();

        $this->actingAs($employer)
            ->post(route('employer.subscriptions.renew.process'), ['payment_method' => 'bank_transfer'])
            ->assertRedirect();

        $subscription->refresh();
        $this->assertSame(EmployerSubscription::STATUS_ACTIVE, $subscription->status, 'still usable while the renewal is unpaid');
        $this->assertTrue($subscription->expires_at->equalTo($originalExpiry), 'expiry only moves once paid');
        $this->assertTrue($employer->fresh()->hasActiveSubscription());

        $payment = SubscriptionPayment::where('purpose', SubscriptionPayment::PURPOSE_RENEW)->sole();
        $this->assertEquals(500, $payment->amount, 'renewal is one month at the monthly price');

        $this->service()->completePayment($payment, null);

        $subscription->refresh();
        $this->assertTrue($subscription->expires_at->equalTo($originalExpiry->copy()->addMonth()));
        $this->assertSame(0, $subscription->quota_used);
    }

    public function test_second_renewal_while_one_is_unpaid_is_refused(): void
    {
        $employer = $this->makeUser('employer');
        $this->makeSubscription($employer);

        $this->actingAs($employer)->post(route('employer.subscriptions.renew.process'), ['payment_method' => 'bank_transfer']);
        $this->actingAs($employer)->post(route('employer.subscriptions.renew.process'), ['payment_method' => 'bank_transfer'])
            ->assertSessionHas('error');

        $this->assertSame(1, SubscriptionPayment::where('purpose', SubscriptionPayment::PURPOSE_RENEW)->count());
    }

    public function test_upgrade_switches_plan_only_after_payment(): void
    {
        $employer = $this->makeUser('employer');
        $subscription = $this->makeSubscription($employer);

        $this->actingAs($employer)->post(route('employer.subscriptions.upgrade.process'), [
            'plan_slug' => 'premium',
            'payment_method' => 'bank_transfer',
        ]);

        $subscription->refresh();
        $this->assertSame('basic', $subscription->plan_type);
        $this->assertSame(EmployerSubscription::STATUS_ACTIVE, $subscription->status);

        $payment = SubscriptionPayment::where('purpose', SubscriptionPayment::PURPOSE_UPGRADE)->sole();
        $this->service()->completePayment($payment, null);

        $subscription->refresh();
        $this->assertSame('premium', $subscription->plan_type);
        $this->assertSame($subscription->plan->monthly_quota, $subscription->monthly_quota);
    }

    public function test_upgrade_price_gives_credit_for_the_unused_days(): void
    {
        $this->freezeTime();
        $employer = $this->makeUser('employer');
        // Basic is 500/month, Premium 1500/month; 15 days left
        $this->makeSubscription($employer, ['expires_at' => now()->addDays(15)]);

        $this->actingAs($employer)->post(route('employer.subscriptions.upgrade.process'), [
            'plan_slug' => 'premium',
            'payment_method' => 'bank_transfer',
        ]);

        // New plan 1500/30*15 = 750.00, credit 500/30*15 = 250.00 → pay 500.00
        $payment = SubscriptionPayment::where('purpose', SubscriptionPayment::PURPOSE_UPGRADE)->sole();
        $this->assertEquals(500.00, $payment->amount);
        $this->assertStringContainsString('credit 250.00', $payment->notes);
    }

    public function test_switching_to_a_cheaper_plan_is_free_and_immediate(): void
    {
        $this->freezeTime();
        $employer = $this->makeUser('employer');
        $subscription = $this->makeSubscription($employer, [
            'plan_type' => 'premium', 'monthly_quota' => 200, 'price' => 1500, 'expires_at' => now()->addDays(15),
        ]);

        $this->actingAs($employer)->post(route('employer.subscriptions.upgrade.process'), [
            'plan_slug' => 'basic',
            'payment_method' => 'chapa',
        ])->assertRedirect(route('employer.subscriptions.current'));

        $subscription->refresh();
        $this->assertSame('basic', $subscription->plan_type);
        $this->assertSame(now()->addDays(15)->timestamp, $subscription->expires_at->timestamp, 'expiry unchanged');

        $payment = SubscriptionPayment::where('purpose', SubscriptionPayment::PURPOSE_UPGRADE)->sole();
        $this->assertEquals(0, $payment->amount);
        $this->assertSame(SubscriptionPayment::STATUS_COMPLETED, $payment->status);
    }

    public function test_upgrade_page_shows_the_price_breakdown(): void
    {
        $this->freezeTime();
        $employer = $this->makeUser('employer');
        $this->makeSubscription($employer, ['expires_at' => now()->addDays(15)]);

        $this->actingAs($employer)->get(route('employer.subscriptions.upgrade'))
            ->assertOk()
            ->assertSee('Credit for your current plan')
            ->assertSee('250.00 ETB')   // credit
            ->assertSee('750.00 ETB')   // premium for 15 days
            ->assertSee('500.00 ETB');  // to pay
    }

    public function test_unpaid_new_subscription_is_reused_not_duplicated(): void
    {
        $employer = $this->makeUser('employer');
        $form = ['billing_period' => 'monthly', 'payment_method' => 'bank_transfer'];

        $this->actingAs($employer)->post(route('employer.subscriptions.subscribe', 'basic'), $form);
        $this->actingAs($employer)->post(route('employer.subscriptions.subscribe', 'basic'), $form)
            ->assertSessionHas('error');

        $this->assertSame(1, EmployerSubscription::where('user_id', $employer->id)->count());
    }

    public function test_quota_cannot_be_overspent(): void
    {
        $subscription = $this->makeSubscription($this->makeUser('employer'), ['monthly_quota' => 2, 'quota_used' => 1]);

        $this->assertTrue($this->service()->consumeQuota($subscription));
        $this->assertFalse($this->service()->consumeQuota($subscription));
        $this->assertSame(2, $subscription->fresh()->quota_used);
    }

    public function test_monthly_quota_resets_after_a_month(): void
    {
        $due = $this->makeSubscription($this->makeUser('employer'), [
            'starts_at' => now()->subMonths(2), 'quota_reset_at' => now()->subMonth()->subDay(), 'quota_used' => 50,
        ]);
        $notDue = $this->makeSubscription($this->makeUser('employer'), [
            'quota_reset_at' => now()->subDays(3), 'quota_used' => 20,
        ]);

        $this->artisan('subscriptions:reset-quotas')->assertSuccessful();

        $this->assertSame(0, $due->fresh()->quota_used);
        $this->assertSame(20, $notDue->fresh()->quota_used);
    }

    public function test_manual_proof_upload_works_for_telebirr_and_shows_waiting_state(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $employer = $this->makeUser('employer');
        $result = $this->service()->createSubscription($employer, 'basic', 'monthly', 'telebirr');
        $payment = $result['payment'];

        $this->actingAs($employer)->post(route('employer.subscriptions.payment.upload-proof', $payment), [
            'payment_proof' => \Illuminate\Http\UploadedFile::fake()->image('receipt.jpg'),
            'transaction_id' => 'TB-12345',
        ])->assertSessionHas('success');

        $payment->refresh();
        $this->assertSame('receipt.jpg', $payment->payment_proof_path);
        $this->assertNotEmpty($payment->makeVisible('payment_proof_data')->payment_proof_data, 'the receipt is kept in the database');
        $this->assertSame([], \Illuminate\Support\Facades\Storage::disk('local')->allFiles(), 'nothing on disk to lose on restart');

        $this->actingAs($employer)->get(route('employer.subscriptions.payment', $payment))
            ->assertOk()
            ->assertSee(__('nacvs.waiting_ministry_verification'));

        // The Ministry can open the receipt (it survives a server restart)
        $this->actingAs($this->makeUser('ministry-admin'))->get(route('ministry.payments.download-proof', $payment))
            ->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }
}
