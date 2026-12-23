@php
    $fy = \App\Models\CustomerInvoice::financialYearLabel(optional($invoice->invoice_date)->toDateString());
    $fyParts = explode('-', $fy);
    $fyShort = isset($fyParts[1]) ? substr($fyParts[0], -2).'-'.$fyParts[1] : $fy;

    $lines = $invoice->lines->values();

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
    if ($showExpenseOnPrint) {
        // If total was stored without expense, still include it on the printed invoice amount.
        $totalWithoutExpense = round($grossAmount + $cgst + $sgst, 2);
        if (abs($invoiceAmount - $totalWithoutExpense) <= 0.05) {
            $invoiceAmount = round($totalWithoutExpense + $expenseAmt, 2);
        }
    }
    $roundOff = round($invoiceAmount - ($grossAmount + $cgst + $sgst + ($showExpenseOnPrint ? $expenseAmt : 0)), 2);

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

    $productName = function ($line): string {
        return trim(implode(' ', array_filter([
            $line->medicine?->name,
            $line->potency?->name,
            $line->packing?->name,
        ])));
    };

    $qrPayload = $invoice->displayNumber().'|'.optional($invoice->invoice_date)->format('Y-m-d').'|'.number_format($invoiceAmount, 2, '.', '');

    $customerName = strtoupper((string) ($invoice->customer?->name ?: 'Walk-in'));
    $customerAddress = strtoupper((string) ($invoice->address ?: ($invoice->customer?->address ?: ($invoice->customer?->place ?: ''))));
    $customerPhone = trim((string) ($invoice->phone_no ?: ($invoice->customer?->phone ?: ($invoice->customer?->mobile ?: ''))));
    $invNo = $invoice->displayNumber();
    $invDate = optional($invoice->invoice_date)->format('d/m/y');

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
    } elseif ((bool) ($invoice->is_b2b_invoice ?? false)) {
        $printDocTitle = 'B2B TAX INVOICE';
        $afterPrintCreateRoute = 'b2b-invoices.create';
    }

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
        /* Pharmacy invoice print — A4 portrait, 187 mm framed sheet, Odoo TAX INVOICE layout. */
        @page { size: A4 portrait; margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body {
            background: #fff;
            color: #000;
            font-family: "Liberation Sans", Arial, sans-serif;
            font-size: 8pt;
            font-weight: 400;
            line-height: 1.15;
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
            width: 187mm;
            margin: 8mm 11mm 0 12mm;
            border: 1px solid #000;
            padding: 0 1mm 1mm;
            background: #fff;
        }

        /* Header: DL numbers, 29 mm round logo, shop block centred in the space
           to the right of the logo. */
        .top-dl {
            display: table;
            width: 100%;
            table-layout: fixed;
            padding-top: 1mm;
            font-size: 8pt;
            font-weight: 700;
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
            display: none;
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
            font-size: 16.5pt;
            font-weight: 900;
            line-height: 1.1;
            text-transform: uppercase;
        }
        .header .line {
            font-size: 9pt;
            font-weight: 700;
            line-height: 1.2;
            text-transform: uppercase;
        }
        .header .line-email { text-transform: none; }
        .header .doc-title {
            font-size: 10pt;
            font-weight: 700;
            text-transform: uppercase;
            margin-top: 0.6mm;
            line-height: 1.2;
        }
        .header .doc-sub {
            font-size: 8pt;
            font-weight: 700;
            text-transform: uppercase;
            line-height: 1.2;
        }
        .rule {
            border: 0;
            border-top: 2px solid #000;
            height: 0;
            margin: 0 -1.3mm;
        }

        /* Party block: 8 pt bold lines on a 4 mm pitch, Invoice No / Date box
           (49 mm) with a vertical divider between label and value. */
        table.party {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }
        table.party td {
            vertical-align: top;
            font-size: 8pt;
            font-weight: 700;
        }
        table.party td.l {
            width: 136mm;
            padding: 1mm 0;
        }
        table.party .p-line { line-height: 4mm; }
        table.party td.r {
            width: 49mm;
            padding: 0.8mm 0 0;
        }
        table.invbox {
            width: 49mm;
            border: 1px solid #000;
            border-collapse: collapse;
            font-size: 8pt;
            font-weight: 700;
        }
        table.invbox td {
            height: 4.8mm;
            padding: 0 1mm;
            vertical-align: middle;
        }
        table.invbox td.lab {
            width: 22mm;
            border-right: 1px solid #000;
        }

        /* Items: 10 fixed columns, 185 mm total. Only vertical dividers, a 2 px
           rule above the header, under the header and at the bottom of the body. */
        table.items {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
        }
        table.items thead { display: table-header-group; }
        table.items th {
            height: 6.4mm;
            font-size: 7pt;
            font-weight: 700;
            text-transform: uppercase;
            text-align: center;
            vertical-align: middle;
            line-height: 1.1;
            padding: 0 0.5mm;
            border-right: 1px solid #000;
            border-bottom: 2px solid #000;
        }
        table.items td {
            height: 4mm;
            font-size: 7.5pt;
            font-weight: 700;
            line-height: 3.4mm;
            vertical-align: top;
            padding: 0.3mm 1.2mm;
            border-right: 1px solid #000;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        table.items th:last-child,
        table.items td:last-child { border-right: 0; }
        table.items td.l { text-align: left; padding-left: 1mm; }
        table.items td.c { text-align: center; }
        table.items td.n { text-align: right; }
        table.items tbody tr { page-break-inside: avoid; }

        /* Footer: bank details, tax table, QR, totals, declaration. */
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
        table.totals tr.grand td.lbl {
            font-size: 9pt;
            font-weight: 700;
        }

        table.bottom-line {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-top: 1mm;
            font-size: 6.5pt;
            font-weight: 400;
        }
        table.bottom-line td { vertical-align: bottom; }
        table.bottom-line td.sign { text-align: right; }
        .generated {
            text-align: center;
            font-size: 6.5pt;
            font-weight: 400;
        }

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
    <button type="button" class="secondary" id="print-cancel-btn">Cancel</button>
    <a class="secondary" href="{{ route('customer-invoices.print', $invoice) }}" style="display:inline-block;padding:6px 12px;background:#0f766e;color:#fff;border-radius:4px;text-decoration:none;font-size:12px;">Open PDF</a>
</div>
@endunless

<div class="page {{ $pageLayoutClass }}">
    <div class="top-dl">
        <span>DLNO:TVM-111350</span>
        <span>TVM-111351 [20C 20D]</span>
    </div>

    <div class="header">
        <img class="logo" src="{{ $logoSrc }}" alt="Logo">
        <div class="hl">
            <h1>TRAVANCORE HOMEO MEDICALS</h1>
            <div class="line">TC 25/1613(1) SS KOVIL ROAD THAMPANOOR</div>
            <div class="line line-email">TRIVANDRUM - 695001, KERALA-32 , EMAIL : travancorehomeo@gmail.com</div>
            <div class="line">PH: 0471-4010102, 2335863</div>
            <div class="line">GSTNO :32AYAPS1856Q1ZY , DLNO:TVM-111350, TVM-111351 [20C 20D]</div>
            <div class="doc-title">{{ $printDocTitle }} ({{ $fyShort }})</div>
            <div class="doc-sub">(Goods and services tax invoice rule)</div>
        </div>
    </div>

    <div class="rule"></div>

    <table class="party">
        <tr>
            <td class="l">
                <div class="p-line">Party : {{ $customerName }}</div>
                @if ($customerAddress !== '')
                    <div class="p-line">Address : {{ $customerAddress }}</div>
                @endif
                @if ($customerPhone !== '')
                    <div class="p-line">Phone : {{ $customerPhone }}</div>
                @endif
            </td>
            <td class="r">
                <table class="invbox">
                    <tr>
                        <td class="lab">Invoice No :</td>
                        <td>{{ $invNo }}</td>
                    </tr>
                    <tr>
                        <td class="lab">Date :</td>
                        <td>{{ $invDate }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="items">
        <colgroup>
            {{-- 185 mm of content: 6 + 58 + 17 + 16 + 10 + 13 + 11 + 11 + 15 + 28 mm --}}
            <col style="width:6mm">
            <col style="width:58mm">
            <col style="width:17mm">
            <col style="width:16mm">
            <col style="width:10mm">
            <col style="width:13mm">
            <col style="width:11mm">
            <col style="width:11mm">
            <col style="width:15mm">
            <col style="width:28mm">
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
        @for ($i = 0; $i < $totalRows; $i++)
            @php
                $line = $lines->get($i);
            @endphp
            <tr>
                <td class="c">{{ $line ? ($i + 1) : '' }}</td>
                <td class="l">{{ $line ? strtoupper($productName($line)) : '' }}</td>
                <td class="c">{{ $line?->hsn }}</td>
                <td class="c">{{ $line?->batch }}</td>
                <td class="n">{{ $line ? number_format((float) $line->qty, 2) : '' }}</td>
                <td class="n">{{ $line ? number_format((float) $line->mrp, 2) : '' }}</td>
                <td class="n">{{ $line ? number_format((float) $line->discount_percent, 2) : '' }}</td>
                <td class="n">{{ $line ? number_format((float) $line->tax_percent, 0) : '' }}</td>
                <td class="n">{{ $line ? number_format((float) ($line->tax_amt ?? 0), 2) : '' }}</td>
                <td class="n">{{ $line ? number_format($lineTaxable($line), 2) : '' }}</td>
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
                        @if ($isInterstate)
                            <tr>
                                <td>IGST</td>
                                <td>{{ number_format(($bucketCgst['5'] ?? 0) + ($bucketSgst['5'] ?? 0), 2) }}</td>
                                <td>{{ number_format(($bucketCgst['12'] ?? 0) + ($bucketSgst['12'] ?? 0), 2) }}</td>
                                <td>{{ number_format(($bucketCgst['18'] ?? 0) + ($bucketSgst['18'] ?? 0), 2) }}</td>
                                <td>{{ number_format($igst, 2) }}</td>
                            </tr>
                        @else
                            <tr>
                                <td>CGST</td>
                                <td>{{ number_format($bucketCgst['5'] ?? 0, 2) }}</td>
                                <td>{{ number_format($bucketCgst['12'] ?? 0, 2) }}</td>
                                <td>{{ number_format($bucketCgst['18'] ?? 0, 2) }}</td>
                                <td>{{ number_format($cgst, 2) }}</td>
                            </tr>
                            <tr>
                                <td>SGST</td>
                                <td>{{ number_format($bucketSgst['5'] ?? 0, 2) }}</td>
                                <td>{{ number_format($bucketSgst['12'] ?? 0, 2) }}</td>
                                <td>{{ number_format($bucketSgst['18'] ?? 0, 2) }}</td>
                                <td>{{ number_format($sgst, 2) }}</td>
                            </tr>
                        @endif
                        </tbody>
                    </table>
                </td>
                <td class="f-mid">
                    <img
                        class="qr"
                        src="{{ route('qr-code.show', ['data' => $qrPayload]) }}"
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
                        @if ($isInterstate)
                            <tr>
                                <td class="lbl">IGST :</td>
                                <td class="val">{{ number_format($igst, 2) }}</td>
                            </tr>
                        @else
                            <tr>
                                <td class="lbl">CGST :</td>
                                <td class="val">{{ number_format($cgst, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="lbl">SGST :</td>
                                <td class="val">{{ number_format($sgst, 2) }}</td>
                            </tr>
                        @endif
                        @if ($showExpenseOnPrint)
                            <tr>
                                <td class="lbl">Expense{{ $expenseNote !== '' ? ' ('.$expenseNote.')' : '' }} :</td>
                                <td class="val">{{ number_format($expenseAmt, 2) }}</td>
                            </tr>
                        @endif
                        @if (! ($invoice->is_credit_note ?? false))
                            <tr>
                                <td class="lbl">Round Off :</td>
                                <td class="val">{{ number_format($roundOff, 2) }}</td>
                            </tr>
                        @endif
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
                <td>Declaration:Certified that the particulars given above are true and correct</td>
                <td class="sign">Authorised Signatory</td>
            </tr>
        </table>
        <div class="generated">This is a Computer Generated Invoice</div>
    </div>
</div>

@unless ($pdfMode)
<script>
(function () {
    var newInvoiceUrl = @json(parse_url(route($afterPrintCreateRoute), PHP_URL_PATH));
    var autoPrintOnLoad = @json(request()->boolean('autoprint'));
    var leftPrintHtml = false;
    var isPayPrint = new URLSearchParams(window.location.search).has('from_pay');
    var isHoldingPrint = @json((bool) ($invoice->is_holding_invoice ?? false));
    var isPackingPrint = @json((bool) ($invoice->is_packing_invoice ?? false));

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
        cancelBtn.addEventListener('click', function (e) {
            // Any overlay (after-pay or F10): Cancel only closes the print preview and
            // stays on the invoice — it must never open / create another invoice.
            if (closeParentOverlayOnly()) {
                e.preventDefault();
                return;
            }
            // Standalone print tab: normal <a href="/…/create">.
        });
    }

    window.addEventListener('beforeprint', function () {
        sawBeforePrint = true;
    });

    window.addEventListener('afterprint', function () {
        // Embedded in the invoice print overlay: after a Pay print, tell the
        // parent to generate the next invoice. For a plain F10 preview, stay
        // open until the user closes it.
        if (window.parent && window.parent !== window) {
            // Customer-invoice Pay: after printing the paid bill, open the next
            // invoice. Holding / packing confirm-save already created the next
            // invoice/slip before printing, so stay on it instead of creating
            // yet another one (which skips the one the user just landed on).
            if (isPayPrint && !isHoldingPrint && !isPackingPrint) {
                try {
                    window.parent.postMessage({ type: 'pharmacy-print-done' }, '*');
                } catch (e) {}
            }
            return;
        }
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
