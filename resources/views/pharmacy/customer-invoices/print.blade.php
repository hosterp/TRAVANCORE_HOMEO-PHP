@php
    $fy = \App\Models\CustomerInvoice::financialYearLabel(optional($invoice->invoice_date)->toDateString());
    $fyParts = explode('-', $fy);
    $fyShort = isset($fyParts[1]) ? substr($fyParts[0], -2).'-'.$fyParts[1] : $fy;

    $taxTotal = (float) ($invoice->tax_total ?? 0);
    if ($taxTotal <= 0) {
        $taxTotal = (float) $invoice->lines->sum('tax_amt');
    }
    // Split once so CGST and SGST always sum exactly to tax (no 0.01 drift).
    $cgst = round($taxTotal / 2, 2);
    $sgst = round($taxTotal - $cgst, 2);

    $grossAmount = (float) ($invoice->subtotal ?? 0);
    if ($grossAmount <= 0) {
        $grossAmount = round((float) $invoice->lines->sum('total'), 2);
    }
    $invoiceAmount = (float) ($invoice->total ?? 0);
    $expenseAmtEarly = round((float) ($invoice->expense_amt ?? $invoice->expense ?? 0), 2);
    $showExpenseEarly = ! (bool) ($invoice->is_credit_note ?? false) && $expenseAmtEarly > 0.004;
    // If total was stored without expense, still include expense on the printed invoice amount.
    if ($showExpenseEarly) {
        $totalWithoutExpense = round($grossAmount + $cgst + $sgst, 2);
        if (abs($invoiceAmount - $totalWithoutExpense) <= 0.05) {
            $invoiceAmount = round($totalWithoutExpense + $expenseAmtEarly, 2);
        }
    }
    if ($grossAmount <= 0.004 && $invoiceAmount > 0.004) {
        $grossAmount = max(0, round($invoiceAmount - $cgst - $sgst - ($showExpenseEarly ? $expenseAmtEarly : 0), 2));
    }
    $roundOff = round($invoiceAmount - ($grossAmount + $cgst + $sgst + ($showExpenseEarly ? $expenseAmtEarly : 0)), 2);

    $taxBuckets = [
        '5' => ['cgst' => 0.0, 'sgst' => 0.0],
        '12' => ['cgst' => 0.0, 'sgst' => 0.0],
        '18' => ['cgst' => 0.0, 'sgst' => 0.0],
        '28' => ['cgst' => 0.0, 'sgst' => 0.0],
    ];
    $taxBucketTotals = [];
    foreach ($invoice->lines as $line) {
        $rateKey = (string) (int) round((float) $line->tax_percent);
        $lineTax = (float) ($line->tax_amt ?? 0);
        if (! isset($taxBucketTotals[$rateKey])) {
            $taxBucketTotals[$rateKey] = 0.0;
        }
        $taxBucketTotals[$rateKey] += $lineTax;
    }
    foreach ($taxBucketTotals as $rateKey => $bucketTax) {
        if (! isset($taxBuckets[$rateKey])) {
            $taxBuckets[$rateKey] = ['cgst' => 0.0, 'sgst' => 0.0];
        }
        $half = round($bucketTax / 2, 2);
        $taxBuckets[$rateKey]['cgst'] = $half;
        $taxBuckets[$rateKey]['sgst'] = round($bucketTax - $half, 2);
    }

    if (class_exists(\NumberFormatter::class)) {
        $formatter = new \NumberFormatter('en_IN', \NumberFormatter::SPELLOUT);
        $raw = ucwords($formatter->format((int) floor(abs($invoiceAmount))));
        $amountWords = preg_replace('/\bThousand\s+(\w+\s+Hundred)/', 'Thousand, $1', $raw);
        $amountWords = preg_replace('/\s+/', ' ', trim((string) $amountWords)).' Only';
    } else {
        $amountWords = number_format($invoiceAmount, 2).' Only';
    }

    $qrPayload = $invoice->displayNumber().'|'.optional($invoice->invoice_date)->format('Y-m-d').'|'.number_format($invoiceAmount, 2, '.', '');
    $lines = $invoice->lines->values();

    $customerName = strtoupper((string) ($invoice->customer?->name ?: 'Walk-in'));
    $customerAddress = strtoupper((string) ($invoice->address ?: ($invoice->customer?->address ?: ($invoice->customer?->place ?: ''))));
    $customerGst = (string) ($invoice->customer?->gst_no ?: '');
    $doctorName = trim((string) ($invoice->doctor?->name ?? ''));
    $invNo = $invoice->displayNumber();
    $invDate = optional($invoice->invoice_date)->format('d/m/y');
    // Never fall back expense_note to numeric expense — that printed "Expense (0)" when amt was zero.
    $expenseNote = trim((string) ($invoice->expense_note ?? ''));
    $expenseAmt = round((float) ($invoice->expense_amt ?? $invoice->expense ?? 0), 2);
    $showExpenseOnPrint = ! (bool) ($invoice->is_credit_note ?? false) && ($expenseAmt > 0.004 || $expenseNote !== '');

    // Browser print sizes the blank grid to the height left above the footer (a
    // doctor line or an expense row makes the footer taller, so it takes one row
    // less). wkhtmltopdf cannot distribute flex height, so the server PDF keeps
    // the original 46-row grid above its reserved footer block.
    $gridRows = 45 - ($showExpenseOnPrint ? 2 : 0) - ($doctorName !== '' ? 1 : 0);
    $totalBodyRows = $pdfMode
        ? max(46, $lines->count() + 4)
        : max($gridRows, $lines->count() + 4);

    $printDocTitle = 'TAX INVOICE';
    $afterPrintCreateRoute = 'customer-invoices.create';
    if ((bool) ($invoice->is_holding_invoice ?? false)) {
        $printDocTitle = 'HOLDING INVOICE';
        $afterPrintCreateRoute = 'holding-invoices.create';
    } elseif ((bool) ($invoice->is_packing_invoice ?? false)) {
        $printDocTitle = 'PACKING SLIP';
        $afterPrintCreateRoute = 'packing-slips.create';
    } elseif ((bool) ($invoice->is_credit_note ?? false)) {
        $printDocTitle = 'CREDIT NOTE';
        $afterPrintCreateRoute = 'credit-notes.create';
    } elseif ((bool) ($invoice->is_debit_note ?? false)) {
        $printDocTitle = 'DEBIT NOTE';
        $afterPrintCreateRoute = 'debit-notes.create';
    } elseif ((bool) ($invoice->is_b2b_invoice ?? false)) {
        $printDocTitle = 'B2B TAX INVOICE';
        $afterPrintCreateRoute = 'b2b-invoices.create';
    }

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
    <title>{{ $printDocTitle }} {{ $invoice->displayNumber() }}</title>
    <style>
        /* Pharmacy invoice print — fixed 186 × 193 mm sheet box on A4, no item grid lines. */
        @page { size: A4 portrait; margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --odoo-primary: #111111;
            --odoo-text: #111111;
            --odoo-muted: #444444;
            --odoo-border: #cccccc;
            --odoo-head: #ffffff;
        }
        html, body {
            background: #fff;
            color: var(--odoo-text);
            /* Matches the Odoo TAX INVOICE model: narrow, metric-safe sans. */
            font-family: "Liberation Sans", Arial, Helvetica, sans-serif;
            font-size: 11px;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
        }
        /* Padding (not a child margin) so the 8 mm top offset cannot collapse through body. */
        body { padding-top: 8mm; }
        .toolbar { display: flex; gap: 8px; margin: 8px; }
        .toolbar button {
            border: 1px solid #1e3a5f;
            background: #1d4ed8;
            color: #fff;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 12px;
            cursor: pointer;
            font-family: inherit;
        }
        .toolbar button.secondary { background: #64748b; }

        /*
         * Fixed A4 content box (210×297mm page − 5mm margins ≈ 200×287mm).
         * Footer is pinned to the bottom so blank line rows fill the middle.
         */
        /* Fixed sheet box: 186 × 281 mm, 12 mm from the left, 8 mm top and bottom.
           Everything below is sized in px at 1 px = 0.75 pt (96 dpi). */
        .page {
            position: relative;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            width: 186mm;
            height: 281mm;
            min-height: 281mm;
            overflow: hidden;
            margin: 0 0 0 12mm;
            border: 1px solid #000;
            padding: 2mm 3mm 0;
            background: #fff;
        }
        .page > .top-dl,
        .page > .header,
        .page > .title,
        .page > table.party {
            flex: 0 0 auto;
        }
        /* Only the item grid takes the leftover height; it can shrink so it never
           pushes into the footer. Its closing 2px border is the table's bottom. */
        .page > table.items {
            flex: 1 1 auto;
            min-height: 0;
        }
        /* Footer keeps its natural height in normal flow, directly below the table. */
        .sheet-foot {
            flex: 0 0 auto;
            padding-top: 2mm;
        }
        /* wkhtmltopdf ignores flex height distribution: pin the footer and reserve
           its space so the server PDF keeps its original, correct bottom layout. */
        .pdf-mode .sheet-foot {
            position: absolute;
            left: 3mm;
            right: 3mm;
            bottom: 2mm;
            padding-top: 0;
        }
        .pdf-mode .foot-reserve {
            flex: 0 0 55mm;
            height: 55mm;
        }

        .top-dl {
            display: table;
            width: 100%;
            table-layout: fixed;
            font-size: 9px;
            font-weight: 700;
            margin-bottom: 3px;
        }
        .top-dl span { display: table-cell; }
        .top-dl span:last-child { text-align: right; }

        .header {
            position: relative;
            text-align: center;
            padding: 6px 86px 8px;
            min-height: 96px;
            border-bottom: 2px solid #000;
        }
        .header img {
            position: absolute;
            left: 4px;
            /* Fixed top: wkhtmltopdf ignores translateY on absolutely positioned images. */
            top: 8px;
            width: 78px;
            height: 78px;
            border-radius: 50%;
            border: 1px solid #000;
            background: #fff;
            object-fit: cover;
        }
        .header h1 {
            font-size: 22px;
            font-weight: 700;
            letter-spacing: 0.2px;
            padding: 0;
            line-height: 1.1;
            color: #000;
            text-transform: uppercase;
        }
        .header .line {
            font-size: 12px;
            font-weight: 700;
            line-height: 1.25;
            padding: 0;
            text-transform: uppercase;
        }
        .header .line-email {
            text-transform: none;
        }
        .header .gst {
            font-size: 12px;
            font-weight: 700;
            padding: 0;
            line-height: 1.25;
            text-transform: uppercase;
        }

        .title {
            text-align: center;
            margin: 6px 0 7px;
            line-height: 1.25;
        }
        .title strong {
            display: block;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 1px;
            color: #000;
            letter-spacing: 0.2px;
        }
        .title span {
            display: block;
            font-size: 9px;
            font-weight: 700;
            margin-top: 1px;
            line-height: 1.25;
        }

        table.party {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 2px 0 6px;
        }
        table.party td {
            vertical-align: top;
            font-size: 11px;
            padding: 1px 2px;
        }
        table.party td.l { width: 58%; }
        table.party .row {
            margin: 2px 0;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        table.party .lab { font-weight: 700; }

        /* Invoice No / Date: bordered 2x2 box on the right. */
        table.party td.r {
            width: 42%;
            padding: 0;
            vertical-align: top;
        }
        table.party td.r .row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin: 0 !important;
            padding: 3px 5px;
            font-weight: 700;
            border-top: 1px solid #000;
            border-right: 1px solid #000;
            border-left: 1px solid #000;
        }
        table.party td.r .row:last-child { border-bottom: 1px solid #000; }
        table.party td.r .row .lab {
            border-right: 1px solid #000;
            padding-right: 4px;
            flex: 0 0 46%;
        }

        /* Items — fixed row height (no flex stretch in Firefox) */
        table.items {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
        }
        table.items th {
            border: none;
            /* Every cell carries its own right rule; the first also gets the left edge. */
            border-right: 1px solid #000;
            border-bottom: 2px solid #000;
            font-size: 9px;
            font-weight: 700;
            text-align: center;
            padding: 3px 2px;
            height: 24px;
            vertical-align: middle;
            line-height: 1.1;
            background-color: #fff !important;
            color: #000;
            text-transform: uppercase;
        }
        table.items th:first-child { border-left: 1px solid #000; }
        table.items td {
            border: none;
            border-right: 1px solid #000;
            border-bottom: none;
            /* font-size:0 kills the whitespace strut that makes each row taller than height. */
            font-size: 0;
            line-height: 0;
            padding: 0;
            height: 13.7px;
            max-height: 13.7px;
            vertical-align: middle;
            overflow: hidden;
        }
        table.items td:first-child { border-left: 1px solid #000; }
        /* Inner cell lock — Firefox print often ignores td/tr height alone. */
        table.items td .cell {
            display: block;
            height: 13.7px;
            max-height: 13.7px;
            line-height: 13.7px;
            font-size: 10px;
            font-weight: 700;
            overflow: hidden;
            padding: 0 4px;
            white-space: nowrap;
            text-overflow: ellipsis;
        }
        table.items tbody tr { height: 13.7px; }
        table.items .c .cell { text-align: center; }
        table.items .n .cell { text-align: right; font-variant-numeric: tabular-nums; }
        table.items .l .cell { text-align: left; }

        table.foot {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            /* No rule here: the items table closes with its own 2px line just above. */
            border-top: 0;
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
        .bank-b { font-size: 10px; font-weight: 400; line-height: 1.35; }
        .bank-b p { margin: 1px 0; }
        .words {
            margin: 6px 0 5px;
            font-size: 11px;
            font-weight: 700;
        }

        table.tax {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            font-weight: 400;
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
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            border-bottom: 1px solid #000;
            min-width: 78px;
            padding-left: 10px;
        }
        table.totals tr.grand td.lbl,
        table.totals tr.grand td.val {
            font-weight: 700;
            font-size: 11px;
            border-top: 1px solid #000;
            padding-top: 5px;
        }
        table.totals tr.grand td.val { border-bottom: 2px solid #000; }

        /* Customer payment print only: settled on this payment + remaining balance. */
        table.totals tr.pay-row td.lbl,
        table.totals tr.pay-row td.val {
            font-size: 11px;
            padding-top: 5px;
            background: transparent !important;
        }
        table.totals tr.pay-row td.val { border-bottom: 1px solid #000; }
        table.totals tr.pay-row.balance td.lbl,
        table.totals tr.pay-row.balance td.val { font-weight: 700; }

        .sign {
            margin-top: 14px;
            text-align: right;
            font-size: 8px;
            font-weight: 400;
        }

        table.bottom {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
            border-top: 1px solid #000;
            font-size: 8px;
        }
        table.bottom td {
            padding-top: 3px;
            vertical-align: bottom;
        }
        table.bottom td.mid { text-align: center; width: 34%; }
        table.bottom td.right { text-align: right; font-weight: 700; width: 22%; }

        @media print {
            .toolbar { display: none !important; }
            @page { size: A4 portrait; margin: 0; }
            html, body {
                width: auto !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
            }
            body { padding-top: 8mm !important; }
            .page {
                display: flex !important;
                flex-direction: column !important;
                width: 186mm !important;
                height: 281mm !important;
                min-height: 281mm !important;
                max-height: 281mm !important;
                max-width: none !important;
                margin: 0 0 0 12mm !important;
                border: 1px solid #000 !important;
                padding: 2mm 3mm 0 !important;
                box-shadow: none !important;
                transform: none !important;
                overflow: hidden !important;
            }
            .page > table.items {
                flex: 1 1 auto !important;
                min-height: 0 !important;
            }
            .sheet-foot {
                flex: 0 0 auto !important;
                padding-top: 2mm !important;
            }
            .pdf-mode .sheet-foot {
                position: absolute !important;
                left: 3mm !important;
                right: 3mm !important;
                bottom: 2mm !important;
                padding-top: 0 !important;
            }
            .pdf-mode .foot-reserve {
                flex: 0 0 55mm !important;
                height: 55mm !important;
            }
            table.items th {
                background-color: #fff !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            table.items td,
            table.items tbody tr {
                height: 13.7px !important;
                max-height: 13.7px !important;
            }
            table.items td .cell {
                height: 13.7px !important;
                max-height: 13.7px !important;
                line-height: 13.7px !important;
            }
            .header, .title, table.party, table.items, table.foot, table.bottom {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body class="{{ $pdfMode ? 'pdf-mode' : '' }}">
@unless ($pdfMode)
<div class="toolbar no-print">
    <button type="button" id="print-again-btn">Print</button>
    <button type="button" class="secondary" id="print-cancel-btn">Cancel</button>
    <a class="secondary" href="{{ route('customer-invoices.print', $invoice) }}" style="display:inline-block;padding:6px 12px;background:#0f766e;color:#fff;border-radius:4px;text-decoration:none;font-size:12px;">Open PDF</a>
</div>
@endunless

<div class="page">
    <div class="top-dl">
        <span>DLNO:4-01/20 C/2007/ADC-SZ</span>
        <span>4-02/20 D/2007/ADC-SZ</span>
    </div>

    <div class="header">
        <img src="{{ $logoSrc }}" alt="Logo">
        <h1>ATHURASRAMAM HOMOEO MEDICALS</h1>
        <div class="line">SACHIVOTHAMAPURAM PO ,KERALA-32</div>
        <div class="line line-email">KOTTAYAM - 686532 , EMAIL : athurasramammedicals@gmail.com</div>
        <div class="line">MOB : 9446201433,9446570243,8086304533</div>
        <div class="gst">GSTNO :32AGKPJ1493Q1ZX , DLNO:4-01/20 C/2007/ADC-SZ 4-02/20 D/2007/ADC-SZ</div>
    </div>

    <div class="title">
        <strong>{{ $printDocTitle }} ({{ $fyShort }})</strong>
        <span>(Goods and services tax invoice rule)</span>
    </div>

    <table class="party">
        <tr>
            <td class="l">
                <div class="row"><span class="lab">Party :</span> {{ $customerName }}</div>
                <div class="row"><span class="lab">Address :</span> {{ $customerAddress }}</div>
                <div class="row"><span class="lab">GST No :</span> {{ $customerGst }}</div>
                @if ($doctorName !== '')
                    <div class="row"><span class="lab">Doctor :</span> {{ strtoupper($doctorName) }}</div>
                @endif
            </td>
            <td class="r">
                <div class="row"><span class="lab">Invoice No :</span> {{ $invNo }}</div>
                <div class="row" style="margin-top:14px;"><span class="lab">Date :</span> {{ $invDate }}</div>
            </td>
        </tr>
    </table>

    <table class="items">
        <colgroup>
            <col style="width:4%">
            <col style="width:28%">
            <col style="width:9%">
            <col style="width:9%">
            <col style="width:7%">
            <col style="width:9%">
            <col style="width:7%">
            <col style="width:6%">
            <col style="width:9%">
            <col style="width:12%">
        </colgroup>
        <thead>
        <tr>
            <th>SL<br>NO</th>
            <th>PRODUCT NAME</th>
            <th>HSN</th>
            <th>BATCH</th>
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
                $qty = $line ? (float) $line->qty : null;
                $rate = $line ? (float) ($line->unit_p ?: $line->mrp) : null;
                $gross = $line ? (float) ($line->total ?: round(((float) $rate) * ((float) $qty), 2)) : null;
                $taxAmt = $line ? (float) ($line->tax_amt ?? 0) : null;
                $product = $line ? trim(implode(' ', array_filter([
                    $line->medicine?->name,
                    $line->potency?->name,
                    $line->packing?->name,
                ]))) : '';
            @endphp
            <tr>
                <td class="c"><div class="cell">{{ $line ? ($i + 1) : '' }}</div></td>
                <td class="l"><div class="cell">{{ $product !== '' ? strtoupper($product) : '' }}</div></td>
                <td class="c"><div class="cell">{{ $line?->hsn }}</div></td>
                <td class="c"><div class="cell">{{ $line?->batch }}</div></td>
                <td class="n"><div class="cell">{{ $line ? number_format((float) $qty, 2) : '' }}</div></td>
                <td class="n"><div class="cell">{{ $line ? number_format((float) $line->mrp, 2) : '' }}</div></td>
                <td class="n"><div class="cell">{{ $line ? number_format((float) $line->discount_percent, 2) : '' }}</div></td>
                <td class="c"><div class="cell">{{ $line ? number_format((float) $line->tax_percent, 0) : '' }}</div></td>
                <td class="n"><div class="cell">{{ $line ? number_format((float) $taxAmt, 2) : '' }}</div></td>
                <td class="n"><div class="cell">{{ $line ? number_format((float) $gross, 2) : '' }}</div></td>
            </tr>
        @endfor
        </tbody>
    </table>

    @if ($pdfMode)
        <div class="foot-reserve"></div>
    @endif

    <div class="sheet-foot">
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
                            <th>GST 28</th>
                            <th>Total</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td>CGST</td>
                            <td>{{ number_format($taxBuckets['5']['cgst'], 2) }}</td>
                            <td>{{ number_format($taxBuckets['12']['cgst'], 2) }}</td>
                            <td>{{ number_format($taxBuckets['18']['cgst'], 2) }}</td>
                            <td>{{ number_format($taxBuckets['28']['cgst'], 2) }}</td>
                            <td>{{ number_format($cgst, 2) }}</td>
                        </tr>
                        <tr>
                            <td>SGST</td>
                            <td>{{ number_format($taxBuckets['5']['sgst'], 2) }}</td>
                            <td>{{ number_format($taxBuckets['12']['sgst'], 2) }}</td>
                            <td>{{ number_format($taxBuckets['18']['sgst'], 2) }}</td>
                            <td>{{ number_format($taxBuckets['28']['sgst'], 2) }}</td>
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
                        @if ($showExpenseOnPrint)
                            <tr>
                                <td class="lbl">Expense{{ $expenseNote !== '' ? ' ('.$expenseNote.')' : '' }} :</td>
                                <td class="val">{{ number_format($expenseAmt, 2) }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="lbl">Round Off :</td>
                            <td class="val">{{ number_format($roundOff, 2) }}</td>
                        </tr>
                        <tr class="grand">
                            <td class="lbl">Invoice Amount :</td>
                            <td class="val">{{ number_format($invoiceAmount, 2) }}</td>
                        </tr>
                        {{-- Paid / Balance only on the customer payment invoice print. --}}
                        @if (! empty($paymentContext))
                            <tr class="pay-row">
                                <td class="lbl">Invoice Amt Paid :</td>
                                <td class="val">{{ number_format((float) $paymentContext['paid_amount'], 2) }}</td>
                            </tr>
                            <tr class="pay-row balance">
                                <td class="lbl">Balance :</td>
                                <td class="val">{{ number_format((float) $paymentContext['balance'], 2) }}</td>
                            </tr>
                        @endif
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
</div>

@unless ($pdfMode)
<script>
(function () {
    var newInvoiceUrl = @json(parse_url(route($afterPrintCreateRoute), PHP_URL_PATH));
    var leaving = false;
    var sawBeforePrint = false;

    function notifyParentOverlayClosed() {
        try {
            if (window.parent && window.parent !== window) {
                if (typeof window.parent.closePharmacyPrintOverlay === 'function') {
                    window.parent.closePharmacyPrintOverlay();
                    return true;
                }
                window.parent.postMessage({ type: 'pharmacy-print-done' }, '*');
                return true;
            }
        } catch (e) {}
        return false;
    }

    function openNewInvoiceAndCloseWindows() {
        if (leaving) {
            return;
        }
        leaving = true;

        // Inside pay/print overlay: parent closes overlay and opens a new invoice.
        if (notifyParentOverlayClosed()) {
            return;
        }

        try {
            if (window.opener && !window.opener.closed) {
                window.opener.location.href = newInvoiceUrl;
                window.opener.focus();
            }
        } catch (e) {}

        try {
            window.close();
        } catch (e) {}

        window.location.replace(newInvoiceUrl);
    }

    function runPrint() {
        sawBeforePrint = false;
        window.print();
    }

    var printBtn = document.getElementById('print-again-btn');
    if (printBtn) {
        printBtn.addEventListener('click', function () {
            leaving = false;
            runPrint();
        });
    }

    var cancelBtn = document.getElementById('print-cancel-btn');
    if (cancelBtn) {
        cancelBtn.addEventListener('click', function () {
            openNewInvoiceAndCloseWindows();
        });
    }

    window.addEventListener('beforeprint', function () {
        sawBeforePrint = true;
    });

    window.addEventListener('afterprint', function () {
        openNewInvoiceAndCloseWindows();
    });

    // Native browser print preview: auto-open when ?autoprint=1 is present, after
    // the page (including the logo and QR code) has finished loading.
    window.addEventListener('load', function () {
        if (new URLSearchParams(window.location.search).has('autoprint')) {
            runPrint();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            e.preventDefault();
            openNewInvoiceAndCloseWindows();
        }
    });
})();
</script>
@endunless
</body>
</html>
