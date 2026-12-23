@php
    $fy = \App\Models\CustomerInvoice::financialYearLabel(optional($payment->date)->toDateString());
    $fyParts = explode('-', $fy);
    $fyShort = isset($fyParts[1])
        ? substr($fyParts[0], -2).'-'.$fyParts[1]
        : $fy;

    $customerName = trim(($payment->customer?->name ?? '—').($payment->customer?->place ? ', '.$payment->customer->place : ''));
    $receiptNo = $payment->name ?? ('PAY/'.str_pad((string) $payment->id, 4, '0', STR_PAD_LEFT));
    $receiptDateShort = optional($payment->date)->format('d/m/y') ?: '—';
    $receiptDateLong = optional($payment->date)->format('d/m/Y') ?: '—';
    $paymentMode = ucfirst((string) ($payment->payment_mode ?? 'cash'));
    $receivedAmount = round((float) $payment->received_amount, 2);

    // Show every bill on the payment so the table matches Grand Total / Balance.
    $lines = $payment->lines->values();

    // Grand Total = full customer bill total on this payment (all line totals).
    $grandTotal = round((float) $lines->sum('total'), 2);
    if ($grandTotal <= 0) {
        $grandTotal = $receivedAmount;
    }

    $balanceTotal = round((float) $lines->sum(
        fn ($line) => (float) ($line->selected ? $line->balance_after : $line->balance_due)
    ), 2);
    if ($lines->isEmpty()) {
        $balanceTotal = max(0, round($grandTotal - $receivedAmount, 2));
    }

    $logoPath = public_path('images/login/athurasramam-logo.jpg');
    $logoSrc = asset('images/login/athurasramam-logo.jpg');
    if (is_file($logoPath)) {
        $logoSrc = 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents($logoPath));
    }

    $pdfMode = $pdfMode ?? false;
    // One trailing blank row like Odoo; do not pad with many empty lines.
    $minRows = max($lines->count() + 1, 2);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    @include('pharmacy.partials.print-odoo-font')
    <meta charset="utf-8">
    <title>Payment Receipt - {{ str_replace('/', '_', $receiptNo) }}</title>
    <style>
        /* Payment receipt print — A4 portrait, 187 mm framed sheet, Odoo TAX INVOICE layout. */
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
        .toolbar a, .toolbar button {
            border: 1px solid #1e3a5f;
            background: #1d4ed8;
            color: #fff;
            padding: 6px 12px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 12px;
            cursor: pointer;
            font-family: inherit;
        }
        .toolbar a.secondary,
        .toolbar button.secondary { background: #64748b; }
        .toolbar a.toolbar-pdf { background: #0f766e; }

        /* One 1 px frame: 12 mm from the left edge, 11 mm from the right edge,
           8 mm from the top. 187 mm wide, 1 mm inner padding on both sides. */
        .page {
            width: 187mm;
            margin: 8mm 11mm 0 12mm;
            border: 1px solid #000;
            padding: 0 1mm 1mm;
            background: #fff;
        }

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

        .thanks {
            font-size: 8pt;
            font-weight: 700;
            line-height: 4mm;
            padding: 0 0 1mm;
        }

        /* Narration: 4 fixed columns, 185 mm total. Only vertical dividers, a 2 px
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

        table.totals {
            width: 61mm;
            margin: 1mm 0 0 auto;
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
            .toolbar { display: none !important; }
            @page { size: A4 portrait; margin: 0; }
            html, body {
                width: auto !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
            }
            .page {
                box-shadow: none !important;
                transform: none !important;
            }
        }
    </style>
</head>
<body class="{{ $pdfMode ? 'pdf-mode' : '' }}">
@unless ($pdfMode)
<div class="toolbar no-print">
    <button type="button" onclick="window.print()">Print</button>
    <a class="toolbar-pdf" href="{{ route('partner-payments.print', $payment) }}">Open PDF</a>
    <button type="button" class="secondary" onclick="if (window.opener) { window.close(); } else { window.location.href='{{ route('partner-payments.show', $payment) }}'; }">Back</button>
</div>
@endunless

<div class="page">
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
            <div class="doc-title">PAYMENT RECEIPT ({{ $fyShort }})</div>
            <div class="doc-sub">(Goods and services tax invoice rule)</div>
        </div>
    </div>

    <div class="rule"></div>

    <table class="party">
        <tr>
            <td class="l">
                <div class="p-line">Party : {{ $customerName }}</div>
                <div class="p-line">Payment Mode : {{ $paymentMode }}</div>
            </td>
            <td class="r">
                <table class="invbox">
                    <tr>
                        <td class="lab">Receipt No :</td>
                        <td>{{ $receiptNo }}</td>
                    </tr>
                    <tr>
                        <td class="lab">Date :</td>
                        <td>{{ $receiptDateShort }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <p class="thanks">
        Received with thanks from {{ $customerName }} Sum of Rs {{ number_format($receivedAmount, 1, '.', '') }}
        Receipt No: {{ $receiptNo }} Dated {{ $receiptDateLong }} with payment mode {{ $paymentMode }}
    </p>

    <table class="items">
        <colgroup>
            {{-- 185 mm of content: 89 + 32 + 32 + 32 mm --}}
            <col style="width:89mm">
            <col style="width:32mm">
            <col style="width:32mm">
            <col style="width:32mm">
        </colgroup>
        <thead>
        <tr>
            <th>Narration</th>
            <th>Bill Amount</th>
            <th>Amount Paid</th>
            <th>Balance</th>
        </tr>
        </thead>
        <tbody>
        @for ($i = 0; $i < $minRows; $i++)
            @php
                $line = $lines->get($i);
                $lineBalance = $line
                    ? (float) ($line->selected ? $line->balance_after : $line->balance_due)
                    : 0;
            @endphp
            <tr>
                @if ($line)
                    <td class="l">{{ $line->invoice_number ?: ($line->invoice?->displayNumber() ?? '—') }}</td>
                    <td class="n">{{ number_format((float) $line->total, 2) }}</td>
                    <td class="n">{{ number_format((float) $line->amount_to_pay, 2) }}</td>
                    <td class="n">{{ number_format($lineBalance, 2) }}</td>
                @else
                    <td class="l">&nbsp;</td>
                    <td class="n">&nbsp;</td>
                    <td class="n">&nbsp;</td>
                    <td class="n">&nbsp;</td>
                @endif
            </tr>
        @endfor
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td class="lbl">Grand Total :</td>
            <td class="val">{{ number_format($grandTotal, 2) }}</td>
        </tr>
        <tr class="grand">
            <td class="lbl">Balance :</td>
            <td class="val">{{ number_format($balanceTotal, 2) }}</td>
        </tr>
    </table>

    <table class="bottom-line">
        <tr>
            <td></td>
            <td class="sign">Authorised Signatory</td>
        </tr>
    </table>
    <div class="generated">This is a Computer Generated Receipt</div>
</div>

@unless ($pdfMode)
<script>
window.addEventListener('load', function () {
    if (new URLSearchParams(window.location.search).has('autoprint')) {
        window.print();
    }
});
</script>
@endunless
</body>
</html>
