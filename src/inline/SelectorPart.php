<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\inline;

use function str_contains;

/**
 * One `#id`, `.class`, attribute or pseudo-class from a compound selector,
 * as an XPath predicate. Its parts come from {@see SelectorStep}'s pattern,
 * where exactly one named group matches.
 *
 * @internal
 */
final class SelectorPart
{
    /**
     * @param array<array-key, string> $part
     */
    public static function xpath(array $part): string
    {
        $id     = $part['id'] ?? '';
        $class  = $part['class'] ?? '';
        $attr   = $part['attr'] ?? '';
        $pseudo = $part['pseudo'] ?? '';

        return match (true) {
            '' !== $id    => '[@id=' . XPathLiteral::of($id) . ']',
            '' !== $class => "[contains(concat(' ', normalize-space(@class), ' '), "
                . XPathLiteral::of(" {$class} ")
                . ')]',
            '' !== $attr  => self::attribute($attr, $part),
            default       => 'first-child' === $pseudo ? '[not(preceding-sibling::*)]' : '[not(following-sibling::*)]',
        };
    }

    /**
     * @param array<array-key, string> $part
     */
    private static function attribute(string $name, array $part): string
    {
        $value = ($part['dq'] ?? '') . ($part['sq'] ?? '') . ($part['bare'] ?? '');

        return str_contains($part[0] ?? '', needle: '=') ? "[@{$name}=" . XPathLiteral::of($value) . ']' : "[@{$name}]";
    }
}
