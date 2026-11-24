@php
    $fy = \App\Models\SupplierInvoice::financialYearLabel(optional($invoice->invoice_date)->toDateString());
    $fyParts = explode('-', $fy);
    $fyShort = isset($fyParts[1]) ? substr($fyParts[0], -2).'-'.$fyParts[1] : $fy;

    $cgst = round((float) ($invoice->tax ?? 0) / 2, 2);
    $sgst = round((float) ($invoice->tax ?? 0) - $cgst, 2);
    $grossAmount = (float) ($invoice->subtotal ?? 0);
    $invoiceAmount = (float) ($invoice->total ?? 0);
    $roundOff = round($invoiceAmount - ($grossAmount + $cgst + $sgst), 2);

    $taxBuckets = [
        '5' => ['cgst' => 0.0, 'sgst' => 0.0],
        '12' => ['cgst' => 0.0, 'sgst' => 0.0],
        '18' => ['cgst' => 0.0, 'sgst' => 0.0],
    ];
    foreach ($invoice->lines as $line) {
        $rate = (string) (int) round((float) $line->tax_percent);
        $lineTax = (float) ($line->tax_amt ?? 0);
        if (! isset($taxBuckets[$rate])) {
            $taxBuckets[$rate] = ['cgst' => 0.0, 'sgst' => 0.0];
        }
        $half = round($lineTax / 2, 2);
        $taxBuckets[$rate]['cgst'] += $half;
        $taxBuckets[$rate]['sgst'] += round($lineTax - $half, 2);
    }

    if (class_exists(\NumberFormatter::class)) {
        $formatter = new \NumberFormatter('en_IN', \NumberFormatter::SPELLOUT);
        $raw = ucwords($formatter->format((int) floor(abs($invoiceAmount))));
        $amountWords = preg_replace('/\bThousand\s+(\w+\s+Hundred)/', 'Thousand, $1', $raw);
        $amountWords = preg_replace('/\s+/', ' ', trim($amountWords)).' Only';
    } else {
        $amountWords = number_format($invoiceAmount, 2).' Only';
    }

    $qrPayload = $invoice->displayNumber().'|'.optional($invoice->invoice_date)->format('Y-m-d').'|'.number_format($invoiceAmount, 2, '.', '');
    $lines = $invoice->lines->values();
    $rowMm = 5.5;
    $fillRows = max(4, (int) round((192.0 - ($lines->count() * $rowMm)) / $rowMm));
    $supplierName = strtoupper((string) ($invoice->supplier?->name ?: ''));
    $supplierAddress = strtoupper((string) ($invoice->address ?: ($invoice->supplier?->address ?: '')));
    $supplierGst = (string) ($invoice->supplier?->gst_no ?: '');
    $invNo = (string) ($invoice->supplier_invoice_no ?: $invoice->displayNumber());
    $invDate = optional($invoice->invoice_date)->format('d/m/y');

    $logoPath = public_path('images/login/athurasramam-logo.jpg');
    $logoSrc = asset('images/login/athurasramam-logo.jpg');
    if (is_file($logoPath)) {
        $logoSrc = 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents($logoPath));
    }

    $pdfMode = $pdfMode ?? false;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    @include('pharmacy.partials.print-odoo-font')
    <meta charset="utf-8">
    <title>Supplier Invoice {{ $invoice->displayNumber() }}</title>
    <style>
        /* Supplier invoice print — A4 portrait, 187 mm framed sheet, Odoo TAX INVOICE layout. */
        @page { size: A4 portrait; margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body {
            background: #fff;
            color: #000;
            font-family: Arial, "Liberation Sans", "Nimbus Sans", "DejaVu Sans", Helvetica, sans-serif;
            font-size: 11px;
            font-weight: 400;
            letter-spacing: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
        }
        body { padding: 0; }

        .toolbar { display: flex; gap: 8px; margin: 8px; }
        .toolbar a {
            border: 1px solid #1e3a5f;
            background: #1d4ed8;
            color: #fff;
            padding: 6px 12px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 12px;
            cursor: pointer;
        }
        .toolbar a.secondary { background: #64748b; }
        .toolbar a.toolbar-pdf { background: #0f766e; }

        /* One 1 px frame: 12 mm from the left edge, 11 mm from the right edge,
           8 mm from the top. 187 mm wide, 1 mm inner padding on both sides. */
        .page {
            width: 100%;
            margin: 0 auto;
            border: 2px solid #000;
            padding: 2mm 2.5mm 2mm;
        }

        .top-dl {
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            font-weight: bold;
            margin-bottom: 2px;
        }
        .top-dl span { display: table-cell; }
        .top-dl span:last-child { text-align: right; }

        .header {
            position: relative;
            text-align: center;
            padding: 0.5mm 0 1mm;
        }
        .header .hl { margin-left: 33mm; }
        .header .logo {
            position: absolute;
            left: 2mm;
            top: 0.5mm;
            width: 29mm;
            height: 29mm;
            border: 1px solid #000;
            border-radius: 50%;
            background: #fff;
            object-fit: cover;
        }
        .header h1 {
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 0;
            padding: 0 64px;
            line-height: 1.15;
            text-transform: uppercase;
        }
        .header .line {
            font-size: 10px;
            font-weight: bold;
            line-height: 1.3;
            padding: 0 64px;
            text-transform: uppercase;
        }
        .header .gst {
            font-size: 10px;
            font-weight: bold;
            padding: 0 50px;
            text-transform: uppercase;
        }

        .title {
            text-align: center;
            margin: 6px 0 0;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 6px 0 4px;
        }
        .title strong {
            display: inline-block;
            font-size: 15px;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: none;
            letter-spacing: 0;
        }
        .title span {
            display: block;
            font-size: 10px;
            margin-top: 2px;
            font-weight: bold;
        }

        table.party {
            width: 100%;
            table-layout: fixed;
            margin: 0;
            border-top: none;
            border-bottom: none;
        }
        table.party td {
            vertical-align: middle;
            font-size: 11px;
            padding: 3px 2px 4px;
            border-bottom: 2px solid #000;
        }
        table.party td.l { width: 62%; }
        table.party td.r { width: 38%; }
        table.party .row { margin: 1px 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-weight: bold; }
        table.party .lab { font-weight: bold; }
        table.party-meta {
            width: 100%;
            max-width: 210px;
            margin-left: auto;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 11px;
            border: 2px solid #000;
        }
        table.party-meta th,
        table.party-meta td {
            border: 1px solid #000;
            padding: 3px 6px;
            text-align: left;
            vertical-align: middle;
            font-weight: bold;
            color: #000;
        }
        table.party-meta th {
            width: 48%;
            white-space: nowrap;
        }

        /* Sample: 11-col black grid — vertical rules only in body (no per-row horizontals). */
        table.items {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            table-layout: fixed;
            border: none;
            empty-cells: show;
            margin: 0;
        }
        table.items thead { display: table-header-group; }
        table.items th {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            border-left: 1px solid #000;
            border-right: none;
            font-size: 14px;
            font-weight: bold;
            text-align: center;
            padding: 2px 1px;
            height: 22px;
            vertical-align: middle;
            line-height: 1.05;
            background-color: #fff !important;
            color: #000;
            text-transform: uppercase;
            letter-spacing: 0;
        }
        table.items th:last-child { border-right: 1px solid #000; }
        table.items td {
            border-top: none;
            border-bottom: none;
            border-left: 1px solid #000;
            border-right: none;
            font-size: 14px !important;
            font-weight: bold !important;
            padding: 0 2px;
            height: 7mm;
            vertical-align: middle;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
            color: #000;
        }
        table.items td.l {
            text-transform: uppercase;
            font-weight: bold;
        }
        table.items td:last-child { border-right: 1px solid #000; }
        table.items tbody tr.item td { border-bottom: none; }
        table.items tbody tr.fill td {
            border-bottom: none;
            height: 7mm;
            vertical-align: middle;
        }
        table.items .c { text-align: center; }
        table.items .n { text-align: right; font-variant-numeric: tabular-nums; }
        table.items .l { text-align: left; }

        table.foot {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }
        table.foot > tbody > tr > td {
            vertical-align: top;
            padding: 1mm 0 0;
        }
        .f-left { width: 96mm; }
        .f-mid { width: 25mm; }
        .f-right { width: 64mm; }

        .bank-h {
            font-size: 9pt;
            font-weight: 700;
            text-transform: uppercase;
        }
        .bank-b {
            font-size: 8pt;
            font-weight: 400;
            line-height: 4mm;
        }
        .words {
            font-size: 9pt;
            font-weight: 700;
            margin: 1mm 0;
            line-height: 1.2;
        }

        table.tax {
            width: 96mm;
            border-collapse: collapse;
            font-size: 7.5pt;
            font-weight: 400;
        }
        table.tax th,
        table.tax td {
            height: 4.6mm;
            border: 1px solid #000;
            padding: 0 1mm;
            text-align: center;
            vertical-align: middle;
        }
        table.tax th { font-weight: 400; }
        table.tax th:first-child,
        table.tax td:first-child { text-align: left; }

        .qr {
            display: block;
            width: 20mm;
            height: 20mm;
            margin-left: 5mm;
            background: transparent;
        }
        .qr-fallback {
            display: none;
            width: 20mm;
            height: 20mm;
            margin-left: 5mm;
            border: 1px solid #000;
            align-items: center;
            justify-content: center;
            font-size: 6pt;
            padding: 1mm;
            word-break: break-all;
        }

        table.totals {
            width: 61mm;
            margin-left: auto;
            border-collapse: collapse;
        }
        table.totals td {
            height: 4.6mm;
            font-size: 8.5pt;
            font-weight: 400;
            vertical-align: middle;
        }
        table.totals td.val {
            text-align: right;
            font-size: 9pt;
            font-weight: 700;
        }
        table.totals tr.grand td.val { border-bottom: 2px solid #000; }

        table.bottom {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-top: 6px;
            border-top: 1px solid #000;
            font-size: 9px;
        }
        table.bottom td {
            padding-top: 4px;
            vertical-align: top;
        }
        table.bottom td.left { width: 44%; }
        table.bottom td.mid { text-align: center; width: 34%; }
        table.bottom td.right { text-align: right; font-weight: 700; width: 22%; }

        @media print {
            .toolbar { display: none !important; }
            html, body { width: 100%; }
            .page {
                width: 100%;
                margin: 0;
                border-width: 2px;
            }
        }
    </style>
</head>
<body class="{{ $pdfMode ? 'pdf-mode' : '' }}">
@unless ($pdfMode)
<div class="toolbar no-print">
    <a class="toolbar-pdf" href="{{ route('supplier-invoices.print', $invoice) }}">Open PDF</a>
    <a class="secondary" href="{{ route('supplier-invoices.show', $invoice) }}">Back</a>
</div>
@endunless

<div class="page">
    <div class="top-dl">
        <span>DLNO:4-01/20 C/2007/ADC-SZ</span>
        <span>4-02/20 D/2007/ADC-SZ</span>
    </div>

    <div class="header">
        <img class="logo" src="{{ $logoSrc }}" alt="Logo">
        <div class="hl">
            <h1>ATHURASRAMAM HOMOEO MEDICALS</h1>
            <div class="line">SACHIVOTHAMAPURAM PO ,KERALA-32</div>
            <div class="line line-email">KOTTAYAM - 686532 , EMAIL : athurasramammedicals@gmail.com</div>
            <div class="line">MOB : 9446201433,9446570243,8086304533</div>
            <div class="line">GSTNO :32AGKPJ1493Q1ZX , DLNO:4-01/20 C/2007/ADC-SZ 4-02/20 D/2007/ADC-SZ</div>
            <div class="doc-title">SUPPLIER INVOICE ({{ $fyShort }})</div>
            <div class="doc-sub">(Goods and services tax invoice rule)</div>
        </div>
    </div>

    <div class="rule"></div>

    <table class="party">
        <tr>
            <td class="l">
                <div class="row"><span class="lab">Party :</span> {{ $supplierName }}</div>
                @if ($supplierAddress !== '')
                    <div class="row"><span class="lab">Address :</span> {{ $supplierAddress }}</div>
                @endif
                @if ($supplierGst !== '')
                    <div class="row"><span class="lab">GST No :</span> {{ $supplierGst }}</div>
                @endif
            </td>
            <td class="r">
                <table class="party-meta">
                    <tr>
                        <th>Invoice No :</th>
                        <td>{{ $invNo }}</td>
                    </tr>
                    <tr>
                        <th>Date :</th>
                        <td>{{ $invDate }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="items">
        <colgroup>
            <col style="width:4%">
            <col style="width:26%">
            <col style="width:9%">
            <col style="width:8%">
            <col style="width:7%">
            <col style="width:7%">
            <col style="width:8%">
            <col style="width:6%">
            <col style="width:5%">
            <col style="width:8%">
            <col style="width:12%">
        </colgroup>
        <thead>
        <tr>
            <th>SL<br>NO</th>
            <th>PRODUCT NAME</th>
            <th>HSN</th>
            <th>BATCH</th>
            <th>EXPIRY</th>
            <th>QTY</th>
            <th>MRP</th>
            <th>DISC%</th>
            <th>GST%</th>
            <th>GST</th>
            <th>GROSS AMT</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($lines as $i => $line)
            @php
                $qty = (float) ($line->received_qty ?: $line->qty);
                $gross = round(((float) $line->u_price) * $qty, 2);
                $taxAmt = (float) ($line->tax_amt ?? 0);
                $product = trim(implode(' ', array_filter([
                    $line->displayMedicineName(),
                    $line->displayPotencyName(),
                    $line->displayPackingName(),
                ])));
                $expiry = $line->exp ? $line->exp->format('m/y') : '';
            @endphp
            <tr class="item">
                <td class="c">{{ $i + 1 }}</td>
                <td class="l">{{ $product !== '' ? strtoupper($product) : '' }}</td>
                <td class="c">{{ $line->hsn }}</td>
                <td class="c">{{ $line->batch }}</td>
                <td class="c">{{ $expiry }}</td>
                <td class="n">{{ number_format($qty, 2) }}</td>
                <td class="n">{{ number_format((float) $line->mrp, 2) }}</td>
                <td class="n">{{ number_format((float) $line->discount_percent, 2) }}</td>
                <td class="c">{{ number_format((float) $line->tax_percent, 0) }}</td>
                <td class="n">{{ number_format($taxAmt, 2) }}</td>
                <td class="n">{{ number_format(round($gross - $taxAmt, 2), 2) }}</td>
            </tr>
        @endforeach
        @for ($fillIndex = 0; $fillIndex < $fillRows; $fillIndex++)
            <tr class="fill">
                <td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td>
                <td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td>
            </tr>
        @endfor
        </tbody>
    </table>

    <table class="foot">
        <tr>
            <td class="f-left">
                <div class="bank-h">BANK DETAILS</div>
                <div class="bank-b">
                    <div>Federal Bank 19520200000244 IFSC FDRL0001952</div>
                    <div>HDFC 14988620000025 IFSC HDFC0001498</div>
                    <div>FEDERAL BANK 19520100030820 IFSC FDRL0001952</div>
                    <div>Google Pay No: 8086304533</div>
                </div>
                <div class="words">{{ $amountWords }}</div>
                <table class="tax">
                    <thead>
                    <tr>
                        <th>Tax Details</th>
                        <th>GST 5</th>
                        <th>GST 12</th>
                        <th>GST 18</th>
                        <th>Total</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td>CGST</td>
                        <td>{{ number_format($taxBuckets['5']['cgst'], 2) }}</td>
                        <td>{{ number_format($taxBuckets['12']['cgst'], 2) }}</td>
                        <td>{{ number_format($taxBuckets['18']['cgst'], 2) }}</td>
                        <td>{{ number_format($cgst, 2) }}</td>
                    </tr>
                    <tr>
                        <td>SGST</td>
                        <td>{{ number_format($taxBuckets['5']['sgst'], 2) }}</td>
                        <td>{{ number_format($taxBuckets['12']['sgst'], 2) }}</td>
                        <td>{{ number_format($taxBuckets['18']['sgst'], 2) }}</td>
                        <td>{{ number_format($sgst, 2) }}</td>
                    </tr>
                    </tbody>
                </table>
            </td>
            <td class="f-mid">
                <img
                    class="qr"
                    src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&amp;data={{ urlencode($qrPayload) }}"
                    alt="QR"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                >
                <div class="qr-fallback">{{ $invoice->displayNumber() }}</div>
            </td>
            <td class="f-right">
                <table class="totals">
                    <tr>
                        <td class="lbl">Gross Amount :</td>
                        <td class="val">{{ number_format($grossAmount, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">CGST :</td>
                        <td class="val">{{ number_format($cgst, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">SGST :</td>
                        <td class="val">{{ number_format($sgst, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="lbl">Round Off :</td>
                        <td class="val">{{ number_format($roundOff, 2) }}</td>
                    </tr>
                    <tr class="grand">
                        <td class="lbl">Invoice Amount :</td>
                        <td class="val">{{ number_format($invoiceAmount, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="bottom-line">
        <tr>
            <td class="left">Declaration:Certified that the particulars given above are true and correct</td>
            <td class="mid">This is a Computer Generated Invoice</td>
            <td class="right">Authorised Signatory</td>
        </tr>
    </table>
    <div class="generated">This is a Computer Generated Invoice</div>
</div>

@if (request()->boolean('autoprint'))
<script>
    window.addEventListener('load', function () {
        window.setTimeout(function () { window.print(); }, 250);
    });
</script>
@endif
</body>
</html>
