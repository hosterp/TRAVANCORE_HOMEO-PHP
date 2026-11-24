@php
    $pdfMode = $pdfMode ?? false;
    $qtyTotal = collect($rows)->sum('qty');
    $balanceTotal = collect($rows)->sum('balance');
    $amountTotal = collect($rows)->sum('total');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    @include('pharmacy.partials.print-odoo-font')
    <meta charset="utf-8">
    <title>Sales Report</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 8mm;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
        }
        body {
            font-family: Arial, "Liberation Sans", "Nimbus Sans", "DejaVu Sans", Helvetica, sans-serif;
            font-size: 10pt;
            color: #111;
            background: #fff;
            padding: {{ $pdfMode ? '0' : '1.25rem' }};
        }
        .toolbar {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        .toolbar a {
            display: inline-block;
            padding: 0.4rem 0.75rem;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #0f172a;
            text-decoration: none;
        }
        .report-title {
            text-align: center;
            font-size: 18pt;
            font-weight: 700;
            margin: 0 0 2mm;
        }
        .report-company {
            text-align: center;
            font-size: 11pt;
            font-weight: 700;
            margin: 0 0 1mm;
        }
        .report-range {
            text-align: center;
            font-size: 10pt;
            margin: 0 0 5mm;
        }
        table.sales-detail {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 0.6pt solid #999;
        }
        table.sales-detail th,
        table.sales-detail td {
            border: 0.4pt solid #bbb;
            padding: 1.8mm 1.6mm;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: anywhere;
            font-size: 9pt;
            line-height: 1.3;
        }
        table.sales-detail th {
            background: #e9e9e9;
            font-weight: 700;
            text-align: left;
        }
        table.sales-detail .num {
            text-align: right;
            white-space: nowrap;
        }
        table.sales-detail tfoot td {
            font-weight: 700;
            background: #fafafa;
        }
        col.c-partner { width: 22%; }
        col.c-date { width: 10%; }
        col.c-number { width: 14%; }
        col.c-qty { width: 7%; }
        col.c-balance { width: 10%; }
        col.c-total { width: 10%; }
        col.c-mode { width: 8%; }
        col.c-resp { width: 12%; }
        col.c-due { width: 7%; }
        @media print {
            .toolbar { display: none !important; }
            body { padding: 0 !important; }
        }
    </style>
</head>
<body>
@unless ($pdfMode)
    <div class="toolbar">
        <a href="{{ route('reports.sales.pdf', request()->except(['html', 'noprint'])) }}" target="_blank" rel="noopener">Print</a>
        <a href="{{ route('reports.sales', request()->except(['html', 'noprint'])) }}">Back</a>
    </div>
@endunless

<div class="report-company">TRAVANCORE HOMEO MEDICALS</div>
<h1 class="report-title">Sales Report</h1>
<p class="report-range">{{ $dateRangeLabel }}</p>

<table class="sales-detail">
    <colgroup>
        <col class="c-partner">
        <col class="c-date">
        <col class="c-number">
        <col class="c-qty">
        <col class="c-balance">
        <col class="c-total">
        <col class="c-mode">
        <col class="c-resp">
        <col class="c-due">
    </colgroup>
    <thead>
    <tr>
        <th>Partner</th>
        <th>Invoice Date</th>
        <th>Number</th>
        <th class="num">Qty</th>
        <th class="num">Balance</th>
        <th class="num">Total</th>
        <th>Pay Mode</th>
        <th>Responsible Person</th>
        <th>Due Days</th>
    </tr>
    </thead>
    <tbody>
    @forelse ($rows as $row)
        <tr>
            <td>{{ $row['partner'] }}</td>
            <td>{{ $row['invoice_date'] }}</td>
            <td>{{ $row['number'] }}</td>
            <td class="num">{{ number_format((float) $row['qty'], 2) }}</td>
            <td class="num">{{ number_format((float) $row['balance'], 2) }}</td>
            <td class="num">{{ number_format((float) $row['total'], 2) }}</td>
            <td>{{ $row['pay_mode'] }}</td>
            <td>{{ $row['responsible'] }}</td>
            <td>{{ $row['due_days'] }}</td>
        </tr>
    @empty
        <tr>
            <td colspan="9" style="text-align:center;padding:1rem;">No invoices match the selected filters.</td>
        </tr>
    @endforelse
    </tbody>
    @if ($rows->isNotEmpty())
        <tfoot>
        <tr>
            <td colspan="3" class="num">TOTAL</td>
            <td class="num">{{ number_format((float) $qtyTotal, 2) }}</td>
            <td class="num">{{ number_format((float) $balanceTotal, 2) }}</td>
            <td class="num">{{ number_format((float) $amountTotal, 2) }}</td>
            <td colspan="3"></td>
        </tr>
        </tfoot>
    @endif
</table>
</body>
</html>
