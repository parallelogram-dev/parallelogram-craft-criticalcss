<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\test\Unit\inline;

use parallelogram\criticalcss\inline\XPathLiteral;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(XPathLiteral::class)]
#[Group('unit')]
final class XPathLiteralTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function provideValues(): array
    {
        return [
            'plain'            => ['cell', "'cell'"],
            'an apostrophe'    => ["it's", '"it\'s"'],
            'both quote kinds' => ['it\'s "x"', "concat('it', \"'\", 's \"x\"')"],
        ];
    }

    #[DataProvider('provideValues')]
    #[Test]
    public function quotesValuesForXPath(string $value, string $literal): void
    {
        static::assertSame($literal, XPathLiteral::of($value));
    }
}
