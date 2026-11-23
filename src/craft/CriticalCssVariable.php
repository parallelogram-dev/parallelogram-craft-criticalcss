<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\craft;

use Closure;
use parallelogram\criticalcss\css\PageCss;

/**
 * `craft.criticalCss`, and `craft.styleinliner` while sites switch from
 * Style Inliner: prints a critical CSS file where the tag can't go.
 *
 * @api
 */
final readonly class CriticalCssVariable
{
    /**
     * @param Closure(): PageCss $page
     */
    public function __construct(
        private Closure $page,
    ) {}

    /**
     * The file's CSS in a `<style>` element, once per page.
     */
    public function print(string $name): string
    {
        return ($this->page)()->print($name);
    }

    /**
     * Style Inliner's name for {@see print()}.
     */
    public function printCriticalCss(string $name): string
    {
        return $this->print($name);
    }
}
