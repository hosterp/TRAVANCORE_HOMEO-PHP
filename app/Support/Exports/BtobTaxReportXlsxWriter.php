<?php

namespace App\Support\Exports;

use Illuminate\Support\Collection;
use ZipArchive;

class BtobTaxReportXlsxWriter
{
    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array{title?: string, partner_label?: string, slab_prefix?: string, sheet_name?: string}  $options
     */
    public function toWorksheetXml(Collection $rows, bool $isPurchase = false, array $options = []): string
    {
        return $this->worksheetXml($rows, $isPurchase, $options);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array{title?: string, partner_label?: string, slab_prefix?: string, sheet_name?: string}  $options
     */
    public function build(Collection $rows, bool $isPurchase = false, array $options = []): string
    {
        $sheetXml = $this->worksheetXml($rows, $isPurchase, $options);
        $tmp = tempnam(sys_get_temp_dir(), 'btob_xlsx_');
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
        $zip->addFromString('xl/workbook.xml', $this->workbookXml($isPurchase, $options));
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
     * @param  array{title?: string, partner_label?: string, slab_prefix?: string, sheet_name?: string}  $options
     */
    protected function worksheetXml(Collection $rows, bool $isPurchase = false, array $options = []): string
    {
        $cols = [
            6, 12, 14, 18, 16,
            11, 10, 10,
            11, 10, 10,
            11, 10, 10,
            12,
        ];

        $colXml = '';
        foreach ($cols as $i => $width) {
            $index = $i + 1;
            $colXml .= '<col min="'.$index.'" max="'.$index.'" width="'.$width.'" customWidth="1"/>';
        }

        $slabPrefix = $options['slab_prefix'] ?? ($isPurchase ? 'Purchase' : 'Sales');
        $title = $options['title'] ?? ($isPurchase
            ? 'ATHURASRAMAM BTOB PURCHASE TAX REPORT BY BILL'
            : 'ATHURASRAMAM BTOB TAX REPORT BY BILL');
        $partnerLabel = $options['partner_label'] ?? ($isPurchase ? 'Supplier' : 'Customer');
        $slab5 = $slabPrefix.'5%';
        $slab12 = $slabPrefix.'12%';
        $slab18 = $slabPrefix.'18%';

        $rowsXml = '';
        $rowsXml .= $this->rowXml(1, [
            ['A', 'inline', $title, 1],
        ], 22);

        $rowsXml .= $this->rowXml(2, [
            ['A', 'inline', 'Sl No', 2],
            ['B', 'inline', 'Bill Date', 2],
            ['C', 'inline', 'Bill No', 2],
            ['D', 'inline', $partnerLabel, 2],
            ['E', 'inline', 'GST NO', 2],
            ['F', 'inline', $slab5, 2],
            ['I', 'inline', $slab12, 2],
            ['L', 'inline', $slab18, 2],
            ['O', 'inline', 'BILL AMOUNT', 2],
        ]);

        $rowsXml .= $this->rowXml(3, [
            ['F', 'inline', $slab5, 2],
            ['G', 'inline', 'CGST', 2],
            ['H', 'inline', 'SGST', 2],
            ['I', 'inline', $slab12, 2],
            ['J', 'inline', 'CGST', 2],
            ['K', 'inline', 'SGST', 2],
            ['L', 'inline', $slab18, 2],
            ['M', 'inline', 'CGST', 2],
            ['N', 'inline', 'SGST', 2],
        ]);

        $r = 4;
        foreach ($rows as $i => $row) {
            $rowsXml .= $this->rowXml($r, [
                ['A', 'n', (int) ($row['si_no'] ?? ($i + 1)), 3],
                ['B', 'inline', (string) $row['date'], 3],
                ['C', 'inline', (string) $row['bill_no'], 3],
                ['D', 'inline', (string) ($row['partner'] ?? $row['customer'] ?? ''), 6],
                ['E', 'inline', (string) ($row['gstin'] ?? ''), 6],
                ['F', 'n', round((float) ($row['sales_5'] ?? 0), 2), 5],
                ['G', 'n', round((float) ($row['cgst_5'] ?? 0), 2), 5],
                ['H', 'n', round((float) ($row['sgst_5'] ?? 0), 2), 5],
                ['I', 'n', round((float) ($row['sales_12'] ?? 0), 2), 5],
                ['J', 'n', round((float) ($row['cgst_12'] ?? 0), 2), 5],
                ['K', 'n', round((float) ($row['sgst_12'] ?? 0), 2), 5],
                ['L', 'n', round((float) ($row['sales_18'] ?? 0), 2), 5],
                ['M', 'n', round((float) ($row['cgst_18'] ?? 0), 2), 5],
                ['N', 'n', round((float) ($row['sgst_18'] ?? 0), 2), 5],
                ['O', 'n', round((float) ($row['total_amount'] ?? $row['total'] ?? 0), 2), 5],
            ]);
            $r++;
        }

        $totalRow = $r;
        if ($rows->isNotEmpty()) {
            $rowsXml .= $this->rowXml($totalRow, [
                ['A', 'inline', 'Total', 7],
                ['B', 'inline', '', 7],
                ['C', 'inline', '', 7],
                ['D', 'inline', '', 7],
                ['E', 'inline', '', 7],
                ['F', 'n', round((float) $rows->sum('sales_5'), 2), 9],
                ['G', 'n', round((float) $rows->sum('cgst_5'), 2), 9],
                ['H', 'n', round((float) $rows->sum('sgst_5'), 2), 9],
                ['I', 'n', round((float) $rows->sum('sales_12'), 2), 9],
                ['J', 'n', round((float) $rows->sum('cgst_12'), 2), 9],
                ['K', 'n', round((float) $rows->sum('sgst_12'), 2), 9],
                ['L', 'n', round((float) $rows->sum('sales_18'), 2), 9],
                ['M', 'n', round((float) $rows->sum('cgst_18'), 2), 9],
                ['N', 'n', round((float) $rows->sum('sgst_18'), 2), 9],
                ['O', 'n', round((float) $rows->sum('total_amount'), 2), 9],
            ]);
        } else {
            $totalRow = 3;
        }

        $lastDataRow = max(3, $rows->isNotEmpty() ? $totalRow : 3);

        $merges = [
            'A1:O1',
            'A2:A3',
            'B2:B3',
            'C2:C3',
            'D2:D3',
            'E2:E3',
            'F2:H2',
            'I2:K2',
            'L2:N2',
            'O2:O3',
        ];
        $mergeXml = '<mergeCells count="'.count($merges).'">';
        foreach ($merges as $ref) {
            $mergeXml .= '<mergeCell ref="'.$ref.'"/>';
        }
        $mergeXml .= '</mergeCells>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheetPr/><dimension ref="A1:O'.$lastDataRow.'"/>'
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

    /**
     * @param  array{title?: string, partner_label?: string, slab_prefix?: string, sheet_name?: string}  $options
     */
    protected function workbookXml(bool $isPurchase = false, array $options = []): string
    {
        $sheetName = $options['sheet_name'] ?? ($isPurchase ? 'PURCHASE (Supplier)' : 'BTOB TAX BY BILL');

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
            .'<cellXfs count="10">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="center" vertical="center"/>'
            .'</xf>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="center" vertical="center" wrapText="1"/>'
            .'</xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="center" vertical="center"/>'
            .'</xf>'
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="right" vertical="center"/>'
            .'</xf>'
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="right" vertical="center"/>'
            .'</xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="left" vertical="center"/>'
            .'</xf>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="center" vertical="center"/>'
            .'</xf>'
            .'<xf numFmtId="165" fontId="2" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="right" vertical="center"/>'
            .'</xf>'
            .'<xf numFmtId="165" fontId="2" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1">'
            .'<alignment horizontal="right" vertical="center"/>'
            .'</xf>'
            .'</cellXfs>'
            .'</styleSheet>';
    }
}
