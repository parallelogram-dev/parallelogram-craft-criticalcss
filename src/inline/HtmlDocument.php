<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\inline;

use DOMDocument;
use DOMDocumentType;
use DOMProcessingInstruction;

use function libxml_clear_errors;
use function libxml_use_internal_errors;

use const LIBXML_HTML_NODEFDTD;

/**
 * Loads and saves an HTML document with PHP's own parser: read and written
 * as UTF-8, without a doctype the HTML didn't have, and without libxml's
 * complaints about HTML5 elements reaching the error log.
 *
 * @internal
 */
final class HtmlDocument
{
    public static function load(string $html): DOMDocument
    {
        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(use_errors: true);
        $document->loadHTML("<?xml encoding=\"UTF-8\">{$html}", LIBXML_HTML_NODEFDTD);
        $document->encoding = 'UTF-8';
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        foreach ([...$document->childNodes] as $node) {
            if (! $node instanceof DOMProcessingInstruction) {
                continue;
            }

            $document->removeChild($node);
        }

        return $document;
    }

    /**
     * The document as HTML. Saving it node by node keeps text as UTF-8,
     * where saving it whole turns every non-ASCII character into an entity;
     * the doctype isn't written that way, so it's put back by hand.
     */
    public static function save(DOMDocument $document): string
    {
        $html = self::doctype($document->doctype);

        foreach ($document->childNodes as $node) {
            $html .= (string) $document->saveHTML($node);
        }

        return "{$html}\n";
    }

    private static function doctype(?DOMDocumentType $doctype): string
    {
        if (null === $doctype) {
            return '';
        }

        $ids = match (true) {
            '' !== $doctype->publicId => " PUBLIC \"{$doctype->publicId}\""
                . ('' === $doctype->systemId ? '' : " \"{$doctype->systemId}\""),
            '' !== $doctype->systemId => " SYSTEM \"{$doctype->systemId}\"",
            default                   => '',
        };

        return "<!DOCTYPE {$doctype->name}{$ids}>\n";
    }
}
