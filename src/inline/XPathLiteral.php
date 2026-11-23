<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\inline;

use function explode;
use function implode;
use function str_contains;

/**
 * A string as an XPath 1.0 literal. XPath has no escapes, so a value with
 * both kinds of quote is built with `concat()`.
 *
 * @internal
 */
final class XPathLiteral
{
    public static function of(string $value): string
    {
        if (! str_contains($value, "'")) {
            return "'{$value}'";
        }

        if (! str_contains($value, '"')) {
            return "\"{$value}\"";
        }

        return "concat('" . implode("', \"'\", '", explode("'", $value)) . "')";
    }
}
