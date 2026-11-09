<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Amharic questions are answered by Gemini (Groq's free models write poor Amharic);
 * English stays on Groq, and each provider stands in for the other.
 */
class ChatbotGeminiTest extends TestCase
{
    use RefreshDatabase;

    private const AMHARIC_QUESTION = 'የምረቃ ልብስ ከየት መከራየት እችላለሁ እና ስንት ያስከፍላል';
    private const ENGLISH_QUESTION = 'where can I rent a graduation gown and how much does it cost';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.groq.api_key'   => 'groq-test-key',
            'services.gemini.api_key' => 'gemini-test-key',
        ]);
    }

    private function say(string $message, string $lang)
    {
        return $this->postJson(route('chatbot.message'), ['message' => $message, 'lang' => $lang])->assertOk();
    }

    private function fakeProviders(int $geminiStatus = 200): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => $geminiStatus === 200
                ? Http::response([
                    'candidates' => [[
                        'content' => ['parts' => [
                            ['text' => 'planning the reply', 'thought' => true],
                            ['text' => 'የምረቃ ልብስ ከዩኒቨርሲቲዎ ይጠይቁ።'],
                        ]],
                        'finishReason' => 'STOP',
                    ]],
                    'usageMetadata' => ['totalTokenCount' => 42],
                ])
                : Http::response('Service Unavailable', $geminiStatus),
            'api.groq.com/*' => Http::response([
                'choices' => [['message' => ['content' => 'Answer from Groq.'], 'finish_reason' => 'stop']],
                'usage'   => ['total_tokens' => 30],
            ]),
        ]);
    }

    public function test_amharic_questions_are_answered_by_gemini(): void
    {
        $this->fakeProviders();

        $this->say(self::AMHARIC_QUESTION, 'am')
            ->assertJsonPath('type', 'ai')
            ->assertJsonPath('reply', 'የምረቃ ልብስ ከዩኒቨርሲቲዎ ይጠይቁ።');   // the "thought" part is not shown

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) {
            return str_contains($request->url(), 'generativelanguage.googleapis.com')
                && str_ends_with($request->url(), ':generateContent')
                && !str_contains($request->url(), 'gemini-test-key')         // key only in the header
                && $request->hasHeader('x-goog-api-key', 'gemini-test-key')
                && isset($request['systemInstruction']['parts'][0]['text'])
                && $request['contents'][array_key_last($request['contents'])]['role'] === 'user';
        });
    }

    public function test_english_questions_stay_on_groq(): void
    {
        $this->fakeProviders();

        $this->say(self::ENGLISH_QUESTION, 'en')->assertJsonPath('reply', 'Answer from Groq.');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'api.groq.com'));
    }

    public function test_amharic_falls_back_to_groq_when_gemini_fails(): void
    {
        $this->fakeProviders(503);

        $this->say(self::AMHARIC_QUESTION, 'am')->assertJsonPath('reply', 'Answer from Groq.');

        Http::assertSentCount(2);
    }

    public function test_amharic_uses_groq_when_no_gemini_key_is_set(): void
    {
        config(['services.gemini.api_key' => null]);
        $this->fakeProviders();

        $this->say(self::AMHARIC_QUESTION, 'am')->assertJsonPath('reply', 'Answer from Groq.');

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'generativelanguage'));
    }
}
