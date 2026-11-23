<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\twig;

use Closure;
use Override;
use parallelogram\criticalcss\css\PageCss;
use parallelogram\criticalcss\inline\Inliner;
use Twig\Extension\AbstractExtension;
use Twig\TokenParser\TokenParserInterface;

/**
 * The `{% criticalcss %}`, `{% deferredcss %}` and `{% inlinecss %}` tags.
 * Compiled templates call back into this extension, which gets the page's
 * CSS service when a tag first runs.
 *
 * @api
 */
final class CriticalCssExtension extends AbstractExtension
{
    /**
     * @param Closure(): PageCss $page
     */
    public function __construct(
        private readonly Closure $page,
        private readonly Inliner $inliner = new Inliner(),
    ) {}

    public function critical(string $name): string
    {
        return ($this->page)()->critical($name);
    }

    public function deferred(string $name): string
    {
        return ($this->page)()->deferred($name);
    }

    /**
     * @return list<TokenParserInterface>
     */
    #[Override]
    public function getTokenParsers(): array
    {
        return [
            new FileTagTokenParser('criticalcss', method: 'critical'),
            new FileTagTokenParser('deferredcss', method: 'deferred'),
            new InlineCssTokenParser(),
        ];
    }

    public function inline(string $html): string
    {
        return $this->inliner->inline($html);
    }
}
