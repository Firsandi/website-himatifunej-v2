<?php

namespace App\Services;

class HtmlSanitizer
{
    /**
     * Tags whose entire subtree (including text content) must be removed.
     *
     * @var array<int, string>
     */
    private const FORBIDDEN_TAGS = [
        'script',
        'style',
        'iframe',
        'frame',
        'frameset',
        'object',
        'embed',
        'applet',
        'svg',
        'math',
        'form',
        'input',
        'button',
        'textarea',
        'select',
        'option',
        'meta',
        'link',
        'base',
        'template',
        'noscript',
        'audio',
        'video',
        'source',
    ];

    /**
     * Allowlisted HTML tags permitted in rich content.
     *
     * @var array<int, string>
     */
    private const ALLOWED_TAGS = [
        'p', 'br', 'div', 'span',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'del', 'ins', 'sub', 'sup', 'small', 'mark',
        'ul', 'ol', 'li',
        'blockquote', 'pre', 'code', 'hr',
        'a', 'img', 'figure', 'figcaption',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'colgroup', 'col', 'caption',
    ];

    /**
     * Allowlisted attributes per tag (plus global attributes).
     *
     * @var array<string, array<int, string>>
     */
    private const ALLOWED_ATTRIBUTES = [
        '*' => ['class', 'title', 'style'],
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading', 'decoding'],
        'th' => ['colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
        'col' => ['span'],
    ];

    /**
     * Safe inline CSS properties allowed for rich-text formatting (Word/Google Docs).
     *
     * @var array<int, string>
     */
    private const ALLOWED_STYLE_PROPERTIES = [
        'text-align',
        'text-indent',
        'color',
        'background-color',
        'font-size',
        'font-family',
        'font-weight',
        'font-style',
        'text-decoration',
        'margin-left',
        'margin-right',
        'padding-left',
        'vertical-align',
        'width',
        'height',
        'border',
        'border-color',
        'border-width',
        'border-style',
        'border-collapse',
    ];

    /**
     * Sanitize untrusted HTML against XSS while preserving safe formatting markup
     * and all valid UTF-8 characters/symbols without mojibake.
     */
    public function sanitize(?string $html): string
    {
        $content = trim((string) $html);
        if ($content === '') {
            return '';
        }

        // Ensure valid UTF-8 and normalize non-breaking spaces without corrupting symbols
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252,ISO-8859-1,UTF-8');
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previousErrorState = libxml_use_internal_errors(true);
        $wrapped = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div data-sanitizer-root="1">'
            .$content
            .'</div></body></html>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorState);

        $xpath = new \DOMXPath($dom);

        // 1. Remove forbidden tags and their entire subtrees
        foreach (self::FORBIDDEN_TAGS as $forbidden) {
            $nodes = $xpath->query('//'.$forbidden);
            if (! $nodes) {
                continue;
            }
            foreach (iterator_to_array($nodes) as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        // 2. Remove HTML comments (can hide IE/parser quirks)
        $comments = $xpath->query('//comment()');
        if ($comments) {
            foreach (iterator_to_array($comments) as $comment) {
                $comment->parentNode?->removeChild($comment);
            }
        }

        // 3. Walk all remaining elements and enforce tag & attribute allowlists
        $allElements = $xpath->query('//*');
        if ($allElements) {
            foreach (iterator_to_array($allElements) as $node) {
                if (! $node instanceof \DOMElement) {
                    continue;
                }

                if ($node->hasAttribute('data-sanitizer-root')) {
                    continue;
                }

                $tag = strtolower($node->tagName);

                if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                    // Unwrap unknown tag while keeping its child nodes
                    $parent = $node->parentNode;
                    if ($parent) {
                        while ($node->firstChild) {
                            $parent->insertBefore($node->firstChild, $node);
                        }
                        $parent->removeChild($node);
                    }

                    continue;
                }

                $allowedForTag = array_merge(
                    self::ALLOWED_ATTRIBUTES['*'],
                    self::ALLOWED_ATTRIBUTES[$tag] ?? []
                );

                foreach (iterator_to_array($node->attributes) as $attr) {
                    $attrName = strtolower($attr->name);

                    if (str_starts_with($attrName, 'on') || ! in_array($attrName, $allowedForTag, true)) {
                        $node->removeAttribute($attr->name);

                        continue;
                    }

                    if ($attrName === 'href' || $attrName === 'src') {
                        if (! $this->isSafeUrl($attr->value, $attrName === 'href')) {
                            $node->removeAttribute($attr->name);
                        }
                    } elseif ($attrName === 'style') {
                        $cleanStyle = $this->sanitizeStyle($attr->value);
                        if ($cleanStyle === '') {
                            $node->removeAttribute($attr->name);
                        } else {
                            $node->setAttribute('style', $cleanStyle);
                        }
                    }
                }

                if ($tag === 'a' && strtolower($node->getAttribute('target')) === '_blank') {
                    $node->setAttribute('rel', 'noopener noreferrer');
                }
            }
        }

        $root = $xpath->query('//div[@data-sanitizer-root="1"]')->item(0);
        if (! $root) {
            return '';
        }

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private function isSafeUrl(string $url, bool $allowMailtoAndAnchor): bool
    {
        // Strip ASCII control characters and whitespace that browsers ignore in protocol parsing
        $normalized = preg_replace('/[\x00-\x20\x7F]+/', '', trim($url)) ?? '';
        if ($normalized === '') {
            return false;
        }

        $lower = strtolower($normalized);

        if (str_starts_with($lower, 'https://') || str_starts_with($lower, 'http://')) {
            return true;
        }

        // Allow safe relative paths (not protocol-relative //evil.com)
        if (str_starts_with($normalized, '/') && ! str_starts_with($normalized, '//')) {
            return true;
        }

        if ($allowMailtoAndAnchor && (
            str_starts_with($lower, 'mailto:')
            || str_starts_with($lower, 'tel:')
            || str_starts_with($normalized, '#')
        )) {
            return true;
        }

        return false;
    }

    /**
     * Filter inline CSS declarations to an explicit allowlist and block XSS vectors.
     */
    private function sanitizeStyle(string $style): string
    {
        $declarations = explode(';', $style);
        $safe = [];

        foreach ($declarations as $decl) {
            $decl = trim($decl);
            if ($decl === '' || ! str_contains($decl, ':')) {
                continue;
            }

            [$prop, $val] = array_map('trim', explode(':', $decl, 2));
            $propLower = strtolower($prop);

            if (! in_array($propLower, self::ALLOWED_STYLE_PROPERTIES, true)) {
                continue;
            }

            // Reject any CSS expression, url(), javascript:, @import, or escaped control sequences
            if ($val === '' || preg_match('/(url\s*\(|expression\s*\(|javascript\s*:|vbscript\s*:|@import|behavior\s*:|\\\\)/i', $val)) {
                continue;
            }

            if ($propLower === 'text-align' && ! preg_match('/^(left|right|center|justify|start|end)$/i', $val)) {
                continue;
            }

            $safe[] = $propLower.': '.$val;
        }

        return implode('; ', $safe);
    }
}
