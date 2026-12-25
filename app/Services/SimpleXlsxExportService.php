<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class SimpleXlsxExportService
{
    /**
     * Stream a genuine .xlsx workbook with title block, styled table header,
     * typed cells (text/int/currency), auto column widths, wrapped row heights,
     * and optional total row.
     *
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, array{value: mixed, type?: 'text'|'int'|'currency'}|string|int|float|null>>  $rows
     * @param  array<int, string>  $metaLines
     * @param  array<int, array{value: mixed, type?: 'text'|'int'|'currency'}|string|int|float|null>|null  $totalRow
     */
    public function download(
        string $filename,
        string $sheetTitle,
        string $reportHeading,
        array $metaLines,
        array $headers,
        array $rows,
        ?array $totalRow = null,
    ): StreamedResponse {
        $xlsxPath = $this->buildWorkbook(
            $sheetTitle,
            $reportHeading,
            $metaLines,
            $headers,
            $rows,
            $totalRow
        );

        return response()->streamDownload(function () use ($xlsxPath): void {
            $stream = fopen($xlsxPath, 'rb');
            if ($stream !== false) {
                fpassthru($stream);
                fclose($stream);
            }
            @unlink($xlsxPath);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, array{value: mixed, type?: 'text'|'int'|'currency'}|string|int|float|null>>  $rows
     * @param  array<int, string>  $metaLines
     * @param  array<int, array{value: mixed, type?: 'text'|'int'|'currency'}|string|int|float|null>|null  $totalRow
     */
    private function buildWorkbook(
        string $sheetTitle,
        string $reportHeading,
        array $metaLines,
        array $headers,
        array $rows,
        ?array $totalRow,
    ): string {
        $tmpFile = tempnam(sys_get_temp_dir(), 'ithings_xlsx_');
        if ($tmpFile === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk ekspor Excel.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);
            throw new RuntimeException('Gagal membuka arsip .xlsx.');
        }

        try {
            $safeSheetTitle = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '-', $sheetTitle) ?: 'Sheet1', 0, 31);
            $colCount = max(1, count($headers));
            $lastCol = $this->columnLetter($colCount);

            // Pass 1: Compute final column widths across headers, rows, and totalRow
            $colWidths = [];
            foreach ($headers as $colIdx => $header) {
                // Extra +8 padding prevents AutoFilter dropdown arrows from clipping header labels
                $colWidths[$colIdx] = max(12, min(56, mb_strlen((string) $header) + 8));
            }

            $normalizedRows = [];
            foreach ($rows as $rowIdx => $row) {
                $normRow = [];
                foreach ($headers as $colIdx => $_) {
                    $parsed = $this->normalizeCell($row[$colIdx] ?? '');
                    $normRow[$colIdx] = $parsed;

                    if ($parsed['type'] === 'currency') {
                        $colWidths[$colIdx] = max($colWidths[$colIdx], 18);
                    } elseif ($parsed['type'] === 'int') {
                        $colWidths[$colIdx] = max($colWidths[$colIdx], 12);
                    } else {
                        $lines = explode("\n", (string) $parsed['value']);
                        foreach ($lines as $line) {
                            $colWidths[$colIdx] = max($colWidths[$colIdx], min(52, mb_strlen($line) + 4));
                        }
                    }
                }
                $normalizedRows[$rowIdx] = $normRow;
            }

            $normalizedTotal = null;
            if ($totalRow !== null) {
                $normalizedTotal = [];
                foreach ($headers as $colIdx => $_) {
                    $parsed = $this->normalizeCell($totalRow[$colIdx] ?? '');
                    $normalizedTotal[$colIdx] = $parsed;

                    if ($parsed['type'] === 'currency') {
                        $colWidths[$colIdx] = max($colWidths[$colIdx], 19);
                    } elseif ($parsed['type'] === 'int') {
                        $colWidths[$colIdx] = max($colWidths[$colIdx], 13);
                    } else {
                        $colWidths[$colIdx] = max($colWidths[$colIdx], min(52, mb_strlen((string) $parsed['value']) + 4));
                    }
                }
            }

            // Pass 2: Build XML rows with exact wrapped height calculation
            $sheetRowsXml = [];
            $currentRow = 1;

            $sheetRowsXml[] = $this->buildSingleBannerRow($currentRow, $colCount, $reportHeading, 1, 28);
            $currentRow++;

            foreach ($metaLines as $line) {
                $sheetRowsXml[] = $this->buildSingleBannerRow($currentRow, $colCount, $line, 2, 20);
                $currentRow++;
            }

            // Blank separator row
            $currentRow++;

            $headerRowNum = $currentRow;
            $headerCells = [];
            foreach ($headers as $colIdx => $header) {
                $ref = $this->columnLetter($colIdx + 1).$currentRow;
                $headerCells[] = $this->xmlTextCell($ref, (string) $header, 3);
            }
            $sheetRowsXml[] = '<row r="'.$currentRow.'" ht="30" customHeight="1">'.implode('', $headerCells).'</row>';
            $currentRow++;

            foreach ($normalizedRows as $rowIdx => $normRow) {
                $isAlt = $rowIdx % 2 === 1;
                $rowCells = [];
                $maxWrappedLines = 1;

                foreach ($headers as $colIdx => $_) {
                    $parsed = $normRow[$colIdx];
                    $ref = $this->columnLetter($colIdx + 1).$currentRow;

                    if ($parsed['type'] === 'currency') {
                        $style = $isAlt ? 6 : 5;
                        $rowCells[] = '<c r="'.$ref.'" s="'.$style.'"><v>'.$parsed['value'].'</v></c>';
                    } elseif ($parsed['type'] === 'int') {
                        $style = $isAlt ? 8 : 7;
                        $rowCells[] = '<c r="'.$ref.'" s="'.$style.'"><v>'.$parsed['value'].'</v></c>';
                    } else {
                        $text = (string) $parsed['value'];
                        $style = $isAlt ? 9 : 4;
                        $rowCells[] = $this->xmlTextCell($ref, $text, $style);

                        $effectiveChars = max(8, (int) floor($colWidths[$colIdx] * 0.85));
                        $wrappedCount = 0;
                        foreach (explode("\n", $text) as $segment) {
                            $len = mb_strlen($segment);
                            $wrappedCount += max(1, (int) ceil($len / $effectiveChars));
                        }
                        $maxWrappedLines = max($maxWrappedLines, $wrappedCount);
                    }
                }

                $rowHeight = max(22, min(260, $maxWrappedLines * 16 + 10));
                $sheetRowsXml[] = '<row r="'.$currentRow.'" ht="'.$rowHeight.'" customHeight="1">'.implode('', $rowCells).'</row>';
                $currentRow++;
            }

            if ($normalizedTotal !== null) {
                $totalCells = [];
                foreach ($headers as $colIdx => $_) {
                    $parsed = $normalizedTotal[$colIdx];
                    $ref = $this->columnLetter($colIdx + 1).$currentRow;

                    if ($parsed['type'] === 'currency') {
                        $totalCells[] = '<c r="'.$ref.'" s="11"><v>'.$parsed['value'].'</v></c>';
                    } elseif ($parsed['type'] === 'int') {
                        $totalCells[] = '<c r="'.$ref.'" s="12"><v>'.$parsed['value'].'</v></c>';
                    } else {
                        $totalCells[] = $this->xmlTextCell($ref, (string) $parsed['value'], 10);
                    }
                }
                $sheetRowsXml[] = '<row r="'.$currentRow.'" ht="26" customHeight="1">'.implode('', $totalCells).'</row>';
            }

            $colsXml = '<cols>';
            foreach ($colWidths as $colIdx => $width) {
                $cNum = $colIdx + 1;
                $w = max(8, min(54, $width));
                $colsXml .= '<col min="'.$cNum.'" max="'.$cNum.'" width="'.$w.'" customWidth="1"/>';
            }
            $colsXml .= '</cols>';

            $mergeCellsXml = '<mergeCells count="'.(1 + count($metaLines)).'">';
            $mergeCellsXml .= '<mergeCell ref="A1:'.$lastCol.'1"/>';
            for ($i = 0; $i < count($metaLines); $i++) {
                $r = $i + 2;
                $mergeCellsXml .= '<mergeCell ref="A'.$r.':'.$lastCol.$r.'"/>';
            }
            $mergeCellsXml .= '</mergeCells>';

            $lastDataRow = max($headerRowNum, $currentRow - 1);

            $worksheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
                .'<sheetFormatPr defaultRowHeight="22"/>'
                .$colsXml
                .'<sheetData>'.implode('', $sheetRowsXml).'</sheetData>'
                .'<autoFilter ref="A'.$headerRowNum.':'.$lastCol.$lastDataRow.'"/>'
                .$mergeCellsXml
                .'</worksheet>';

            $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
            $zip->addFromString('_rels/.rels', $this->rootRelsXml());
            $zip->addFromString('xl/workbook.xml', $this->workbookXml($safeSheetTitle));
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
            $zip->addFromString('xl/styles.xml', $this->stylesXml());
            $zip->addFromString('xl/worksheets/sheet1.xml', $worksheetXml);
            if ($zip->close() !== true) {
                throw new RuntimeException('Gagal menyimpan arsip .xlsx.');
            }
        } catch (\Throwable $e) {
            $zip->close();
            @unlink($tmpFile);
            throw $e;
        }

        return $tmpFile;
    }

    /**
     * @return array{value: mixed, type: 'text'|'int'|'currency'}
     */
    private function normalizeCell(mixed $cellDef): array
    {
        if (is_array($cellDef)) {
            $rawType = $cellDef['type'] ?? 'text';
            $resolvedType = in_array($rawType, ['text', 'int', 'currency'], true) ? $rawType : 'text';
            $value = $cellDef['value'] ?? '';

            return [
                'type' => $resolvedType,
                'value' => $resolvedType === 'text' ? (string) $value : (is_numeric($value) ? (float) $value : 0),
            ];
        }

        return ['type' => 'text', 'value' => (string) ($cellDef ?? '')];
    }

    private function buildSingleBannerRow(int $rowNum, int $colCount, string $text, int $style, int $height): string
    {
        $cells = [$this->xmlTextCell('A'.$rowNum, $text, $style)];
        for ($c = 2; $c <= $colCount; $c++) {
            $cells[] = '<c r="'.$this->columnLetter($c).$rowNum.'" s="'.$style.'"/>';
        }

        return '<row r="'.$rowNum.'" ht="'.$height.'" customHeight="1">'
            .implode('', $cells)
            .'</row>';
    }

    private function sanitizeXmlText(string $text): string
    {
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text) ?? $text;

        return htmlspecialchars($cleaned, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    }

    private function xmlTextCell(string $ref, string $text, int $style): string
    {
        $escaped = $this->sanitizeXmlText($text);

        return '<c r="'.$ref.'" t="inlineStr" s="'.$style.'"><is><t xml:space="preserve">'.$escaped.'</t></is></c>';
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookXml(string $sheetTitle): string
    {
        $escaped = $this->sanitizeXmlText($sheetTitle);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.$escaped.'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="2">'
            .'<numFmt numFmtId="164" formatCode="&quot;Rp &quot;#,##0"/>'
            .'<numFmt numFmtId="165" formatCode="#,##0"/>'
            .'</numFmts>'
            .'<fonts count="4">'
            .'<font><sz val="10"/><name val="Calibri"/><color rgb="FF0B2538"/></font>'
            .'<font><b/><sz val="14"/><name val="Calibri"/><color rgb="FF013049"/></font>'
            .'<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FFFEF9F1"/></font>'
            .'<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FF013049"/></font>'
            .'</fonts>'
            .'<fills count="5">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF013049"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFAF5EB"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF3ECE0"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border/>'
            .'<border><left style="thin"><color rgb="FFD6CFC2"/></left><right style="thin"><color rgb="FFD6CFC2"/></right><top style="thin"><color rgb="FFD6CFC2"/></top><bottom style="thin"><color rgb="FFD6CFC2"/></bottom></border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="13">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="3" borderId="0" xfId="0" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top"/></xf>'
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top"/></xf>'
            .'<xf numFmtId="165" fontId="0" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top"/></xf>'
            .'<xf numFmtId="49" fontId="0" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            .'<xf numFmtId="49" fontId="3" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="3" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="165" fontId="3" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'</cellXfs>'
            .'</styleSheet>';
    }
}
