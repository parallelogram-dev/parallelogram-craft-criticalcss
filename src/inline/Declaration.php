<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\inline;

use function array_filter;
use function array_map;
use function array_values;
use function preg_match;
use function preg_replace;
use function strtolower;
use function trim;

/**
 * One `property: value` from a rule or a `style` attribute, and whether it
 * was marked `!important`.
 *
 * @internal
 */
final readonly class Declaration
{
    private const string IMPORTANT = '/!\s*important\s*$/i';

    public function __construct(
        public string $property,
        public string $value,
        public bool $important = false,
    ) {}

    /**
     * The declarations in a rule body or `style` attribute, skipping empty
     * and malformed ones.
     *
     * @return list<self>
     */
    public static function listFrom(string $body): array
    {
        return array_values(array_filter(array_map(self::from(...), CssScanner::split($body, separator: ';'))));
    }

    private static function from(string $text): ?self
    {
        $match = [];

        if (1 !== preg_match('/^\s*([-a-zA-Z0-9_]+)\s*:(.*)$/s', $text, $match)) {
            return null;
        }

        $value     = trim($match[2] ?? '');
        $important = 1 === preg_match(self::IMPORTANT, $value);
        $value     = trim((string) preg_replace(self::IMPORTANT, replacement: '', subject: $value));

        return '' === $value ? null : new self(strtolower($match[1] ?? ''), $value, $important);
    }

    public function toCss(): string
    {
        return "{$this->property}: {$this->value}" . ($this->important ? ' !important' : '');
    }
}
