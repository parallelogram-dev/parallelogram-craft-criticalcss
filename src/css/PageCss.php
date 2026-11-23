<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\css;

use Closure;

use function array_key_exists;
use function htmlspecialchars;
use function str_replace;

use const ENT_QUOTES;

/**
 * The critical and deferred CSS one page uses. Each file is output once per
 * page, however many templates ask for it. Critical CSS goes into the head
 * through the view (or straight into the page for {@see print()}); deferred
 * CSS is a non-blocking `<link>`, or a plain one while critical CSS is off,
 * so the page is never shown unstyled.
 *
 * @internal
 */
final class PageCss
{
    /**
     * @var array<string, true>
     */
    private array $used = [];

    /**
     * @param Closure(string, string): void $register Puts CSS in the head under a key.
     * @param Closure(string): void         $missing  Reports a missing file's path.
     */
    public function __construct(
        private readonly bool $enabled,
        private readonly CssFiles $files,
        private readonly Closure $register,
        private readonly Closure $missing,
        private readonly bool $devMode,
    ) {}

    private static function attribute(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES);
    }

    /**
     * Puts the file's CSS in the head. Returns nothing, or a comment naming
     * a missing file in dev mode.
     */
    public function critical(string $name): string
    {
        if (! $this->wanted($name)) {
            return '';
        }

        $css = $this->files->read($name);

        if (null === $css) {
            return $this->missingNote($name);
        }

        ($this->register)($css, "p-criticalcss:{$name}");

        return '';
    }

    /**
     * A link that loads the full stylesheet without blocking the page.
     */
    public function deferred(string $name): string
    {
        if (! $this->first("deferred:{$name}")) {
            return '';
        }

        $note = null === $this->files->version($name) ? $this->missingNote($name) : '';
        $url  = self::attribute($this->files->url($name));

        if (! $this->enabled) {
            return "{$note}<link rel=\"stylesheet\" href=\"{$url}\">";
        }

        return (
            $note
                . "<link rel=\"preload\" href=\"{$url}\" as=\"style\" onload=\"this.onload=null;this.rel='stylesheet'\">"
                . "<noscript><link rel=\"stylesheet\" href=\"{$url}\"></noscript>"
        );
    }

    /**
     * The file's CSS in a `<style>` element, where the tag can't be used.
     */
    public function print(string $name): string
    {
        if (! $this->wanted($name)) {
            return '';
        }

        $css = $this->files->read($name);

        return null === $css ? $this->missingNote($name) : "<style>{$css}</style>";
    }

    /**
     * Whether this is the first time the page asks for something, marking
     * it as asked for.
     */
    private function first(string $key): bool
    {
        if (array_key_exists($key, $this->used)) {
            return false;
        }

        $this->used[$key] = true;

        return true;
    }

    private function missingNote(string $name): string
    {
        $path = $this->files->path($name);
        ($this->missing)($path);

        return $this->devMode
            ? '<!-- p-criticalcss: '
            . str_replace(
                search: '--',
                replace: '- -',
                subject: $path,
            )
            . ' not found -->'
            : '';
    }

    /**
     * Whether critical CSS is on and this is the first time the page asks
     * for the file.
     */
    private function wanted(string $name): bool
    {
        return $this->enabled && $this->first("critical:{$name}");
    }
}
