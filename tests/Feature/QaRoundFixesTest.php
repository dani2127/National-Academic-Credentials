<?php

namespace Tests\Feature;

use App\Models\ChatbotConversation;
use App\Models\ChatbotEscalation;
use App\Models\Graduate;
use App\Models\HigherEducationInstitution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * Bugs found in the full-role QA walkthrough (October 2026).
 */
class QaRoundFixesTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        config(['services.groq.api_key' => null]); // never call the real AI in tests
    }

    public function test_the_approve_panel_follows_the_approval_chain(): void
    {
        $hei = $this->makeInstitution();
        $graduate = $this->makeGraduate($hei);
        $dean = $this->makeUser('hei-dean', $hei);
        $vp = $this->makeUser('hei-vp', $hei);
        $registrar = $this->makeUser('hei-registrar', $hei);

        // Before: the Dean saw no Approve button at all, so nothing could move forward
        $this->actingAs($dean)->get(route('hei.graduates.show', $graduate))
            ->assertSee('Approve &amp; Forward to Vice President', false);
        $this->actingAs($vp)->get(route('hei.graduates.show', $graduate))
            ->assertDontSee('Approve &amp; Forward', false);
        $this->actingAs($registrar)->get(route('hei.graduates.show', $graduate))
            ->assertSee('Waiting for')->assertDontSee('HEI Admin must approve');

        $this->actingAs($dean)->post(route('hei.graduates.approve', $graduate));
        $this->actingAs($vp)->get(route('hei.graduates.show', $graduate))
            ->assertSee('Approve &amp; Forward to Ministry', false);
    }

    public function test_hei_admin_can_sign_off_only_once_and_keeps_earlier_remarks(): void
    {
        $hei = $this->makeInstitution();
        $graduate = $this->makeGraduate($hei, [
            'status' => Graduate::STATUS_VP_APPROVED,
            'remarks' => 'Checked by VP',
        ]);
        $admin = $this->makeUser('hei-admin', $hei);

        $this->actingAs($admin)->get(route('hei.graduates.show', $graduate))->assertSee('Record HEI Sign-off');
        $this->actingAs($admin)->post(route('hei.graduates.approve', $graduate))->assertSessionHas('success');

        $graduate->refresh();
        $this->assertSame('Checked by VP', $graduate->remarks);   // a sign-off without remarks used to wipe it
        $this->assertNotNull($graduate->hei_approved_by);

        $this->actingAs($admin)->get(route('hei.graduates.show', $graduate))->assertDontSee('Record HEI Sign-off');
        $this->actingAs($admin)->post(route('hei.graduates.approve', $graduate))->assertSessionHas('error');
    }

    public function test_days_waiting_is_a_whole_number(): void
    {
        $hei = $this->makeInstitution();
        $graduate = $this->makeGraduate($hei);
        $graduate->forceFill(['created_at' => now()->subHours(30)])->saveQuietly();   // waiting 1.25 days

        $this->actingAs($this->makeUser('hei-dean', $hei))->get(route('hei.approvals'))
            ->assertSee('>1d<', false)
            ->assertDontSee('0.0');
    }

    public function test_chat_fraud_reports_reach_the_ministry(): void
    {
        $this->postJson(route('chatbot.report-fraud'), ['cert_number' => 'ETH-2099-FAKE-000001'])->assertOk();
        $report = ChatbotEscalation::fraudReports()->firstOrFail();

        $ministry = $this->makeUser('ministry-admin');
        $this->actingAs($ministry)->get(route('ministry.fraud'))
            ->assertSee('ETH-2099-FAKE-000001')
            ->assertSee('Mark reviewed');

        $this->actingAs($ministry)->post(route('ministry.fraud.reports.resolve', $report), ['notes' => 'No such certificate exists'])
            ->assertSessionHas('success');
        $this->assertSame('resolved', $report->fresh()->status);
        $this->assertSame($ministry->id, $report->fresh()->resolved_by);
    }

    public function test_ministry_cannot_close_a_non_fraud_chat_ticket_from_the_fraud_page(): void
    {
        $conversation = ChatbotConversation::create(['session_id' => 'qa-1', 'user_role' => 'guest', 'language' => 'en']);
        $ticket = ChatbotEscalation::create([
            'conversation_id' => $conversation->id, 'user_question' => 'Hello?',
            'escalation_type' => 'chatbot_admin', 'status' => 'open',
        ]);

        $this->actingAs($this->makeUser('ministry-admin'))
            ->post(route('ministry.fraud.reports.resolve', $ticket))
            ->assertNotFound();
        $this->assertSame('open', $ticket->fresh()->status);
    }

    public function test_switching_chat_language_mid_conversation_takes_effect(): void
    {
        $this->postJson(route('chatbot.message'), ['message' => 'hello', 'lang' => 'en'])->assertOk();
        $this->postJson(route('chatbot.message'), ['message' => 'qwertyuiop zxcvbnm', 'lang' => 'am'])
            ->assertOk()
            ->assertJsonPath('reply', fn ($reply) => str_contains($reply, 'አስተላልፌያለሁ'));   // Amharic fallback

        $this->assertSame('am', ChatbotConversation::latest('id')->first()->language);
    }

    public function test_institution_type_and_year_are_saved(): void
    {
        $this->actingAs($this->makeUser('super-admin'))->post(route('admin.institutions.store'), [
            'name' => 'QA Test College', 'short_name' => 'QATC', 'institution_type' => 'College',
            'moe_registration_number' => 'MOE-QA-01', 'established_year' => 2015,
            'city' => 'Hawassa', 'region' => 'Sidama',
        ])->assertSessionHas('success');

        $hei = HigherEducationInstitution::where('short_name', 'QATC')->firstOrFail();
        $this->assertSame('College', $hei->institution_type);
        $this->assertSame(2015, (int) $hei->established_year);
        $this->assertTrue($hei->is_active);
    }
}
