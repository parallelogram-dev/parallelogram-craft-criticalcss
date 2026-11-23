<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\inline;

use function preg_match;
use function strlen;
use function trim;

/**
 * A CSS selector from the subset email inlining supports, as the XPath that
 * finds its elements and its specificity: compound selectors (see
 * {@see SelectorStep}) joined by descendant (space) and child (`>`)
 * combinators.
 *
 * @internal
 */
final readonly class Selector
{
    private const string COMBINATOR = '/\G\s*(>|\s)\s*/';

    /**
     * @param array{int, int, int} $specificity IDs; classes, attributes and pseudo-classes; types.
     */
    public function __construct(
        public string $xpath,
        public array $specificity,
    ) {}

    /**
     * The selector, or null when it uses anything outside the subset.
     */
    public static function parse(string $selector): ?self
    {
        $selector    = trim($selector);
        $xpath       = '//';
        $specificity = [0, 0, 0];
        $at          = 0;

        while (null !== ($step = SelectorStep::at($selector, $at))) {
            $xpath       .= $step->xpath;
            $specificity = [
                $specificity[0] + $step->specificity[0],
                $specificity[1] + $step->specificity[1],
                $specificity[2] + $step->specificity[2],
            ];
            $at = $step->end;

            if (strlen($selector) === $at) {
                return new self($xpath, $specificity);
            }

            if (1 !== preg_match(self::COMBINATOR, $selector, $match, offset: $at)) {
                return null;
            }

            $xpath .= '>' === ($match[1] ?? '') ? '/' : '//';
            $at    += strlen($match[0] ?? '');
        }

        return null;
    }
}
