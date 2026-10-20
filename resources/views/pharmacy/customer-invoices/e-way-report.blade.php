@php
    $pdfMode = $pdfMode ?? false;
    $billNo = $invoice->displayNumber();
    $customerName = $invoice->customer?->name ?? '';
    $deliveryAddress = $invoice->address ?? '';
    $rows = $rows ?? collect();
    $totalTaxAmt = (float) ($totalTaxAmt ?? 0);
    $totalAmount = (float) ($totalAmount ?? 0);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>E-Way Report - {{ $billNo }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: 11pt;
            color: #111;
            background: #fff;
            padding: {{ $pdfMode ? '0' : '1rem' }};
        }
        .toolbar {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        .toolbar a, .toolbar button {
            display: inline-block;
            padding: 0.4rem 0.75rem;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #0f172a;
            text-decoration: none;
            font: inherit;
            cursor: pointer;
        }
        .report-title {
            text-align: center;
            font-size: 16pt;
            font-weight: 700;
            margin: 0 0 8mm;
            letter-spacing: 0.02em;
            text-transform: uppercase;
        }
        .meta {
            width: 100%;
            border-collapse: collapse;
            margin: 0 0 6mm;
            font-size: 11pt;
        }
        .meta td {
            vertical-align: top;
            padding: 0;
        }
        .meta .label {
            font-weight: 700;
        }
        .meta .right {
            text-align: right;
        }
        table.eway {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.eway th,
        table.eway td {
            border: 0.6pt solid #222;
            padding: 2.2mm 2mm;
            vertical-align: middle;
            font-size: 10.5pt;
            line-height: 1.3;
        }
        table.eway th {
            background: #e5e7eb;
            font-weight: 700;
            text-align: left;
        }
        table.eway td.num,
        table.eway th.num {
            text-align: right;
            white-space: nowrap;
        }
        table.eway td.center,
        table.eway th.center {
            text-align: center;
            white-space: nowrap;
        }
        table.eway td.empty {
            text-align: center;
            padding: 8mm 2mm;
            color: #334155;
        }
        table.eway tfoot td {
            font-weight: 700;
            background: #f8fafc;
        }
        col.c-hsn { width: 46%; }
        col.c-qty { width: 12%; }
        col.c-tax { width: 12%; }
        col.c-taxamt { width: 15%; }
        col.c-total { width: 15%; }
        @media print {
            .toolbar { display: none !important; }
            body { padding: 0 !important; }
        }
    </style>
</head>
<body>
@unless ($pdfMode)
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print</button>
        <a href="{{ route('customer-invoices.e-way-report', $invoice) }}">Open PDF</a>
        <a href="{{ route('customer-invoices.edit', $invoice) }}">Back</a>
    </div>
@endunless

    <h1 class="report-title">HSN TAX REPORT OF BILL {{ $billNo }}</h1>

    <table class="meta">
        <tr>
            <td><span class="label">Customer Name:</span> {{ $customerName }}</td>
            <td class="right"><span class="label">Delivery Address:</span> {{ $deliveryAddress }}</td>
        </tr>
    </table>

    <table class="eway">
        <colgroup>
            <col class="c-hsn">
            <col class="c-qty">
            <col class="c-tax">
            <col class="c-taxamt">
            <col class="c-total">
        </colgroup>
        <thead>
        <tr>
            <th>HSN</th>
            <th class="center">Qty</th>
            <th class="center">Tax</th>
            <th class="num">TaxAmt</th>
            <th class="num">Total</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($rows as $row)
            <tr>
                <td>{{ $row['hsn'] }}</td>
                <td class="center">{{ number_format((float) $row['qty'], 1, '.', '') }}</td>
                <td class="center">{{ number_format((float) $row['tax'], 1, '.', '') }}</td>
                <td class="num">{{ number_format((float) $row['tax_amt'], 1, '.', '') }}</td>
                <td class="num">{{ number_format((float) $row['total'], 1, '.', '') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="empty">No invoice lines found.</td>
            </tr>
        @endforelse
        </tbody>
        <tfoot>
        <tr>
            <td colspan="3">TOTAL BILL AMOUNT</td>
            <td class="num">{{ number_format($totalTaxAmt, 1, '.', '') }}</td>
            <td class="num">{{ number_format($totalAmount, 1, '.', '') }}</td>
        </tr>
        </tfoot>
    </table>
</body>
</html>
