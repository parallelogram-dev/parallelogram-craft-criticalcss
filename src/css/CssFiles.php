<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\css;

use Closure;

/**
 * Where a CSS file name such as `asset/css/inline` lives on disk and on the
 * web, and its contents and version.
 *
 * @internal
 */
final readonly class CssFiles
{
    /**
     * @param Closure(string): string $path A file name as a path on disk.
     * @param Closure(string): string $url  A file name as a URL.
     */
    public function __construct(
        private CriticalFiles $files,
        private Closure $path,
        private Closure $url,
    ) {}

    public function path(string $name): string
    {
        return ($this->path)($name);
    }

    public function read(string $name): ?string
    {
        return $this->files->read($this->path($name));
    }

    /**
     * The file's URL, versioned by when it last changed when it's there.
     */
    public function url(string $name): string
    {
        $version = $this->version($name);

        return ($this->url)($name) . (null === $version ? '' : "?v={$version}");
    }

    public function version(string $name): ?int
    {
        return $this->files->version($this->path($name));
    }
}
