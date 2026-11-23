<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\test\Unit\inline;

use parallelogram\criticalcss\inline\Selector;
use parallelogram\criticalcss\inline\SelectorPart;
use parallelogram\criticalcss\inline\SelectorStep;
use parallelogram\criticalcss\inline\XPathLiteral;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Selector::class)]
#[CoversClass(SelectorStep::class)]
#[CoversClass(SelectorPart::class)]
#[UsesClass(XPathLiteral::class)]
#[Group('unit')]
final class SelectorTest extends TestCase
{
    private const string CLASS_TEST = "[contains(concat(' ', normalize-space(@class), ' '), ' lead ')]";

    /**
     * @return array<string, array{string, string, array{int, int, int}}>
     */
    public static function provideSelectors(): array
    {
        return [
            'a type'                => ['P', '//p', [0, 0, 1]],
            'everything'            => ['*', '//*', [0, 0, 0]],
            'an ID'                 => ['#main', "//*[@id='main']", [1, 0, 0]],
            'a class'               => ['.lead', '//*' . self::CLASS_TEST, [0, 1, 0]],
            'a type and class'      => ['p.lead', '//p' . self::CLASS_TEST, [0, 1, 1]],
            'an attribute'          => ['[hidden]', '//*[@hidden]', [0, 1, 0]],
            'a quoted value'        => ['a[target="_blank"]', "//a[@target='_blank']", [0, 1, 1]],
            'a single-quoted value' => ["a[rel='x']", "//a[@rel='x']", [0, 1, 1]],
            'a bare value'          => ['input[type=text]', "//input[@type='text']", [0, 1, 1]],
            'an empty value'        => ['a[title=""]', "//a[@title='']", [0, 1, 1]],
            'first child'           => ['td:first-child', '//td[not(preceding-sibling::*)]', [0, 1, 1]],
            'last child'            => ['li:last-child', '//li[not(following-sibling::*)]', [0, 1, 1]],
            'descendants'           => ['table  td', '//table//td', [0, 0, 2]],
            'children'              => ['ul > li', '//ul/li', [0, 0, 2]],
            'compound chains'       => ['#main .lead>a', "//*[@id='main']//*" . self::CLASS_TEST . '/a', [1, 1, 1]],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideUnsupported(): array
    {
        return [
            'hover'              => ['a:hover'],
            'a pseudo-element'   => ['p::before'],
            'a sibling'          => ['h1 + p'],
            'a general sibling'  => ['h1 ~ p'],
            'an attribute match' => ['a[href^="http"]'],
            'a negation'         => ['p:not(.x)'],
            'a lookalike pseudo' => ['li:first-child-ish'],
            'nothing'            => [''],
            'a dangling >'       => ['ul >'],
        ];
    }

    /**
     * @param array{int, int, int} $specificity
     */
    #[DataProvider('provideSelectors')]
    #[Test]
    public function becomesXPathWithItsSpecificity(string $selector, string $xpath, array $specificity): void
    {
        static::assertEquals(new Selector($xpath, $specificity), Selector::parse($selector));
    }

    #[DataProvider('provideUnsupported')]
    #[Test]
    public function refusesSelectorsOutsideTheSubset(string $selector): void
    {
        static::assertNull(Selector::parse($selector));
    }
}
