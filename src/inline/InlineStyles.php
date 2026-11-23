<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\inline;

use DOMElement;

use function array_map;
use function implode;
use function spl_object_id;
use function usort;

/**
 * The declarations each element gets from the stylesheet, merged with its
 * own `style` attribute by the cascade: `!important` first, then the
 * attribute, then specificity, then source order.
 *
 * @internal
 */
final class InlineStyles
{
    /**
     * @var array<int, array{element: DOMElement, entries: list<array{rank: list<int>, declaration: Declaration}>}>
     */
    private array $elements = [];

    /**
     * @param array{rank: list<int>, declaration: Declaration} $a
     * @param array{rank: list<int>, declaration: Declaration} $b
     */
    private static function byRank(array $a, array $b): int
    {
        return $a['rank'] <=> $b['rank'];
    }

    /**
     * @param list<Declaration>    $declarations
     * @param array{int, int, int} $specificity
     */
    public function add(DOMElement $element, array $declarations, array $specificity, int $order): void
    {
        $id                  = spl_object_id($element);
        $this->elements[$id] ??= ['element' => $element, 'entries' => []];

        foreach ($declarations as $declaration) {
            $this->elements[$id]['entries'][] = [
                'rank'        => [(int) $declaration->important, 0, ...$specificity, $order],
                'declaration' => $declaration,
            ];
        }
    }

    /**
     * Writes each element's `style` attribute.
     */
    public function apply(): void
    {
        foreach ($this->elements as ['element' => $element, 'entries' => $entries]) {
            foreach (Declaration::listFrom($element->getAttribute('style')) as $own) {
                $entries[] = ['rank' => [(int) $own->important, 1, 0, 0, 0, 0], 'declaration' => $own];
            }

            usort($entries, self::byRank(...));
            $winners = [];

            foreach ($entries as ['declaration' => $declaration]) {
                $winners[$declaration->property] = $declaration;
            }

            $element->setAttribute('style', implode('; ', array_map(
                static fn(Declaration $declaration): string => $declaration->toCss(),
                $winners,
            )));
        }
    }
}
