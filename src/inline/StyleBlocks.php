<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\inline;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

use function implode;
use function in_array;

/**
 * The document side of inlining: taking the `<style>` blocks out, finding
 * the elements a selector styles, and putting what couldn't be inlined
 * back in the head.
 *
 * @internal
 */
final readonly class StyleBlocks
{
    /**
     * Elements in the head, and those never shown, are left alone.
     */
    private const array SKIPPED = ['base', 'head', 'link', 'meta', 'script', 'style', 'title'];

    private DOMXPath $xpath;

    public function __construct(
        private DOMDocument $document,
    ) {
        $this->xpath = new DOMXPath($document);
    }

    /**
     * Puts the CSS that couldn't be inlined back in the head.
     *
     * @param list<string> $css
     */
    public function keep(array $css): void
    {
        if ([] === $css) {
            return;
        }

        $head = $this->nodes('//head')[0] ?? null;

        if (null === $head) {
            $html = $this->document->documentElement;
            $head = new DOMElement('head');
            $html?->insertBefore($head, $html->firstChild);
        }

        $head->appendChild(new DOMElement('style', implode("\n", $css)));
    }

    /**
     * The shown elements the selector matches.
     *
     * @return list<DOMElement>
     */
    public function matching(Selector $selector): array
    {
        $found = [];

        foreach ($this->nodes($selector->xpath) as $node) {
            if (! $node instanceof DOMElement || $this->skipped($node)) {
                continue;
            }

            $found[] = $node;
        }

        return $found;
    }

    /**
     * Takes the document's `<style>` blocks out, returning their CSS.
     */
    public function take(): string
    {
        $css = '';

        foreach ($this->nodes('//style') as $style) {
            $css .= "{$style->textContent}\n";
            $style->parentNode?->removeChild($style);
        }

        return $css;
    }

    /**
     * @return list<DOMNode>
     */
    private function nodes(string $expression, ?DOMNode $context = null): array
    {
        $list  = $this->xpath->query($expression, $context);
        $nodes = [];

        foreach (false === $list ? [] : $list as $node) {
            $nodes[] = $node;
        }

        return $nodes;
    }

    private function skipped(DOMElement $element): bool
    {
        return (
            in_array($element->nodeName, self::SKIPPED, strict: true)
                || [] !== $this->nodes('ancestor::head', $element)
        );
    }
}
