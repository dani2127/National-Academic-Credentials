<?php

namespace Tests\Feature;

use App\Models\Graduate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * The graduate's "Approval Progress" ticks each step that really happened:
 * Submitted, Dean, VP, Ministry.
 */
class GraduateProgressStepsTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    /** @return array{done: int, current: ?string, rejected: ?string} */
    private function progressFor(array $attributes): array
    {
        $user = $this->makeUser('graduate');
        $this->makeGraduate($this->makeInstitution(), $attributes + ['user_id' => $user->id]);

        $html = $this->actingAs($user)->get(route('graduate.credential'))->assertOk()->getContent();
        $html = substr($html, strpos($html, 'progress-steps'));
        $html = substr($html, 0, strpos($html, '</ol>'));

        preg_match('/aria-current="step".*?<div class="small[^"]*">\s*(.+?)\s*<\/div>/s', $html, $current);
        preg_match('/is-rejected.*?<div class="small[^"]*">\s*(.+?)\s*<\/div>/s', $html, $rejected);

        return [
            'done'     => substr_count($html, 'class="step is-done"'),
            'current'  => $current[1] ?? null,
            'rejected' => $rejected[1] ?? null,
            'heiAdminSteps' => substr_count($html, 'HEI Admin'),
            'waitingLines' => preg_match('/step-line is-done[^>]*><\/li>\s*<li class="step is-current"/', $html),
        ];
    }

    public function test_vp_approved_waits_for_the_ministry(): void
    {
        $progress = $this->progressFor(['status' => Graduate::STATUS_VP_APPROVED]);

        $this->assertSame(3, $progress['done']);   // Submitted, Dean, VP
        $this->assertSame('Ministry', $progress['current']);
        $this->assertSame(0, $progress['waitingLines']);   // no green line runs into the waiting Ministry step
        $this->assertSame(0, $progress['heiAdminSteps']);  // the HEI Admin manages, it is not an approval step
    }

    public function test_pending_record_waits_for_the_dean(): void
    {
        $progress = $this->progressFor(['status' => Graduate::STATUS_PENDING]);

        $this->assertSame(1, $progress['done']);
        $this->assertSame('Dean Review', $progress['current']);
    }

    public function test_rejection_marks_the_step_that_rejected(): void
    {
        $progress = $this->progressFor(['status' => Graduate::STATUS_VP_REJECTED]);

        $this->assertSame(2, $progress['done']);   // Submitted, Dean
        $this->assertSame('VP Review', $progress['rejected']);
    }
}
