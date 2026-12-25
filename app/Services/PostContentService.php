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

        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252,ISO-8859-1,UTF-8');
        }

        if (! preg_match('/^<div\b[^>]*class=(["\'])(?:(?!\1).)*\bck-content\b(?:(?!\1).)*\1[^>]*>/i', $content)) {
            $content = '<div class="ck-content">'.$content.'</div>';
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previousErrorState = libxml_use_internal_errors(true);
        $wrapped = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div data-post-root="1">'
            .$content
            .'</div></body></html>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorState);

        $xpath = new \DOMXPath($dom);

        foreach ($xpath->query('//*') ?: [] as $node) {
            if (! $node instanceof \DOMElement) {
                continue;
            }

            if ($node->hasAttribute('data-post-root')) {
                continue;
            }

            $tag = strtolower($node->tagName);

            // Remove completely empty headings (e.g. <h2>&nbsp;</h2>) that create giant vertical gaps
            if (in_array($tag, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)) {
                $plain = trim(str_replace("\xC2\xA0", ' ', $node->textContent));
                if ($plain === '' && $node->getElementsByTagName('img')->length === 0) {
                    $node->parentNode?->removeChild($node);

                    continue;
                }
            }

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

        $allowedImageMimes = [
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];
        $maxBase64ImageBytes = 4 * 1024 * 1024; // 4 MB

        foreach ($dom->getElementsByTagName('img') as $image) {
            $src = $image->getAttribute('src');
            if (! preg_match('/^data:image\/(?<mime>png|jpe?g|gif|webp);base64,(?<data>.+)$/i', $src, $matches)) {
                continue;
            }

            $binary = base64_decode($matches['data'], true);
            if ($binary === false || strlen($binary) > $maxBase64ImageBytes) {
                $image->removeAttribute('src');

                continue;
            }

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $detectedMime = $finfo !== false ? (string) finfo_buffer($finfo, $binary) : '';
            if ($finfo !== false) {
                finfo_close($finfo);
            }

            $ext = $allowedImageMimes[$detectedMime] ?? null;
            if ($ext === null) {
                $image->removeAttribute('src');

                continue;
            }

            $path = 'uploads/'.Str::uuid().'.'.$ext;
            Storage::disk('public')->put($path, $binary);

            $image->setAttribute('src', asset('storage/'.$path));
        }

        $root = $xpath->query('//div[@data-post-root="1"]')->item(0);
        $html = '';
        if ($root) {
            foreach ($root->childNodes as $child) {
                $html .= $dom->saveHTML($child);
            }
        }

        return app(HtmlSanitizer::class)->sanitize($html !== '' ? $html : $content);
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
                ->withOptions([
                    'allow_redirects' => [
                        'max' => 3,
                        'protocols' => ['https'],
                    ],
                ])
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
            if (strlen($body) > 10 * 1024 * 1024) {
                return [
                    'status' => 422,
                    'payload' => [
                        'success' => false,
                        'message' => 'Ukuran dokumen Google Docs melebihi batas maksimal 10 MB.',
                    ],
                ];
            }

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

            $html = app(DocxToHtmlService::class)->convertBinary($body);

            return [
                'status' => 200,
                'payload' => [
                    'success' => true,
                    'filename' => "gdocs-{$docId}.docx",
                    'html' => $html,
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
