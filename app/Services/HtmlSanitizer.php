<?php

namespace App\Services;

use App\Rules\SafeUrl;
use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    /**
     * Tags that should be completely removed along with their inner contents.
     */
    protected const DROP_WITH_CONTENT_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'applet',
        'meta', 'link', 'base', 'svg', 'math', 'template', 'noscript',
    ];

    /**
     * Strict allowlist of safe HTML tags for editorial rich content.
     */
    protected const ALLOWED_TAGS = [
        'p', 'br', 'hr',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'strong', 'b', 'em', 'i', 'u', 's', 'del', 'mark', 'small', 'sub', 'sup',
        'ul', 'ol', 'li',
        'blockquote', 'pre', 'code',
        'a', 'img', 'figure', 'figcaption',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
        'div', 'span',
    ];

    /**
     * Allowed attributes per tag (all event handlers and arbitrary attrs stripped).
     *
     * @var array<string, list<string>>
     */
    protected const ALLOWED_ATTRIBUTES = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'loading'],
        'th' => ['colspan', 'rowspan', 'scope'],
        'td' => ['colspan', 'rowspan'],
    ];

    /**
     * Sanitize an HTML string or content array to prevent Stored XSS attacks.
     *
     * @return mixed
     */
    public static function clean(mixed $content): mixed
    {
        if (is_null($content)) {
            return null;
        }

        if (is_array($content)) {
            return array_map(function ($item) {
                if (is_array($item)) {
                    return self::clean($item);
                }
                if (is_string($item)) {
                    return self::cleanString($item);
                }

                return $item;
            }, $content);
        }

        if (is_string($content)) {
            return self::cleanString($content);
        }

        return $content;
    }

    /**
     * Clean a raw HTML string using DOMDocument allowlist filtering.
     */
    public static function cleanString(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        // Plain text without HTML angle brackets can be returned safely after control-char cleanup
        if (! str_contains($html, '<') && ! str_contains($html, '>')) {
            return $html;
        }

        $previousState = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="__sanitizer_root__">' . $html . '</div></body></html>';

        $loaded = $dom->loadHTML(
            mb_encode_numericentity($wrapped, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8'),
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );

        if (! $loaded) {
            libxml_clear_errors();
            libxml_use_internal_errors($previousState);

            return strip_tags($html);
        }

        $root = $dom->getElementById('__sanitizer_root__');
        if (! $root instanceof DOMElement) {
            libxml_clear_errors();
            libxml_use_internal_errors($previousState);

            return strip_tags($html);
        }

        self::sanitizeNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        libxml_clear_errors();
        libxml_use_internal_errors($previousState);

        return $output;
    }

    protected static function sanitizeNode(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $node->removeChild($child);
                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_WITH_CONTENT_TAGS, true)) {
                $node->removeChild($child);
                continue;
            }

            self::sanitizeNode($child);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                // Unwrap disallowed tag while preserving sanitized text/children
                while ($child->firstChild !== null) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            self::sanitizeAttributes($child, $tag);
        }
    }

    protected static function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $allowed = self::ALLOWED_ATTRIBUTES[$tag] ?? [];
        $attrNames = [];
        foreach ($element->attributes as $attr) {
            $attrNames[] = $attr->nodeName;
        }

        foreach ($attrNames as $name) {
            $lower = strtolower($name);
            if (str_starts_with($lower, 'on') || ! in_array($lower, $allowed, true)) {
                $element->removeAttribute($name);
                continue;
            }

            $val = trim($element->getAttribute($name));

            if ($lower === 'href' || $lower === 'src') {
                if (! SafeUrl::isSafe($val) && $val !== '#') {
                    if ($lower === 'href') {
                        $element->setAttribute('href', '#');
                    } else {
                        $element->removeAttribute('src');
                    }
                }
            }

            if ($tag === 'a' && $lower === 'target') {
                if ($val === '_blank') {
                    $element->setAttribute('rel', 'noopener noreferrer');
                } else {
                    $element->removeAttribute('target');
                }
            }
        }
    }
}
