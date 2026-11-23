<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\twig;

use Override;
use SensitiveParameter;
use Twig\Error\SyntaxError;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;

/**
 * Parses a tag that takes one CSS file name, such as
 * `{% criticalcss 'asset/css/inline' %}`.
 *
 * @internal
 */
final class FileTagTokenParser extends AbstractTokenParser
{
    public function __construct(
        private readonly string $tag,
        private readonly string $method,
    ) {}

    #[Override]
    public function getTag(): string
    {
        return $this->tag;
    }

    /**
     * @throws SyntaxError When the tag isn't closed after its file name.
     */
    #[Override]
    public function parse(#[SensitiveParameter] Token $token): FileTagNode
    {
        $name = $this->parser->parseExpression();
        $this->parser->getStream()->expect(Token::BLOCK_END_TYPE);

        return new FileTagNode($name, $this->method, $token->getLine());
    }
}
