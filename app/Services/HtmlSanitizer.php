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
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
    ];

    /**
     * Allowlisted attributes per tag (plus global attributes).
     *
     * @var array<string, array<int, string>>
     */
    private const ALLOWED_ATTRIBUTES = [
        '*' => ['class', 'title'],
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading', 'decoding'],
        'th' => ['colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
    ];

    /**
     * Sanitize untrusted HTML against XSS while preserving safe formatting markup.
     */
    public function sanitize(?string $html): string
    {
        $content = trim((string) $html);
        if ($content === '') {
            return '';
        }

        $dom = new \DOMDocument;
        $previousErrorState = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div data-sanitizer-root="1">'.$content.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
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
}
