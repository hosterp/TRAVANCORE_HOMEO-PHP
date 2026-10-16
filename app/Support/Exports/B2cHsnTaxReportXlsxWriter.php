<?php

namespace App\Support\Exports;

use Illuminate\Support\Collection;
use ZipArchive;

class B2cHsnTaxReportXlsxWriter
{
    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public function toWorksheetXml(Collection $rows, string $dateFromLabel, string $dateToLabel): string
    {
        return $this->worksheetXml($rows, $dateFromLabel, $dateToLabel);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public function build(Collection $rows, string $dateFromLabel, string $dateToLabel): string
    {
        $sheetXml = $this->worksheetXml($rows, $dateFromLabel, $dateToLabel);
        $tmp = tempnam(sys_get_temp_dir(), 'b2c_hsn_xlsx_');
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
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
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
    protected function worksheetXml(Collection $rows, string $dateFromLabel, string $dateToLabel): string
    {
        $colXml = '';
        foreach ([18, 12, 10, 14, 14] as $i => $width) {
            $index = $i + 1;
            $colXml .= '<col min="'.$index.'" max="'.$index.'" width="'.$width.'" customWidth="1"/>';
        }

        $subtitle = 'B2C TAX REPORT BY HSN WISE '.$dateFromLabel.' - '.$dateToLabel;

        $rowsXml = '';
        $rowsXml .= $this->rowXml(1, [
            ['A', 'inline', 'ATHURASRAMAM HOMOEO-GST TAX REPORT', 1],
        ], 20);
        $rowsXml .= $this->rowXml(2, [
            ['A', 'inline', $subtitle, 2],
        ], 18);
        $rowsXml .= $this->rowXml(3, []);
        $rowsXml .= $this->rowXml(4, [
            ['A', 'inline', 'Item Description', 3],
            ['B', 'inline', 'Count Of Qty', 3],
            ['C', 'inline', 'Tax Percent', 3],
            ['D', 'inline', 'Total Tax', 3],
            ['E', 'inline', 'Total Amount', 3],
        ]);

        $r = 5;
        foreach ($rows as $row) {
            $rowsXml .= $this->rowXml($r, [
                ['A', 'inline', (string) ($row['item_descri'] ?? $row['hsn'] ?? ''), 4],
                ['B', 'n', round((float) ($row['qty'] ?? 0), 0), 5],
                ['C', 'n', round((float) ($row['tax'] ?? 0), 0), 5],
                ['D', 'n', round((float) ($row['tax_amt'] ?? 0), 2), 6],
                ['E', 'n', round((float) ($row['total'] ?? 0), 2), 6],
            ]);
            $r++;
        }

        $totalRow = $r;
        if ($rows->isNotEmpty()) {
            $rowsXml .= $this->rowXml($totalRow, [
                ['A', 'inline', 'Total', 7],
                ['B', 'inline', '', 7],
                ['C', 'inline', '', 7],
                ['D', 'n', round((float) $rows->sum('tax_amt'), 2), 8],
                ['E', 'n', round((float) $rows->sum('total'), 2), 8],
            ]);
        } else {
            $totalRow = 4;
        }

        $lastRow = max(4, $rows->isNotEmpty() ? $totalRow : 4);
        $merges = ['A1:E1', 'A2:E2'];
        $mergeXml = '<mergeCells count="'.count($merges).'">';
        foreach ($merges as $ref) {
            $mergeXml .= '<mergeCell ref="'.$ref.'"/>';
        }
        $mergeXml .= '</mergeCells>';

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

    protected function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'
            .'<sheet name="B2C HSN" sheetId="1" r:id="rId1"/>'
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
            .'<font><sz val="10"/><name val="Arial"/></font>'
            .'<font><b/><sz val="14"/><name val="Arial"/></font>'
            .'<font><b/><sz val="11"/><name val="Arial"/></font>'
            .'</fonts>'
            .'<fills count="2">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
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
            .'<cellXfs count="9">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1">'
            .'<alignment horizontal="center" vertical="center"/>'
            .'</xf>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1">'
            .'<alignment horizontal="center" vertical="center"/>'
            .'</xf>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="center" vertical="center"/>'
            .'</xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="left" vertical="center"/>'
            .'</xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="right" vertical="center"/>'
            .'</xf>'
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="right" vertical="center"/>'
            .'</xf>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="left" vertical="center"/>'
            .'</xf>'
            .'<xf numFmtId="165" fontId="2" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="right" vertical="center"/>'
            .'</xf>'
            .'</cellXfs>'
            .'</styleSheet>';
    }
}
