@php
    $pdfMode = $pdfMode ?? false;
    $autoPrint = $autoPrint ?? false;
    $fromLabel = ! empty($dateFrom)
        ? \Illuminate\Support\Carbon::parse($dateFrom)->format('d/m/Y')
        : '—';
    $toLabel = ! empty($dateTo)
        ? \Illuminate\Support\Carbon::parse($dateTo)->format('d/m/Y')
        : '—';
    $modeLabel = match (strtolower((string) ($paymentMode ?? ''))) {
        'cash' => 'Cash',
        'credit' => 'Credit',
        'upi' => 'UPI',
        'card' => 'Card',
        'cheque' => 'Cheque',
        '' => 'All',
        default => ucfirst((string) $paymentMode),
    };
    $userLabel = $userName ?: 'All';
    $creditedTotal = (float) ($total ?? collect($rows ?? [])->sum('total'));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    @include('pharmacy.partials.print-odoo-font')
    <meta charset="utf-8">
    <title>Cashbook Collection</title>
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
            font-size: 10pt;
            color: #111;
            background: #fff;
            padding: {{ $pdfMode ? '0' : '1rem' }};
        }
        .toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 0.85rem;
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
            width: 100%;
            max-width: 900px;
            margin: 0 auto;
        }
        .company-box {
            border: 1.2pt solid #222;
            padding: 4mm 5mm;
            text-align: center;
            margin: 0 0 5mm;
        }
        .company-box .company-name {
            margin: 0 0 1.5mm;
            font-size: 14pt;
            font-weight: 800;
            letter-spacing: 0.02em;
            text-transform: uppercase;
        }
        .company-box .line {
            margin: 0.6mm 0;
            font-size: 9.5pt;
            font-weight: 600;
        }
        .meta-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1rem;
            margin: 0 0 4mm;
        }
        .meta-title {
            margin: 0;
            font-size: 12pt;
            font-weight: 800;
        }
        .meta-filters {
            margin: 0;
            text-align: right;
            font-size: 9.5pt;
            font-weight: 600;
            line-height: 1.45;
        }
        table.cashbook-detail {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 0.6pt solid #999;
        }
        table.cashbook-detail th,
        table.cashbook-detail td {
            border: 0.4pt solid #c5c5c5;
            padding: 2.2mm 2mm;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: anywhere;
            font-size: 9.5pt;
            line-height: 1.3;
        }
        table.cashbook-detail th {
            background: #1a4d6e;
            color: #fff;
            font-weight: 700;
            text-align: left;
            white-space: nowrap;
        }
        table.cashbook-detail tbody tr:nth-child(even) {
            background: #f3f4f6;
        }
        table.cashbook-detail td.num,
        table.cashbook-detail th.num {
            text-align: right;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }
        table.cashbook-detail tfoot td {
            font-weight: 700;
            background: #eef2f7;
        }
        col.c-invoice { width: 18%; }
        col.c-partner { width: 32%; }
        col.c-mode { width: 14%; }
        col.c-user { width: 18%; }
        col.c-credited { width: 18%; }
        @media print {
            .toolbar { display: none !important; }
            body { padding: 0 !important; }
            .report-wrap { max-width: none !important; }
        }
        @media screen {
            .report-wrap { max-width: 980px; }
        }
    </style>
</head>
<body>
@unless ($pdfMode)
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print</button>
        <a href="{{ route('reports.cashbook.print', request()->except(['html', 'noprint', 'print', 'view'])) }}">Open PDF</a>
        <a href="{{ route('reports.cashbook', request()->except(['html', 'noprint', 'print'])) }}">Back</a>
    </div>
@endunless

<div class="report-wrap">
    <div class="company-box">
        <div class="company-name">TRAVANCORE HOMEO MEDICALS</div>
        <div class="line">TC 25/1613(1) SS KOVIL ROAD THAMPANOOR, TRIVANDRUM - 695001, KERALA-32</div>
        <div class="line">PH: 0471-4010102, 2335863, Email: travancorehomeo@gmail.com</div>
        <div class="line">GSTIN : 32AYAPS1856Q1ZY, DLNO: TVM-111350, TVM-111351 [20C 20D]</div>
    </div>

    <div class="meta-row">
        <h1 class="meta-title">Cashbook Collection</h1>
        <div class="meta-filters">
            <div>Date From: {{ $fromLabel }}</div>
            <div>Date To: {{ $toLabel }}</div>
            <div>Payment Mode: {{ $modeLabel }}</div>
            @if ($userLabel !== 'All')
                <div>User: {{ $userLabel }}</div>
            @endif
        </div>
    </div>

    <table class="cashbook-detail">
        <colgroup>
            <col class="c-invoice">
            <col class="c-partner">
            <col class="c-mode">
            <col class="c-user">
            <col class="c-credited">
        </colgroup>
        <thead>
        <tr>
            <th>Invoice</th>
            <th>Partner</th>
            <th>Payment Mode</th>
            <th>User</th>
            <th class="num">Credited</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($rows as $row)
            @php
                $partner = trim(($row->customer?->name ?? 'Walk in Customer').($row->customer?->place ? ', '.$row->customer->place : ''));
                $userName = $row->billedByUser?->name
                    ?? $row->verifiedByUser?->name
                    ?? '—';
                $invoiceLabel = method_exists($row, 'displayNumber')
                    ? $row->displayNumber()
                    : (string) ($row->invoice_number ?? '');
            @endphp
            <tr>
                <td>{{ $invoiceLabel }}</td>
                <td>{{ $partner }}</td>
                <td>{{ ucfirst((string) $row->payment_mode) }}</td>
                <td>{{ $userName }}</td>
                <td class="num">₹ {{ number_format((float) $row->total, 2) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5" style="text-align:center;padding:1rem;">No collections for the selected filters.</td>
            </tr>
        @endforelse
        </tbody>
        <tfoot>
        <tr>
            <td colspan="4" style="text-align:right;">Total</td>
            <td class="num">₹ {{ number_format($creditedTotal, 2) }}</td>
        </tr>
        </tfoot>
    </table>
</div>

@if ($autoPrint && ! $pdfMode)
    <script>window.addEventListener('load', function () { window.print(); });</script>
@endif
</body>
</html>
