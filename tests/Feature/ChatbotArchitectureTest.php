<?php

namespace Tests\Feature;

use App\Models\ChatbotConversation;
use App\Models\ChatbotEscalation;
use App\Models\ChatbotFaq;
use App\Models\ChatbotMessage;
use App\Services\ChatbotService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * Bot audit, Phase 1: routing, intents and conversation state.
 */
class ChatbotArchitectureTest extends TestCase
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

    public function test_greetings_are_answered_in_both_languages_instead_of_escalated(): void
    {
        $this->say('selam')->assertJsonPath('type', 'keyword');
        $this->say('ሰላም')->assertJsonPath('type', 'keyword')
            ->assertJsonPath('reply', fn ($reply) => str_contains($reply, 'የNACVS ረዳት'));   // Amharic text → Amharic reply

        $this->assertSame(0, ChatbotEscalation::count());
    }

    public function test_short_words_match_whole_words_only(): void
    {
        // "hi" used to match inside "this"
        $this->say('this is about something else')->assertJsonPath('type', 'escalation');
    }

    public function test_yes_files_the_offered_fraud_report_on_the_server(): void
    {
        $this->say('ETH-2099-FAKE-000001')->assertJsonPath('action', 'offer_fraud_report');
        $this->say('yes')->assertJsonPath('type', 'fraud_reported');

        $report = ChatbotEscalation::fraudReports()->sole();
        $this->assertStringContainsString('ETH-2099-FAKE-000001', $report->user_question);

        // The offer is used up: another "yes" doesn't file a second report
        $this->say('yes');
        $this->assertSame(1, ChatbotEscalation::fraudReports()->count());
    }

    public function test_a_question_containing_report_is_not_taken_as_yes(): void
    {
        $this->say('ETH-2099-FAKE-000002')->assertJsonPath('action', 'offer_fraud_report');
        $this->say('how do I report a data error?');

        $this->assertSame(0, ChatbotEscalation::fraudReports()->count());
    }

    public function test_unanswered_questions_join_one_ticket_and_are_counted_as_escalations(): void
    {
        $this->say('qwerty one');
        $this->say('qwerty two');

        $ticket = ChatbotEscalation::sole();
        $this->assertStringContainsString('qwerty one', $ticket->user_question);
        $this->assertStringContainsString('qwerty two', $ticket->user_question);

        $conversation = ChatbotConversation::sole();
        $this->assertSame(2, $conversation->message_count);
        $this->assertSame(2, ChatbotMessage::where('sender', 'bot')->where('layer', 'escalation')->count());
        $this->assertSame(0, ChatbotMessage::where('sender', 'user')->whereNotNull('layer')->count());
    }

    public function test_staff_reply_reaches_the_visitors_chat(): void
    {
        $this->seedRoles();
        $this->say('qwerty question for staff');
        $ticket = ChatbotEscalation::sole();

        $this->actingAs($this->makeUser('chatbot-admin', null))
            ->post(route('chatbot.admin.escalations.resolve', $ticket), ['staff_response' => 'Here is the answer.'])
            ->assertSessionHas('success');
        auth()->logout();

        $this->getJson(route('chatbot.history'))
            ->assertOk()
            ->assertJsonFragment(['layer' => 'staff'])
            ->assertJsonPath('messages', fn ($messages) => str_contains(collect($messages)->last()['text'], 'Here is the answer.'));
    }

    public function test_history_is_empty_for_a_visitor_who_never_chatted(): void
    {
        $this->getJson(route('chatbot.history'))->assertOk()->assertExactJson(['messages' => [], 'waiting_for_staff' => false]);
    }

    public function test_one_conversation_per_session(): void
    {
        $chatbot = app(ChatbotService::class);
        $chatbot->conversationFor('session-a');
        $chatbot->conversationFor('session-a');
        $this->assertSame(1, ChatbotConversation::count());

        $this->expectException(UniqueConstraintViolationException::class);
        ChatbotConversation::create(['session_id' => 'session-a', 'language' => 'en']);
    }

    public function test_most_specific_faq_wins_and_short_keywords_match_whole_words(): void
    {
        ChatbotFaq::create(['category' => 'verification', 'language' => 'en', 'keywords' => ['verify'], 'question' => 'Verify?', 'answer' => 'GENERIC']);
        ChatbotFaq::create(['category' => 'verification', 'language' => 'en', 'keywords' => ['verify', 'qr code'], 'question' => 'QR?', 'answer' => 'QR ANSWER']);
        ChatbotFaq::create(['category' => 'general', 'language' => 'en', 'keywords' => ['id'], 'question' => 'ID?', 'answer' => 'ID ANSWER']);

        $this->say('how do I verify with a qr code')->assertJsonPath('reply', 'QR ANSWER');
        $this->say('I paid already')->assertJsonPath('reply', fn ($reply) => $reply !== 'ID ANSWER');
    }

    public function test_ai_sees_the_new_question_once_and_cache_respects_language(): void
    {
        config(['services.groq.api_key' => 'test-key']);
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => 'AI answer']]], 'usage' => ['total_tokens' => 10]])]);

        $this->say('what documents do registrars need');
        $this->say('and for diploma holders?');

        Http::assertSent(function (Request $request) {
            $contents = collect($request['messages'])->pluck('content');
            $question = "<visitor_question>\nand for diploma holders?\n</visitor_question>";

            return $contents->last() === $question
                && $contents->filter(fn ($c) => $c === $question)->count() === 1;
        });

        // Same question in Amharic mode must not be served the cached English answer
        $this->say('what documents do registrars need', 'am');
        Http::assertSentCount(3);
    }
}
