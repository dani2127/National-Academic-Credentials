<?php

namespace Tests\Feature;

use App\Mail\SubscriptionExpiringSoon;
use App\Models\EmployerSubscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

class SubscriptionScheduleTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->seedPlans();
        Mail::fake();
    }

    public function test_overdue_subscriptions_are_expired(): void
    {
        $overdue = $this->makeSubscription($this->makeUser('employer'), ['expires_at' => now()->subHour()]);
        $current = $this->makeSubscription($this->makeUser('employer'), ['expires_at' => now()->addDays(10)]);

        $this->artisan('subscriptions:expire')->assertSuccessful();

        $this->assertSame(EmployerSubscription::STATUS_EXPIRED, $overdue->fresh()->status);
        $this->assertSame(EmployerSubscription::STATUS_ACTIVE, $current->fresh()->status);
        $this->assertFalse($overdue->user->fresh()->hasActiveSubscription());
    }

    public function test_reminder_is_sent_only_on_the_matching_day(): void
    {
        $dueInSeven = $this->makeSubscription($this->makeUser('employer'), ['expires_at' => now()->addDays(7)->setTime(12, 0)]);
        $this->makeSubscription($this->makeUser('employer'), ['expires_at' => now()->addDays(3)]);
        $this->makeSubscription($this->makeUser('employer'), ['expires_at' => now()->addDays(20)]);

        $this->artisan('subscriptions:remind', ['--days' => 7])->assertSuccessful();

        Mail::assertQueued(SubscriptionExpiringSoon::class, 1);
        Mail::assertQueued(SubscriptionExpiringSoon::class, fn ($mail) => $mail->hasTo($dueInSeven->user->email));
    }

    public function test_reminder_email_renders(): void
    {
        $subscription = $this->makeSubscription($this->makeUser('employer'), ['expires_at' => now()->addDays(7)]);

        $html = (new SubscriptionExpiringSoon($subscription->load('user', 'plan')))->render();

        $this->assertStringContainsString('Basic', $html);
        $this->assertStringContainsString(route('employer.subscriptions.renew'), $html);
    }

    public function test_jobs_are_scheduled(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('subscriptions:expire')
            ->expectsOutputToContain('subscriptions:remind')
            ->assertSuccessful();
    }
}
