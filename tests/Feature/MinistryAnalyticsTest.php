<?php

namespace Tests\Feature;

use App\Models\Graduate;
use App\Models\Verification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/** The analytics page shows every day and month in its range, nothing in the future, and real counts. */
class MinistryAnalyticsTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->travelTo(now()->setDate(2026, 11, 18)->setTime(12, 0));
    }

    private function page()
    {
        return $this->actingAs($this->makeUser('ministry-admin'))->get(route('ministry.analytics'))->assertOk();
    }

    public function test_every_day_of_the_last_30_is_listed_with_zeros(): void
    {
        $graduate = $this->makeGraduate($this->makeInstitution());
        foreach ([0, 0, 3, 40] as $i => $daysAgo) {
            Verification::create([
                'graduate_id' => $graduate->id, 'search_type' => 'certificate_number', 'search_query' => "Q{$i}",
                'verifier_ip' => '127.0.0.1', 'result' => 'found',
            ])->forceFill(['created_at' => now()->subDays($daysAgo)])->saveQuietly();
        }

        $daily = $this->page()->viewData('daily');

        $this->assertCount(30, $daily);                         // gaps are not skipped
        $this->assertSame('2026-11-18', $daily->last()['date']); // ends today
        $this->assertSame(2, $daily->last()['count']);
        $this->assertSame(1, $daily[26]['count']);               // three days ago
        $this->assertSame(3, $daily->sum('count'));              // 40 days ago is outside
    }

    public function test_months_stop_at_this_month(): void
    {
        $hei = $this->makeInstitution();
        $this->makeGraduate($hei, ['student_id_number' => 'A'])->forceFill(['created_at' => now()->subMonth()])->saveQuietly();

        $monthly = $this->page()->viewData('monthly');

        $this->assertCount(12, $monthly);
        $this->assertSame('November 2026', $monthly->last()['title']);   // no December still to come
        $this->assertSame('December 2025', $monthly->first()['title']);
        $this->assertSame(1, $monthly[10]['count']);
    }

    public function test_universities_show_records_and_the_share_verified(): void
    {
        $hei = $this->makeInstitution('AAU');
        foreach ([Graduate::STATUS_MOE_APPROVED, Graduate::STATUS_MOE_APPROVED, Graduate::STATUS_PENDING] as $i => $status) {
            $this->makeGraduate($hei, ['student_id_number' => "U{$i}", 'status' => $status]);
        }

        $this->page()
            ->assertSee('3 records')
            ->assertSee('66% verified')        // 2 of 3, rounded down: never shows 100% too early
            ->assertDontSee('67% verified');
    }

    public function test_pipeline_counts_each_step_and_rejections_separately(): void
    {
        $hei = $this->makeInstitution();
        foreach ([Graduate::STATUS_PENDING, Graduate::STATUS_VP_APPROVED, Graduate::STATUS_VP_APPROVED,
                  Graduate::STATUS_MOE_APPROVED, Graduate::STATUS_DEAN_REJECTED, Graduate::STATUS_MOE_REJECTED] as $i => $status) {
            $this->makeGraduate($hei, ['student_id_number' => "S{$i}", 'status' => $status]);
        }

        $response = $this->page();

        $this->assertSame([1, 0, 2, 1], array_column($response->viewData('pipeline'), 'count'));
        $this->assertSame([2, 0], array_column($response->viewData('stopped'), 'count'));
        $this->assertSame(2, $response->viewData('stats')['waiting']);
        $response->assertSee('Waiting for Ministry');
    }
}
