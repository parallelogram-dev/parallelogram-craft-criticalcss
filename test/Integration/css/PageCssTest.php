<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\test\Integration\css;

use Override;
use parallelogram\criticalcss\css\CriticalFiles;
use parallelogram\criticalcss\css\CssFiles;
use parallelogram\criticalcss\css\PageCss;
use parallelogram\criticalcss\test\TestAsset\PageCssFactory;
use parallelogram\criticalcss\test\Trait\UsesCssFolderTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Random\RandomException;

/**
 * @internal
 */
#[CoversClass(PageCss::class)]
#[CoversClass(CssFiles::class)]
#[UsesClass(CriticalFiles::class)]
#[Group('integration')]
final class PageCssTest extends TestCase
{
    use UsesCssFolderTrait;

    private const string PRELOAD =
        '<link rel="preload" href="https://cdn.test/asset/css/app.css?v=1700000000" as="style" onload="this.onload=null;this.rel=\'stylesheet\'">'
            . '<noscript><link rel="stylesheet" href="https://cdn.test/asset/css/app.css?v=1700000000"></noscript>';

    private PageCssFactory $factory;

    #[Test]
    public function loadsTheFullStylesheetWithoutBlockingOncePerPage(): void
    {
        $this->writeCss('asset/css/app', css: 'p{}');
        $page = $this->factory->make();

        static::assertSame([self::PRELOAD, ''], [$page->deferred('asset/css/app'), $page->deferred('asset/css/app')]);
    }

    #[Test]
    public function loadsTheStylesheetTheUsualWayWhileCriticalCssIsOff(): void
    {
        $this->writeCss('app', css: 'p{}');

        static::assertSame(
            '<link rel="stylesheet" href="https://cdn.test/app.css?v=1700000000">',
            $this->factory->make(enabled: false)->deferred('app'),
        );
    }

    #[Test]
    public function namesAMissingFileInDevMode(): void
    {
        static::assertSame(
            "<!-- p-criticalcss: {$this->cssFolder}/a- -b.css not found -->",
            $this->factory->make(devMode: true)->critical('a--b'),
        );
    }

    #[Test]
    public function outputsNothingWhileCriticalCssIsOff(): void
    {
        $this->writeCss('inline', css: 'p{color:red}');
        $page = $this->factory->make(enabled: false);

        static::assertSame([['', ''], []], [
            [$page->critical('inline'), $page->print('inline')],
            $this->factory->registered,
        ]);
    }

    #[Test]
    public function printsCriticalCssOncePerPage(): void
    {
        $this->writeCss('inline', css: 'p{color:red}');
        $page = $this->factory->make();

        static::assertSame(['<style>p{color:red}</style>', ''], [$page->print('inline'), $page->print('inline')]);
    }

    #[Test]
    public function putsCriticalCssInTheHeadOncePerPage(): void
    {
        $this->writeCss('asset/css/inline', css: 'p{color:red}');
        $page = $this->factory->make();

        static::assertSame(
            [['', ''], [['p{color:red}', 'p-criticalcss:asset/css/inline']]],
            [[$page->critical('asset/css/inline'), $page->critical('asset/css/inline')], $this->factory->registered],
        );
    }

    #[Test]
    public function reportsAMissingFileOnceAndQuietlyOutsideDevMode(): void
    {
        $page = $this->factory->make();

        static::assertSame(
            [['', '', ''], ["{$this->cssFolder}/gone.css", "{$this->cssFolder}/also-gone.css"]],
            [[$page->critical('gone'), $page->print('gone'), $page->print('also-gone')], $this->factory->missing],
        );
    }

    #[Test]
    public function stillLinksAStylesheetThatIsntOnDisk(): void
    {
        static::assertSame(
            "<!-- p-criticalcss: {$this->cssFolder}/cdn-only.css not found -->"
                . '<link rel="preload" href="https://cdn.test/cdn-only.css" as="style" onload="this.onload=null;this.rel=\'stylesheet\'">'
                . '<noscript><link rel="stylesheet" href="https://cdn.test/cdn-only.css"></noscript>',
            $this->factory->make(devMode: true)->deferred('cdn-only'),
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
}
