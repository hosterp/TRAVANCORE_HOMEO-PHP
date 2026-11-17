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
    // Sample ledger: blank body rows keep vertical rules to the footer (wkhtmltopdf skips tall empty-cell borders).
    $rowMm = 5.5;
    $fillRows = max(4, (int) round((192.0 - ($lines->count() * $rowMm)) / $rowMm));

    $customerName = strtoupper((string) ($invoice->customer?->name ?: 'Walk-in'));
    $customerAddress = strtoupper((string) ($invoice->address ?: ($invoice->customer?->address ?: ($invoice->customer?->place ?: ''))));
    $customerGst = (string) ($invoice->customer?->gst_no ?: '');
    $doctorName = trim((string) ($invoice->doctor?->name ?? ''));
    $invNo = $invoice->displayNumber();
    $invDate = optional($invoice->invoice_date)->format('d/m/y');
    // Never fall back expense_note to numeric expense — that printed "Expense (0)" when amt was zero.
    $expenseNote = trim((string) ($invoice->expense_note ?? ''));
    $expenseAmt = round((float) ($invoice->expense_amt ?? $invoice->expense ?? 0), 2);
    $isHoldingPrint = (bool) ($invoice->is_holding_invoice ?? false);
    $showExpenseOnPrint = ! (bool) ($invoice->is_credit_note ?? false) && ($expenseAmt > 0.004 || $expenseNote !== '');
    // Holding print shows Expense Note + Expense Amt as separate totals rows (matches the form).
    $showHoldingExpenseRows = $isHoldingPrint && $showExpenseOnPrint;

    $printDocTitle = 'TAX INVOICE';
    $afterPrintCreateRoute = 'customer-invoices.create';
    if ($isHoldingPrint) {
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
    } elseif ((bool) ($invoice->is_quotation_invoice ?? false)) {
        $printDocTitle = 'QUOTATION';
        $afterPrintCreateRoute = 'quotations.create';
    } elseif ((bool) ($invoice->is_b2b_invoice ?? false)) {
        $printDocTitle = 'B2B TAX INVOICE';
        $afterPrintCreateRoute = 'b2b-invoices.create';
    }
    // Relative path only — absolute APP_URL (127.0.0.1) breaks Cancel when browsing via localhost.
    $newInvoiceUrl = route($afterPrintCreateRoute, absolute: false) ?: '/customer-invoices/create';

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
    <title>{{ $printDocTitle }} {{ $invoice->displayNumber() }}</title>
    <style>
        /* Pharmacy tax/credit-note print — Odoo Arial / Liberation Sans. */
        @page { size: A4 portrait; margin: 5mm; }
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
        .page {
            position: relative;
            width: 200mm;
            height: 287mm;
            min-height: 287mm;
            max-width: 100%;
            margin: 8px auto;
            border: 2px solid #000;
            padding: 2.5mm 3mm 68mm;
            overflow: hidden;
            background: #fff;
        }
        .sheet-foot {
            position: absolute;
            left: 2.5mm;
            right: 2.5mm;
            bottom: 2mm;
            background: #fff;
            z-index: 5;
            border-top: 1px solid #000;
        }

        .top-dl {
            display: table;
            width: 100%;
            table-layout: fixed;
            font-size: 8px;
            font-weight: bold;
            margin-bottom: 1px;
        }
        .top-dl span { display: table-cell; font-weight: bold; }
        .top-dl span:last-child { text-align: right; }

        .header {
            position: relative;
            text-align: center;
            padding-bottom: 2px;
            min-height: 72px;
        }
        .header img {
            position: absolute;
            left: 2px;
            top: 0;
            width: 56px;
            height: 56px;
            border-radius: 50%;
            object-fit: cover;
        }
        .header h1 {
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 0;
            padding: 0 62px;
            line-height: 1.15;
            color: #000;
            text-transform: uppercase;
        }
        .header .line {
            font-size: 10px;
            font-weight: bold;
            line-height: 1.3;
            padding: 0 62px;
            text-transform: uppercase;
        }
        .header .line-email {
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
            margin: 4px 0 0;
            line-height: 1.2;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 5px 0 4px;
        }
        .title strong {
            display: inline-block;
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 1px;
            color: #000;
            letter-spacing: 0;
            text-decoration: none;
        }
        .title span {
            display: block;
            font-size: 10px;
            margin-top: 1px;
            line-height: 1.25;
            font-weight: bold;
            text-transform: none;
        }

        table.party {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 0;
            border-top: none;
            border-bottom: none;
        }
        table.party td {
            vertical-align: middle;
            font-size: 11px;
            font-weight: 400;
            padding: 3px 2px 4px;
            border-bottom: 1px solid #000;
        }
        table.party td.l { width: 62%; }
        table.party td.r { width: 38%; }
        table.party .row {
            margin: 1px 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-weight: bold;
        }
        table.party .lab { font-weight: bold; }
        /* Sample: Invoice No / Date in a crisp 2×2 bordered box. */
        table.party-meta {
            width: 100%;
            max-width: 210px;
            margin-left: auto;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 11px;
            border: 1px solid #000;
        }
        table.party-meta th,
        table.party-meta td {
            border: 1px solid #000;
            padding: 3px 6px;
            text-align: left;
            vertical-align: middle;
            color: #000;
            font-weight: bold;
        }
        table.party-meta th {
            width: 48%;
            white-space: nowrap;
        }

        /* Sample: 11-col black grid — vertical rules only in body (no per-row horizontals).
         * border-separate keeps empty fill-cell verticals visible in HTML print engines. */
        table.items {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            table-layout: fixed;
            border: none;
            empty-cells: show;
            margin: 0;
        }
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
            border-collapse: collapse;
            table-layout: fixed;
            border-top: none;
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

        table.bottom {
            width: 100%;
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
            @page { size: A4 portrait; margin: 6mm; }
            html, body {
                width: auto !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
            }
            .page {
                width: 200mm !important;
                height: 287mm !important;
                min-height: 287mm !important;
                max-width: none !important;
                margin: 0 auto !important;
                border: 2px solid #000 !important;
                padding: 2mm 2.5mm 68mm !important;
                box-shadow: none !important;
                transform: none !important;
                overflow: hidden !important;
            }
            .sheet-foot {
                position: absolute !important;
                left: 2.5mm !important;
                right: 2.5mm !important;
                bottom: 2mm !important;
                background: #fff !important;
                z-index: 5 !important;
                border-top: 1px solid #000 !important;
            }
            table.items th,
            table.items td {
                border-color: #000 !important;
                background-color: #fff !important;
            }
            table.items tbody tr.item td,
            table.items tbody tr.fill td {
                height: 7mm !important;
                border-bottom: none !important;
            }
            table.party-meta,
            table.party-meta th,
            table.party-meta td {
                border-color: #000 !important;
            }
            .header, .title, table.party, table.items, table.foot, table.bottom {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
@unless ($pdfMode)
<div class="toolbar no-print">
    <button type="button" id="print-again-btn">Print</button>
    {{-- Grey Cancel is a plain link to create (no JS). Not the browser print-dialog Cancel. --}}
    <a
        class="secondary"
        id="print-cancel-btn"
        href="{{ $newInvoiceUrl }}"
        data-cancel-action="new-invoice"
        style="display:inline-block;padding:6px 12px;background:#64748b;color:#fff;border-radius:4px;text-decoration:none;font-size:12px;border:1px solid #1e3a5f;"
    >Cancel</a>
    <a class="secondary" href="{{ route('customer-invoices.print', $invoice, absolute: false) }}" style="display:inline-block;padding:6px 12px;background:#0f766e;color:#fff;border-radius:4px;text-decoration:none;font-size:12px;">Open PDF</a>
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
                @if ($customerAddress !== '')
                    <div class="row"><span class="lab">Address :</span> {{ $customerAddress }}</div>
                @endif
                @if ($customerGst !== '')
                    <div class="row"><span class="lab">GST No :</span> {{ $customerGst }}</div>
                @endif
                @if ($doctorName !== '')
                    <div class="row"><span class="lab">Doctor :</span> {{ strtoupper($doctorName) }}</div>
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
                $qty = (float) $line->qty;
                $rate = (float) ($line->unit_p ?: $line->mrp);
                $lineTotal = (float) ($line->total ?: round($rate * $qty, 2));
                $taxAmt = (float) ($line->tax_amt ?? 0);
                // Sample GROSS AMT = taxable value (before tax). Inclusive lines store total with tax.
                $grossAmt = round($lineTotal - $taxAmt, 2);
                $expiry = $line->exp ? $line->exp->format('m/y') : '';
                $product = trim(implode(' ', array_filter([
                    $line->medicine?->name,
                    $line->potency?->name,
                    $line->packing?->name,
                ])));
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
                <td class="n">{{ number_format($grossAmt, 2) }}</td>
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
                        @if ($showHoldingExpenseRows)
                            <tr>
                                <td class="lbl">Expense Note :</td>
                                <td class="val">{{ $expenseNote !== '' ? $expenseNote : '—' }}</td>
                            </tr>
                            <tr>
                                <td class="lbl">Expense Amt :</td>
                                <td class="val">{{ number_format($expenseAmt, 2) }}</td>
                            </tr>
                        @elseif ($showExpenseOnPrint)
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
                    </table>
                </td>
            </tr>
        </table>

        <table class="bottom">
            <tr>
                <td class="left">Declaration:Certified that the particulars given above are true and correct</td>
                <td class="mid">This is a Computer Generated Invoice</td>
                <td class="right">Authorised Signatory</td>
            </tr>
        </table>
    </div>
</div>

@unless ($pdfMode)
<script>
(function () {
    var newInvoiceUrl = @json($newInvoiceUrl, JSON_UNESCAPED_SLASHES);
    var autoPrintOnLoad = @json(request()->boolean('autoprint'));
    var fromPay = @json(request()->boolean('from_pay'));
    var leftPrintHtml = false;

    function parentHas(fnName) {
        try {
            return !!(
                window.parent
                && window.parent !== window
                && typeof window.parent[fnName] === 'function'
            );
        } catch (e) {
            return false;
        }
    }

    function closeParentOverlayOnly() {
        if (parentHas('closePharmacyPrintOverlay')) {
            try {
                window.parent.closePharmacyPrintOverlay();
                return true;
            } catch (e) {}
            try {
                window.parent.postMessage({ type: 'pharmacy-print-close' }, '*');
                return true;
            } catch (e2) {}
        }
        return false;
    }

    // When browser print preview closes, close this HTML (overlay or leave page).
    function closeHtmlAfterPreview() {
        if (leftPrintHtml) {
            return;
        }
        leftPrintHtml = true;

        // Overlay (F10 / after-pay): hide print HTML; form underneath stays.
        if (closeParentOverlayOnly()) {
            return;
        }

        // Standalone print tab: leave for a new invoice.
        try {
            if (window.opener && !window.opener.closed) {
                window.opener.location.href = newInvoiceUrl;
                window.opener.focus();
                window.close();
            }
        } catch (e3) {}
        window.location.replace(newInvoiceUrl);
        window.setTimeout(function () { window.location.href = newInvoiceUrl; }, 200);
    }

    function armPreviewCloseWatchers() {
        window.addEventListener('afterprint', closeHtmlAfterPreview);
        try {
            var mq = window.matchMedia && window.matchMedia('print');
            if (mq) {
                var onChange = function (evt) {
                    var matches = (evt && typeof evt.matches === 'boolean') ? evt.matches : mq.matches;
                    if (!matches) {
                        closeHtmlAfterPreview();
                    }
                };
                if (typeof mq.addEventListener === 'function') {
                    mq.addEventListener('change', onChange);
                } else if (typeof mq.addListener === 'function') {
                    mq.addListener(onChange);
                }
            }
        } catch (e) {}
        // Firefox often skips afterprint when Cancel is used in print preview.
        window.setTimeout(function () {
            window.addEventListener('focus', function () {
                window.setTimeout(closeHtmlAfterPreview, 150);
            }, { once: true });
        }, 500);
    }

    function runPrint() {
        armPreviewCloseWatchers();
        window.print();
    }

    var printBtn = document.getElementById('print-again-btn');
    if (printBtn) {
        printBtn.addEventListener('click', function () {
            runPrint();
        });
    }

    var cancelBtn = document.getElementById('print-cancel-btn');
    if (cancelBtn) {
        cancelBtn.addEventListener('click', function (e) {
            // After-pay overlay: already on a new invoice — only close print HTML.
            if (fromPay && closeParentOverlayOnly()) {
                e.preventDefault();
                return;
            }
            // F10 overlay: Cancel opens a new invoice.
            if (parentHas('closePharmacyPrintOverlayAndOpenNew')) {
                e.preventDefault();
                try {
                    window.parent.closePharmacyPrintOverlayAndOpenNew();
                    return;
                } catch (err) {}
            }
            // Standalone: normal <a href="/…/create">.
        });
    }

    if (autoPrintOnLoad) {
        window.addEventListener('load', function () {
            window.setTimeout(runPrint, 250);
        });
    } else {
        // Still close overlay HTML if parent triggers print and preview is dismissed.
        window.addEventListener('afterprint', closeHtmlAfterPreview);
    }
})();
</script>
@endunless
</body>
</html>
