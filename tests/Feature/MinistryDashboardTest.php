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
        $this->makeGraduate($hei, ['first_name' => 'Newer', 'last_name' => 'One', 'student_id_number' => 'S1',
            'status' => Graduate::STATUS_VP_APPROVED, 'vp_approved_at' => now()->subDay()]);
        $this->makeGraduate($hei, ['first_name' => 'Older', 'last_name' => 'One', 'student_id_number' => 'S2',
            'status' => Graduate::STATUS_VP_APPROVED, 'vp_approved_at' => now()->subDays(9)]);

        $html = $this->actingAs($this->makeUser('ministry-admin'))->get(route('ministry.dashboard'))
            ->assertOk()->getContent();

        // The column used to read the removed HEI Admin sign-off and was always empty
        $this->assertStringContainsString('1 week ago', $html);
        $this->assertStringContainsString('1 day ago', $html);
        // Longest waiting first
        $this->assertLessThan(strpos($html, 'Newer One'), strpos($html, 'Older One'));
    }
}
