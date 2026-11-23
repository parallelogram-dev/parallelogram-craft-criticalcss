<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\twig;

use Override;
use Twig\Attribute\YieldReady;
use Twig\Compiler;
use Twig\Node\CaptureNode;
use Twig\Node\Node;

/**
 * Renders the block, then outputs it with its CSS inlined.
 *
 * @internal
 */
#[YieldReady]
final class InlineCssNode extends Node
{
    public function __construct(Node $body, int $line)
    {
        parent::__construct(['body' => $body], [], $line);
    }

    #[Override]
    public function compile(Compiler $compiler): void
    {
        $capture = new CaptureNode($this->getNode('body'), $this->getTemplateLine());
        $capture->setAttribute('raw', true);

        $compiler->addDebugInfo($this)
            ->write('$pCriticalCssHtml = ')
            ->subcompile($capture)
            ->raw("\n")
            ->write(Output::keyword($compiler))
            ->raw(Output::extension() . "->inline(\$pCriticalCssHtml);\n");
    }
}
