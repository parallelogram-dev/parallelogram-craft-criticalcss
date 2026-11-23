<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\test\Unit\inline;

use parallelogram\criticalcss\inline\CssScanner;
use parallelogram\criticalcss\inline\CssSheet;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(CssSheet::class)]
#[UsesClass(CssScanner::class)]
#[Group('unit')]
final class CssSheetTest extends TestCase
{
    #[Test]
    public function dropsRulesThatNeverOpenOrClose(): void
    {
        static::assertSame([], CssSheet::parse('p color: red; a { color: blue')->rules);
    }

    #[Test]
    public function keepsAtRulesAsTheyAre(): void
    {
        static::assertSame(
            [
                '@import url("a;b.css");',
                '@media (max-width: 600px) { p { color: red } }',
                '@font-face { font-family: X; }',
            ],
            CssSheet::parse(
                "@import url(\"a;b.css\");\n@media (max-width: 600px) { p { color: red } }\np { x: y }\n@font-face { font-family: X; }",
            )->atRules,
        );
    }

    #[Test]
    public function readsRulesWithoutComments(): void
    {
        static::assertSame(
            [
                ['selectors' => 'p, .lead', 'body' => ' color: red; '],
                ['selectors' => 'a[title="{x}"]', 'body' => ' content: "}" '],
            ],
            CssSheet::parse('/* intro { } */ p, .lead { color: red; } a[title="{x}"] { content: "}" }')->rules,
        );
    }
}
