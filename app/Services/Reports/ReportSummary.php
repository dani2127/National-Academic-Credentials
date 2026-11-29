<?php

namespace App\Services\Reports;

/**
 * Reads a report summary for display.
 *
 * Summaries are written as one "HEADLINE: ..." line followed by "- Topic: text" points
 * (ReportWriter). Older reports were plain paragraphs; anything that is not a headline or a
 * point is kept as a paragraph, so those still show correctly.
 */
class ReportSummary
{
    /** @return array{headline: ?string, points: array<int, array{topic: ?string, text: string}>, paragraphs: array<int, string>} */
    public static function parse(string $summary): array
    {
        $headline = null;
        $points = [];
        $paragraphs = [];

        foreach (preg_split('/\R/', trim($summary)) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            if ($headline === null && preg_match('/^HEADLINE:\s*(.+)$/i', $line, $m)) {
                $headline = trim($m[1]);
            } elseif (preg_match('/^[-*•]\s*(.+)$/u', $line, $m)) {
                $point = trim($m[1]);
                $points[] = preg_match('/^([^:]{2,40}):\s*(.+)$/', $point, $t)
                    ? ['topic' => trim($t[1]), 'text' => trim($t[2])]
                    : ['topic' => null, 'text' => $point];
            } else {
                $paragraphs[] = $line;
            }
        }

        return ['headline' => $headline, 'points' => $points, 'paragraphs' => $paragraphs];
    }

    /** Escapes the text and puts numbers in bold, so they are easy to spot. */
    public static function emphasiseNumbers(string $text): string
    {
        // Split first, then escape each piece, so escaped characters (&#039;) are never touched
        $parts = preg_split('/(\d+(?:[.,]\d+)*%?)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);

        return collect($parts)->map(fn ($part, $i) => $i % 2 ? '<strong>'.e($part).'</strong>' : e($part))->implode('');
    }
}
