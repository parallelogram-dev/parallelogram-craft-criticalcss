<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\inline;

use function preg_match;
use function strlen;
use function strtolower;

/**
 * One compound selector, such as `td.cell:first-child`, as an XPath step:
 * an optional type selector or `*`, then any of `#id`, `.class`, `[attr]`,
 * `[attr=value]`, `:first-child` and `:last-child`.
 *
 * @internal
 */
final readonly class SelectorStep
{
    private const string NAME = '-?[_a-zA-Z][-_a-zA-Z0-9]*';

    private const string TYPE = '/\G(' . self::NAME . '|\*)/';

    /**
     * One part of a compound selector; exactly one named group matches.
     */
    private const string PART =
        '/\G(?:#(?<id>'
            . self::NAME
            . ')'
            . '|\.(?<class>'
            . self::NAME
            . ')'
            . '|\[\s*(?<attr>'
            . self::NAME
            . ')\s*(?:=\s*(?:"(?<dq>[^"]*)"|\'(?<sq>[^\']*)\'|(?<bare>'
            . self::NAME
            . ')))?\s*\]'
            . '|:(?<pseudo>first-child|last-child)(?![-\w]))/';

    /**
     * @param array{int, int, int} $specificity
     */
    public function __construct(
        public string $xpath,
        public array $specificity,
        public int $end,
    ) {}

    /**
     * The compound selector starting at `$at`, or null when there isn't one.
     */
    public static function at(string $selector, int $at): ?self
    {
        $match = [];
        $type  = 1 === preg_match(self::TYPE, $selector, $match, offset: $at) ? strtolower($match[1] ?? '') : '';
        [$predicates, $ids, $others, $end] = self::predicates($selector, $at + strlen($match[0] ?? ''));

        if ('' === $type && '' === $predicates) {
            return null;
        }

        $types = '' === $type || '*' === $type ? 0 : 1;

        return new self(('' === $type ? '*' : $type) . $predicates, [$ids, $others, $types], $end);
    }

    /**
     * The `#id`, `.class`, attribute and pseudo-class parts from `$at` on, as
     * XPath predicates, how many were IDs and how many something else, and
     * where they end.
     *
     * @return array{string, int, int, int}
     */
    private static function predicates(string $selector, int $at): array
    {
        $xpath  = '';
        $ids    = 0;
        $others = 0;
        $part   = [];

        while (1 === preg_match(self::PART, $selector, $part, offset: $at)) {
            $isId   = '' !== ($part['id'] ?? '');
            $xpath  .= SelectorPart::xpath($part);
            $at     += strlen($part[0] ?? '');
            $ids    += $isId ? 1 : 0;
            $others += $isId ? 0 : 1;
        }

        return [$xpath, $ids, $others, $at];
    }
}
