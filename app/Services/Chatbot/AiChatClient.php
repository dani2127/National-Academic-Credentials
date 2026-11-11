<?php

namespace App\Services\Chatbot;

use Illuminate\Contracts\Cache\Lock;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Shared protections for the chatbot's AI providers (Groq, Gemini).
 *
 * The call runs inside the visitor's web request, and production has only a few
 * server workers, so the AI must never be able to tie them up:
 * - short timeouts (3 s to connect, 8 s in total)
 * - at most `max_parallel` calls at once, shared by all providers; extra visitors get
 *   the "can't answer detailed questions right now" reply instead of waiting
 * - circuit breaker per provider: after 3 failures within a minute that provider is
 *   skipped for 60 s, so an outage costs visitors nothing instead of 8 s each
 * - a daily token budget per provider
 *
 * Settings live in config/services.php under the provider's name().
 */
abstract class AiChatClient
{
    protected const CONNECT_TIMEOUT = 3;
    protected const TIMEOUT = 8;

    private const BREAKER_FAILURES = 3;
    private const BREAKER_WINDOW = 60;      // seconds in which the failures are counted
    private const BREAKER_OPEN = 60;        // seconds the provider is skipped after that

    /** Config and cache-key name, e.g. "groq". */
    abstract protected function name(): string;

    /** Name shown in logs and the admin diagnostics, e.g. "Groq". */
    abstract protected function label(): string;

    /**
     * Sends one chat request.
     *
     * @param array<int, array{role: string, content: string}> $messages OpenAI-style messages
     */
    abstract protected function send(array $messages, int $maxTokens): Response;

    /** @return array{text: string, tokens: int, truncated: bool} */
    abstract protected function parse(Response $response): array;

    public function isConfigured(): bool
    {
        return (bool) $this->setting('api_key');
    }

    /** True while the AI can be called: configured, breaker closed and today's budget not used up. */
    public function isAvailable(): bool
    {
        return $this->isConfigured() && !Cache::has($this->key('breaker_open')) && $this->tokensUsedToday() < $this->dailyBudget();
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
            $response = $this->send($messages, $maxTokens);

            if (!$response->successful()) {
                // Error bodies describe the error (rate limit, bad key); they don't echo the prompt
                Log::error($this->label() . ' API HTTP error', ['status' => $response->status(), 'body' => Str::limit($response->body(), 300)]);
                $this->recordFailure();

                return null;
            }

            $result = $this->parse($response);
            if ($result['text'] === '') {
                Log::warning($this->label() . ' returned empty text');
                $this->recordFailure();

                return null;
            }

            Cache::forget($this->key('failures'));
            $this->addTokens($result['tokens']);

            return $result;
        } catch (Throwable $e) {
            Log::error($this->label() . ' API exception', ['type' => get_class($e)]);   // the message can contain the request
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
        if (Cache::has($this->key('breaker_open'))) {
            return '⏸️ Paused for up to ' . self::BREAKER_OPEN . ' s after repeated failures (circuit breaker)';
        }

        $result = $this->chat([['role' => 'user', 'content' => 'Say: NACVS test OK']], 20);

        return $result
            ? 'OK: ' . $this->label() . ' API responded: ' . $result['text']
            : 'FAILED: ' . $this->label() . ' API call failed or busy — see storage/logs/laravel.log';
    }

    /** Tokens used today and the daily budget, for the admin dashboard. */
    public function usageToday(): array
    {
        return ['tokens' => $this->tokensUsedToday(), 'budget' => $this->dailyBudget(), 'paused' => Cache::has($this->key('breaker_open'))];
    }

    protected function setting(string $key, mixed $default = null): mixed
    {
        return config('services.' . $this->name() . '.' . $key, $default);
    }

    private function key(string $suffix): string
    {
        return 'chatbot_ai_' . $this->name() . '_' . $suffix;
    }

    private function acquireSlot(): ?Lock
    {
        // The slots protect the server's workers, so every provider draws from the same ones
        $seconds = self::CONNECT_TIMEOUT + self::TIMEOUT + 2;   // a crashed request frees its slot by itself
        for ($i = 1; $i <= max(1, (int) $this->setting('max_parallel', 2)); $i++) {
            $lock = Cache::lock("chatbot_ai_slot_{$i}", $seconds);
            if ($lock->get()) {
                return $lock;
            }
        }

        return null;
    }

    private function recordFailure(): void
    {
        Cache::add($this->key('failures'), 0, self::BREAKER_WINDOW);
        if ((int) Cache::increment($this->key('failures')) >= self::BREAKER_FAILURES) {
            Cache::put($this->key('breaker_open'), true, self::BREAKER_OPEN);
            Cache::forget($this->key('failures'));
            Log::warning($this->label() . ' paused for ' . self::BREAKER_OPEN . ' s after ' . self::BREAKER_FAILURES . ' failures');
        }
    }

    private function tokensKey(): string
    {
        return $this->key('tokens_' . now()->format('Y-m-d'));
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
        return (int) $this->setting('daily_token_budget', 200000);
    }
}
