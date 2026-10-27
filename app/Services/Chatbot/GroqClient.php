<?php

namespace App\Services\Chatbot;

use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Talks to Groq's OpenAI-compatible chat API (config/services.php → groq).
 *
 * The call runs inside the visitor's web request, and production has only a few
 * server workers, so the AI must never be able to tie them up:
 * - short timeouts (3 s to connect, 8 s in total)
 * - at most `max_parallel` calls at once; extra visitors get the "can't answer
 *   detailed questions right now" reply instead of waiting
 * - circuit breaker: after 3 failures within a minute the AI is skipped for 60 s,
 *   so an outage costs visitors nothing instead of 8 s each
 * - a daily token budget for the whole site
 */
class GroqClient
{
    private const CONNECT_TIMEOUT = 3;
    private const TIMEOUT = 8;

    private const BREAKER_FAILURES = 3;
    private const BREAKER_WINDOW = 60;      // seconds in which the failures are counted
    private const BREAKER_OPEN = 60;        // seconds the AI is skipped after that

    private const KEY_FAILURES = 'chatbot_ai_failures';
    private const KEY_BREAKER = 'chatbot_ai_breaker_open';

    public function isConfigured(): bool
    {
        return (bool) config('services.groq.api_key');
    }

    /** True while the AI should not be called: breaker open or today's budget used up. */
    public function isAvailable(): bool
    {
        return $this->isConfigured() && !Cache::has(self::KEY_BREAKER) && $this->tokensUsedToday() < $this->dailyBudget();
    }

    /**
     * @param array<int, array{role: string, content: string}> $messages
     * @return array{text: string, tokens: int, truncated: bool}|null  null when the AI is unavailable,
     *         busy, failed or returned nothing; truncated = the answer hit max_tokens mid-sentence
     */
    public function chat(array $messages, int $maxTokens = 150): ?array
    {
        if (!$this->isAvailable()) {
            return null;
        }

        $slot = $this->acquireSlot();
        if (!$slot) {
            return null;   // max_parallel calls already running: don't make this visitor wait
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
                // Groq error bodies describe the error (rate limit, bad key); they don't echo the prompt
                Log::error('Groq API HTTP error', ['status' => $response->status(), 'body' => Str::limit($response->body(), 300)]);
                $this->recordFailure();

                return null;
            }

            $text = trim((string) $response->json('choices.0.message.content'));
            if ($text === '') {
                Log::warning('Groq returned empty text');
                $this->recordFailure();

                return null;
            }

            $tokens = (int) $response->json('usage.total_tokens', 0);
            Cache::forget(self::KEY_FAILURES);
            $this->addTokens($tokens);

            return [
                'text'      => $text,
                'tokens'    => $tokens,
                'truncated' => $response->json('choices.0.finish_reason') === 'length',
            ];
        } catch (Throwable $e) {
            Log::error('Groq API exception', ['type' => get_class($e)]);   // the message can contain the request
            $this->recordFailure();

            return null;
        } finally {
            $slot->release();
        }
    }

    /** Admin diagnostics: one tiny call, returns a human-readable result. Never echoes the key. */
    public function ping(): string
    {
        if (!$this->isConfigured()) {
            return '⏭️ Skipped — no API key';
        }
        if (Cache::has(self::KEY_BREAKER)) {
            return '⏸️ Paused for up to ' . self::BREAKER_OPEN . ' s after repeated failures (circuit breaker)';
        }

        $result = $this->chat([['role' => 'user', 'content' => 'Say: NACVS test OK']], 20);

        return $result ? '✅ Groq API responded: ' . $result['text'] : '❌ Groq API call failed or busy — see storage/logs/laravel.log';
    }

    /** Tokens used today and the daily budget, for the admin dashboard. */
    public function usageToday(): array
    {
        return ['tokens' => $this->tokensUsedToday(), 'budget' => $this->dailyBudget(), 'paused' => Cache::has(self::KEY_BREAKER)];
    }

    private function acquireSlot(): ?Lock
    {
        $seconds = self::CONNECT_TIMEOUT + self::TIMEOUT + 2;   // a crashed request frees its slot by itself
        for ($i = 1; $i <= max(1, (int) config('services.groq.max_parallel', 2)); $i++) {
            $lock = Cache::lock("chatbot_ai_slot_{$i}", $seconds);
            if ($lock->get()) {
                return $lock;
            }
        }

        return null;
    }

    private function recordFailure(): void
    {
        Cache::add(self::KEY_FAILURES, 0, self::BREAKER_WINDOW);
        if ((int) Cache::increment(self::KEY_FAILURES) >= self::BREAKER_FAILURES) {
            Cache::put(self::KEY_BREAKER, true, self::BREAKER_OPEN);
            Cache::forget(self::KEY_FAILURES);
            Log::warning('Groq paused for ' . self::BREAKER_OPEN . ' s after ' . self::BREAKER_FAILURES . ' failures');
        }
    }

    private function tokensKey(): string
    {
        return 'chatbot_ai_tokens_' . now()->format('Y-m-d');
    }

    private function tokensUsedToday(): int
    {
        return (int) Cache::get($this->tokensKey(), 0);
    }

    private function addTokens(int $tokens): void
    {
        if ($tokens > 0) {
            Cache::add($this->tokensKey(), 0, now()->addDay()->startOfDay()->addHour());
            Cache::increment($this->tokensKey(), $tokens);
        }
    }

    private function dailyBudget(): int
    {
        return (int) config('services.groq.daily_token_budget', 200000);
    }
}
