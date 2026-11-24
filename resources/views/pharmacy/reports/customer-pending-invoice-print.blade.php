@php
    $f = $filters ?? [];
    $pdfMode = $pdfMode ?? false;
    $fromLabel = ! empty($f['date_from'])
        ? \Carbon\Carbon::parse($f['date_from'])->format('d/m/Y')
        : '—';
    $toLabel = ! empty($f['date_to'])
        ? \Carbon\Carbon::parse($f['date_to'])->format('d/m/Y')
        : '—';
    $billTotal = collect($rows)->sum('bill_amount');
    $paidTotal = collect($rows)->sum('paid_amount');
    $balanceTotal = collect($rows)->sum('balance');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    @include('pharmacy.partials.print-odoo-font')
    <meta charset="utf-8">
    <title>Customer Pending Payment Report</title>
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
        .report-wrap {
            max-width: 900px;
            margin: 0 auto;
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
        table.cpir-detail {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 0.6pt solid #999;
        }
        table.cpir-detail th,
        table.cpir-detail td {
            border: 0.4pt solid #bbb;
            padding: 2.2mm 2mm;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: anywhere;
            font-size: 10pt;
            line-height: 1.3;
        }
        table.cpir-detail th {
            background: #e9e9e9;
            font-weight: 700;
            text-align: left;
            white-space: nowrap;
        }
        table.cpir-detail td.num,
        table.cpir-detail th.num {
            text-align: right;
            white-space: nowrap;
        }
        table.cpir-detail td.center,
        table.cpir-detail th.center {
            text-align: center;
            white-space: nowrap;
        }
        table.cpir-detail tfoot td {
            font-weight: 700;
            background: #fafafa;
        }
        table.cpir-detail tfoot td.total-label {
            text-align: right;
        }
        col.c-sl { width: 8%; }
        col.c-date { width: 12%; }
        col.c-customer { width: 24%; }
        col.c-responsible { width: 18%; }
        col.c-bill { width: 13%; }
        col.c-paid { width: 12%; }
        col.c-balance { width: 13%; }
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
        <a href="{{ route('reports.customer-pending-invoices.print', request()->except(['html', 'noprint'])) }}">Open PDF</a>
        <a href="{{ route('reports.customer-pending-invoices', request()->except(['html', 'noprint'])) }}">Back</a>
    </div>
@endunless

<div class="report-wrap">
    <h1 class="report-title">Customer Pending Payment Report</h1>
    <p class="report-range">{{ $fromLabel }} To {{ $toLabel }}</p>

    <table class="cpir-detail">
        <colgroup>
            <col class="c-sl">
            <col class="c-date">
            <col class="c-customer">
            <col class="c-responsible">
            <col class="c-bill">
            <col class="c-paid">
            <col class="c-balance">
        </colgroup>
        <thead>
        <tr>
            <th class="center">S# No</th>
            <th>Date</th>
            <th>Customer</th>
            <th>Responsible Person</th>
            <th class="num">Bill Amount</th>
            <th class="num">Paid Amount</th>
            <th class="num">Balance</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($rows as $index => $row)
            <tr>
                <td class="center">{{ $index + 1 }}</td>
                <td>{{ $row['date'] }}</td>
                <td>{{ $row['customer'] }}</td>
                <td>{{ $row['responsible'] }}</td>
                <td class="num">{{ number_format((float) $row['bill_amount'], 1, '.', '') }}</td>
                <td class="num">{{ number_format((float) $row['paid_amount'], 1, '.', '') }}</td>
                <td class="num">{{ number_format((float) $row['balance'], 1, '.', '') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="7" style="text-align:center;padding:1rem;">No pending invoices for the selected filters.</td>
            </tr>
        @endforelse
        </tbody>
        <tfoot>
        <tr>
            <td colspan="4" class="total-label">Total Amount</td>
            <td class="num">{{ number_format((float) $billTotal, 1, '.', '') }}</td>
            <td class="num">{{ number_format((float) $paidTotal, 1, '.', '') }}</td>
            <td class="num">{{ number_format((float) $balanceTotal, 1, '.', '') }}</td>
        </tr>
        </tfoot>
    </table>
</div>
</body>
</html>
