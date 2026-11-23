<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\css;

use yii\caching\CacheInterface;

use function file_get_contents;
use function filemtime;
use function is_file;
use function is_string;
use function md5;

/**
 * Reads CSS files once per change: the contents are cached under the file's
 * path and modified time, so a deploy that changes a file is read again and
 * unchanged files never touch the disk beyond a stat.
 *
 * @internal
 */
final readonly class CriticalFiles
{
    public function __construct(
        private CacheInterface $cache,
    ) {}

    private static function text(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    /**
     * The file's contents, or null when it's missing.
     */
    public function read(string $path): ?string
    {
        $version = $this->version($path);

        if (null === $version) {
            return null;
        }

        $key    = 'p-criticalcss:' . md5($path) . ":{$version}";
        $cached = self::text($this->cache->get($key));

        if (null !== $cached) {
            return $cached;
        }

        $contents = (string) file_get_contents($path);
        $this->cache->set($key, $contents);

        return $contents;
    }

    /**
     * When the file last changed, to version its URL; null when it's missing.
     */
    public function version(string $path): ?int
    {
        return is_file($path) ? (int) filemtime($path) : null;
    }
}
