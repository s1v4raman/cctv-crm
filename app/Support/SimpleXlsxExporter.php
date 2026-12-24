<?php

namespace App\Support;

use Illuminate\Http\Response;
use ZipArchive;

class SimpleXlsxExporter
{
    /**
     * Build a real OpenXML (.xlsx) file in memory and return an HTTP download response.
     *
     * @param string $title
     * @param array<int, string> $headers
     * @param array<int, array<int, scalar|null>> $rows
     * @param string $filenameBase Filename without extension
     */
    public static function download(string $title, array $headers, array $rows, string $filenameBase): Response
    {
        $binary = self::buildXlsxBinary($title, $headers, $rows);

        return response($binary, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filenameBase . '.xlsx"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /**
     * Build a real .xlsx binary using PHP ZipArchive.
     *
     * @param string $title
     * @param array<int, string> $headers
     * @param array<int, array<int, scalar|null>> $rows
     */
    public static function buildXlsxBinary(string $title, array $headers, array $rows): string
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'xlsx_');
        if ($tmpPath === false) {
            throw new \RuntimeException('Unable to create temporary file for XLSX export.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpPath, ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpPath);
            throw new \RuntimeException('Unable to open ZipArchive for XLSX export.');
        }

        $colCount = max(1, count($headers));
        $lastColLetter = self::columnLetter($colCount);

        // Calculate column widths based on headers and cell values
        $widths = [];
        foreach ($headers as $i => $h) {
            $widths[$i] = mb_strlen((string) $h) + 4;
        }
        foreach ($rows as $row) {
            foreach ($row as $i => $val) {
                $len = mb_strlen((string) ($val ?? '')) + 3;
                if (!isset($widths[$i]) || $len > $widths[$i]) {
                    $widths[$i] = $len;
                }
            }
        }

        $colsXml = '<cols>';
        for ($i = 0; $i < $colCount; $i++) {
            $w = min(45, max(10, $widths[$i] ?? 14));
            $colNum = $i + 1;
            $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        // Build sheet rows XML
        $sheetData = '';

        // Row 1: Title banner (merged A1:<lastCol>1)
        $sheetData .= '<row r="1" ht="24" customHeight="1">';
        for ($c = 1; $c <= $colCount; $c++) {
            $ref = self::columnLetter($c) . '1';
            if ($c === 1) {
                $sheetData .= self::inlineCell($ref, $title, 1);
            } else {
                $sheetData .= '<c r="' . $ref . '" s="1"/>';
            }
        }
        $sheetData .= '</row>';

        // Row 2: Column headers
        $sheetData .= '<row r="2" ht="20" customHeight="1">';
        foreach ($headers as $i => $header) {
            $ref = self::columnLetter($i + 1) . '2';
            $sheetData .= self::inlineCell($ref, (string) $header, 2);
        }
        $sheetData .= '</row>';

        // Rows 3+: Data rows
        $rowNum = 3;
        foreach ($rows as $row) {
            $sheetData .= '<row r="' . $rowNum . '" ht="18" customHeight="1">';
            for ($i = 0; $i < $colCount; $i++) {
                $ref = self::columnLetter($i + 1) . $rowNum;
                $val = $row[$i] ?? '';
                if (is_int($val) || is_float($val)) {
                    $sheetData .= '<c r="' . $ref . '" t="n" s="4"><v>' . $val . '</v></c>';
                } else {
                    $style = ($i === 1 || $i === 5 || $i === 6 || $i === 7) ? 4 : 3;
                    $sheetData .= self::inlineCell($ref, (string) $val, $style);
                }
            }
            $sheetData .= '</row>';
            $rowNum++;
        }

        $mergeXml = $colCount > 1
            ? '<mergeCells count="1"><mergeCell ref="A1:' . $lastColLetter . '1"/></mergeCells>'
            : '';

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="2" topLeftCell="A3" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . $colsXml
            . '<sheetData>' . $sheetData . '</sheetData>'
            . $mergeXml
            . '</worksheet>';

        $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';

        $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Attendance Report" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';

        $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';

        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="3">'
            . '<font><sz val="10"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="12"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1E1E59"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="5">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';

        $zip->addFromString('[Content_Types].xml', $contentTypesXml);
        $zip->addFromString('_rels/.rels', $relsXml);
        $zip->addFromString('xl/workbook.xml', $workbookXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
        $zip->addFromString('xl/styles.xml', $stylesXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $binary = file_get_contents($tmpPath);
        @unlink($tmpPath);

        if ($binary === false) {
            throw new \RuntimeException('Failed to read generated XLSX file.');
        }

        return $binary;
    }

    private static function inlineCell(string $ref, string $value, int $styleIndex): string
    {
        $escaped = htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return '<c r="' . $ref . '" t="inlineStr" s="' . $styleIndex . '"><is><t>' . $escaped . '</t></is></c>';
    }

    private static function columnLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = (int) (($index - $mod) / 26);
        }
        return $letter;
    }
}
