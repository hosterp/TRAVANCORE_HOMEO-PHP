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
    $totalBodyRows = 12;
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
    <meta charset="utf-8">
    <title>Supplier Invoice {{ $invoice->displayNumber() }}</title>
    <style>
        @page { size: A4 portrait; margin: 5mm; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body {
            background: #fff;
            color: #000;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
        }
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

        /*
         * No flex/grid on the page shell — Firefox print stretches flex children
         * and makes empty table rows look huge ("Fit to page width" makes it worse).
         */
        .page {
            width: 100%;
            margin: 0 auto;
            border: 1px solid #000;
            padding: 2mm 2.5mm 2mm;
        }

        .top-dl {
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            font-weight: 700;
            margin-bottom: 2px;
        }

        .header {
            position: relative;
            text-align: center;
            padding-bottom: 4px;
            min-height: 78px;
        }
        .header img {
            position: absolute;
            left: 2px;
            top: 0;
            width: 58px;
            height: 58px;
            border-radius: 50%;
            object-fit: cover;
        }
        .header h1 {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 0.3px;
            padding: 0 64px;
            line-height: 1.15;
        }
        .header .line {
            font-size: 10px;
            line-height: 1.3;
            padding: 0 64px;
            text-transform: uppercase;
        }
        .header .gst {
            font-size: 10px;
            font-weight: 700;
            padding: 0 50px;
            text-transform: uppercase;
        }

        .title {
            text-align: center;
            margin: 4px 0 6px;
        }
        .title strong {
            display: block;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .title span {
            display: block;
            font-size: 10px;
            margin-top: 1px;
        }

        /* Party row — open layout like Odoo (no heavy nested box) */
        table.party {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 2px;
        }
        table.party td {
            vertical-align: top;
            font-size: 11px;
            padding: 1px 2px;
        }
        table.party td.l { width: 58%; }
        table.party td.r { width: 42%; }
        table.party .row { margin: 2px 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        table.party .lab { font-weight: 700; }

        /* Items — fixed row height (no flex stretch in Firefox) */
        table.items {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border-top: 1px solid #000;
        }
        table.items th {
            border: 1px solid #000;
            font-size: 9px;
            font-weight: 700;
            text-align: center;
            padding: 3px 1px;
            height: 22px;
            vertical-align: middle;
            line-height: 1.1;
            background-color: #e8e8e8 !important;
        }
        table.items td {
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            border-bottom: 1px solid #000;
            font-size: 10px;
            padding: 0 2px;
            height: 15px;
            max-height: 15px;
            vertical-align: middle;
            overflow: hidden;
        }
        table.items tbody tr { height: 15px; }
        table.items .c { text-align: center; white-space: nowrap; }
        table.items .n { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        table.items .l { text-align: left; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        /* Footer — 3 columns like Odoo */
        table.foot {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border-top: 1px solid #000;
            margin-top: 0;
        }
        table.foot > tbody > tr > td {
            vertical-align: top;
            padding: 4px 3px 2px;
        }
        .f-left { width: 46%; }
        .f-mid { width: 16%; text-align: center; }
        .f-right { width: 38%; }

        .bank-h {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .bank-b { font-size: 10px; line-height: 1.35; }
        .bank-b p { margin: 1px 0; }
        .words {
            margin: 6px 0 5px;
            font-size: 11px;
            font-weight: 700;
        }

        table.tax {
            width: 100%;
            border-collapse: collapse;
            font-size: 9px;
            margin-top: 2px;
        }
        table.tax th, table.tax td {
            border: 1px solid #000;
            padding: 2px 3px;
            text-align: right;
            font-variant-numeric: tabular-nums;
        }
        table.tax th { text-align: center; font-weight: 700; }
        table.tax td:first-child, table.tax th:first-child { text-align: left; }

        .qr {
            width: 90px;
            height: 90px;
            display: block;
            margin: 12px auto 0;
        }
        .qr-fallback {
            width: 90px;
            height: 90px;
            border: 1px solid #000;
            margin: 12px auto 0;
            display: none;
            align-items: center;
            justify-content: center;
            font-size: 8px;
            padding: 3px;
            word-break: break-all;
        }

        table.totals {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin-top: 2px;
        }
        table.totals td {
            padding: 3px 0;
            vertical-align: middle;
        }
        table.totals td.lbl { font-weight: 700; white-space: nowrap; }
        table.totals td.val {
            text-align: right;
            font-variant-numeric: tabular-nums;
            border-bottom: 1px solid #000;
            min-width: 78px;
            padding-left: 10px;
        }
        table.totals tr.grand td.lbl,
        table.totals tr.grand td.val {
            font-weight: 700;
            font-size: 12px;
            border-top: 1px solid #000;
            padding-top: 5px;
        }
        table.totals tr.grand td.val { border-bottom: 2px solid #000; }

        .sign {
            margin-top: 36px;
            text-align: right;
            font-size: 11px;
            font-weight: 700;
        }

        table.bottom {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            border-top: 1px solid #000;
            font-size: 9px;
        }
        table.bottom td {
            padding-top: 3px;
            vertical-align: bottom;
        }
        table.bottom td.mid { text-align: center; width: 34%; }
        table.bottom td.right { text-align: right; font-weight: 700; width: 22%; }

        @media print {
            .toolbar { display: none !important; }
            html, body { width: 100%; }
            .page {
                width: 100%;
                margin: 0;
                border-width: 1px;
            }
            table.items th { background-color: #e8e8e8 !important; }
        }
    </style>
</head>
<body>
@unless ($pdfMode)
<div class="toolbar no-print">
    <a class="toolbar-pdf" href="{{ route('supplier-invoices.print', $invoice) }}">Open PDF</a>
    <a class="secondary" href="{{ route('supplier-invoices.show', $invoice) }}">Back</a>
</div>
@endunless

<div class="page">
    <div class="top-dl">
        <div>DLNO:4-01/20 C/2007/ADC-SZ</div>
        <div>4-02/20 D/2007/ADC-SZ</div>
    </div>

    <div class="header">
        <img src="{{ $logoSrc }}" alt="Logo">
        <h1>ATHURASRAMAM HOMOEO MEDICALS</h1>
        <div class="line">SACHIVOTHAMAPURAM PO ,KERALA-32</div>
        <div class="line">KOTTAYAM - 686532 , EMAIL : athurasramammedicals@gmail.com</div>
        <div class="line">MOB : 9446201433,9446570243,8086304533</div>
        <div class="gst">GSTNO :32AGKPJ1493Q1ZX , DLNO:4-01/20 C/2007/ADC-SZ 4-02/20 D/2007/ADC-SZ</div>
    </div>

    <div class="title">
        <strong>SUPPLIER INVOICE ({{ $fyShort }})</strong>
        <span>(Goods and services tax invoice rule)</span>
    </div>

    <table class="party">
        <tr>
            <td class="l">
                <div class="row"><span class="lab">Supplier Name :</span> {{ $supplierName }}</div>
                <div class="row"><span class="lab">Address :</span> {{ $supplierAddress }}</div>
                <div class="row"><span class="lab">GST No :</span> {{ $supplierGst }}</div>
            </td>
            <td class="r">
                <div class="row"><span class="lab">Supplier Inv No :</span> {{ $invNo }}</div>
                <div class="row" style="margin-top:14px;"><span class="lab">Date :</span> {{ $invDate }}</div>
            </td>
        </tr>
    </table>

    <table class="items">
        <colgroup>
            <col style="width:4%">
            <col style="width:27%">
            <col style="width:8%">
            <col style="width:7%">
            <col style="width:7%">
            <col style="width:6%">
            <col style="width:7%">
            <col style="width:6%">
            <col style="width:5%">
            <col style="width:8%">
            <col style="width:10%">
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
        @for ($i = 0; $i < $totalBodyRows; $i++)
            @php
                $line = $lines->get($i);
                $qty = $line ? (float) ($line->received_qty ?: $line->qty) : null;
                $gross = $line ? round(((float) $line->u_price) * (float) $qty, 2) : null;
                $taxAmt = $line ? (float) ($line->tax_amt ?? 0) : null;
                $product = $line ? trim(implode(' ', array_filter([
                    $line->displayMedicineName(),
                    $line->displayPotencyName(),
                    $line->displayPackingName(),
                ]))) : '';
                $expiry = ($line && $line->exp) ? $line->exp->format('m/y') : '';
            @endphp
            <tr>
                <td class="c">{{ $line ? ($i + 1) : '' }}</td>
                <td class="l">{{ $product !== '' ? strtoupper($product) : '' }}</td>
                <td class="c">{{ $line?->hsn }}</td>
                <td class="c">{{ $line?->batch }}</td>
                <td class="c">{{ $expiry }}</td>
                <td class="n">{{ $line ? number_format((float) $qty, 2) : '' }}</td>
                <td class="n">{{ $line ? number_format((float) $line->mrp, 2) : '' }}</td>
                <td class="n">{{ $line ? number_format((float) $line->discount_percent, 2) : '' }}</td>
                <td class="c">{{ $line ? number_format((float) $line->tax_percent, 0) : '' }}</td>
                <td class="n">{{ $line ? number_format((float) $taxAmt, 2) : '' }}</td>
                <td class="n">{{ $line ? number_format((float) $gross, 2) : '' }}</td>
            </tr>
        @endfor
        </tbody>
    </table>

    <table class="foot">
        <tr>
            <td class="f-left">
                <div class="bank-h">BANK DETAILS</div>
                <div class="bank-b">
                    <p>Federal Bank 19520200000244 IFSC FDRL0001952</p>
                    <p>HDFC 14988620000025 IFSC HDFC0001498</p>
                    <p>FEDERAL BANK 19520100030820 IFSC FDRL0001952</p>
                    <p>Google Pay No: 8086304533</p>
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
                <div class="sign">Authorised Signatory</div>
            </td>
        </tr>
    </table>

    <table class="bottom">
        <tr>
            <td>Declaration:Certified that the particulars given above are true and correct</td>
            <td class="mid">This is a Computer Generated Invoice</td>
            <td class="right"></td>
        </tr>
    </table>
</div>

</body>
</html>
