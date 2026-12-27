<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

class RichTextSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup',
        'ol', 'ul', 'li', 'blockquote', 'h1', 'h2', 'h3', 'h4',
        'span', 'a', 'img',
    ];

    public function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div id="rich-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementsByTagName('div')->item(0);
        if (! $root) {
            return '';
        }

        $this->sanitizeChildren($root);

        $result = '';
        foreach ($root->childNodes as $child) {
            $result .= $document->saveHTML($child);
        }

        return $result;
    }

    private function sanitizeChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if (! $node instanceof DOMElement) {
                if ($node->nodeType === XML_COMMENT_NODE) {
                    $parent->removeChild($node);
                }
                continue;
            }

            $tag = strtolower($node->tagName);

            // Persist only LaTeX, not the generated KaTeX presentation markup.
            if ($tag === 'span' && $node->hasAttribute('data-latex')) {
                $latex = $node->getAttribute('data-latex');
                if (strlen($latex) > 2000 || preg_match('/[<>]/', $latex)) {
                    $parent->removeChild($node);
                    continue;
                }

                while ($node->firstChild) {
                    $node->removeChild($node->firstChild);
                }
                $node->setAttribute('data-latex', $latex);
                if ($node->getAttribute('data-display') !== 'true') {
                    $node->removeAttribute('data-display');
                }
                $node->setAttribute('contenteditable', 'false');
                continue;
            }

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math'], true)) {
                    $parent->removeChild($node);
                } else {
                    while ($node->firstChild) {
                        $parent->insertBefore($node->firstChild, $node);
                    }
                    $parent->removeChild($node);
                }
                continue;
            }

            $allowedAttributes = match ($tag) {
                'a' => ['href', 'target', 'rel'],
                'img' => ['src', 'alt', 'title', 'width', 'height'],
                'span' => ['style', 'data-latex', 'data-display'],
                'p', 'h1', 'h2', 'h3', 'h4' => ['style'],
                default => [],
            };

            foreach (iterator_to_array($node->attributes) as $attribute) {
                $name = strtolower($attribute->name);
                if (! in_array($name, $allowedAttributes, true)) {
                    $node->removeAttribute($attribute->name);
                    continue;
                }

                if ($name === 'href') {
                    $scheme = parse_url($attribute->value, PHP_URL_SCHEME);
                    if ($scheme !== null && ! in_array(strtolower($scheme), ['http', 'https', 'mailto'], true)) {
                        $node->removeAttribute('href');
                    }
                }

                if ($name === 'src') {
                    $imagePath = parse_url($attribute->value, PHP_URL_PATH);
                    if ($tag !== 'img' || ! is_string($imagePath) || ! str_starts_with($imagePath, '/storage/questions/')) {
                        $node->removeAttribute('src');
                    } else {
                        // Normalize absolute Storage::url() values to a portable path.
                        $node->setAttribute('src', $imagePath);
                    }
                }

                if ($name === 'style') {
                    $safeStyles = [];
                    foreach (explode(';', $attribute->value) as $declaration) {
                        if (preg_match('/^\s*text-align\s*:\s*(left|right|center|justify)\s*$/i', $declaration, $matches)) {
                            $safeStyles[] = 'text-align: '.strtolower($matches[1]);
                        }
                    }
                    if ($safeStyles === []) {
                        $node->removeAttribute('style');
                    } else {
                        $node->setAttribute('style', implode('; ', $safeStyles));
                    }
                }
            }

            if ($tag === 'span' && $node->hasAttribute('data-latex')) {
                $latex = $node->getAttribute('data-latex');
                if (strlen($latex) > 2000 || preg_match('/[<>]/', $latex)) {
                    $node->removeAttribute('data-latex');
                    $node->removeAttribute('data-display');
                } else {
                    $node->setAttribute('data-latex', $latex);
                    if ($node->getAttribute('data-display') !== 'true') {
                        $node->removeAttribute('data-display');
                    }
                }
            }

            if ($tag === 'a' && $node->hasAttribute('target')) {
                $node->setAttribute('rel', 'noopener noreferrer');
            }

            $this->sanitizeChildren($node);
        }
    }
}
