<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\inline;

use DOMDocument;
use DOMDocumentType;

use function libxml_clear_errors;
use function libxml_use_internal_errors;
use function mb_encode_numericentity;

use const LIBXML_HTML_NODEFDTD;

/**
 * Loads and saves an HTML document with PHP's own parser: read and written
 * as UTF-8 (characters outside ASCII go in as entities, which every libxml
 * version reads the same way, and come out as they were), without a doctype the HTML didn't have, and without libxml's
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
        $document->loadHTML(
            mb_encode_numericentity($html, [0x80, 0x10_FFFF, 0, 0x1F_FFFF], encoding: 'UTF-8'),
            LIBXML_HTML_NODEFDTD,
        );
        $document->encoding = 'UTF-8';
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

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
