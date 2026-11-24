@php
    $f = $filters ?? [];
    $pdfMode = $pdfMode ?? false;
    $fromLabel = ! empty($f['date_from'])
        ? \Carbon\Carbon::parse($f['date_from'])->format('d/m/Y')
        : '—';
    $toLabel = ! empty($f['date_to'])
        ? \Carbon\Carbon::parse($f['date_to'])->format('d/m/Y')
        : '—';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    @include('pharmacy.partials.print-odoo-font')
    <meta charset="utf-8">
    <title>Purchase Report</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
        }
        body {
            font-family: Arial, "Liberation Sans", "Nimbus Sans", "DejaVu Sans", Helvetica, sans-serif;
            font-size: 9pt;
            color: #111;
            background: #fff;
            padding: {{ $pdfMode ? '0' : '1.25rem' }};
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
            font-size: 20pt;
            font-weight: 700;
            color: #1a4d6e;
            margin: 0 0 2mm;
        }
        .report-range {
            text-align: center;
            font-size: 11pt;
            font-weight: 600;
            margin: 0 0 6mm;
        }
        table.pr-detail {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 0.6pt solid #999;
        }
        table.pr-detail th,
        table.pr-detail td {
            border: 0.4pt solid #c5c5c5;
            padding: 1.8mm 1.4mm;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: anywhere;
            font-size: 8.5pt;
            line-height: 1.25;
        }
        table.pr-detail th {
            background: #1a4d6e;
            color: #fff;
            font-weight: 700;
            text-align: left;
            white-space: nowrap;
        }
        table.pr-detail tbody tr:nth-child(even) {
            background: #f3f4f6;
        }
        table.pr-detail td.num,
        table.pr-detail th.num {
            text-align: right;
            white-space: nowrap;
        }
        table.pr-detail td.center,
        table.pr-detail th.center {
            text-align: center;
            white-space: nowrap;
        }
        col.c-sl { width: 6%; }
        col.c-date { width: 9%; }
        col.c-bill { width: 12%; }
        col.c-type { width: 12%; }
        col.c-product { width: 18%; }
        col.c-batch { width: 12%; }
        col.c-expiry { width: 10%; }
        col.c-rack { width: 9%; }
        col.c-qty { width: 12%; }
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
        <a href="{{ route('reports.purchase.print', request()->except(['html', 'noprint'])) }}">Open PDF</a>
        <a href="{{ route('reports.purchase.excel', request()->except(['html', 'noprint'])) }}">Excel</a>
        <a href="{{ route('reports.purchase', request()->except(['html', 'noprint'])) }}">Back</a>
    </div>
@endunless

    <h1 class="report-title">Purchase Report</h1>
    <p class="report-range">From: {{ $fromLabel }} To: {{ $toLabel }}</p>

    <table class="pr-detail">
        <colgroup>
            <col class="c-sl">
            <col class="c-date">
            <col class="c-bill">
            <col class="c-type">
            <col class="c-product">
            <col class="c-batch">
            <col class="c-expiry">
            <col class="c-rack">
            <col class="c-qty">
        </colgroup>
        <thead>
        <tr>
            <th class="center">S# No</th>
            <th>Date</th>
            <th>Bill No</th>
            <th>Type</th>
            <th>Product</th>
            <th>Batch</th>
            <th>Expiry</th>
            <th>Rack</th>
            <th class="num">Purchased Qty</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($rows as $index => $row)
            <tr>
                <td class="center">{{ $index + 1 }}</td>
                <td>{{ $row['date'] }}</td>
                <td>{{ $row['bill_no'] }}</td>
                <td>{{ $row['type'] }}</td>
                <td>{{ $row['product'] }}</td>
                <td>{{ $row['batch'] }}</td>
                <td>{{ $row['expiry'] }}</td>
                <td>{{ $row['rack'] }}</td>
                <td class="num">{{ number_format((float) $row['purchased_qty'], 1, '.', '') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="9" style="text-align:center;padding:1rem;">No purchase lines found for the selected filters.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</body>
</html>
