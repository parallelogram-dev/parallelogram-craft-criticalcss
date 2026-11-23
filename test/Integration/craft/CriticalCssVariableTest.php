<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\test\Integration\craft;

use Override;
use parallelogram\criticalcss\craft\CriticalCssVariable;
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
#[CoversClass(CriticalCssVariable::class)]
#[UsesClass(PageCss::class)]
#[UsesClass(CssFiles::class)]
#[UsesClass(CriticalFiles::class)]
#[Group('integration')]
final class CriticalCssVariableTest extends TestCase
{
    use UsesCssFolderTrait;

    #[Test]
    public function printsAFileOnceUnderEitherName(): void
    {
        $this->writeCss('inline', css: 'p{color:red}');
        $page     = (new PageCssFactory($this->cssFolder))->make();
        $variable = new CriticalCssVariable(static fn(): PageCss => $page);

        static::assertSame(
            ['<style>p{color:red}</style>', ''],
            [$variable->printCriticalCss('inline'), $variable->print('inline')],
        );
    }

    /**
     * @throws RandomException
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCssFolder();
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCssFolder();
    }
}
