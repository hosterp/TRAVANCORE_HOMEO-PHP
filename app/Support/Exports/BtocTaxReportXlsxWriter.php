<?php

namespace App\Support\Exports;

use Illuminate\Support\Collection;
use ZipArchive;

class BtocTaxReportXlsxWriter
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
        $tmp = tempnam(sys_get_temp_dir(), 'btoc_xlsx_');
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
        $cols = [
            'A' => 6,
            'B' => 12,
            'C' => 11,
            'D' => 10,
            'E' => 10,
            'F' => 11,
            'G' => 10,
            'H' => 10,
            'I' => 11,
            'J' => 10,
            'K' => 10,
            'L' => 12,
            'M' => 22,
        ];

        $colXml = '';
        $index = 1;
        foreach ($cols as $width) {
            $colXml .= '<col min="'.$index.'" max="'.$index.'" width="'.$width.'" customWidth="1"/>';
            $index++;
        }

        $title = $isPurchase ? 'ATHURASRAMAM BTOC PURCHASE TAX REPORT' : 'ATHURASRAMAM BTOC TAX REPORT';
        $slab5 = $isPurchase ? 'Purchase5%' : 'Sales5%';
        $slab12 = $isPurchase ? 'Purchase12%' : 'Sales12%';
        $slab18 = $isPurchase ? 'Purchase18%' : 'Sales18%';

        // Odoo layout: blank row 1, orange title row 2, two header rows, then data.
        $rowsXml = '';
        $rowsXml .= $this->rowXml(1, [], 15);
        $rowsXml .= $this->rowXml(2, [
            ['A', 'inline', $title, 1],
        ], 22);

        $rowsXml .= $this->rowXml(3, [
            ['A', 'inline', 'Sl No', 2],
            ['B', 'inline', 'Bill Date', 2],
            ['C', 'inline', $slab5, 2],
            ['F', 'inline', $slab12, 2],
            ['I', 'inline', $slab18, 2],
            ['L', 'inline', 'BILL AMOUNT', 2],
            ['M', 'inline', 'BILL No', 2],
        ]);

        $rowsXml .= $this->rowXml(4, [
            ['C', 'inline', $slab5, 2],
            ['D', 'inline', 'CGST', 2],
            ['E', 'inline', 'SGST', 2],
            ['F', 'inline', $slab12, 2],
            ['G', 'inline', 'CGST', 2],
            ['H', 'inline', 'SGST', 2],
            ['I', 'inline', $slab18, 2],
            ['J', 'inline', 'CGST', 2],
            ['K', 'inline', 'SGST', 2],
        ]);

        $r = 5;
        foreach ($rows as $i => $row) {
            $rowsXml .= $this->rowXml($r, [
                ['A', 'n', (int) ($row['si_no'] ?? ($i + 1)), 3],
                ['B', 'inline', (string) $row['date'], 3],
                ['C', 'n', round((float) $row['sales_5'], 1), 4],
                ['D', 'n', round((float) $row['cgst_5'], 2), 5],
                ['E', 'n', round((float) $row['sgst_5'], 2), 5],
                ['F', 'n', round((float) $row['sales_12'], 1), 4],
                ['G', 'n', round((float) $row['cgst_12'], 2), 5],
                ['H', 'n', round((float) $row['sgst_12'], 2), 5],
                ['I', 'n', round((float) $row['sales_18'], 1), 4],
                ['J', 'n', round((float) $row['cgst_18'], 2), 5],
                ['K', 'n', round((float) $row['sgst_18'], 2), 5],
                ['L', 'n', round((float) $row['total_amount'], 2), 5],
                ['M', 'inline', (string) $row['bill_no'], 6],
            ]);
            $r++;
        }

        $totalRow = $r;
        if ($rows->isNotEmpty()) {
            $rowsXml .= $this->rowXml($totalRow, [
                ['A', 'inline', 'Total', 7],
                ['B', 'inline', '', 7],
                ['C', 'n', round((float) $rows->sum('sales_5'), 1), 8],
                ['D', 'n', round((float) $rows->sum('cgst_5'), 2), 9],
                ['E', 'n', round((float) $rows->sum('sgst_5'), 2), 9],
                ['F', 'n', round((float) $rows->sum('sales_12'), 1), 8],
                ['G', 'n', round((float) $rows->sum('cgst_12'), 2), 9],
                ['H', 'n', round((float) $rows->sum('sgst_12'), 2), 9],
                ['I', 'n', round((float) $rows->sum('sales_18'), 1), 8],
                ['J', 'n', round((float) $rows->sum('cgst_18'), 2), 9],
                ['K', 'n', round((float) $rows->sum('sgst_18'), 2), 9],
                ['L', 'n', round((float) $rows->sum('total_amount'), 2), 9],
                ['M', 'inline', '', 7],
            ]);
        } else {
            $totalRow = 4;
        }

        $lastDataRow = max(4, $rows->isNotEmpty() ? $totalRow : 4);

        $merges = [
            'A2:M2',
            'A3:A4',
            'B3:B4',
            'C3:E3',
            'F3:H3',
            'I3:K3',
            'L3:L4',
            'M3:M4',
        ];
        $mergeXml = '<mergeCells count="'.count($merges).'">';
        foreach ($merges as $ref) {
            $mergeXml .= '<mergeCell ref="'.$ref.'"/>';
        }
        $mergeXml .= '</mergeCells>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheetPr/><dimension ref="A1:M'.$lastDataRow.'"/>'
            .'<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .'<cols>'.$colXml.'</cols>'
            .'<sheetData>'.$rowsXml.'</sheetData>'
            .$mergeXml
            .'<pageMargins left="0.5" right="0.5" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            .'</worksheet>';
    }

    /**
     * @param  list<array{0: string, 1: string, 2: mixed, 3: int}>  $cells
     */
    protected function rowXml(int $row, array $cells, float $height = 15): string
    {
        $xml = '<row r="'.$row.'" ht="'.$height.'" customHeight="1">';
        foreach ($cells as $cell) {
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
        $sheetName = $isPurchase ? 'BTOC PURCHASE BY DATE' : 'BTOC BILL BY DATE WISE';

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
        // 0 default, 1 title orange, 2 header, 3 center, 4 sales 0.0, 5 money 0.00, 6 left, 7 total center, 8 total sales, 9 total money
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="2">'
            .'<numFmt numFmtId="164" formatCode="0.0"/>'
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
            .'<cellXfs count="10">'
            // 0 default
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1 title
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="center" vertical="center"/>'
            .'</xf>'
            // 2 header
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="center" vertical="center" wrapText="1"/>'
            .'</xf>'
            // 3 center text/number
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="center" vertical="center"/>'
            .'</xf>'
            // 4 sales 0.0
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="right" vertical="center"/>'
            .'</xf>'
            // 5 money 0.00
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="right" vertical="center"/>'
            .'</xf>'
            // 6 left
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="left" vertical="center"/>'
            .'</xf>'
            // 7 total label
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="center" vertical="center"/>'
            .'</xf>'
            // 8 total sales
            .'<xf numFmtId="164" fontId="2" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="right" vertical="center"/>'
            .'</xf>'
            // 9 total money
            .'<xf numFmtId="165" fontId="2" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="right" vertical="center"/>'
            .'</xf>'
            .'</cellXfs>'
            .'</styleSheet>';
    }
}
