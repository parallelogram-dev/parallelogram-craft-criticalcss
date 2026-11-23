<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\test\Unit\inline;

use parallelogram\criticalcss\inline\CssScanner;
use parallelogram\criticalcss\inline\CssSheet;
use parallelogram\criticalcss\inline\Declaration;
use parallelogram\criticalcss\inline\HtmlDocument;
use parallelogram\criticalcss\inline\Inliner;
use parallelogram\criticalcss\inline\InlineStyles;
use parallelogram\criticalcss\inline\Selector;
use parallelogram\criticalcss\inline\SelectorPart;
use parallelogram\criticalcss\inline\SelectorStep;
use parallelogram\criticalcss\inline\StyleBlocks;
use parallelogram\criticalcss\inline\XPathLiteral;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function preg_match;
use function str_contains;
use function strstr;

/**
 * Emails inlined end to end: the cascade, the CSS kept back, and documents
 * of different shapes.
 *
 * @internal
 */
#[CoversClass(Inliner::class)]
#[CoversClass(InlineStyles::class)]
#[CoversClass(StyleBlocks::class)]
#[CoversClass(HtmlDocument::class)]
#[UsesClass(CssScanner::class)]
#[UsesClass(CssSheet::class)]
#[UsesClass(Declaration::class)]
#[UsesClass(Selector::class)]
#[UsesClass(SelectorPart::class)]
#[UsesClass(SelectorStep::class)]
#[UsesClass(XPathLiteral::class)]
#[Group('unit')]
final class InlinerTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function provideCascades(): array
    {
        return [
            'a class'                 => ['<style>.lead { color: red }</style><p class="lead">x</p>', 'color: red'],
            'later rules win'         => ['<style>p { color: red } p { color: blue }</style><p>x</p>', 'color: blue'],
            'more specific rules win' => [
                '<style>.lead { color: blue } p { color: red }</style><p class="lead">x</p>',
                'color: blue',
            ],
            'the element\'s own style wins' => [
                '<style>p { color: red }</style><p style="color: green">x</p>',
                'color: green',
            ],
            'important beats its own style' => [
                '<style>p { color: red !important }</style><p style="color: green">x</p>',
                'color: red !important',
            ],
            'its own important wins'        => [
                '<style>p { color: red !important }</style><p style="color: green !important">x</p>',
                'color: green !important',
            ],
            'properties merge'              => [
                '<style>p { color: red } .lead { margin: 0 }</style><p class="lead" style="padding: 1px">x</p>',
                'color: red; margin: 0; padding: 1px',
            ],
            'children'                   => ['<style>div > p { color: red }</style><div><p>x</p></div>', 'color: red'],
            'a selector list'            => ['<style>h1, p { color: red }</style><p>x</p>', 'color: red'],
            'a supported part of a list' => ['<style>a:hover, p { color: red }</style><p>x</p>', 'color: red'],
        ];
    }

    /**
     * The `style` attribute the first `<p>` ends up with.
     */
    private static function paragraphStyle(string $html): string
    {
        $match = [];
        preg_match('/<p[^>]* style="([^"]*)"/', (new Inliner())->inline($html), $match);

        return $match[1] ?? '';
    }

    #[Test]
    public function addsAHeadForKeptCssWhenThereIsNone(): void
    {
        static::assertStringContainsString(
            '<html><head><style>a:hover { color: red }</style></head><body><p>x</p></body></html>',
            (new Inliner())->inline('<p>x</p><style>a:hover { color: red }</style>'),
        );
    }

    #[Test]
    public function addsCssGivenAlongsideTheDocuments(): void
    {
        static::assertStringContainsString(
            '<p style="color: red">',
            (new Inliner())->inline('<html><body><p>x</p></body></html>', css: 'p { color: red }'),
        );
    }

    /**
     * @param string $style The `style` attribute the paragraph ends up with.
     */
    #[DataProvider('provideCascades')]
    #[Test]
    public function appliesTheCascade(string $html, string $style): void
    {
        static::assertSame($style, self::paragraphStyle("<html><head></head><body>{$html}</body></html>"));
    }

    #[Test]
    public function keepsAnOldDoctypesIdentifiers(): void
    {
        static::assertSame(
            [
                "<!DOCTYPE html PUBLIC \"-//W3C//DTD XHTML 1.0 Transitional//EN\" \"http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd\">\n",
                "<!DOCTYPE html PUBLIC \"-//W3C//DTD HTML 4.01//EN\">\n",
                "<!DOCTYPE html SYSTEM \"about:legacy-compat\">\n",
            ],
            [
                strstr(
                    (new Inliner())->inline(
                        '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd"><p>x</p>',
                    ),
                    needle: '<html',
                    before_needle: true,
                ),
                strstr(
                    (new Inliner())->inline('<!DOCTYPE html PUBLIC "-//W3C//DTD HTML 4.01//EN"><p>x</p>'),
                    needle: '<html',
                    before_needle: true,
                ),
                strstr(
                    (new Inliner())->inline('<!DOCTYPE html SYSTEM "about:legacy-compat"><p>x</p>'),
                    needle: '<html',
                    before_needle: true,
                ),
            ],
        );
    }

    #[Test]
    public function keepsTheDoctypeItWasGiven(): void
    {
        static::assertSame(
            ["<!DOCTYPE html>\n<html><body><p>x</p></body></html>\n", "<html><body><p>x</p></body></html>\n"],
            [
                (new Inliner())->inline('<!DOCTYPE html><html><body><p>x</p></body></html>'),
                (new Inliner())->inline('<html><body><p>x</p></body></html>'),
            ],
        );
    }

    #[Test]
    public function keepsWhatItCantInlineInTheHead(): void
    {
        $html = (new Inliner())->inline(
            '<html><head><title>Mail</title><style>@media (max-width: 600px) { p { color: red } } a:hover, p { color: blue } a:focus { }</style></head><body><p>x</p></body></html>',
        );

        static::assertSame(
            [true, true, false],
            [
                str_contains(
                    $html,
                    "<style>@media (max-width: 600px) { p { color: red } }\na:hover { color: blue }</style></head>",
                ),
                str_contains($html, '<p style="color: blue">'),
                str_contains($html, 'a:focus'),
            ],
        );
    }

    #[Test]
    public function leavesTheHeadAlone(): void
    {
        static::assertStringContainsString(
            '<title>Mail</title>',
            (new Inliner())->inline(
                '<html><head><title>Mail</title><style>* { color: red }</style></head><body><p>x</p></body></html>',
            ),
        );
    }

    #[Test]
    public function readsTextAsUtf8(): void
    {
        static::assertSame(
            "<!DOCTYPE html>\n<html><body><p>Café ✓ 😀</p></body></html>\n",
            (new Inliner())->inline('<!DOCTYPE html><p>Café ✓ 😀</p>'),
        );
    }

    #[Test]
    public function returnsBlankHtmlAsItIs(): void
    {
        static::assertSame("  \n", (new Inliner())->inline("  \n"));
    }
}
