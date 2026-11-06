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

    // Narration rows: paid/selected lines when present; otherwise all customer bills.
    $paidLines = $payment->lines
        ->filter(fn ($line) => (bool) $line->selected && (float) $line->amount_to_pay > 0.004)
        ->values();
    $lines = $paidLines->isNotEmpty() ? $paidLines : $payment->lines->values();

    // Grand Total = full customer bill total on this payment (all line totals).
    $grandTotal = round((float) $payment->lines->sum('total'), 2);
    if ($grandTotal <= 0) {
        $grandTotal = $receivedAmount;
    }

    $balanceTotal = round((float) $payment->lines->sum(
        fn ($line) => (float) ($line->selected ? $line->balance_after : $line->balance_due)
    ), 2);
    if ($payment->lines->isEmpty()) {
        $balanceTotal = max(0, round($grandTotal - $receivedAmount, 2));
    }

    $logoPath = public_path('images/login/athurasramam-logo.jpg');
    $logoSrc = asset('images/login/athurasramam-logo.jpg');
    if (is_file($logoPath)) {
        $logoSrc = 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents($logoPath));
    }

    $pdfMode = $pdfMode ?? false;
    $minRows = max(6, $lines->count());
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Payment Receipt - {{ str_replace('/', '_', $receiptNo) }}</title>
    <style>
        @page { size: A4 portrait; margin: 8mm; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body {
            background: #fff;
            color: #000;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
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

        .page {
            width: 100%;
            max-width: 210mm;
            margin: 0 auto;
            padding: 2mm;
        }

        .top-dl {
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            font-weight: 700;
            margin-bottom: 2px;
            padding: 0 2px;
        }

        .header-box {
            border: 1.5px solid #000;
            padding: 6px 8px 8px;
            position: relative;
            text-align: center;
            min-height: 110px;
        }
        .header-box img {
            position: absolute;
            left: 10px;
            top: 8px;
            width: 72px;
            height: 72px;
            border-radius: 50%;
            object-fit: cover;
        }
        .header-box h1 {
            font-size: 22px;
            font-weight: 700;
            letter-spacing: 0.4px;
            padding: 0 80px;
            line-height: 1.15;
            text-transform: uppercase;
        }
        .header-box .line {
            font-size: 11px;
            line-height: 1.35;
            padding: 0 80px;
            text-transform: uppercase;
        }
        .header-box .gst {
            font-size: 11px;
            font-weight: 700;
            padding: 0 70px;
            text-transform: uppercase;
            margin-top: 1px;
        }
        .header-box .doc-title {
            margin-top: 8px;
            font-size: 15px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .header-box .doc-sub {
            font-size: 11px;
            margin-top: 1px;
        }

        .meta-row {
            display: flex;
            justify-content: flex-end;
            margin: 8px 0 10px;
        }
        table.meta-box {
            border-collapse: collapse;
            width: 240px;
            font-size: 12px;
        }
        table.meta-box td {
            border: 1px solid #000;
            padding: 4px 8px;
        }
        table.meta-box td.lab {
            font-weight: 700;
            width: 42%;
            white-space: nowrap;
        }

        .thanks {
            font-size: 13px;
            font-weight: 700;
            line-height: 1.45;
            margin: 0 0 12px;
        }

        table.lines {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.lines th {
            border: 1px solid #000;
            background: #e8e8e8 !important;
            font-size: 12px;
            font-weight: 700;
            text-align: center;
            padding: 6px 4px;
            text-transform: uppercase;
        }
        table.lines td {
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            border-bottom: 1px solid #000;
            font-size: 12px;
            padding: 5px 6px;
            vertical-align: middle;
            height: 22px;
        }
        table.lines tbody tr:first-child td { border-top: none; }
        table.lines .n { text-align: right; font-variant-numeric: tabular-nums; }
        table.lines .c { text-align: center; }
        table.lines .l { text-align: left; }

        .totals {
            width: 280px;
            margin: 14px 0 0 auto;
            font-size: 13px;
        }
        .totals .row {
            display: flex;
            justify-content: space-between;
            gap: 24px;
            margin: 4px 0;
        }
        .totals .lab { font-weight: 700; }
        .totals .val {
            font-weight: 700;
            min-width: 90px;
            text-align: right;
            font-variant-numeric: tabular-nums;
        }

        @media print {
            .no-print { display: none !important; }
            .page { max-width: none; padding: 0; }
        }
    </style>
</head>
<body>
@unless ($pdfMode)
<div class="toolbar no-print">
    <button type="button" onclick="window.print()">Print</button>
    <a class="toolbar-pdf" href="{{ route('partner-payments.print', $payment) }}">Open PDF</a>
    <button type="button" class="secondary" onclick="if (window.opener) { window.close(); } else { window.location.href='{{ route('partner-payments.show', $payment) }}'; }">Back</button>
</div>
@endunless

<div class="page">
    <div class="top-dl">
        <div>DLNO:4-01/20 C/2007/ADC-SZ</div>
        <div>4-02/20 D/2007/ADC-SZ</div>
    </div>

    <div class="header-box">
        <img src="{{ $logoSrc }}" alt="Logo">
        <h1>ATHURASRAMAM HOMOEO MEDICALS</h1>
        <div class="line">SACHIVOTHAMAPURAM PO ,KERALA-32</div>
        <div class="line">KOTTAYAM - 686532 , EMAIL : athurasramammedicals@gmail.com</div>
        <div class="line">MOB : 9446201433,9446570243,8086304533</div>
        <div class="gst">GSTNO : 32AGKPJ1493Q1ZX , DLNO: 4-01/20 C/2007/ADC-SZ 4-02/20 D/2007/ADC-SZ</div>
        <div class="doc-title">PAYMENT RECEIPT ({{ $fyShort }})</div>
        <div class="doc-sub">(Goods and services tax invoice rule)</div>
    </div>

    <div class="meta-row">
        <table class="meta-box">
            <tr>
                <td class="lab">Receipt No :</td>
                <td>{{ $receiptNo }}</td>
            </tr>
            <tr>
                <td class="lab">Date :</td>
                <td>{{ $receiptDateShort }}</td>
            </tr>
        </table>
    </div>

    <p class="thanks">
        Received with thanks from {{ $customerName }} Sum of Rs {{ number_format($receivedAmount, 1, '.', '') }}
        Receipt No: {{ $receiptNo }} Dated {{ $receiptDateLong }} with payment mode {{ $paymentMode }}
    </p>

    <table class="lines">
        <colgroup>
            <col style="width:46%">
            <col style="width:18%">
            <col style="width:18%">
            <col style="width:18%">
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
            @php $line = $lines->get($i); @endphp
            <tr>
                @if ($line)
                    <td class="l">{{ $line->invoice_number ?: ($line->invoice?->displayNumber() ?? '—') }}</td>
                    <td class="n">{{ number_format((float) $line->total, 2) }}</td>
                    <td class="n">{{ number_format((float) $line->amount_to_pay, 2) }}</td>
                    <td class="n">{{ number_format((float) $line->balance_after, 2) }}</td>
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

    <div class="totals">
        <div class="row">
            <span class="lab">Grand Total</span>
            <span class="val">{{ number_format($grandTotal, 2) }}</span>
        </div>
        <div class="row">
            <span class="lab">Balance</span>
            <span class="val">{{ number_format($balanceTotal, 2) }}</span>
        </div>
    </div>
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
