<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Cms;

/**
 * Strips scripts, events, and unsafe SVG constructs. Returns normalized root &lt;svg&gt; markup or null.
 */
final class InlineSvgSanitizer
{
    private const MAX_BYTES = 32768;

    /** @var list<string> */
    private const ALLOWED_TAGS = [
        'svg', 'g', 'path', 'circle', 'rect', 'ellipse', 'line', 'polyline', 'polygon',
        'defs', 'symbol', 'use', 'title', 'desc', 'clippath', 'mask',
        'lineargradient', 'radialgradient', 'stop',
    ];

    /** @var list<string> */
    private const GLOBAL_ALLOWED_ATTRS = [
        'id', 'class', 'opacity', 'fill-opacity', 'stroke-opacity',
        'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit',
        'transform', 'style', 'role', 'aria-hidden', 'focusable', 'preserveaspectratio',
        'viewbox', 'width', 'height', 'xmlns', 'xmlns:xlink',
    ];

    /** @var array<string, list<string>> */
    private const TAG_ATTRS = [
        'svg' => ['viewbox', 'width', 'height', 'xmlns', 'preserveaspectratio', 'aria-hidden', 'focusable', 'role'],
        'path' => ['d'],
        'circle' => ['cx', 'cy', 'r'],
        'rect' => ['x', 'y', 'width', 'height', 'rx', 'ry'],
        'ellipse' => ['cx', 'cy', 'rx', 'ry'],
        'line' => ['x1', 'y1', 'x2', 'y2'],
        'polyline' => ['points'],
        'polygon' => ['points'],
        'use' => ['href', 'xlink:href', 'x', 'y', 'width', 'height'],
        'lineargradient' => ['x1', 'y1', 'x2', 'y2', 'gradientunits', 'gradienttransform'],
        'radialgradient' => ['cx', 'cy', 'r', 'fx', 'fy', 'gradientunits', 'gradienttransform'],
        'stop' => ['offset', 'stop-color', 'stop-opacity', 'stopcolor', 'stopopacity'],
    ];

    public function sanitize(string $input): ?string
    {
        $trimmed = trim($input);
        if ($trimmed === '') {
            return null;
        }

        if (\strlen($trimmed) > self::MAX_BYTES) {
            return null;
        }

        if (preg_match('#javascript:|data:text/html|@import|url\s*\(\s*["\']?\s*javascript#i', $trimmed)) {
            return null;
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $loaded = $dom->loadXML($trimmed, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded) {
            $wrapped = '<?xml version="1.0" encoding="UTF-8"?><svg xmlns="http://www.w3.org/2000/svg">'.$trimmed.'</svg>';
            $previous = libxml_use_internal_errors(true);
            $loaded = $dom->loadXML($wrapped, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            if (!$loaded) {
                return null;
            }
        }

        $root = $dom->documentElement;
        if ($root === null || strtolower($root->tagName) !== 'svg') {
            return null;
        }

        $this->sanitizeNode($root);

        $root->setAttribute('xmlns', 'http://www.w3.org/2000/svg');
        if (!$root->hasAttribute('focusable')) {
            $root->setAttribute('focusable', 'false');
        }
        if (!$root->hasAttribute('aria-hidden')) {
            $root->setAttribute('aria-hidden', 'true');
        }
        $root->removeAttribute('width');
        $root->removeAttribute('height');

        $output = $dom->saveXML($root);
        if ($output === false || $output === '') {
            return null;
        }

        return $output;
    }

    private function sanitizeNode(\DOMNode $node): void
    {
        if (!$node instanceof \DOMElement) {
            return;
        }

        $tag = strtolower($node->tagName);
        if (!\in_array($tag, self::ALLOWED_TAGS, true)) {
            $parent = $node->parentNode;
            if ($parent !== null) {
                $parent->removeChild($node);
            }

            return;
        }

        if ($node->hasAttributes()) {
            $toRemove = [];
            foreach ($node->attributes as $attr) {
                if (!$attr instanceof \DOMAttr) {
                    continue;
                }
                $name = strtolower($attr->name);
                $value = $attr->value;

                if (str_starts_with($name, 'on')) {
                    $toRemove[] = $attr->name;
                    continue;
                }
                if (
                    str_contains($name, ':')
                    && !str_starts_with($name, 'xmlns')
                    && !str_starts_with($name, 'xlink:')
                    && !str_starts_with($name, 'aria-')
                ) {
                    $toRemove[] = $attr->name;
                    continue;
                }

                if (!$this->isAllowedAttribute($tag, $name)) {
                    $toRemove[] = $attr->name;
                    continue;
                }

                if (!$this->isSafeAttributeValue($name, $value)) {
                    $toRemove[] = $attr->name;
                    continue;
                }
            }
            foreach ($toRemove as $name) {
                $node->removeAttribute($name);
            }
        }

        $child = $node->firstChild;
        while ($child !== null) {
            $next = $child->nextSibling;
            if ($child instanceof \DOMElement) {
                $this->sanitizeNode($child);
            } elseif ($child instanceof \DOMText) {
                // keep text inside title/desc only
                if (!\in_array($tag, ['title', 'desc'], true)) {
                    $node->removeChild($child);
                }
            } else {
                $node->removeChild($child);
            }
            $child = $next;
        }
    }

    private function isAllowedAttribute(string $tag, string $name): bool
    {
        if (\in_array($name, self::GLOBAL_ALLOWED_ATTRS, true)) {
            return true;
        }

        $tagSpecific = self::TAG_ATTRS[$tag] ?? [];

        return \in_array($name, $tagSpecific, true);
    }

    private function isSafeAttributeValue(string $name, string $value): bool
    {
        $lower = strtolower($value);
        if (str_contains($lower, 'javascript:') || str_contains($lower, 'data:') && !str_starts_with($lower, 'data:image/')) {
            return false;
        }
        if (preg_match('#expression\s*\(|url\s*\(\s*["\']?\s*javascript#i', $value)) {
            return false;
        }

        if ($name === 'href' || $name === 'xlink:href') {
            return $value === '' || str_starts_with($value, '#');
        }

        if ($name === 'style') {
            if (preg_match('#@import|expression|javascript|behavior|-moz-binding#i', $value)) {
                return false;
            }
        }

        return true;
    }
}