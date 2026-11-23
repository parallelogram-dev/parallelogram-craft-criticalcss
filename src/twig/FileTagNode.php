<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\twig;

use Override;
use Twig\Attribute\YieldReady;
use Twig\Compiler;
use Twig\Node\Expression\AbstractExpression;
use Twig\Node\Node;

/**
 * Outputs what the extension returns for a CSS file name.
 *
 * @internal
 */
#[YieldReady]
final class FileTagNode extends Node
{
    public function __construct(AbstractExpression $name, string $method, int $line)
    {
        parent::__construct(['name' => $name], ['method' => $method], $line);
    }

    #[Override]
    public function compile(Compiler $compiler): void
    {
        $method = (string) $this->getAttribute('method');

        $compiler->addDebugInfo($this)
            ->write(Output::keyword($compiler))
            ->raw(Output::extension() . "->{$method}((string) ")
            ->subcompile($this->getNode('name'))
            ->raw(");\n");
    }
}
