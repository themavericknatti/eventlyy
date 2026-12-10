<?php

namespace App\Services;

/**
 * Lightweight native Office Open XML (.xlsx) generator using PHP ZipArchive.
 * Produces standard Excel workbooks with styled headers, frozen top row,
 * auto-filter, and auto-fitted column widths without external dependencies.
 */
class ExcelExportService
{
    /**
     * Stream an .xlsx file directly to the browser and exit.
     *
     * @param string $filename  Download filename (will ensure .xlsx extension)
     * @param string $sheetName Worksheet tab name (max 31 chars)
     * @param array  $headers   Indexed array of header labels
     * @param array  $rows      Array of indexed rows
     */
    public static function downloadXlsx(string $filename, string $sheetName, array $headers, array $rows): void
    {
        if (!str_ends_with(strtolower($filename), '.xlsx')) {
            $filename .= '.xlsx';
        }

        $safeSheet = preg_replace('/[\\\\\/\?\*\[\]:]/', '', $sheetName);
        $safeSheet = mb_substr(trim($safeSheet) ?: 'Attendees', 0, 31);

        $tmpFile = tempnam(sys_get_temp_dir(), 'evt_xlsx_');
        if ($tmpFile === false) {
            throw new \RuntimeException('Unable to create temporary file for Excel export.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($tmpFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);
            throw new \RuntimeException('Unable to initialize XLSX archive.');
        }

        $colCount = max(1, count($headers));
        $rowCount = count($rows) + 1;
        $lastColLetter = self::colLetter($colCount - 1);
        $autoFilterRef = 'A1:' . $lastColLetter . $rowCount;

        // Calculate auto-fitted column widths
        $colWidths = [];
        foreach ($headers as $i => $h) {
            $colWidths[$i] = max(12, mb_strlen((string)$h) + 4);
        }
        foreach ($rows as $r) {
            foreach (array_values($r) as $i => $val) {
                $len = mb_strlen((string)$val);
                if (!isset($colWidths[$i]) || $len + 3 > $colWidths[$i]) {
                    $colWidths[$i] = min(48, max(12, $len + 3));
                }
            }
        }

        $zip->addFromString('[Content_Types].xml', self::contentTypesXml());
        $zip->addFromString('_rels/.rels', self::rootRelsXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelsXml());
        $zip->addFromString('xl/workbook.xml', self::workbookXml($safeSheet));
        $zip->addFromString('xl/styles.xml', self::stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', self::sheetXml($headers, $rows, $colWidths, $autoFilterRef));
        $zip->close();

        if (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $filename) . '"');
        header('Content-Length: ' . filesize($tmpFile));
        header('Cache-Control: max-age=0');
        header('Pragma: public');

        readfile($tmpFile);
        @unlink($tmpFile);
        exit;
    }

    private static function colLetter(int $index): string
    {
        $letter = '';
        while ($index >= 0) {
            $letter = chr(65 + ($index % 26)) . $letter;
            $index = intdiv($index, 26) - 1;
        }
        return $letter;
    }

    private static function esc(string $val): string
    {
        // Strip control chars invalid in XML 1.0
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $val) ?? '';
        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private static function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private static function workbookXml(string $sheetName): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . self::esc($sheetName) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private static function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0F172A"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFE2E8F0"/></left><right style="thin"><color rgb="FFE2E8F0"/></right><top style="thin"><color rgb="FFE2E8F0"/></top><bottom style="thin"><color rgb="FFE2E8F0"/></bottom></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="3">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="4" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private static function sheetXml(array $headers, array $rows, array $colWidths, string $autoFilterRef): string
    {
        $colsXml = '<cols>';
        foreach ($colWidths as $idx => $width) {
            $colNum = $idx + 1;
            $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . number_format($width, 2, '.', '') . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetData = '<sheetData>';

        // Header Row (Style 1 = bold white on dark slate)
        $sheetData .= '<row r="1" ht="24" customHeight="1">';
        foreach (array_values($headers) as $cIdx => $header) {
            $ref = self::colLetter($cIdx) . '1';
            $sheetData .= '<c r="' . $ref . '" t="inlineStr" s="1"><is><t>' . self::esc((string)$header) . '</t></is></c>';
        }
        $sheetData .= '</row>';

        // Data Rows
        foreach (array_values($rows) as $rIdx => $row) {
            $rowNum = $rIdx + 2;
            $sheetData .= '<row r="' . $rowNum . '">';
            foreach (array_values($row) as $cIdx => $val) {
                $ref = self::colLetter($cIdx) . $rowNum;
                if (is_int($val) || is_float($val)) {
                    $style = is_float($val) ? '2' : '0';
                    $sheetData .= '<c r="' . $ref . '" t="n" s="' . $style . '"><v>' . $val . '</v></c>';
                } else {
                    $sheetData .= '<c r="' . $ref . '" t="inlineStr" s="0"><is><t>' . self::esc((string)$val) . '</t></is></c>';
                }
            }
            $sheetData .= '</row>';
        }

        $sheetData .= '</sheetData>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView tabSelected="1" workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . $colsXml
            . $sheetData
            . '<autoFilter ref="' . $autoFilterRef . '"/>'
            . '</worksheet>';
    }
}
