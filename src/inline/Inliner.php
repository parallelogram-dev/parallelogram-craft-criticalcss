<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\inline;

use function implode;
use function trim;

/**
 * Moves CSS into `style` attributes, for email: the document's own `<style>`
 * blocks plus any CSS given. Rules it can't apply to elements, such as
 * media queries, pseudo-classes and selectors outside {@see Selector}'s
 * subset, go back into one `<style>` block in the head.
 *
 * @api
 */
final class Inliner
{
    public function inline(string $html, string $css = ''): string
    {
        if ('' === trim($html)) {
            return $html;
        }

        $document = HtmlDocument::load($html);
        $blocks   = new StyleBlocks($document);
        $sheet    = CssSheet::parse($blocks->take() . $css);
        $styles   = new InlineStyles();
        $kept     = $sheet->atRules;

        foreach ($sheet->rules as $order => $rule) {
            $declarations = Declaration::listFrom($rule['body']);
            $unsupported  = [];

            foreach (CssScanner::split($rule['selectors'], separator: ',') as $text) {
                $selector = Selector::parse($text);

                if (null === $selector) {
                    $unsupported[] = trim($text);

                    continue;
                }

                foreach ($blocks->matching($selector) as $element) {
                    $styles->add($element, $declarations, $selector->specificity, $order);
                }
            }

            if ([] !== $unsupported && [] !== $declarations) {
                $kept[] = implode(', ', $unsupported) . ' { ' . trim($rule['body']) . ' }';
            }
        }

        $styles->apply();
        $blocks->keep($kept);

        return HtmlDocument::save($document);
    }
}
