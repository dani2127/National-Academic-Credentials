<?php

namespace App\Support;

/**
 * Shows the status emoji used in chatbot text (✅ ❌ ⚠️ …) as Phosphor icons, so stored
 * conversations, FAQ answers and AI replies all look like the rest of the app.
 * Same table as toIcons() in resources/js/components/chat-widget.js.
 */
class Emoji
{
    private const ICONS = [
        "\u{2705}"        => 'check-circle text-success',
        "\u{274C}"        => 'x-circle text-danger',
        "\u{26A0}\u{FE0F}" => 'warning text-warning',
        "\u{26A0}"        => 'warning text-warning',
        "\u{1F512}"       => 'lock',
        "\u{1F4AC}"       => 'chat-circle-dots',
        "\u{1F44D}"       => 'thumbs-up',
        "\u{1F44E}"       => 'thumbs-down',
    ];

    /** Decorative emoji that are simply dropped. */
    private const DROP = ["\u{1F44B} ", "\u{1F44B}", " \u{1F393}", "\u{1F393}"];

    /** $html must already be escaped. */
    public static function icons(string $html): string
    {
        // Keycap numbers (1️⃣) become "1."
        $html = preg_replace('/([0-9])\x{FE0F}?\x{20E3}/u', '$1.', $html);
        $html = str_replace(self::DROP, '', $html);

        foreach (self::ICONS as $emoji => $icon) {
            $html = str_replace($emoji, '<i class="ph-duotone ph-'.$icon.'" aria-hidden="true"></i>', $html);
        }

        return $html;
    }
}
