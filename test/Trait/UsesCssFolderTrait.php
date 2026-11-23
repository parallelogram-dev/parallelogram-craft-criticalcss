<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\test\Trait;

use FilesystemIterator;
use Random\RandomException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

use function bin2hex;
use function dirname;
use function file_put_contents;
use function is_dir;
use function mkdir;
use function random_bytes;
use function rmdir;
use function sys_get_temp_dir;
use function touch;
use function unlink;

/**
 * A temporary folder of CSS files for a test, removed afterwards.
 *
 * Call {@see setUpCssFolder()} from setUp() and {@see tearDownCssFolder()} from tearDown().
 *
 * @internal
 */
trait UsesCssFolderTrait
{
    private string $cssFolder = '';

    /**
     * @throws RandomException When there's no randomness for the folder's name.
     */
    protected function setUpCssFolder(): void
    {
        $this->cssFolder = sys_get_temp_dir() . '/p-criticalcss-' . bin2hex(random_bytes(6));
        mkdir($this->cssFolder, permissions: 0o775, recursive: true);
    }

    protected function tearDownCssFolder(): void
    {
        if (! is_dir($this->cssFolder)) {
            return;
        }

        /** @var SplFileInfo $entry */
        foreach (new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->cssFolder, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        ) as $entry) {
            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }

        rmdir($this->cssFolder);
    }

    /**
     * Writes a CSS file, at a given modified time.
     */
    protected function writeCss(string $name, string $css, int $modified = 1_700_000_000): string
    {
        $path = "{$this->cssFolder}/{$name}.css";

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), permissions: 0o775, recursive: true);
        }

        file_put_contents($path, $css);
        touch($path, $modified);

        return $path;
    }
}
