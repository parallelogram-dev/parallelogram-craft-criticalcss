<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\test\Integration\twig;

use Override;
use parallelogram\criticalcss\css\CriticalFiles;
use parallelogram\criticalcss\css\CssFiles;
use parallelogram\criticalcss\css\PageCss;
use parallelogram\criticalcss\inline\CssScanner;
use parallelogram\criticalcss\inline\CssSheet;
use parallelogram\criticalcss\inline\Declaration;
use parallelogram\criticalcss\inline\HtmlDocument;
use parallelogram\criticalcss\inline\Inliner;
use parallelogram\criticalcss\inline\InlineStyles;
use parallelogram\criticalcss\inline\Selector;
use parallelogram\criticalcss\inline\SelectorStep;
use parallelogram\criticalcss\inline\StyleBlocks;
use parallelogram\criticalcss\test\TestAsset\PageCssFactory;
use parallelogram\criticalcss\test\Trait\UsesCssFolderTrait;
use parallelogram\criticalcss\twig\CriticalCssExtension;
use parallelogram\criticalcss\twig\FileTagNode;
use parallelogram\criticalcss\twig\FileTagTokenParser;
use parallelogram\criticalcss\twig\InlineCssNode;
use parallelogram\criticalcss\twig\InlineCssTokenParser;
use parallelogram\criticalcss\twig\Output;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Random\RandomException;
use Throwable;
use Twig\Environment;
use Twig\Error\SyntaxError;
use Twig\Loader\ArrayLoader;

/**
 * The tags in a plain Twig environment, both with output buffering and with
 * Twig's `yield` output.
 *
 * @internal
 */
#[CoversClass(CriticalCssExtension::class)]
#[CoversClass(FileTagTokenParser::class)]
#[CoversClass(FileTagNode::class)]
#[CoversClass(InlineCssTokenParser::class)]
#[CoversClass(InlineCssNode::class)]
#[CoversClass(Output::class)]
#[UsesClass(PageCss::class)]
#[UsesClass(CssFiles::class)]
#[UsesClass(CriticalFiles::class)]
#[UsesClass(Inliner::class)]
#[UsesClass(CssScanner::class)]
#[UsesClass(CssSheet::class)]
#[UsesClass(Declaration::class)]
#[UsesClass(HtmlDocument::class)]
#[UsesClass(InlineStyles::class)]
#[UsesClass(Selector::class)]
#[UsesClass(SelectorStep::class)]
#[UsesClass(StyleBlocks::class)]
#[Group('integration')]
final class CriticalCssExtensionTest extends TestCase
{
    use UsesCssFolderTrait;

    private PageCssFactory $factory;

    /**
     * @return array<string, array{bool}>
     */
    public static function provideOutputModes(): array
    {
        return [
            'buffered output' => [false],
            'yield output'    => [true],
        ];
    }

    /**
     * @throws Throwable
     */
    #[DataProvider('provideOutputModes')]
    #[Test]
    public function inlinesCssIntoTheBlock(bool $useYield): void
    {
        static::assertStringContainsString(
            '<p style="color: red">Hi Ann</p>',
            $this->render(
                '{% inlinecss %}<style>p { color: red }</style><p>Hi {{ name }}</p>{% endinlinecss %}',
                $useYield,
                ['name' => 'Ann'],
            ),
        );
    }

    /**
     * @throws Throwable
     */
    #[DataProvider('provideOutputModes')]
    #[Test]
    public function linksTheFullStylesheet(bool $useYield): void
    {
        $this->writeCss('app', css: 'p{}');

        static::assertStringContainsString(
            '<link rel="preload" href="https://cdn.test/app.css?v=1700000000"',
            $this->render("{% set name = 'app' %}{% deferredcss name %}", $useYield),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function needsAFileName(): void
    {
        $this->expectException(SyntaxError::class);

        $this->render('{% criticalcss %}', useYield: false);
    }

    /**
     * @throws Throwable
     */
    #[DataProvider('provideOutputModes')]
    #[Test]
    public function putsCriticalCssInTheHead(bool $useYield): void
    {
        $this->writeCss('asset/css/inline', css: 'p{color:red}');

        static::assertSame(
            ['<p>x</p>', [['p{color:red}', 'p-criticalcss:asset/css/inline']]],
            [$this->render("{% criticalcss 'asset/css/inline' %}<p>x</p>", $useYield), $this->factory->registered],
        );
    }

    /**
     * @throws RandomException
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCssFolder();
        $this->factory = new PageCssFactory($this->cssFolder);
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCssFolder();
    }

    /**
     * @param array<string, mixed> $context
     *
     * @throws Throwable
     */
    private function render(string $template, bool $useYield, array $context = []): string
    {
        $twig = new Environment(new ArrayLoader(['page' => $template]), ['use_yield' => $useYield, 'cache' => false]);
        $page = $this->factory->make();
        $twig->addExtension(new CriticalCssExtension(static fn(): PageCss => $page));

        return $twig->render('page', $context);
    }
}
