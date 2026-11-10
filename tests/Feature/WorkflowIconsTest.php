<?php

namespace Tests\Feature;

use App\Models\ApprovalWorkflow;
use App\Models\Graduate;
use App\Support\Emoji;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/** Approval timelines and chatbot text use Phosphor icons, never emoji. */
class WorkflowIconsTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    public function test_graduate_timeline_shows_icons_not_emoji(): void
    {
        $this->seedRoles();
        $user = $this->makeUser('graduate');
        $graduate = $this->makeGraduate($this->makeInstitution(), ['status' => Graduate::STATUS_DEAN_APPROVED, 'user_id' => $user->id]);
        foreach (['submitted', 'dean_approved', 'vp_rejected'] as $action) {
            ApprovalWorkflow::create(['graduate_id' => $graduate->id, 'actor_id' => $user->id, 'action' => $action, 'stage' => 'hei']);
        }

        $html = $this->actingAs($user)->get(route('graduate.credential'))->assertOk()->getContent();

        $this->assertStringContainsString('timeline-icon--primary', $html);
        $this->assertStringContainsString('ph-paper-plane-tilt', $html);
        $this->assertStringContainsString('timeline-icon--success', $html);
        $this->assertStringContainsString('timeline-icon--danger', $html);
        $this->assertDoesNotMatchRegularExpression('/[\x{2705}\x{274C}\x{1F4E4}\x{1F3C6}]/u', $html);
    }

    public function test_chatbot_status_emoji_become_icons(): void
    {
        $html = Emoji::icons("\u{2705} Verified\n1\u{FE0F}\u{20E3} Enter it\n\u{1F44B} Hello \u{1F393}");

        $this->assertStringContainsString('ph-check-circle', $html);
        $this->assertStringContainsString('1. Enter it', $html);
        $this->assertStringContainsString('Hello', $html);
        $this->assertDoesNotMatchRegularExpression('/[\x{2705}\x{20E3}\x{1F44B}\x{1F393}]/u', $html);
    }
}
