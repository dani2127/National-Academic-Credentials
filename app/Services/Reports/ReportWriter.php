<?php

namespace App\Services\Reports;

use App\Services\Chatbot\GroqClient;

/**
 * Turns a report's numbers into a few paragraphs of plain English.
 *
 * The AI (Groq) receives only totals, never names, emails or certificate numbers, and is
 * told to use only the numbers it is given. Its text is then checked: every number in it
 * must appear in the facts. If the AI is unavailable or the check fails, a template writes
 * the summary instead, so a report never contains an invented figure.
 */
class ReportWriter
{
    private const MAX_TOKENS = 450;

    public function __construct(private GroqClient $ai) {}

    /** @return array{summary: string, source: string, reason: ?string} */
    public function write(string $periodLabel, array $sections, array $institutions): array
    {
        $facts = $this->facts($sections, $institutions);

        if (! $this->ai->isAvailable()) {
            return ['summary' => $this->template($periodLabel, $sections), 'source' => 'template', 'reason' => 'ai_unavailable'];
        }

        $topics = array_column($sections, 'title');

        $reply = $this->ai->chat([
            ['role' => 'system', 'content' => implode(' ', [
                'You write short management summaries for the Ministry of Education of Ethiopia about NACVS,',
                'the national academic credentials verification system. Busy officials must understand it in 30 seconds.',
                'Plain, simple English, neutral and factual.',
                'Use ONLY the facts given. Every number you write must appear exactly as given in the facts,',
                'and always write numbers as digits (write 2, never two), so they can be checked.',
                'Do not calculate new numbers, do not write dates, and do not guess causes.',
                'Answer in exactly this format and nothing else:',
                'First line: "HEADLINE: " followed by one sentence of at most 20 words with the single most important point.',
                'Then one line per topic, in this order: '.implode(', ', $topics).'.',
                'Each topic line is "- <topic>: " followed by 1 short sentence (at most 25 words) with the main change or what is waiting.',
                'Use the topic names exactly as given. No markdown, no bold, no other text.',
            ])],
            ['role' => 'user', 'content' => "Report: {$periodLabel}\nFACTS:\n".implode("\n", $facts)],
        ], self::MAX_TOKENS);

        $text = trim(str_replace(['**', '__'], '', (string) ($reply['text'] ?? '')));

        if ($text === '' || ($reply['truncated'] ?? false)) {
            return ['summary' => $this->template($periodLabel, $sections), 'source' => 'template', 'reason' => 'ai_no_answer'];
        }

        $parsed = ReportSummary::parse($text);
        if ($parsed['headline'] === null || count($parsed['points']) < 2) {
            return ['summary' => $this->template($periodLabel, $sections), 'source' => 'template', 'reason' => 'ai_bad_format'];
        }

        if (! $this->numbersAreFromFacts($text, $facts)) {
            return ['summary' => $this->template($periodLabel, $sections), 'source' => 'template', 'reason' => 'number_check_failed'];
        }

        return ['summary' => $text, 'source' => 'ai', 'reason' => null];
    }

    /**
     * The facts as lines for the AI, with the change already worked out, so it never needs
     * to calculate anything.
     *
     * @return array<int, string>
     */
    public function facts(array $sections, array $institutions): array
    {
        $lines = [];
        foreach ($sections as $section) {
            foreach ($section['rows'] as [$label, $current, $previous]) {
                $line = "{$section['title']} - {$label}: ".$this->number($current);
                if ($previous !== null) {
                    $line .= ' (previous period: '.$this->number($previous);
                    if ($change = $this->percentChange($current, $previous)) {
                        $line .= ', change: '.$change;
                    }
                    $line .= ')';
                }
                $lines[] = $line;
            }
        }

        foreach (array_slice($institutions, 0, 5) as $row) {
            $lines[] = "University {$row['name']}: entered {$row['entered']}, certificates issued {$row['issued']}, "
                ."waiting at the university {$row['waiting_university']}, waiting for the Ministry {$row['waiting_ministry']}";
        }

        return $lines;
    }

    /**
     * True when every number in the text appears in the facts. Small words like "one" are
     * not checked; only digits are.
     */
    public function numbersAreFromFacts(string $text, array $facts): bool
    {
        $allowed = [];
        preg_match_all('/\d+(?:[.,]\d+)*/', implode("\n", $facts), $m);
        foreach ($m[0] as $n) {
            $allowed[$this->normal($n)] = true;
        }

        preg_match_all('/\d+(?:[.,]\d+)*/', $text, $m);
        foreach ($m[0] as $n) {
            if (! isset($allowed[$this->normal($n)])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Used when the AI cannot write the summary: the same headline-and-points format, made
     * from the same numbers. Each point names up to 3 measures, preferring ones that are not 0.
     */
    public function template(string $periodLabel, array $sections): string
    {
        $get = fn (string $s, string $label) => collect($sections[$s]['rows'] ?? [])->firstWhere(0, $label);

        $waitingUni = $get('credentials', 'Waiting at universities now')[1] ?? 0;
        $waitingMoe = $get('credentials', 'Waiting for the Ministry now')[1] ?? 0;
        $lines = ['HEADLINE: '.__(':ministry credentials are waiting for the Ministry and :university at universities.', [
            'ministry' => $this->number($waitingMoe), 'university' => $this->number($waitingUni),
        ])];

        foreach ($sections as $section) {
            $rows = collect($section['rows'])->sortBy(fn ($r) => $r[1] == 0 ? 1 : 0)->take(3);
            $parts = $rows->map(function ($r) {
                $text = $r[0].' '.$this->number($r[1]);

                return $r[2] === null ? $text : $text.' (was '.$this->number($r[2]).')';
            });
            $lines[] = '- '.$section['title'].': '.$parts->implode('; ').'.';
        }

        return implode("\n", $lines);
    }

    private function percentChange(float|int $current, float|int $previous): ?string
    {
        if ($previous == 0) {
            return $current > 0 ? 'new this period' : null;
        }
        $pct = (int) round(($current - $previous) / $previous * 100);

        return $pct === 0 ? 'no change' : ($pct > 0 ? "up {$pct}%" : 'down '.abs($pct).'%');
    }

    private function number(float|int $n): string
    {
        return floor($n) == $n ? (string) (int) $n : number_format($n, 2, '.', '');
    }

    /** "1,250.00" and "1250" are the same number. */
    private function normal(string $n): string
    {
        $n = str_replace(',', '', $n);

        return is_numeric($n) ? rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.') : $n;
    }
}
