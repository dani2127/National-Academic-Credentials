<?php

namespace App\Services\Chatbot;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Talks to Groq's OpenAI-compatible chat API (config/services.php → groq).
 * The call runs inside the visitor's web request, so it is kept short: a slow
 * or failing AI must not hold a server worker for long.
 */
class GroqClient
{
    private const CONNECT_TIMEOUT = 3;
    private const TIMEOUT = 8;

    public function isConfigured(): bool
    {
        return (bool) config('services.groq.api_key');
    }

    /**
     * @param array<int, array{role: string, content: string}> $messages
     * @return array{text: string, tokens: int, truncated: bool}|null  null when the call failed or returned
     *         nothing; truncated = the answer hit max_tokens and stops mid-sentence
     */
    public function chat(array $messages, int $maxTokens = 150): ?array
    {
        if (!$this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::withToken(config('services.groq.api_key'))
                ->acceptJson()
                ->connectTimeout(self::CONNECT_TIMEOUT)
                ->timeout(self::TIMEOUT)
                ->post(config('services.groq.url'), [
                    'model'       => config('services.groq.model'),
                    'messages'    => $messages,
                    'max_tokens'  => $maxTokens,
                    'temperature' => 0.3,
                ]);

            if (!$response->successful()) {
                Log::error('Groq API HTTP error', ['status' => $response->status(), 'body' => Str::limit($response->body(), 500)]);

                return null;
            }

            $text = trim((string) $response->json('choices.0.message.content'));
            if ($text === '') {
                Log::warning('Groq returned empty text');

                return null;
            }

            return [
                'text'      => $text,
                'tokens'    => (int) $response->json('usage.total_tokens', 0),
                'truncated' => $response->json('choices.0.finish_reason') === 'length',
            ];
        } catch (Throwable $e) {
            Log::error('Groq API exception: ' . $e->getMessage());

            return null;
        }
    }

    /** Admin diagnostics: one tiny call, returns a human-readable result. Never echoes the key. */
    public function ping(): string
    {
        if (!$this->isConfigured()) {
            return '⏭️ Skipped — no API key';
        }

        $result = $this->chat([['role' => 'user', 'content' => 'Say: NACVS test OK']], 20);

        return $result ? '✅ Groq API responded: ' . $result['text'] : '❌ Groq API call failed — see storage/logs/laravel.log';
    }
}
