<?php

namespace App\Support;

/**
 * Capitalises names that were typed all in small letters ("dagmawit zekeriyas" ->
 * "Dagmawit Zekeriyas"). Words already in mixed case or capitals ("AAU Dean", "McDonald")
 * are left alone, so acronyms and deliberate spellings survive. Ge'ez script has no
 * capitals and is never changed.
 */
class PersonName
{
    /**
     * @param  bool  $fixAllCaps  also turn a word written in capitals into "Capital" form
     *                            ("ABEBE" -> "Abebe"); only for real person names, never for
     *                            account names that may be acronyms like "AAU Registrar"
     */
    public static function format(?string $name, bool $fixAllCaps = false): ?string
    {
        if ($name === null || trim($name) === '') {
            return $name;
        }

        $name = preg_replace('/\s+/u', ' ', trim($name));

        // Words, and the parts of hyphenated or apostrophe names (gebre-mariam, o'neil)
        return preg_replace_callback('/\p{L}+/u', function (array $m) use ($fixAllCaps) {
            $word = $m[0];
            $lower = mb_strtolower($word);

            if ($word === $lower || ($fixAllCaps && mb_strlen($word) > 1 && $word === mb_strtoupper($word))) {
                return mb_strtoupper(mb_substr($lower, 0, 1)) . mb_substr($lower, 1);
            }

            return $word;
        }, $name);
    }
}
