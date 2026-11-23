<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\twig;

use Twig\Compiler;

/**
 * What the tags' compiled code needs: how this Twig environment outputs
 * (`yield` or `echo`) and how to reach the extension.
 *
 * @internal
 */
final class Output
{
    public static function extension(): string
    {
        return '$this->env->getExtension(\\' . CriticalCssExtension::class . '::class)';
    }

    public static function keyword(Compiler $compiler): string
    {
        return $compiler->getEnvironment()->useYield() ? 'yield ' : 'echo ';
    }
}
