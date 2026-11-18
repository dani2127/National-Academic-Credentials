<?php

namespace Tests\Feature;

use App\Models\Graduate;
use App\Models\Verification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * Dashboard figures with the awkward cases real data produces: the same month last year,
 * the hours just after midnight in Ethiopia (UTC+3), deleted records.
 */
class DashboardNumbersTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function approved(string $utcTime, string $id): Graduate
    {
        return $this->makeGraduate($this->institution ??= $this->makeInstitution(), [
            'student_id_number' => $id, 'status' => Graduate::STATUS_MOE_APPROVED, 'moe_approved_at' => $utcTime,
        ]);
    }

    private ?\App\Models\HigherEducationInstitution $institution = null;

    private function ministryStats(): array
    {
        return $this->actingAs($this->makeUser('ministry-admin'))->get(route('ministry.dashboard'))->viewData('stats');
    }

    public function test_this_month_does_not_count_the_same_month_last_year(): void
    {
        $this->travelTo('2026-11-18 09:00:00');                // 12:00 in Addis Ababa
        $this->approved('2026-11-05 10:00:00', 'A');
        $this->approved('2025-11-05 10:00:00', 'B');           // a year ago

        $this->assertSame(1, $this->ministryStats()['approved_month']);
    }

    public function test_today_follows_the_ethiopian_day_not_utc(): void
    {
        // 23:30 UTC on the 17th is 02:30 on the 18th in Addis Ababa
        $this->travelTo('2026-11-18 06:00:00');                // 09:00 on the 18th in Addis Ababa
        $this->approved('2026-11-17 23:30:00', 'A');           // today (02:30 local)
        $this->approved('2026-11-17 20:30:00', 'B');           // yesterday (23:30 local)

        $stats = $this->ministryStats();
        $this->assertSame(1, $stats['approved_today']);
    }

    public function test_analytics_days_follow_the_ethiopian_day(): void
    {
        $this->travelTo('2026-11-18 06:00:00');
        $graduate = $this->approved('2026-11-01 08:00:00', 'A');
        foreach (['2026-11-17 22:00:00', '2026-11-17 20:00:00'] as $i => $at) {   // 01:00 on the 18th / 23:00 on the 17th, local
            Verification::create(['graduate_id' => $graduate->id, 'search_type' => 'certificate_number',
                'search_query' => "Q{$i}", 'verifier_ip' => '127.0.0.1'])->forceFill(['created_at' => $at])->saveQuietly();
        }

        $daily = $this->actingAs($this->makeUser('ministry-admin'))->get(route('ministry.analytics'))->viewData('daily');

        $this->assertSame('2026-11-18', $daily->last()['date']);
        $this->assertSame(1, $daily->last()['count']);          // the 01:00 lookup
        $this->assertSame(1, $daily[28]['count']);              // the 23:00 lookup, on the 17th
    }

    public function test_revenue_counts_money_when_it_was_paid(): void
    {
        $this->travelTo('2026-11-18 06:00:00');
        $this->seedPlans();
        $employer = $this->makeUser('employer');
        $service = app(\App\Services\SubscriptionService::class);

        // Started 40 days ago, paid yesterday: yesterday's revenue
        $late = $service->createSubscription($employer, 'basic', 'monthly', 'bank_transfer')['payment'];
        $late->forceFill(['created_at' => now()->subDays(40), 'status' => 'completed', 'paid_at' => '2026-11-17 08:00:00', 'amount' => 500])->saveQuietly();
        // Started and paid 40 days ago: outside the 30 days
        $old = $service->createSubscription($employer, 'basic', 'monthly', 'bank_transfer')['payment'];
        $old->forceFill(['created_at' => now()->subDays(40), 'status' => 'completed', 'paid_at' => now()->subDays(40), 'amount' => 1500])->saveQuietly();
        // Paid at 01:00 Addis Ababa time today (22:00 UTC yesterday)
        $night = $service->createSubscription($employer, 'basic', 'monthly', 'chapa')['payment'];
        $night->forceFill(['status' => 'completed', 'paid_at' => '2026-11-17 22:00:00', 'amount' => 5000])->saveQuietly();

        $stats = app(\App\Services\PaymentService::class)->getPaymentStatistics(30);

        $this->assertSame(5500.0, $stats['total_revenue']);
        $this->assertSame(2, $stats['completed_count']);
        $this->assertSame(500.0, $stats['daily_revenue']['2026-11-17']);
        $this->assertSame(5000.0, $stats['daily_revenue']['2026-11-18']);
    }

    public function test_deleted_records_are_not_counted(): void
    {
        $this->travelTo('2026-11-18 09:00:00');
        $this->approved('2026-11-18 08:00:00', 'A');
        $this->approved('2026-11-18 08:00:00', 'B')->delete();

        $stats = $this->ministryStats();
        $this->assertSame(1, $stats['total_approved']);
        $this->assertSame(1, $stats['approved_today']);

        $analytics = $this->actingAs($this->makeUser('ministry-admin'))->get(route('ministry.analytics'));
        $this->assertSame(1, $analytics->viewData('stats')['in_register']);
        $this->assertSame(1, $analytics->viewData('universities')->first()->graduates_count);
    }
}
