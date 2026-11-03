<?php

namespace App\Support\Exports;

use Illuminate\Support\Collection;
use ZipArchive;

class SalesReportXlsxWriter
{
    private const LAST_COLUMN = 'I';

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public function build(Collection $rows, string $dateRangeLabel = ''): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'sales_xlsx_');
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
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->worksheetXml($rows, $dateRangeLabel));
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
    protected function worksheetXml(Collection $rows, string $dateRangeLabel): string
    {
        $colXml = '';
        foreach ([28, 14, 18, 10, 14, 14, 12, 24, 22] as $i => $width) {
            $index = $i + 1;
            $colXml .= '<col min="'.$index.'" max="'.$index.'" width="'.$width.'" customWidth="1"/>';
        }

        $last = self::LAST_COLUMN;
        $rowsXml = $this->rowXml(1, [['A', 's', 'TRAVANCORE HOMEO MEDICALS', 1]], 22);
        $rowsXml .= $this->rowXml(2, [['A', 's', 'SALES REPORT', 1]], 20);
        $rowsXml .= $this->rowXml(3, [['A', 's', $dateRangeLabel, 2]]);

        $headers = ['Partner', 'Invoice Date', 'Number', 'Qty', 'Balance', 'Total', 'Pay Mode', 'Responsible Person', 'Due Days'];
        $headerCells = [];
        foreach ($headers as $index => $label) {
            $headerCells[] = [$this->columnLetter($index), 's', $label, 3];
        }
        $rowsXml .= $this->rowXml(4, $headerCells);

        $rowNum = 5;
        foreach ($rows as $row) {
            $rowsXml .= $this->rowXml($rowNum, [
                ['A', 's', (string) $row['partner'], 4],
                ['B', 's', (string) $row['invoice_date'], 4],
                ['C', 's', (string) $row['number'], 4],
                ['D', 'n', round((float) $row['qty'], 2), 5],
                ['E', 'n', round((float) $row['balance'], 2), 5],
                ['F', 'n', round((float) $row['total'], 2), 5],
                ['G', 's', (string) $row['pay_mode'], 4],
                ['H', 's', (string) $row['responsible'], 4],
                ['I', 's', (string) $row['due_days'], 4],
            ]);
            $rowNum++;
        }

        $rowsXml .= $this->rowXml($rowNum, [
            ['A', 's', '', 6],
            ['B', 's', '', 6],
            ['C', 's', 'TOTAL', 6],
            ['D', 'n', round((float) $rows->sum('qty'), 2), 7],
            ['E', 'n', round((float) $rows->sum('balance'), 2), 7],
            ['F', 'n', round((float) $rows->sum('total'), 2), 7],
            ['G', 's', '', 6],
            ['H', 's', '', 6],
            ['I', 's', '', 6],
        ]);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheetPr/><dimension ref="A1:'.$last.$rowNum.'"/>'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .'<cols>'.$colXml.'</cols>'
            .'<sheetData>'.$rowsXml.'</sheetData>'
            .'<mergeCells count="3"><mergeCell ref="A1:'.$last.'1"/><mergeCell ref="A2:'.$last.'2"/><mergeCell ref="A3:'.$last.'3"/></mergeCells>'
            .'<pageMargins left="0.5" right="0.5" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            .'</worksheet>';
    }

    /**
     * @param  list<array{0: string, 1: string, 2: mixed, 3: int}>  $cells
     */
    protected function rowXml(int $row, array $cells, float $height = 15): string
    {
        $xml = '<row r="'.$row.'" ht="'.$height.'" customHeight="1">';
        foreach ($cells as [$col, $type, $value, $style]) {
            $ref = $col.$row;
            if ($type === 'n') {
                $xml .= '<c r="'.$ref.'" s="'.$style.'"><v>'.number_format((float) $value, 2, '.', '').'</v></c>';

                continue;
            }
            $xml .= '<c r="'.$ref.'" s="'.$style.'" t="inlineStr"><is><t>'.$this->xml($value).'</t></is></c>';
        }

        return $xml.'</row>';
    }

    protected function columnLetter(int $index): string
    {
        $letter = '';
        $n = $index;
        while ($n >= 0) {
            $letter = chr(65 + ($n % 26)).$letter;
            $n = intdiv($n, 26) - 1;
        }

        return $letter;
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
            .'<sheets><sheet name="Sales Report" sheetId="1" r:id="rId1"/></sheets>'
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
        $border = '<border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right>'
            .'<top style="thin"><color rgb="FF000000"/></top><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="165" formatCode="#,##0.00"/></numFmts>'
            .'<fonts count="3">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="4">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFD9D9D9"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF2F2F2"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'.$border.'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="8">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1 title
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 2 sub title
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 3 column header
            .'<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 4 text cell
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 5 number cell
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 6 total label
            .'<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 7 total number
            .'<xf numFmtId="165" fontId="2" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'</cellXfs>'
            .'</styleSheet>';
    }
}
