<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\test\Integration\css;

use Override;
use parallelogram\criticalcss\css\CriticalFiles;
use parallelogram\criticalcss\test\Trait\UsesCssFolderTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Random\RandomException;
use yii\caching\ArrayCache;

use function clearstatcache;
use function file_put_contents;
use function touch;

/**
 * @internal
 */
#[CoversClass(CriticalFiles::class)]
#[Group('integration')]
final class CriticalFilesTest extends TestCase
{
    use UsesCssFolderTrait;

    #[Test]
    public function knowsWhenAFileIsMissing(): void
    {
        $files = new CriticalFiles(new ArrayCache());

        static::assertSame([null, null], [
            $files->read("{$this->cssFolder}/x.css"),
            $files->version("{$this->cssFolder}/x.css"),
        ]);
    }

    #[Test]
    public function readsAFileOncePerChange(): void
    {
        $files = new CriticalFiles(new ArrayCache());
        $path  = $this->writeCss('inline', css: 'p{color:red}');
        $first = $files->read($path);
        file_put_contents($path, data: 'p{color:blue}');
        touch($path, mtime: 1_700_000_000);
        clearstatcache();
        $unchanged = $files->read($path);
        touch($path, mtime: 1_700_000_100);
        clearstatcache();

        static::assertSame(
            ['p{color:red}', 'p{color:red}', 'p{color:blue}'],
            [$first, $unchanged, $files->read($path)],
        );
    }

    #[Test]
    public function versionsAFileByWhenItChanged(): void
    {
        $path = $this->writeCss('app', css: 'p{}', modified: 1_700_000_123);

        static::assertSame(1_700_000_123, (new CriticalFiles(new ArrayCache()))->version($path));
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
