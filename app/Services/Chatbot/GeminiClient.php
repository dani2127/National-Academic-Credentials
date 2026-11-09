<?php

namespace App\Services\Chatbot;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Talks to Google's Gemini API (config/services.php → gemini). Answers Amharic questions:
 * Groq's free models reply to Amharic in broken Amharic, English or even Arabic.
 * The timeouts, limits and circuit breaker are in AiChatClient.
 */
class GeminiClient extends AiChatClient
{
    protected function name(): string
    {
        return 'gemini';
    }

    protected function label(): string
    {
        return 'Gemini';
    }

    protected function send(array $messages, int $maxTokens): Response
    {
        // OpenAI-style messages → Gemini: system text becomes systemInstruction, "assistant" is "model"
        $system = [];
        $contents = [];
        foreach ($messages as $m) {
            if ($m['role'] === 'system') {
                $system[] = ['text' => $m['content']];
            } else {
                $contents[] = ['role' => $m['role'] === 'assistant' ? 'model' : 'user', 'parts' => [['text' => $m['content']]]];
            }
        }

        $body = [
            'contents'         => $contents,
            'generationConfig' => ['maxOutputTokens' => $maxTokens, 'temperature' => 0.3],
        ];
        if ($system) {
            $body['systemInstruction'] = ['parts' => $system];
        }

        // The key goes in a header, never the URL, so it can't end up in logs
        return Http::withHeaders(['x-goog-api-key' => $this->setting('api_key')])
            ->acceptJson()
            ->connectTimeout(self::CONNECT_TIMEOUT)
            ->timeout(self::TIMEOUT)
            ->post(rtrim($this->setting('url'), '/') . '/models/' . $this->setting('model') . ':generateContent', $body);
    }

    protected function parse(Response $response): array
    {
        // Thinking models return their reasoning as parts marked "thought"; only the answer is shown
        $text = collect($response->json('candidates.0.content.parts', []))
            ->reject(fn ($part) => $part['thought'] ?? false)
            ->pluck('text')->implode('');

        return [
            'text'      => trim($text),
            'tokens'    => (int) $response->json('usageMetadata.totalTokenCount', 0),
            'truncated' => $response->json('candidates.0.finishReason') === 'MAX_TOKENS',
        ];
    }
}
