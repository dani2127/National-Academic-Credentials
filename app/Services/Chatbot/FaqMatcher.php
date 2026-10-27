<?php

namespace App\Services\Chatbot;

use App\Models\ChatbotFaq;
use Illuminate\Support\Facades\Cache;

/**
 * Finds the admin-managed FAQ that best fits a message.
 *
 * Every FAQ is scored by the keywords the message contains (longer phrases count more),
 * so a specific FAQ ("verify with QR code") beats a generic one ("verify"); before, the
 * first FAQ the database returned won. English keywords match whole words only
 * ("id" no longer matches "paid"); Amharic keywords match anywhere (suffixes).
 */
class FaqMatcher
{
    public function __construct(private ChatbotIntents $intents) {}

    public function best(string $message, string $lang): ?ChatbotFaq
    {
        $best = null;
        $bestScore = 0;

        foreach ($this->faqs($lang) as $faq) {
            $score = 0;
            foreach ($faq['keywords'] as $keyword) {
                $keyword = trim((string) $keyword);
                if ($keyword === '') {
                    continue;
                }
                $isAmharic = (bool) preg_match('/\p{Ethiopic}/u', $keyword);
                $hit = $isAmharic
                    ? $this->intents->mentions($message, [], [$keyword])
                    : $this->intents->mentions($message, [$keyword]);
                if ($hit) {
                    $score += 1 + substr_count($keyword, ' ');   // phrases beat single words
                }
            }
            if ($score > $bestScore) {   // ties: the older FAQ (lower id) wins, predictably
                $best = $faq;
                $bestScore = $score;
            }
        }

        if (!$best) {
            return null;
        }

        ChatbotFaq::whereKey($best['id'])->increment('use_count');

        return (new ChatbotFaq)->forceFill($best);
    }

    /** Active FAQs for a language, cached until an admin changes one (ChatbotFaq::booted). */
    private function faqs(string $lang): array
    {
        return Cache::remember(self::cacheKey($lang), now()->addHour(), fn () => ChatbotFaq::active()
            ->forLanguage($lang)->orderBy('id')->get(['id', 'keywords', 'answer'])
            ->map(fn ($faq) => ['id' => $faq->id, 'keywords' => (array) $faq->keywords, 'answer' => $faq->answer])
            ->all());
    }

    public static function cacheKey(string $lang): string
    {
        return "chatbot_faqs_{$lang}";
    }

    public static function forget(): void
    {
        foreach (['en', 'am'] as $lang) {
            Cache::forget(self::cacheKey($lang));
        }
    }
}
