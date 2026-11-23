<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\twig;

use Override;
use SensitiveParameter;
use Twig\Error\SyntaxError;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;

/**
 * Parses `{% inlinecss %}…{% endinlinecss %}`.
 *
 * @internal
 */
final class InlineCssTokenParser extends AbstractTokenParser
{
    public function decideEnd(Token $next): bool
    {
        return $next->test('endinlinecss');
    }

    #[Override]
    public function getTag(): string
    {
        return 'inlinecss';
    }

    /**
     * @throws SyntaxError When the block isn't closed.
     */
    #[Override]
    public function parse(#[SensitiveParameter] Token $token): InlineCssNode
    {
        $stream = $this->parser->getStream();
        $stream->expect(Token::BLOCK_END_TYPE);
        $body = $this->parser->subparse($this->decideEnd(...), dropNeedle: true);
        $stream->expect(Token::BLOCK_END_TYPE);

        return new InlineCssNode($body, $token->getLine());
    }
}
