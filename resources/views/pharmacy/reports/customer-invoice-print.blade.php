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
    <title>Customer Invoice Report</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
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
            font-size: 18pt;
            font-weight: 700;
            margin: 0 0 2mm;
        }
        .report-range {
            text-align: center;
            font-size: 11pt;
            font-weight: 600;
            margin: 0 0 4mm;
        }
        table.cir-detail {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.cir-detail th,
        table.cir-detail td {
            border-bottom: 0.4pt solid #222;
            padding: 1.5mm 1.2mm;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: anywhere;
            font-size: 8.5pt;
            line-height: 1.25;
        }
        table.cir-detail th {
            border-top: 0.6pt solid #222;
            border-bottom: 0.6pt solid #222;
            font-weight: 700;
            text-align: left;
            white-space: nowrap;
            font-size: 8.5pt;
        }
        table.cir-detail td.num,
        table.cir-detail th.num {
            text-align: right;
            white-space: nowrap;
        }
        table.cir-detail td.center,
        table.cir-detail th.center {
            text-align: center;
            white-space: nowrap;
        }
        col.c-sl { width: 5%; }
        col.c-date { width: 8%; }
        col.c-customer { width: 13%; }
        col.c-medicine { width: 15%; }
        col.c-potency { width: 8%; }
        col.c-group { width: 8%; }
        col.c-company { width: 12%; }
        col.c-packing { width: 7%; }
        col.c-mfg { width: 8%; }
        col.c-exp { width: 8%; }
        col.c-amount { width: 8%; }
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
        <a href="{{ route('reports.customer-invoices.print', request()->except(['html', 'noprint'])) }}">Open PDF</a>
        <a href="{{ route('reports.customer-invoices', request()->except(['html', 'noprint'])) }}">Back</a>
    </div>
@endunless

    <h1 class="report-title">Customer Invoice Report</h1>
    <p class="report-range">{{ $fromLabel }} To {{ $toLabel }}</p>

    <table class="cir-detail">
        <colgroup>
            <col class="c-sl">
            <col class="c-date">
            <col class="c-customer">
            <col class="c-medicine">
            <col class="c-potency">
            <col class="c-group">
            <col class="c-company">
            <col class="c-packing">
            <col class="c-mfg">
            <col class="c-exp">
            <col class="c-amount">
        </colgroup>
        <thead>
        <tr>
            <th class="center">Sl# No</th>
            <th>Date</th>
            <th>Customer</th>
            <th>Medicine</th>
            <th>Potency</th>
            <th>Group</th>
            <th>Company</th>
            <th>Packing</th>
            <th>Manf:Date</th>
            <th>Expiry:Date</th>
            <th class="num">Amount</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($rows as $index => $row)
            <tr>
                <td class="center">{{ $index + 1 }}</td>
                <td>{{ $row['date'] }}</td>
                <td>{{ $row['customer'] }}</td>
                <td>{{ $row['medicine'] }}</td>
                <td>{{ $row['potency'] }}</td>
                <td>{{ $row['group'] }}</td>
                <td>{{ $row['company'] }}</td>
                <td>{{ $row['packing'] }}</td>
                <td>{{ $row['mfg'] }}</td>
                <td>{{ $row['exp'] }}</td>
                <td class="num">{{ number_format((float) $row['amount'], 1, '.', '') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="11" style="text-align:center;padding:1rem;">No invoice lines found for the selected filters.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</body>
</html>
