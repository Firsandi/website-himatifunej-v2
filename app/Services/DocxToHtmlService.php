<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class DocxToHtmlService
{
    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const R_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private const A_NS = 'http://schemas.openxmlformats.org/drawingml/2006/main';

    private const HIGHLIGHT_COLORS = [
        'yellow' => '#fef08a',
        'green' => '#bbf7d0',
        'cyan' => '#a5f3fc',
        'magenta' => '#f5d0fe',
        'blue' => '#bfdbfe',
        'red' => '#fecaca',
        'darkBlue' => '#93c5fd',
        'darkCyan' => '#67e8f9',
        'darkGreen' => '#86efac',
        'darkMagenta' => '#e9d5ff',
        'darkRed' => '#fca5a5',
        'darkYellow' => '#fde047',
        'lightGray' => '#e2e8f0',
        'darkGray' => '#cbd5e1',
    ];

    public function __construct(
        private readonly HtmlSanitizer $sanitizer
    ) {}

    /**
     * Convert raw .docx binary into clean, high-fidelity HTML preserving
     * alignment, indentation, bold/italic/underline, colors, lists, tables, links, and images.
     */
    public function convertBinary(string $docxBinary): string
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'himatif_docx_');
        if ($tmpPath === false) {
            return '';
        }

        file_put_contents($tmpPath, $docxBinary);

        try {
            return $this->convertFile($tmpPath);
        } finally {
            @unlink($tmpPath);
        }
    }

    private const MAX_XML_BYTES = 5_242_880; // 5 MB

    private const MAX_IMAGE_BYTES = 4_194_304; // 4 MB

    private const MAX_TOTAL_BYTES = 20_971_520; // 20 MB

    private const MAX_IMAGES = 30;

    private const ALLOWED_IMAGE_MIMES = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    private int $extractedBytes = 0;

    private int $extractedImages = 0;

    public function convertFile(string $filePath): string
    {
        $this->extractedBytes = 0;
        $this->extractedImages = 0;

        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            return '';
        }

        try {
            $documentXml = $this->readZipEntry($zip, 'word/document.xml', self::MAX_XML_BYTES);
            if ($documentXml === null) {
                return '';
            }

            $rels = $this->parseRelationships($this->readZipEntry($zip, 'word/_rels/document.xml.rels', self::MAX_XML_BYTES) ?? '');
            $numbering = $this->parseNumbering($this->readZipEntry($zip, 'word/numbering.xml', self::MAX_XML_BYTES) ?? '');
            $styles = $this->parseStyles($this->readZipEntry($zip, 'word/styles.xml', self::MAX_XML_BYTES) ?? '');

            $dom = $this->loadXmlSafely($documentXml);
            if (! $dom) {
                return '';
            }

            $xpath = new \DOMXPath($dom);
            $xpath->registerNamespace('w', self::W_NS);
            $xpath->registerNamespace('r', self::R_NS);
            $xpath->registerNamespace('a', self::A_NS);

            $body = $xpath->query('//w:body')->item(0);
            if (! $body) {
                return '';
            }

            $html = $this->renderContainerChildren($body, $xpath, $zip, $rels, $numbering, $styles);

            return $this->sanitizer->sanitize($html);
        } finally {
            $zip->close();
        }
    }

    /**
     * @param  array<string, array{target: string, type: string, external: bool}>  $rels
     * @param  array<string, string>  $numbering
     * @param  array<string, array{tag: ?string, align: ?string, firstIndent: int, marginLeft: int}>  $styles
     */
    private function renderContainerChildren(
        \DOMNode $container,
        \DOMXPath $xpath,
        ZipArchive $zip,
        array $rels,
        array $numbering,
        array $styles
    ): string {
        $chunks = [];
        $openListTag = null;

        $closeList = function () use (&$chunks, &$openListTag): void {
            if ($openListTag !== null) {
                $chunks[] = "</{$openListTag}>";
                $openListTag = null;
            }
        };

        foreach ($container->childNodes as $child) {
            if (! $child instanceof \DOMElement || $child->namespaceURI !== self::W_NS) {
                continue;
            }

            if ($child->localName === 'p') {
                $pInfo = $this->inspectParagraph($child, $xpath, $numbering, $styles);
                $innerHtml = $this->renderParagraphContent($child, $xpath, $zip, $rels);

                // Skip trailing completely empty spacing paragraphs inside lists, keep intentional spacing lightly
                if (trim(strip_tags($innerHtml, '<img><br>')) === '') {
                    continue;
                }

                if ($pInfo['listTag'] !== null) {
                    if ($openListTag !== $pInfo['listTag']) {
                        $closeList();
                        $openListTag = $pInfo['listTag'];
                        $chunks[] = "<{$openListTag}>";
                    }
                    $chunks[] = '<li>'.$innerHtml.'</li>';
                } else {
                    $closeList();
                    $tag = $pInfo['tag'];
                    $styleAttr = $pInfo['style'] !== '' ? ' style="'.$pInfo['style'].'"' : '';
                    if ($tag === 'blockquote') {
                        $chunks[] = "<blockquote><p{$styleAttr}>{$innerHtml}</p></blockquote>";
                    } else {
                        $chunks[] = "<{$tag}{$styleAttr}>{$innerHtml}</{$tag}>";
                    }
                }
            } elseif ($child->localName === 'tbl') {
                $closeList();
                $chunks[] = $this->renderTable($child, $xpath, $zip, $rels, $numbering, $styles);
            }
        }

        $closeList();

        return implode("\n", $chunks);
    }

    /**
     * @param  array<string, string>  $numbering
     * @param  array<string, array{tag: ?string, align: ?string, firstIndent: int, marginLeft: int}>  $styles
     * @return array{tag: string, listTag: ?string, style: string}
     */
    private function inspectParagraph(\DOMElement $p, \DOMXPath $xpath, array $numbering, array $styles): array
    {
        $pPr = $xpath->query('./w:pPr', $p)->item(0);
        $tag = 'p';
        $listTag = null;
        $align = null;
        $firstIndentPx = 0;
        $marginLeftPx = 0;
        $marginRightPx = 0;

        if ($pPr instanceof \DOMElement) {
            $pStyleNode = $xpath->query('./w:pStyle', $pPr)->item(0);
            if ($pStyleNode instanceof \DOMElement) {
                $styleId = $pStyleNode->getAttributeNS(self::W_NS, 'val');
                if (isset($styles[$styleId])) {
                    $tag = $styles[$styleId]['tag'] ?? $tag;
                    $align = $styles[$styleId]['align'] ?? $align;
                    $firstIndentPx = $styles[$styleId]['firstIndent'];
                    $marginLeftPx = $styles[$styleId]['marginLeft'];
                } else {
                    $tag = $this->inferTagFromStyleId($styleId);
                }
            }

            $numPr = $xpath->query('./w:numPr', $pPr)->item(0);
            if ($numPr instanceof \DOMElement) {
                $numIdNode = $xpath->query('./w:numId', $numPr)->item(0);
                $numId = $numIdNode instanceof \DOMElement ? $numIdNode->getAttributeNS(self::W_NS, 'val') : '';
                if ($numId !== '' && $numId !== '0') {
                    $listTag = $numbering[$numId] ?? 'ul';
                }
            }

            $jcNode = $xpath->query('./w:jc', $pPr)->item(0);
            if ($jcNode instanceof \DOMElement) {
                $jcVal = strtolower($jcNode->getAttributeNS(self::W_NS, 'val'));
                $align = match ($jcVal) {
                    'center' => 'center',
                    'right', 'end' => 'right',
                    'both', 'distribute', 'justify' => 'justify',
                    'left', 'start' => 'left',
                    default => $align,
                };
            }

            $indNode = $xpath->query('./w:ind', $pPr)->item(0);
            if ($indNode instanceof \DOMElement) {
                $firstLine = (int) $indNode->getAttributeNS(self::W_NS, 'firstLine');
                $left = (int) ($indNode->getAttributeNS(self::W_NS, 'left') ?: $indNode->getAttributeNS(self::W_NS, 'start'));
                $right = (int) ($indNode->getAttributeNS(self::W_NS, 'right') ?: $indNode->getAttributeNS(self::W_NS, 'end'));

                if ($firstLine > 0) {
                    $firstIndentPx = min(140, max(12, (int) round($firstLine / 15)));
                }
                if ($left > 0 && $listTag === null) {
                    $marginLeftPx = min(160, (int) round($left / 15));
                }
                if ($right > 0 && $listTag === null) {
                    $marginRightPx = min(160, (int) round($right / 15));
                }
            }
        }

        $styleParts = [];
        if ($align && $align !== 'left') {
            $styleParts[] = "text-align: {$align}";
        }
        if ($firstIndentPx > 0 && $listTag === null && $tag === 'p') {
            $styleParts[] = "text-indent: {$firstIndentPx}px";
        }
        if ($marginLeftPx > 0 && $listTag === null) {
            $styleParts[] = "margin-left: {$marginLeftPx}px";
        }
        if ($marginRightPx > 0 && $listTag === null) {
            $styleParts[] = "margin-right: {$marginRightPx}px";
        }

        return [
            'tag' => $tag,
            'listTag' => $listTag,
            'style' => implode('; ', $styleParts),
        ];
    }

    /**
     * @param  array<string, array{target: string, type: string, external: bool}>  $rels
     */
    private function renderParagraphContent(\DOMElement $p, \DOMXPath $xpath, ZipArchive $zip, array $rels): string
    {
        $out = '';

        foreach ($p->childNodes as $child) {
            if (! $child instanceof \DOMElement || $child->namespaceURI !== self::W_NS) {
                continue;
            }

            if ($child->localName === 'r') {
                $out .= $this->renderRun($child, $xpath, $zip, $rels);
            } elseif ($child->localName === 'hyperlink') {
                $rId = $child->getAttributeNS(self::R_NS, 'id');
                $href = $rels[$rId]['target'] ?? '';
                $linkInner = '';
                foreach ($child->childNodes as $sub) {
                    if ($sub instanceof \DOMElement && $sub->namespaceURI === self::W_NS && $sub->localName === 'r') {
                        $linkInner .= $this->renderRun($sub, $xpath, $zip, $rels);
                    }
                }
                if ($href !== '' && $linkInner !== '') {
                    $safeHref = htmlspecialchars($href, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $out .= '<a href="'.$safeHref.'" target="_blank" rel="noopener noreferrer">'.$linkInner.'</a>';
                } else {
                    $out .= $linkInner;
                }
            }
        }

        return $out;
    }

    /**
     * @param  array<string, array{target: string, type: string, external: bool}>  $rels
     */
    private function renderRun(\DOMElement $run, \DOMXPath $xpath, ZipArchive $zip, array $rels): string
    {
        $content = '';

        foreach ($run->childNodes as $child) {
            if (! $child instanceof \DOMElement || $child->namespaceURI !== self::W_NS) {
                continue;
            }

            if ($child->localName === 't') {
                $content .= htmlspecialchars($child->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            } elseif ($child->localName === 'br') {
                $content .= '<br>';
            } elseif ($child->localName === 'tab') {
                $content .= ' ';
            } elseif ($child->localName === 'drawing') {
                $content .= $this->renderDrawingImage($child, $xpath, $zip, $rels);
            }
        }

        if ($content === '') {
            return '';
        }

        $rPr = $xpath->query('./w:rPr', $run)->item(0);
        if (! $rPr instanceof \DOMElement) {
            return $content;
        }

        $isBold = $this->isToggleEnabled($xpath->query('./w:b', $rPr)->item(0));
        $isItalic = $this->isToggleEnabled($xpath->query('./w:i', $rPr)->item(0));
        $isStrike = $this->isToggleEnabled($xpath->query('./w:strike', $rPr)->item(0));

        $uNode = $xpath->query('./w:u', $rPr)->item(0);
        $isUnderline = $uNode instanceof \DOMElement
            && strtolower($uNode->getAttributeNS(self::W_NS, 'val')) !== 'none';

        $vertAlignNode = $xpath->query('./w:vertAlign', $rPr)->item(0);
        $vertAlign = $vertAlignNode instanceof \DOMElement
            ? strtolower($vertAlignNode->getAttributeNS(self::W_NS, 'val'))
            : '';

        $spanStyles = [];
        $colorNode = $xpath->query('./w:color', $rPr)->item(0);
        if ($colorNode instanceof \DOMElement) {
            $hex = strtoupper(trim($colorNode->getAttributeNS(self::W_NS, 'val')));
            if (preg_match('/^[0-9A-F]{6}$/', $hex) && ! in_array($hex, ['000000', '111111', '222222'], true)) {
                $spanStyles[] = "color: #{$hex}";
            }
        }

        $highlightNode = $xpath->query('./w:highlight', $rPr)->item(0);
        if ($highlightNode instanceof \DOMElement) {
            $hlVal = $highlightNode->getAttributeNS(self::W_NS, 'val');
            if (isset(self::HIGHLIGHT_COLORS[$hlVal])) {
                $spanStyles[] = 'background-color: '.self::HIGHLIGHT_COLORS[$hlVal];
            }
        }

        if ($vertAlign === 'superscript') {
            $content = "<sup>{$content}</sup>";
        } elseif ($vertAlign === 'subscript') {
            $content = "<sub>{$content}</sub>";
        }
        if ($isStrike) {
            $content = "<s>{$content}</s>";
        }
        if ($isUnderline) {
            $content = "<u>{$content}</u>";
        }
        if ($isItalic) {
            $content = "<em>{$content}</em>";
        }
        if ($isBold) {
            $content = "<strong>{$content}</strong>";
        }
        if ($spanStyles !== []) {
            $content = '<span style="'.implode('; ', $spanStyles).'">'.$content.'</span>';
        }

        return $content;
    }

    /**
     * @param  array<string, array{target: string, type: string, external: bool}>  $rels
     */
    private function renderDrawingImage(\DOMElement $drawing, \DOMXPath $xpath, ZipArchive $zip, array $rels): string
    {
        $blip = $xpath->query('.//a:blip', $drawing)->item(0);
        if (! $blip instanceof \DOMElement) {
            return '';
        }

        $rId = $blip->getAttributeNS(self::R_NS, 'embed');
        $rel = $rels[$rId] ?? null;
        if (! $rel || ($rel['external'] ?? false)) {
            return '';
        }

        $target = str_replace('\\', '/', trim((string) ($rel['target'] ?? '')));
        if ($target === '' || str_contains($target, '..') || preg_match('/[\x00-\x1F]/', $target)) {
            return '';
        }

        if ($this->extractedImages >= self::MAX_IMAGES) {
            return '';
        }

        $cleanTarget = ltrim($target, '/');
        $zipEntry = str_starts_with($cleanTarget, 'word/') ? $cleanTarget : 'word/'.$cleanTarget;
        $binary = $this->readZipEntry($zip, $zipEntry, self::MAX_IMAGE_BYTES);
        if ($binary === null) {
            return '';
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo !== false ? (string) finfo_buffer($finfo, $binary) : '';
        if ($finfo !== false) {
            finfo_close($finfo);
        }

        $savedExt = self::ALLOWED_IMAGE_MIMES[$detectedMime] ?? null;
        if ($savedExt === null) {
            return '';
        }

        $this->extractedImages++;
        $path = 'uploads/'.Str::uuid().'.'.$savedExt;
        Storage::disk('public')->put($path, $binary);

        $url = htmlspecialchars(asset('storage/'.$path), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return '<figure class="image"><img src="'.$url.'" alt="Gambar Berita"></figure>';
    }

    /**
     * @param  array<string, array{target: string, type: string, external: bool}>  $rels
     * @param  array<string, string>  $numbering
     * @param  array<string, array{tag: ?string, align: ?string, firstIndent: int, marginLeft: int}>  $styles
     */
    private function renderTable(
        \DOMElement $tbl,
        \DOMXPath $xpath,
        ZipArchive $zip,
        array $rels,
        array $numbering,
        array $styles
    ): string {
        $rowsHtml = '';
        $rows = $xpath->query('./w:tr', $tbl);
        if (! $rows) {
            return '';
        }

        foreach ($rows as $rowIndex => $tr) {
            $cellsHtml = '';
            $cells = $xpath->query('./w:tc', $tr);
            if (! $cells) {
                continue;
            }
            foreach ($cells as $tc) {
                $colspan = '';
                $gridSpan = $xpath->query('./w:tcPr/w:gridSpan', $tc)->item(0);
                if ($gridSpan instanceof \DOMElement) {
                    $spanVal = (int) $gridSpan->getAttributeNS(self::W_NS, 'val');
                    if ($spanVal > 1) {
                        $colspan = ' colspan="'.$spanVal.'"';
                    }
                }
                $cellTag = $rowIndex === 0 ? 'th' : 'td';
                $cellBody = $this->renderContainerChildren($tc, $xpath, $zip, $rels, $numbering, $styles);
                $cellsHtml .= "<{$cellTag}{$colspan}>{$cellBody}</{$cellTag}>";
            }
            $rowsHtml .= "<tr>{$cellsHtml}</tr>";
        }

        return "<figure class=\"table\"><table><tbody>{$rowsHtml}</tbody></table></figure>";
    }

    private function isToggleEnabled(?\DOMNode $node): bool
    {
        if (! $node instanceof \DOMElement) {
            return false;
        }
        $val = strtolower(trim($node->getAttributeNS(self::W_NS, 'val')));

        return $val === '' || ! in_array($val, ['0', 'false', 'off', 'none'], true);
    }

    private function readZipEntry(ZipArchive $zip, string $name, int $maxBytes): ?string
    {
        $stat = $zip->statName($name);
        if ($stat === false) {
            return null;
        }

        $size = (int) ($stat['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes || ($this->extractedBytes + $size) > self::MAX_TOTAL_BYTES) {
            return null;
        }

        $contents = $zip->getFromName($name);
        if ($contents === false) {
            return null;
        }

        $actualSize = strlen($contents);
        if ($actualSize > $maxBytes || ($this->extractedBytes + $actualSize) > self::MAX_TOTAL_BYTES) {
            return null;
        }

        $this->extractedBytes += $actualSize;

        return $contents;
    }

    private function loadXmlSafely(string $xml): ?\DOMDocument
    {
        if ($xml === '' || preg_match('/<!(?:DOCTYPE|ENTITY)\b/i', $xml)) {
            return null;
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        return $loaded ? $dom : null;
    }

    /**
     * @return array<string, array{target: string, type: string, external: bool}>
     */
    private function parseRelationships(string $xml): array
    {
        $dom = $this->loadXmlSafely($xml);
        if (! $dom) {
            return [];
        }

        $map = [];
        foreach ($dom->getElementsByTagName('Relationship') as $rel) {
            $id = $rel->getAttribute('Id');
            if ($id === '') {
                continue;
            }
            $map[$id] = [
                'target' => $rel->getAttribute('Target'),
                'type' => $rel->getAttribute('Type'),
                'external' => strtolower($rel->getAttribute('TargetMode')) === 'external',
            ];
        }

        return $map;
    }

    /**
     * @return array<string, string>
     */
    private function parseNumbering(string $xml): array
    {
        $dom = $this->loadXmlSafely($xml);
        if (! $dom) {
            return [];
        }

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', self::W_NS);

        $abstractTypes = [];
        foreach ($xpath->query('//w:abstractNum') ?: [] as $abs) {
            if (! $abs instanceof \DOMElement) {
                continue;
            }
            $absId = $abs->getAttributeNS(self::W_NS, 'abstractNumId');
            $fmtNode = $xpath->query('./w:lvl[@w:ilvl="0"]/w:numFmt', $abs)->item(0)
                ?? $xpath->query('./w:lvl/w:numFmt', $abs)->item(0);
            $fmt = $fmtNode instanceof \DOMElement ? strtolower($fmtNode->getAttributeNS(self::W_NS, 'val')) : 'bullet';
            $abstractTypes[$absId] = in_array($fmt, ['decimal', 'lowerletter', 'upperletter', 'lowerroman', 'upperroman'], true)
                ? 'ol'
                : 'ul';
        }

        $numMap = [];
        foreach ($xpath->query('//w:num') ?: [] as $num) {
            if (! $num instanceof \DOMElement) {
                continue;
            }
            $numId = $num->getAttributeNS(self::W_NS, 'numId');
            $absRef = $xpath->query('./w:abstractNumId', $num)->item(0);
            $absId = $absRef instanceof \DOMElement ? $absRef->getAttributeNS(self::W_NS, 'val') : '';
            $numMap[$numId] = $abstractTypes[$absId] ?? 'ul';
        }

        return $numMap;
    }

    /**
     * @return array<string, array{tag: ?string, align: ?string, firstIndent: int, marginLeft: int}>
     */
    private function parseStyles(string $xml): array
    {
        $dom = $this->loadXmlSafely($xml);
        if (! $dom) {
            return [];
        }

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', self::W_NS);

        $map = [];
        foreach ($xpath->query('//w:style[@w:type="paragraph"]') ?: [] as $style) {
            if (! $style instanceof \DOMElement) {
                continue;
            }
            $styleId = $style->getAttributeNS(self::W_NS, 'styleId');
            if ($styleId === '') {
                continue;
            }

            $nameNode = $xpath->query('./w:name', $style)->item(0);
            $styleName = $nameNode instanceof \DOMElement ? $nameNode->getAttributeNS(self::W_NS, 'val') : $styleId;
            $tag = $this->inferTagFromStyleId($styleName !== '' ? $styleName : $styleId);

            $align = null;
            $jcNode = $xpath->query('./w:pPr/w:jc', $style)->item(0);
            if ($jcNode instanceof \DOMElement) {
                $jcVal = strtolower($jcNode->getAttributeNS(self::W_NS, 'val'));
                $align = match ($jcVal) {
                    'center' => 'center',
                    'right', 'end' => 'right',
                    'both', 'distribute', 'justify' => 'justify',
                    default => null,
                };
            }

            $firstIndent = 0;
            $marginLeft = 0;
            $indNode = $xpath->query('./w:pPr/w:ind', $style)->item(0);
            if ($indNode instanceof \DOMElement) {
                $fl = (int) $indNode->getAttributeNS(self::W_NS, 'firstLine');
                $lf = (int) ($indNode->getAttributeNS(self::W_NS, 'left') ?: $indNode->getAttributeNS(self::W_NS, 'start'));
                if ($fl > 0) {
                    $firstIndent = min(140, max(12, (int) round($fl / 15)));
                }
                if ($lf > 0) {
                    $marginLeft = min(160, (int) round($lf / 15));
                }
            }

            $map[$styleId] = [
                'tag' => $tag,
                'align' => $align,
                'firstIndent' => $firstIndent,
                'marginLeft' => $marginLeft,
            ];
        }

        return $map;
    }

    private function inferTagFromStyleId(string $styleName): string
    {
        $lower = strtolower(trim($styleName));

        return match (true) {
            $lower === 'title' || str_contains($lower, 'heading 1') || $lower === 'heading1' => 'h2',
            $lower === 'subtitle' || str_contains($lower, 'heading 2') || $lower === 'heading2' => 'h2',
            str_contains($lower, 'heading 3') || $lower === 'heading3' => 'h3',
            str_contains($lower, 'heading 4') || $lower === 'heading4' => 'h4',
            str_contains($lower, 'quote') => 'blockquote',
            default => 'p',
        };
    }
}
