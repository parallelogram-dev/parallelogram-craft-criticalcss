<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\test\TestAsset;

use parallelogram\criticalcss\css\CriticalFiles;
use parallelogram\criticalcss\css\CssFiles;
use parallelogram\criticalcss\css\PageCss;
use yii\caching\ArrayCache;

/**
 * Builds the page CSS service over a folder of files, recording what it
 * puts in the head and which files it found missing.
 *
 * @internal
 */
final class PageCssFactory
{
    /**
     * @var list<array{string, string}> CSS and key, for each file put in the head.
     */
    public array $registered = [];

    /**
     * @var list<string>
     */
    public array $missing = [];

    public function __construct(
        private readonly string $folder,
    ) {}

    public function make(bool $enabled = true, bool $devMode = false): PageCss
    {
        return new PageCss(
            $enabled,
            new CssFiles(
                new CriticalFiles(new ArrayCache()),
                fn(string $name): string => "{$this->folder}/{$name}.css",
                static fn(string $name): string => "https://cdn.test/{$name}.css",
            ),
            function (string $css, string $key): void {
                $this->registered[] = [$css, $key];
            },
            function (string $path): void {
                $this->missing[] = $path;
            },
            $devMode,
        );
    }
}
