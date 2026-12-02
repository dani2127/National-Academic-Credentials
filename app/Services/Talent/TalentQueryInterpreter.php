<?php

namespace App\Services\Talent;

use App\Services\Chatbot\GroqClient;

/**
 * Turns an employer's plain-language request ("software engineers from AAU or Jimma,
 * graduated 2025, CGPA above 3.5") into search filters the employer can see and change.
 *
 * The AI only builds the search. It never sees any graduate's data and never ranks people:
 * it receives the employer's sentence and the list of universities and degrees to choose
 * from, and every value it returns is checked against those lists before use.
 */
class TalentQueryInterpreter
{
    private const MAX_TOKENS = 200;

    public function __construct(private GroqClient $ai) {}

    public function isAvailable(): bool
    {
        return $this->ai->isAvailable();
    }

    /**
     * @param array<int, string> $universities id => name
     * @param array<int, string> $degrees
     * @return array|null filters in the TalentSearch shape, or null when the AI could not help
     */
    public function interpret(string $request, array $universities, array $degrees): ?array
    {
        if (! $this->ai->isAvailable()) {
            return null;
        }

        $reply = $this->ai->chat([
            ['role' => 'system', 'content' => implode(' ', [
                'You turn an employer\'s description of the graduates they want into search filters for NACVS,',
                'Ethiopia\'s verified academic credential system. Reply with ONE JSON object and nothing else, with these keys:',
                '"universities": array of names copied exactly from the UNIVERSITIES list (empty if none mentioned);',
                '"q": one short program or field keyword (e.g. "Software", "Civil Engineering", "Accounting") or "";',
                '"degree": one value copied exactly from the DEGREES list or "";',
                '"year_from" and "year_to": graduation years as numbers or null;',
                '"min_cgpa": a number between 0 and 4 or null.',
                'Use only what the employer asked for. Do not add anything about gender, age, religion, ethnicity or region of origin.',
            ])],
            ['role' => 'user', 'content' => "UNIVERSITIES: ".implode('; ', $universities)."\nDEGREES: ".implode('; ', $degrees)."\nEMPLOYER: ".mb_substr($request, 0, 300)],
        ], self::MAX_TOKENS);

        $text = (string) ($reply['text'] ?? '');
        if (! preg_match('/\{.*\}/s', $text, $m) || ! is_array($json = json_decode($m[0], true))) {
            return null;
        }

        return $this->clean($json, $universities, $degrees);
    }

    /** Keep only values from the allowed lists and sensible ranges. */
    public function clean(array $json, array $universities, array $degrees): array
    {
        $byName = array_change_key_case(array_flip($universities));
        $year = (int) now()->year;
        $yearOk = fn ($v) => is_numeric($v) && (int) $v >= 1950 && (int) $v <= $year + 1 ? (int) $v : null;

        return [
            'universities' => collect((array) ($json['universities'] ?? []))
                ->map(fn ($name) => $byName[mb_strtolower(trim((string) $name))] ?? null)
                ->filter()->unique()->values()->all(),
            'q' => mb_substr(trim(preg_replace('/[^\pL\pN \-&]/u', '', (string) ($json['q'] ?? ''))), 0, 40),
            'degree' => in_array($json['degree'] ?? null, $degrees, true) ? $json['degree'] : '',
            'year_from' => $yearOk($json['year_from'] ?? null),
            'year_to' => $yearOk($json['year_to'] ?? null),
            'min_cgpa' => is_numeric($json['min_cgpa'] ?? null) ? max(0, min(4, round((float) $json['min_cgpa'], 2))) : null,
        ];
    }
}
