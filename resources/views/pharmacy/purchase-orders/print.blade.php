@php
    $orderDate = optional($purchaseOrder->date_from)->toDateString()
        ?: optional($purchaseOrder->created_at)->toDateString()
        ?: now()->toDateString();
    $fy = \App\Models\SupplierInvoice::financialYearLabel($orderDate);
    $fyParts = explode('-', $fy);
    $fyShort = isset($fyParts[1]) ? substr($fyParts[0], -2).'-'.$fyParts[1] : $fy;

    $lines = $purchaseOrder->lines->values();
    $totalBodyRows = max(12, $lines->count() + 3);
    $supplierName = (string) ($purchaseOrder->supplier?->name ?: '—');
    $orderNo = (string) ($purchaseOrder->name ?: '—');
    $orderDateLabel = \Illuminate\Support\Carbon::parse($orderDate)->format('d/m/y');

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
    <title>Purchase Order Report - {{ str_replace('/', '_', $orderNo) }}</title>
    <style>
        @page { size: A4 portrait; margin: 5mm; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body {
            background: #fff;
            color: #000;
            font-family: Arial, "Liberation Sans", "Nimbus Sans", "DejaVu Sans", Helvetica, sans-serif;
            font-weight: 400;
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
            font-family: inherit;
        }
        .toolbar a.secondary { background: #64748b; }

        .page {
            position: relative;
            width: 200mm;
            height: 287mm;
            min-height: 287mm;
            max-width: 100%;
            margin: 8px auto;
            padding: 2mm 3mm 55mm;
            background: #fff;
            overflow: hidden;
        }
        .sheet-foot {
            position: absolute;
            left: 3mm;
            right: 3mm;
            bottom: 4mm;
        }

        .top-dl {
            display: table;
            width: 100%;
            table-layout: fixed;
            font-size: 9px;
            font-weight: bold;
            margin-bottom: 2px;
        }
        .top-dl span { display: table-cell; font-weight: bold; }
        .top-dl span:last-child { text-align: right; }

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
            margin: 4px 0 10px;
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

        .meta-wrap {
            width: 100%;
            margin-bottom: 10px;
            overflow: hidden;
        }
        .meta-box {
            float: right;
            width: 42%;
            border-collapse: collapse;
            font-size: 11px;
        }
        .meta-box td {
            border: 1px solid #000;
            padding: 4px 8px;
            vertical-align: middle;
        }
        .meta-box td.k {
            width: 36%;
            font-weight: 700;
            white-space: nowrap;
        }

        .supplier {
            clear: both;
            font-size: 12px;
            margin: 4px 0 10px;
        }
        .supplier .lab { font-weight: 700; }

        table.items {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.items th {
            border: 1px solid #000;
            font-size: 11px;
            font-weight: 700;
            text-align: center;
            padding: 5px 4px;
            vertical-align: middle;
            background-color: #fff !important;
        }
        table.items td {
            border: 1px solid #000;
            font-size: 11px;
            padding: 3px 6px;
            height: 20px;
            vertical-align: middle;
        }
        table.items td.c { text-align: center; }
        table.items td.l { text-align: left; }
        table.items td.n { text-align: right; font-variant-numeric: tabular-nums; }

        .bank {
            font-size: 11px;
        }
        .bank-h {
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .bank p { line-height: 1.45; }

        @media print {
            .toolbar { display: none !important; }
            .page {
                width: 100%;
                height: auto;
                min-height: 0;
                margin: 0;
                padding: 0 0 45mm;
            }
            .sheet-foot {
                left: 0;
                right: 0;
                bottom: 0;
            }
        }
    </style>
</head>
<body>
@unless ($pdfMode)
<div class="toolbar no-print">
    <a href="{{ route('purchase-orders.print-pdf', $purchaseOrder) }}">Open PDF</a>
    <a class="secondary" href="{{ route('purchase-orders.show', $purchaseOrder) }}">Back</a>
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
        <div class="line">KOTTAYAM - 686532 , EMAIL : athurasramammedicals@gmail.com</div>
        <div class="line">MOB : 9446201433,9446570243,8086304533</div>
        <div class="gst">GSTNO :32AGKPJ1493Q1ZX , DLNO:4-01/20 C/2007/ADC-SZ 4-02/20 D/2007/ADC-SZ</div>
    </div>

    <div class="title">
        <strong>PURCHASE ORDER ({{ $fyShort }})</strong>
        <span>(Goods and services tax invoice rule)</span>
    </div>

    <div class="meta-wrap">
        <table class="meta-box">
            <tr>
                <td class="k">Order No :</td>
                <td>{{ $orderNo }}</td>
            </tr>
            <tr>
                <td class="k">Date :</td>
                <td>{{ $orderDateLabel }}</td>
            </tr>
        </table>
    </div>

    <div class="supplier">
        <span class="lab">Supplier:</span> {{ $supplierName }}
    </div>

    <table class="items">
        <colgroup>
            <col style="width:8%">
            <col style="width:40%">
            <col style="width:18%">
            <col style="width:16%">
            <col style="width:18%">
        </colgroup>
        <thead>
        <tr>
            <th>SL<br>No</th>
            <th>Medicine</th>
            <th>Packing</th>
            <th>Potency</th>
            <th>New Order</th>
        </tr>
        </thead>
        <tbody>
        @for ($i = 0; $i < $totalBodyRows; $i++)
            @php $line = $lines->get($i); @endphp
            <tr>
                <td class="c">{{ $line ? ($i + 1) : '' }}</td>
                <td class="l">{{ $line ? strtoupper((string) ($line->medicine?->name ?: '')) : '' }}</td>
                <td class="c">{{ $line ? strtoupper((string) ($line->packing?->name ?: '')) : '' }}</td>
                <td class="c">{{ $line ? strtoupper((string) ($line->potency?->name ?: '')) : '' }}</td>
                <td class="n">{{ $line ? number_format((float) $line->qty, 2) : '' }}</td>
            </tr>
        @endfor
        </tbody>
    </table>

    <div class="sheet-foot">
        <div class="bank">
            <div class="bank-h">BANK DETAILS</div>
            <p>Federal Bank 19520200000244 IFSC FDRL0001952</p>
            <p>HDFC 14988620000025 IFSC HDFC0001498</p>
            <p>FEDERAL BANK 19520100030820 IFSC FDRL0001952</p>
            <p>Google Pay No: 8086304533</p>
        </div>
    </div>
</div>
</body>
</html>
