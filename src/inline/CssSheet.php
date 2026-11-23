<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\inline;

use function ltrim;
use function preg_replace;
use function str_ends_with;
use function str_starts_with;
use function strlen;
use function strpos;
use function substr;
use function trim;

/**
 * A stylesheet split into plain rules (selectors and declarations) and the
 * at-rules, such as `@media` and `@font-face`, which can't be inlined and
 * are kept as they were.
 *
 * @internal
 */
final readonly class CssSheet
{
    /**
     * @param list<array{selectors: string, body: string}> $rules
     * @param list<string>                                 $atRules
     */
    public function __construct(
        public array $rules,
        public array $atRules,
    ) {}

    public static function parse(string $css): self
    {
        $css     = (string) preg_replace('#/\*.*?\*/#s', replacement: '', subject: $css);
        $rules   = [];
        $atRules = [];

        while ('' !== ($css = ltrim($css))) {
            $length = self::chunkLength($css);
            $chunk  = substr($css, offset: 0, length: $length);
            $css    = substr($css, $length);

            if (str_starts_with($chunk, '@')) {
                $atRules[] = trim($chunk);

                continue;
            }

            $open = strpos(CssScanner::mask($chunk), needle: '{');

            if (false === $open || ! str_ends_with($chunk, '}')) {
                continue;
            }

            $rules[] = [
                'selectors' => trim(substr($chunk, offset: 0, length: $open)),
                'body'      => substr($chunk, $open + 1, -1),
            ];
        }

        return new self($rules, $atRules);
    }

    /**
     * How long the next rule is: up to its closing brace, or, for an at-rule
     * without a block such as `@import`, up to its semicolon.
     */
    private static function chunkLength(string $css): int
    {
        $masked = CssScanner::mask($css);
        $open   = strpos($masked, needle: '{');
        $semi   = strpos($masked, needle: ';');

        if (str_starts_with($css, '@') && false !== $semi && (false === $open || $semi < $open)) {
            return $semi + 1;
        }

        return false === $open ? strlen($css) : $open + CssScanner::blockEnd(substr($css, $open));
    }
}
