<?php

namespace App\Services\Chatbot;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Talks to Groq's OpenAI-compatible chat API (config/services.php → groq).
 * Answers English questions; the timeouts, limits and circuit breaker are in AiChatClient.
 */
class GroqClient extends AiChatClient
{
    protected function name(): string
    {
        return 'groq';
    }

    protected function label(): string
    {
        return 'Groq';
    }

    protected function send(array $messages, int $maxTokens): Response
    {
        return Http::withToken($this->setting('api_key'))
            ->acceptJson()
            ->connectTimeout(self::CONNECT_TIMEOUT)
            ->timeout(self::TIMEOUT)
            ->post($this->setting('url'), [
                'model'       => $this->setting('model'),
                'messages'    => $messages,
                'max_tokens'  => $maxTokens,
                'temperature' => 0.3,
            ]);
    }

    protected function parse(Response $response): array
    {
        return [
            'text'      => trim((string) $response->json('choices.0.message.content')),
            'tokens'    => (int) $response->json('usage.total_tokens', 0),
            'truncated' => $response->json('choices.0.finish_reason') === 'length',
        ];
    }
}
