<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\inline;

use function preg_match_all;
use function preg_replace_callback;
use function str_repeat;
use function strlen;
use function strpos;
use function substr;

use const PREG_OFFSET_CAPTURE;

/**
 * Finds where things end in CSS text without being fooled by braces,
 * semicolons or commas inside quoted strings, brackets or parentheses: it
 * looks at a masked copy where those are blanked out, then cuts the
 * original at the same places.
 *
 * @internal
 */
final class CssScanner
{
    private const string QUOTED = '/"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'/s';

    private const string BRACKETED = '/\([^()]*\)|\[[^\[\]]*\]/';

    /**
     * The position just after the `}` that closes the first block in the
     * text, or the end of the text when it's never closed.
     */
    public static function blockEnd(string $css): int
    {
        $braces = [];
        preg_match_all('/[{}]/', self::mask($css), $braces, PREG_OFFSET_CAPTURE);
        $depth = 0;

        foreach ($braces[0] ?? [] as [$brace, $at]) {
            $depth += '{' === $brace ? 1 : -1;

            if (0 === $depth) {
                return $at + 1;
            }
        }

        return strlen($css);
    }

    /**
     * The text with quoted strings and bracketed or parenthesised parts
     * replaced by underscores, keeping every position the same.
     */
    public static function mask(string $text): string
    {
        $blank =
            /** @param array<array-key, string> $match */
            static fn(array $match): string => str_repeat('_', strlen($match[0] ?? ''));
        $masked = (string) preg_replace_callback(self::QUOTED, $blank, $text);

        do {
            $before = $masked;
            $masked = (string) preg_replace_callback(self::BRACKETED, $blank, $masked);
        } while ($masked !== $before);

        return $masked;
    }

    /**
     * Splits text on a separator that isn't inside quotes, brackets or
     * parentheses, e.g. the `;` between declarations or the `,` between
     * selectors.
     *
     * @return list<string>
     */
    public static function split(string $text, string $separator): array
    {
        $masked = self::mask($text);
        $parts  = [];
        $start  = 0;

        while (false !== ($at = strpos($masked, $separator, $start))) {
            $parts[] = substr($text, $start, $at - $start);
            $start   = $at + 1;
        }

        $parts[] = substr($text, $start);

        return $parts;
    }
}
