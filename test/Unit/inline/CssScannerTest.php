<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\test\Unit\inline;

use parallelogram\criticalcss\inline\CssScanner;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(CssScanner::class)]
#[Group('unit')]
final class CssScannerTest extends TestCase
{
    /**
     * @return array<string, array{string, int}>
     */
    public static function provideBlocks(): array
    {
        return [
            'a simple block'         => ['{ color: red } p {}', 14],
            'nested blocks'          => ['{ a { b: c } } d', 14],
            'a brace in a string'    => ['{ content: "}" } x', 16],
            'an escaped quote'       => ['{ content: "\\"}" } x', 18],
            'a brace in parentheses' => ['{ background: url(a}b) } x', 24],
            'never closed'           => ['{ color: red', 12],
        ];
    }

    /**
     * @return array<string, array{string, string, list<string>}>
     */
    public static function provideSplits(): array
    {
        return [
            'declarations'              => ['a: b; c: d', ';', ['a: b', ' c: d']],
            'a semicolon in a data URI' => [
                'background: url(data:image/svg+xml;base64,AA); color: red',
                ';',
                ['background: url(data:image/svg+xml;base64,AA)', ' color: red'],
            ],
            'a semicolon in quotes'     => ["content: ';'; x: y", ';', ["content: ';'", ' x: y']],
            'selectors'                 => ['a, b[title="x,y"], c', ',', ['a', ' b[title="x,y"]', ' c']],
            'commas in nested brackets' => ['a:not(b, c(d, e)), f', ',', ['a:not(b, c(d, e))', ' f']],
            'nothing to split'          => ['a', ';', ['a']],
        ];
    }

    #[DataProvider('provideBlocks')]
    #[Test]
    public function findsTheEndOfTheFirstBlock(string $css, int $end): void
    {
        static::assertSame($end, CssScanner::blockEnd($css));
    }

    #[Test]
    public function masksQuotesAndBracketsKeepingPositions(): void
    {
        static::assertSame('a: ___; b: url________', CssScanner::mask('a: "x"; b: url((y)[z])'));
    }

    /**
     * @param list<string> $parts
     */
    #[DataProvider('provideSplits')]
    #[Test]
    public function splitsOutsideQuotesAndBrackets(string $text, string $separator, array $parts): void
    {
        static::assertSame($parts, CssScanner::split($text, $separator));
    }
}
