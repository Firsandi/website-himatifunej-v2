<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PostContentService
{
    /**
     * Clean Word/Google Docs artifacts and extract inline base64 images to public disk.
     */
    public function normalizeBody(?string $body): string
    {
        $content = trim((string) $body);
        if ($content === '') {
            return '<div class="ck-content"></div>';
        }

        if (! preg_match('/^<div\b[^>]*class=(["\'])(?:(?!\1).)*\bck-content\b(?:(?!\1).)*\1[^>]*>/i', $content)) {
            $content = '<div class="ck-content">'.$content.'</div>';
        }

        $dom = new \DOMDocument;
        $previousErrorState = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$content, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorState);

        foreach ($dom->childNodes as $child) {
            if ($child instanceof \DOMProcessingInstruction) {
                $dom->removeChild($child);
                break;
            }
        }

        $xpath = new \DOMXPath($dom);

        foreach ($xpath->query('//*') ?: [] as $node) {
            if (! $node instanceof \DOMElement) {
                continue;
            }

            $tag = strtolower($node->tagName);
            $node->removeAttribute('style');
            $node->removeAttribute('dir');
            $node->removeAttribute('bgcolor');
            $node->removeAttribute('color');
            $node->removeAttribute('face');

            if ($node->hasAttribute('id') && str_starts_with($node->getAttribute('id'), 'docs-internal-guid')) {
                $node->removeAttribute('id');
            }

            if ($node->hasAttribute('class')) {
                $classes = preg_split('/\s+/', trim($node->getAttribute('class'))) ?: [];
                $keptClasses = array_filter($classes, function (string $cls) use ($tag): bool {
                    if ($cls === 'ck-content' && $tag === 'div') {
                        return true;
                    }

                    return ! preg_match('/^(Mso|c\d+$)/', $cls);
                });

                if ($keptClasses === []) {
                    $node->removeAttribute('class');
                } else {
                    $node->setAttribute('class', implode(' ', $keptClasses));
                }
            }
        }

        foreach ($dom->getElementsByTagName('img') as $image) {
            $src = $image->getAttribute('src');
            if (! preg_match('/^data:image\/(?<mime>png|jpe?g|gif|webp);base64,(?<data>.+)$/i', $src, $matches)) {
                continue;
            }

            $binary = base64_decode($matches['data'], true);
            if ($binary === false) {
                continue;
            }

            $ext = strtolower($matches['mime']) === 'jpeg' ? 'jpg' : strtolower($matches['mime']);
            $path = 'uploads/'.Str::uuid().'.'.$ext;
            Storage::disk('public')->put($path, $binary);

            $image->setAttribute('src', asset('storage/'.$path));
        }

        $html = $dom->saveHTML() ?: $content;

        return app(HtmlSanitizer::class)->sanitize($html);
    }

    /**
     * Fetch a publicly shared Google Docs document as .docx base64.
     *
     * @return array{status: int, payload: array<string, mixed>}
     */
    public function fetchGoogleDocsAsDocxBase64(string $url): array
    {
        $url = trim($url);
        if (! preg_match('/^https:\/\/docs\.google\.com\/document\/d\/([a-zA-Z0-9_-]+)/', $url, $matches)) {
            return [
                'status' => 422,
                'payload' => [
                    'success' => false,
                    'message' => 'Link harus berasal dari Google Docs (https://docs.google.com/document/d/...).',
                ],
            ];
        }

        $docId = $matches[1];
        $exportUrl = "https://docs.google.com/document/d/{$docId}/export?format=docx";

        try {
            $response = Http::timeout(20)
                ->withOptions(['allow_redirects' => true])
                ->get($exportUrl);

            if (! $response->successful()) {
                return [
                    'status' => 422,
                    'payload' => [
                        'success' => false,
                        'message' => 'Dokumen tidak dapat diakses. Pastikan akses Google Docs diatur ke "Siapa saja yang memiliki link" (Viewer).',
                    ],
                ];
            }

            $body = $response->body();
            $contentType = strtolower((string) $response->header('Content-Type'));

            if (str_contains($contentType, 'text/html') || substr($body, 0, 2) !== 'PK') {
                return [
                    'status' => 422,
                    'payload' => [
                        'success' => false,
                        'message' => 'Dokumen Google Docs bersifat privat atau tidak ditemukan. Ubah akses ke "Siapa saja yang memiliki link" (Viewer) lalu coba lagi.',
                    ],
                ];
            }

            return [
                'status' => 200,
                'payload' => [
                    'success' => true,
                    'filename' => "gdocs-{$docId}.docx",
                    'docx_base64' => base64_encode($body),
                ],
            ];
        } catch (\Throwable $e) {
            report($e);

            return [
                'status' => 500,
                'payload' => [
                    'success' => false,
                    'message' => 'Gagal menghubungi Google Docs. Silakan coba lagi atau upload file .docx secara manual.',
                ],
            ];
        }
    }
}
