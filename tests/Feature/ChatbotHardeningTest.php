<?php

namespace Tests\Feature;

use App\Models\ChatbotConversation;
use App\Models\ChatbotEscalation;
use App\Models\ChatbotMessage;
use App\Models\Graduate;
use App\Services\ChatbotService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * Bot audit, Phase 3: protecting the server from the AI, privacy, spending limits,
 * retention, feedback and polling.
 */
class ChatbotHardeningTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.groq.api_key' => null]); // never call the real AI in tests
    }

    private function say(string $message, string $lang = 'en')
    {
        return $this->postJson(route('chatbot.message'), ['message' => $message, 'lang' => $lang])->assertOk();
    }

    private function fakeAi(int $tokens = 40): void
    {
        config(['services.groq.api_key' => 'test-key']);
        Http::fake(['*' => Http::response([
            'choices' => [['message' => ['content' => 'An answer about NACVS.'], 'finish_reason' => 'stop']],
            'usage'   => ['total_tokens' => $tokens],
        ])]);
    }

    // ── C1: the AI can't tie up the server ──

    public function test_ai_is_paused_after_three_failures(): void
    {
        config(['services.groq.api_key' => 'test-key']);
        Http::fake(['*' => Http::response('Service Unavailable', 503)]);

        foreach (['first long question', 'second long question', 'third long question'] as $question) {
            $this->say($question)->assertJsonPath('type', 'ai_unavailable');
        }
        $this->say('fourth long question')->assertJsonPath('type', 'ai_unavailable');

        Http::assertSentCount(3);   // the 4th visitor didn't wait for a failing AI
    }

    public function test_no_more_than_the_allowed_number_of_ai_calls_run_at_once(): void
    {
        $this->fakeAi();
        config(['services.groq.max_parallel' => 1]);
        Cache::lock('chatbot_ai_slot_1', 30)->get();   // another visitor's AI call is running

        $this->say('what documents do registrars need')->assertJsonPath('type', 'ai_unavailable');
        Http::assertNothingSent();
    }

    // ── C4: spending limits ──

    public function test_ai_answers_per_conversation_are_capped(): void
    {
        $this->fakeAi();
        config(['services.groq.per_conversation_daily' => 2]);

        $this->say('first detailed question about records')->assertJsonPath('type', 'ai');
        $this->say('second detailed question about records')->assertJsonPath('type', 'ai');
        $this->say('third detailed question about records')->assertJsonPath('type', 'ai_limit');

        Http::assertSentCount(2);
    }

    public function test_daily_token_budget_stops_ai_calls(): void
    {
        $this->fakeAi(60);
        config(['services.groq.daily_token_budget' => 50]);

        $this->say('first detailed question about records')->assertJsonPath('type', 'ai');
        $this->say('second detailed question about records')->assertJsonPath('type', 'ai_unavailable');

        Http::assertSentCount(1);
    }

    // ── C2: personal data stays here ──

    public function test_personal_data_is_masked_and_lookup_results_are_not_sent_to_the_ai(): void
    {
        $hei = $this->makeInstitution();
        $this->makeGraduate($hei, ['status' => Graduate::STATUS_MOE_APPROVED, 'certificate_number' => 'ETH-2025-TU-000001']);
        $this->say('ETH-2025-TU-000001');   // verified reply contains "Abebe Kebede"
        $this->say('my id is FID-123456');  // answered by the Fayda layer; stays in the history

        $this->fakeAi();
        $this->say('mail me at abebe@example.com or call 0911 223 344 about my records');

        Http::assertSent(function (Request $request) {
            $sent = json_encode($request['messages'], JSON_UNESCAPED_UNICODE);

            return !str_contains($sent, 'Abebe Kebede') && !str_contains($sent, 'ETH-2025-TU-000001')
                && !str_contains($sent, 'FID-123456') && str_contains($sent, '[FAYDA ID]')
                && !str_contains($sent, 'abebe@example.com') && str_contains($sent, '[EMAIL]')
                && !str_contains($sent, '0911 223 344') && str_contains($sent, '[PHONE]');
        });
    }

    // ── C3: logs ──

    public function test_database_errors_are_logged_without_the_visitors_text(): void
    {
        $this->mock(ChatbotService::class, fn ($mock) => $mock->shouldReceive('respond')
            ->andThrow(new QueryException('sqlite', 'insert into chatbot_messages (content) values (?)', ['my private question'], new \Exception('constraint failed'))));
        Log::spy();

        $this->say('my private question')->assertJsonPath('type', 'error');

        Log::shouldHaveReceived('error')->withArgs(fn ($message, $context = []) =>
            !str_contains($message . json_encode($context), 'my private question'))->once();
    }

    // ── M1: retention ──

    public function test_old_conversations_are_pruned_unless_staff_still_owe_an_answer(): void
    {
        $chatbot = app(ChatbotService::class);
        $old = $chatbot->conversationFor('old-session');
        $waiting = $chatbot->conversationFor('waiting-session');
        $recent = $chatbot->conversationFor('recent-session');
        ChatbotMessage::create(['conversation_id' => $old->id, 'sender' => 'user', 'content' => 'old question']);
        $chatbot->escalate($waiting->id, 'still open', 'chatbot_admin');
        ChatbotConversation::whereIn('id', [$old->id, $waiting->id])->update(['updated_at' => now()->subDays(100)]);

        $this->artisan('model:prune', ['--model' => [ChatbotConversation::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertSame(0, ChatbotMessage::where('conversation_id', $old->id)->count());
        $this->assertModelExists($waiting);
        $this->assertModelExists($recent);
    }

    // ── M4: feedback ──

    public function test_visitors_can_rate_only_bot_answers_in_their_own_chat(): void
    {
        $answerId = $this->say('hello')->json('message_id');

        $this->postJson(route('chatbot.feedback'), ['message_id' => $answerId, 'helpful' => false])->assertOk();
        $this->assertSame(-1, ChatbotMessage::find($answerId)->feedback);

        // Their own question isn't a bot answer
        $questionId = ChatbotMessage::where('sender', 'user')->value('id');
        $this->postJson(route('chatbot.feedback'), ['message_id' => $questionId, 'helpful' => true])->assertNotFound();

        // Someone else's conversation
        $other = app(ChatbotService::class)->conversationFor('someone-else');
        $otherAnswer = ChatbotMessage::create(['conversation_id' => $other->id, 'sender' => 'bot', 'content' => 'x', 'layer' => 'keyword']);
        $this->postJson(route('chatbot.feedback'), ['message_id' => $otherAnswer->id, 'helpful' => true])->assertNotFound();
        $this->assertNull($otherAnswer->fresh()->feedback);
    }

    public function test_dashboard_shows_ratings_and_ai_usage(): void
    {
        $this->seedRoles();
        $this->actingAs($this->makeUser('chatbot-admin'))
            ->get(route('chatbot.admin.dashboard'))
            ->assertOk()->assertSee('Answer Ratings')->assertSee('AI Usage Today');
    }

    // ── P1: the widget polls only while waiting for staff ──

    public function test_waiting_for_staff_is_reported_until_staff_answer(): void
    {
        $this->seedRoles();
        $this->say('qwerty question for staff')->assertJsonPath('waiting_for_staff', true);
        $this->getJson(route('chatbot.history'))->assertJsonPath('waiting_for_staff', true);

        $ticket = ChatbotEscalation::sole();
        $this->actingAs($this->makeUser('chatbot-admin'))
            ->post(route('chatbot.admin.escalations.resolve', $ticket), ['staff_response' => 'Answered.']);
        auth()->logout();

        $this->getJson(route('chatbot.history'))->assertJsonPath('waiting_for_staff', false);
    }

    public function test_fraud_reports_do_not_keep_the_widget_polling(): void
    {
        $this->say('ETH-2099-FAKE-000001');
        $this->say('yes')->assertJsonPath('type', 'fraud_reported')->assertJsonPath('waiting_for_staff', false);
    }
}
