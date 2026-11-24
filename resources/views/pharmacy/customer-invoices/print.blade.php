@php
    $fy = \App\Models\CustomerInvoice::financialYearLabel(optional($invoice->invoice_date)->toDateString());
    $fyParts = explode('-', $fy);
    $fyShort = isset($fyParts[1]) ? substr($fyParts[0], -2).'-'.$fyParts[1] : $fy;

    $lines = $invoice->lines->values();
    // Sample ledger: blank body rows keep vertical rules to the footer (wkhtmltopdf skips tall empty-cell borders).
    $rowMm = 5.5;
    $fillRows = max(4, (int) round((192.0 - ($lines->count() * $rowMm)) / $rowMm));

    // Per-line taxable value: Qty x MRP x (1 - disc%) - line GST.
    $lineTaxable = function ($line): float {
        $gross = (float) $line->qty * (float) $line->mrp * (1 - (float) $line->discount_percent / 100);

        return round($gross - (float) ($line->tax_amt ?? 0), 2);
    };

    // GST buckets built from the printed GST column, split evenly into CGST/SGST.
    $taxBuckets = ['5' => 0.0, '12' => 0.0, '18' => 0.0];
    foreach ($lines as $line) {
        $rateKey = (string) (int) round((float) $line->tax_percent);
        if (! array_key_exists($rateKey, $taxBuckets)) {
            $taxBuckets[$rateKey] = 0.0;
        }
        $taxBuckets[$rateKey] += (float) ($line->tax_amt ?? 0);
    }

    $bucketCgst = [];
    $bucketSgst = [];
    foreach ($taxBuckets as $rateKey => $bucketTax) {
        $half = round($bucketTax / 2, 2);
        $bucketCgst[$rateKey] = $half;
        $bucketSgst[$rateKey] = round($bucketTax - $half, 2);
    }

    foreach (['5', '12', '18'] as $rateKey) {
        if (! isset($taxBuckets[$rateKey])) {
            $taxBuckets[$rateKey] = 0.0;
            $bucketCgst[$rateKey] = 0.0;
            $bucketSgst[$rateKey] = 0.0;
        }
    }
    $taxBuckets = [
        '5' => ['cgst' => (float) ($bucketCgst['5'] ?? 0.0), 'sgst' => (float) ($bucketSgst['5'] ?? 0.0)],
        '12' => ['cgst' => (float) ($bucketCgst['12'] ?? 0.0), 'sgst' => (float) ($bucketSgst['12'] ?? 0.0)],
        '18' => ['cgst' => (float) ($bucketCgst['18'] ?? 0.0), 'sgst' => (float) ($bucketSgst['18'] ?? 0.0)],
    ];

    $bucketTotal = round(array_sum(array_map(fn ($b) => $b['cgst'] + $b['sgst'], $taxBuckets)), 2);
    $cgst = round(array_sum($bucketCgst), 2);
    $sgst = round(array_sum($bucketSgst), 2);
    if ($bucketTotal <= 0.004 && (float) ($invoice->tax_total ?? 0) > 0.004) {
        // Invoices with no line-level GST still print their stored tax split.
        $storedTax = round((float) $invoice->tax_total, 2);
        $cgst = round($storedTax / 2, 2);
        $sgst = round($storedTax - $cgst, 2);
    }
    $isInterstate = (bool) ($invoice->customer?->is_interstate ?? false);
    $igst = round($cgst + $sgst, 2);

    $grossAmount = round((float) $lines->sum($lineTaxable), 2);
    if ($grossAmount <= 0.004) {
        $grossAmount = round((float) ($invoice->subtotal ?? 0), 2);
    }


    $invoiceAmount = (float) ($invoice->total ?? 0);

    // Number to words: "Three Thousand, Four Hundred Twenty-Nine and Fifty Paise Only".
    $amountWords = (function (float $amount): string {
        $ones = [0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine',
            10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen', 15 => 'Fifteen', 16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen'];
        $tens = [2 => 'Twenty', 3 => 'Thirty', 4 => 'Forty', 5 => 'Fifty', 6 => 'Sixty', 7 => 'Seventy', 8 => 'Eighty', 9 => 'Ninety'];
        $twoDigits = function (int $number) use ($ones, $tens): string {
            if ($number < 20) {
                return $ones[$number];
            }

            return $tens[intdiv($number, 10)].($number % 10 ? '-'.$ones[$number % 10] : '');
        };
        $magnitudeParts = function (int $number) use (&$magnitudeParts, $ones, $twoDigits): array {
            if ($number <= 0) {
                return [];
            }
            $parts = [];
            foreach (['Crore' => 10000000, 'Lakh' => 100000, 'Thousand' => 1000] as $label => $divisor) {
                if ($number >= $divisor) {
                    $count = intdiv($number, $divisor);
                    $number %= $divisor;
                    $parts[] = trim(implode(' ', $magnitudeParts($count)).' '.$label);
                }
            }
            $remainder = [];
            if ($number >= 100) {
                $remainder[] = $ones[intdiv($number, 100)].' Hundred';
                $number %= 100;
            }
            if ($number > 0) {
                $remainder[] = $twoDigits($number);
            }
            if ($remainder !== []) {
                $parts[] = implode(' ', $remainder);
            }

            return $parts;
        };

        $amount = abs($amount);
        $rupees = (int) floor($amount);
        $paise = (int) round(($amount - $rupees) * 100);
        if ($paise >= 100) {
            $rupees++;
            $paise = 0;
        }

        $text = implode(', ', $magnitudeParts($rupees));
        if ($paise > 0) {
            $text = ($text !== '' ? $text.' and ' : '').$twoDigits($paise).' Paise';
        }

        return ($text !== '' ? $text : 'Zero').' Only';
    })($invoiceAmount);

    $expenseNote = trim((string) ($invoice->expense_note ?? ''));
    $expenseAmt = round((float) ($invoice->expense_amt ?? $invoice->expense ?? 0), 2);
    $showExpenseOnPrint = ! (bool) ($invoice->is_credit_note ?? false) && ($expenseAmt > 0.004 || $expenseNote !== '');
    $roundOff = round($invoiceAmount - ($grossAmount + $cgst + $sgst + ($showExpenseOnPrint ? $expenseAmt : 0)), 2);
    $productName = function ($line): string {
        return trim(implode(' ', array_filter([
            $line->medicine?->name,
            $line->potency?->name,
            $line->packing?->name,
        ])));
    };

    $customerName = strtoupper((string) ($invoice->customer?->name ?: 'Walk-in'));
    $customerAddress = strtoupper((string) ($invoice->address ?: ($invoice->customer?->address ?: ($invoice->customer?->place ?: ''))));
    $customerPhone = trim((string) ($invoice->phone_no ?: ($invoice->customer?->phone ?: ($invoice->customer?->mobile ?: ''))));
    $customerGst = trim((string) ($invoice->customer?->gst_no ?: ''));
    $doctorName = trim((string) ($invoice->doctor?->name ?: ''));
    $invNo = $invoice->displayNumber();
    $invDate = optional($invoice->invoice_date)->format('d/m/y');
    $qrPayload = $invoice->displayNumber().'|'.optional($invoice->invoice_date)->format('Y-m-d').'|'.number_format($invoiceAmount, 2, '.', '');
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

    // Data checks only: the printed value is never changed.
    foreach ($lines as $line) {
        $hsn = trim((string) ($line->hsn ?? ''));
        if ($hsn !== '' && ! preg_match('/^\d{8}$/', $hsn)) {
            \Illuminate\Support\Facades\Log::warning('Customer invoice print: HSN is not 8 digits', [
                'customer_invoice_id' => $invoice->id,
                'customer_invoice_line_id' => $line->id,
                'hsn' => $hsn,
            ]);
        }
        if ($hsn !== '' && trim((string) $line->batch) === $hsn) {
            \Illuminate\Support\Facades\Log::warning('Customer invoice print: batch equals HSN', [
                'customer_invoice_id' => $invoice->id,
                'customer_invoice_line_id' => $line->id,
                'batch' => $line->batch,
            ]);
        }
    }

    // Body slots are 4 mm high: 25 slots = 100 mm for a normal invoice. A wrapped
    // second line takes one extra slot. Above 20 lines the body fills the sheet
    // (46 slots, about 281 mm frame) and the footer sits under the last row.
    $itemSlots = 0;
    foreach ($lines as $line) {
        $nameLength = strlen(strtoupper($productName($line)));
        $itemSlots += max(1, (int) ceil($nameLength / 31));
    }
    $isCompactLayout = $lines->count() <= 20;
    $availableSlots = $isCompactLayout ? 25 : 44;
    $fillerRows = max(0, $availableSlots - $itemSlots);
    $totalRows = $lines->count() + $fillerRows;
    $pageLayoutClass = $isCompactLayout ? 'compact' : 'fill';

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
        body { padding: 0; }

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

        /* One 1 px frame: 12 mm from the left edge, 11 mm from the right edge,
           8 mm from the top. 187 mm wide, 1 mm inner padding on both sides. */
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

        /* Header: DL numbers, 29 mm round logo, shop block centred in the space
           to the right of the logo. */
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
        .header .hl { margin-left: 33mm; }
        .header .logo {
            position: absolute;
            left: 2px;
            top: 0;
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: #fff;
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

        /* Party block: 8 pt bold lines on a 4 mm pitch, Invoice No / Date box
           (49 mm) with a vertical divider between label and value. */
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
        table.items thead { display: table-header-group; }
        table.items th {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            border-left: 1px solid #000;
            border-right: none;
            font-size: 14px;
            font-weight: bold;
            text-align: center;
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

        /* Footer: bank details, tax table, QR, totals, declaration. */
        table.foot {
            width: 100%;
            table-layout: fixed;
            border-top: none;
            margin-top: 0;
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
            .no-print { display: none !important; }
            .toolbar { display: none !important; }
            @page { size: A4 portrait; margin: 8mm; }
            html, body {
                width: auto !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
                overflow: visible !important;
            }
            .page {
                width: 100% !important;
                height: 281mm !important;
                min-height: 281mm !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 2mm 2.5mm 2mm !important;
                border: 2px solid #000 !important;
                box-shadow: none !important;
                transform: none !important;
                overflow: visible !important;
                page-break-inside: avoid !important;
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
<body class="{{ $pdfMode ? 'pdf-mode' : '' }}">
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

<div class="page {{ $pageLayoutClass }}">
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
            <div class="doc-title">{{ $printDocTitle }} ({{ $fyShort }})</div>
            <div class="doc-sub">(Goods and services tax invoice rule)</div>
        </div>
    </div>

    <div class="rule"></div>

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
                        {{-- Paid / Balance only on the customer payment invoice print. --}}
                        @if (! empty($paymentContext))
                            <tr>
                                <td class="lbl">Invoice Amt Paid :</td>
                                <td class="val">{{ number_format((float) $paymentContext['paid_amount'], 2) }}</td>
                            </tr>
                            <tr>
                                <td class="lbl">Balance :</td>
                                <td class="val">{{ number_format((float) $paymentContext['balance'], 2) }}</td>
                            </tr>
                        @endif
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
