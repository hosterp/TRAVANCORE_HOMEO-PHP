@php
    $f = $filters ?? [];
    $pdfMode = $pdfMode ?? false;
    $fromLabel = ! empty($f['date_from'])
        ? \Carbon\Carbon::parse($f['date_from'])->format('d/m/Y')
        : '—';
    $toLabel = ! empty($f['date_to'])
        ? \Carbon\Carbon::parse($f['date_to'])->format('d/m/Y')
        : '—';
    $grandTotal = collect($rows)->sum('amount');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    @include('pharmacy.partials.print-odoo-font')
    <meta charset="utf-8">
    <title>Supplier Invoice Report</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 10mm;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
        }
        body {
            font-family: Arial, "Liberation Sans", "Nimbus Sans", "DejaVu Sans", Helvetica, sans-serif;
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
            font-size: 20pt;
            font-weight: 700;
            margin: 0 0 3mm;
        }
        .report-range {
            text-align: center;
            font-size: 12pt;
            font-weight: 600;
            margin: 0 0 8mm;
        }
        table.sir-detail {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 0.6pt solid #999;
        }
        table.sir-detail th,
        table.sir-detail td {
            border: 0.4pt solid #bbb;
            padding: 2.2mm 2mm;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: anywhere;
            font-size: 10pt;
            line-height: 1.3;
        }
        table.sir-detail th {
            background: #e9e9e9;
            font-weight: 700;
            text-align: left;
            white-space: nowrap;
        }
        table.sir-detail td.num,
        table.sir-detail th.num {
            text-align: right;
            white-space: nowrap;
        }
        table.sir-detail td.center,
        table.sir-detail th.center {
            text-align: center;
            white-space: nowrap;
        }
        table.sir-detail tfoot td {
            font-weight: 700;
            background: #fafafa;
        }
        table.sir-detail tfoot td.total-label {
            text-align: right;
        }
        col.c-sl { width: 10%; }
        col.c-date { width: 14%; }
        col.c-medicine { width: 32%; }
        col.c-mfg { width: 14%; }
        col.c-exp { width: 16%; }
        col.c-amount { width: 14%; }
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
        <a href="{{ route('reports.supplier-invoices.print', request()->except(['html', 'noprint'])) }}">Open PDF</a>
        <a href="{{ route('reports.supplier-invoices', request()->except(['html', 'noprint'])) }}">Back</a>
    </div>
@endunless

    <h1 class="report-title">Supplier Invoice Report</h1>
    <p class="report-range">{{ $fromLabel }} To {{ $toLabel }}</p>

    <table class="sir-detail">
        <colgroup>
            <col class="c-sl">
            <col class="c-date">
            <col class="c-medicine">
            <col class="c-mfg">
            <col class="c-exp">
            <col class="c-amount">
        </colgroup>
        <thead>
        <tr>
            <th class="center">S# No</th>
            <th>Date</th>
            <th>Medicine</th>
            <th>Manf:Date</th>
            <th>Expiry Date</th>
            <th class="num">Amount</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($rows as $index => $row)
            <tr>
                <td class="center">{{ $index + 1 }}</td>
                <td>{{ $row['date'] }}</td>
                <td>{{ $row['medicine'] }}</td>
                <td>{{ $row['mfg'] }}</td>
                <td>{{ $row['exp'] }}</td>
                <td class="num">{{ number_format((float) $row['amount'], 0, '.', '') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="6" style="text-align:center;padding:1rem;">No invoice lines found for the selected filters.</td>
            </tr>
        @endforelse
        </tbody>
        <tfoot>
        <tr>
            <td colspan="5" class="total-label">Grand Total</td>
            <td class="num">{{ number_format((float) $grandTotal, 0, '.', '') }}</td>
        </tr>
        </tfoot>
    </table>
</body>
</html>
