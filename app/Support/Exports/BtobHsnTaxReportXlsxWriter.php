<?php

namespace App\Support\Exports;

use Illuminate\Support\Collection;
use ZipArchive;

class BtobHsnTaxReportXlsxWriter
{
    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public function toWorksheetXml(Collection $rows, bool $isPurchase = false): string
    {
        return $this->worksheetXml($rows, $isPurchase);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public function build(Collection $rows, bool $isPurchase = false): string
    {
        $sheetXml = $this->worksheetXml($rows, $isPurchase);
        $tmp = tempnam(sys_get_temp_dir(), 'btob_hsn_xlsx_');
        if ($tmp === false) {
            throw new \RuntimeException('Unable to create temporary XLSX file.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
            @unlink($tmp);
            throw new \RuntimeException('Unable to open temporary XLSX archive.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml($isPurchase));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $binary = file_get_contents($tmp);
        @unlink($tmp);

        if ($binary === false) {
            throw new \RuntimeException('Unable to read generated XLSX file.');
        }

        return $binary;
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    protected function worksheetXml(Collection $rows, bool $isPurchase = false): string
    {
        if ($isPurchase) {
            return $this->purchaseWorksheetXml($rows);
        }

        $colXml = '';
        foreach ([14, 12, 10, 14, 14] as $i => $width) {
            $index = $i + 1;
            $colXml .= '<col min="'.$index.'" max="'.$index.'" width="'.$width.'" customWidth="1"/>';
        }

        $rowsXml = '';
        $rowsXml .= $this->rowXml(1, []);
        $rowsXml .= $this->rowXml(2, [
            ['A', 'inline', 'ALL HSN SUMMARY', 1],
        ], 22);
        $rowsXml .= $this->rowXml(3, [
            ['A', 'inline', 'HSN', 2],
            ['B', 'inline', 'Qty', 2],
            ['C', 'inline', 'Tax %', 2],
            ['D', 'inline', 'Tax Amt', 2],
            ['E', 'inline', 'Total Amt', 2],
        ]);

        $r = 4;
        foreach ($rows as $row) {
            $rowsXml .= $this->rowXml($r, [
                ['A', 'inline', (string) ($row['hsn'] ?? $row['item_descri'] ?? ''), 3],
                ['B', 'n', round((float) ($row['qty'] ?? 0), 2), 4],
                ['C', 'n', round((float) ($row['tax'] ?? 0), 2), 4],
                ['D', 'n', round((float) ($row['tax_amt'] ?? 0), 2), 4],
                ['E', 'n', round((float) ($row['total'] ?? 0), 2), 4],
            ]);
            $r++;
        }

        $totalRow = $r;
        if ($rows->isNotEmpty()) {
            $rowsXml .= $this->rowXml($totalRow, [
                ['A', 'inline', 'Total', 5],
                ['B', 'inline', '', 5],
                ['C', 'inline', '', 5],
                ['D', 'n', round((float) $rows->sum('tax_amt'), 4), 6],
                ['E', 'n', round((float) $rows->sum('total'), 2), 6],
            ]);
        } else {
            $totalRow = 3;
        }

        $lastRow = max(3, $rows->isNotEmpty() ? $totalRow : 3);
        $mergeXml = '<mergeCells count="1"><mergeCell ref="A2:E2"/></mergeCells>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheetPr/><dimension ref="A1:E'.$lastRow.'"/>'
            .'<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .'<cols>'.$colXml.'</cols>'
            .'<sheetData>'.$rowsXml.'</sheetData>'
            .$mergeXml
            .'<pageMargins left="0.5" right="0.5" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            .'</worksheet>';
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    protected function purchaseWorksheetXml(Collection $rows): string
    {
        $colXml = '';
        foreach ([8, 16, 12, 10, 14, 12] as $i => $width) {
            $index = $i + 1;
            $colXml .= '<col min="'.$index.'" max="'.$index.'" width="'.$width.'" customWidth="1"/>';
        }

        $rowsXml = '';
        $rowsXml .= $this->rowXml(1, [
            ['A', 'inline', 'ATHURASRAMAM HOMOEO MEDICALS, GSTIN :32AGKPJ1493Q1ZX', 1],
        ], 20);
        $rowsXml .= $this->rowXml(2, [
            ['A', 'inline', 'Purchase BtoB HSN Report (All)', 1],
        ], 18);
        $rowsXml .= $this->rowXml(3, [
            ['A', 'inline', 'SL No', 2],
            ['B', 'inline', 'ItemDescri', 2],
            ['C', 'inline', 'CountOfQty', 2],
            ['D', 'inline', 'TaxPer', 2],
            ['E', 'inline', 'TotalTaxAmt', 2],
            ['F', 'inline', 'TOTAL', 2],
        ]);

        $r = 4;
        foreach ($rows as $i => $row) {
            $rowsXml .= $this->rowXml($r, [
                ['A', 'n', (int) ($row['si_no'] ?? ($i + 1)), 3],
                ['B', 'inline', (string) ($row['item_descri'] ?? $row['hsn'] ?? ''), 3],
                ['C', 'n', round((float) ($row['qty'] ?? 0), 1), 4],
                ['D', 'n', round((float) ($row['tax'] ?? 0), 1), 4],
                ['E', 'n', round((float) ($row['tax_amt'] ?? 0), 2), 4],
                ['F', 'n', round((float) ($row['total'] ?? 0), 1), 4],
            ]);
            $r++;
        }

        $totalRow = $r;
        $rowsXml .= $this->rowXml($totalRow, [
            ['A', 'inline', 'Total', 5],
            ['B', 'inline', '', 5],
            ['C', 'inline', '', 5],
            ['D', 'inline', '', 5],
            ['E', 'n', round((float) $rows->sum('tax_amt'), 2), 6],
            ['F', 'n', round((float) $rows->sum('total'), 1), 6],
        ]);

        $mergeXml = '<mergeCells count="2"><mergeCell ref="A1:F1"/><mergeCell ref="A2:F2"/></mergeCells>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheetPr/><dimension ref="A1:F'.$totalRow.'"/>'
            .'<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .'<cols>'.$colXml.'</cols>'
            .'<sheetData>'.$rowsXml.'</sheetData>'
            .$mergeXml
            .'<pageMargins left="0.5" right="0.5" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            .'</worksheet>';
    }

    /**
     * @param  list<array{0: string, 1: string, 2: mixed, 3: int}|array{}>  $cells
     */
    protected function rowXml(int $row, array $cells, float $height = 15): string
    {
        $xml = '<row r="'.$row.'" ht="'.$height.'" customHeight="1">';
        foreach ($cells as $cell) {
            if ($cell === []) {
                continue;
            }
            [$col, $type, $value, $style] = $cell;
            $xml .= $this->cellXml($col.$row, $type, $value, $style);
        }
        $xml .= '</row>';

        return $xml;
    }

    protected function cellXml(string $ref, string $type, mixed $value, int $style): string
    {
        if ($type === 'n') {
            $num = is_int($value) ? (string) $value : rtrim(rtrim(number_format((float) $value, 6, '.', ''), '0'), '.');
            if ($num === '' || $num === '-') {
                $num = '0';
            }

            return '<c r="'.$ref.'" s="'.$style.'"><v>'.$num.'</v></c>';
        }

        return '<c r="'.$ref.'" s="'.$style.'" t="inlineStr"><is><t>'.$this->xml($value).'</t></is></c>';
    }

    protected function xml(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    protected function contentTypesXml(): string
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

    protected function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    protected function workbookXml(bool $isPurchase = false): string
    {
        $sheetName = $isPurchase ? 'PURCHASE BTOB HSN' : 'B2B HSN';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'
            .'<sheet name="'.$this->xml($sheetName).'" sheetId="1" r:id="rId1"/>'
            .'</sheets>'
            .'</workbook>';
    }

    protected function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    protected function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1">'
            .'<numFmt numFmtId="165" formatCode="#,##0.00"/>'
            .'</numFmts>'
            .'<fonts count="3">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFC000"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="FF000000"/></left>'
            .'<right style="thin"><color rgb="FF000000"/></right>'
            .'<top style="thin"><color rgb="FF000000"/></top>'
            .'<bottom style="thin"><color rgb="FF000000"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="7">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1 title orange
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="center" vertical="center"/>'
            .'</xf>'
            // 2 header
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="center" vertical="center"/>'
            .'</xf>'
            // 3 left text
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="left" vertical="center"/>'
            .'</xf>'
            // 4 number
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="right" vertical="center"/>'
            .'</xf>'
            // 5 total label
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="left" vertical="center"/>'
            .'</xf>'
            // 6 total number
            .'<xf numFmtId="165" fontId="2" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="right" vertical="center"/>'
            .'</xf>'
            .'</cellXfs>'
            .'</styleSheet>';
    }
}
