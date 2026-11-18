<?php

namespace Tests\Feature;

use App\Models\Graduate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

class MinistryDashboardTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_queue_shows_when_the_university_approved_oldest_first(): void
    {
        $hei = $this->makeInstitution('AAU');
        $this->makeGraduate($hei, ['first_name' => 'newer', 'last_name' => 'one', 'student_id_number' => 'S1',
            'status' => Graduate::STATUS_VP_APPROVED, 'vp_approved_at' => now()->subDay()]);
        $this->makeGraduate($hei, ['first_name' => 'older', 'last_name' => 'one', 'student_id_number' => 'S2',
            'status' => Graduate::STATUS_VP_APPROVED, 'vp_approved_at' => now()->subDays(9)]);

        $html = $this->actingAs($this->makeUser('ministry-admin'))->get(route('ministry.dashboard'))
            ->assertOk()->getContent();

        // The column used to read the removed HEI Admin sign-off and was always empty
        $this->assertStringContainsString('1 week ago', $html);
        $this->assertStringContainsString('1 day ago', $html);
        // Longest waiting first, names in title case
        $this->assertLessThan(strpos($html, 'Newer One'), strpos($html, 'Older One'));
    }

    public function test_last_seven_days_counts_ministry_approvals_per_day(): void
    {
        $hei = $this->makeInstitution();
        foreach ([0, 0, 2, 10] as $i => $daysAgo) {
            $this->makeGraduate($hei, ['student_id_number' => "A{$i}", 'status' => Graduate::STATUS_MOE_APPROVED,
                'moe_approved_at' => now()->subDays($daysAgo)]);
        }

        $week = $this->actingAs($this->makeUser('ministry-admin'))->get(route('ministry.dashboard'))->viewData('week');

        $this->assertCount(7, $week);
        $this->assertSame(2, $week->last()['count']);   // today
        $this->assertSame(1, $week[4]['count']);        // two days ago
        $this->assertSame(3, $week->sum('count'));      // ten days ago is outside the window
    }
}
