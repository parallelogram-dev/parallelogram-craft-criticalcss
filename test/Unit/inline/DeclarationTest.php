<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\test\Unit\inline;

use parallelogram\criticalcss\inline\CssScanner;
use parallelogram\criticalcss\inline\Declaration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Declaration::class)]
#[UsesClass(CssScanner::class)]
#[Group('unit')]
final class DeclarationTest extends TestCase
{
    #[Test]
    public function readsDeclarationsSkippingEmptyAndMalformedOnes(): void
    {
        static::assertEquals(
            [
                new Declaration('color', 'red'),
                new Declaration('margin', '0', important: true),
                new Declaration('background', 'url(data:image/svg+xml;base64,AA)'),
            ],
            Declaration::listFrom(
                ' COLOR : red ;; margin: 0 ! IMPORTANT; nonsense; width: ; background: url(data:image/svg+xml;base64,AA);',
            ),
        );
    }

    #[Test]
    public function writesItselfAsCss(): void
    {
        static::assertSame(
            ['color: red', 'margin: 0 !important'],
            [(new Declaration('color', 'red'))->toCss(), (new Declaration('margin', '0', important: true))->toCss()],
        );
    }
}
