@php
    $f = $filters ?? [];
    $pdfMode = $pdfMode ?? false;
    $autoPrint = $autoPrint ?? false;
    $fromRaw = $f['date_from'] ?? null;
    $toRaw = $f['date_to'] ?? null;
    $fromLabel = ! empty($fromRaw)
        ? \Carbon\Carbon::parse($fromRaw)->format('d/m/Y')
        : '—';
    $toIsToday = ! empty($toRaw) && \Carbon\Carbon::parse($toRaw)->isToday();
    $toLabel = ! empty($toRaw)
        ? ($toIsToday ? 'Today' : \Carbon\Carbon::parse($toRaw)->format('d/m/Y'))
        : '—';
    $totals = $totals ?? [
        'credit' => 0,
        'cash' => 0,
        'upi' => 0,
        'cheque' => 0,
        'card' => 0,
        'total_bill_amount' => 0,
        'paid_amount' => 0,
    ];
    $fmtAmt = fn ($value) => number_format((float) $value, 1, '.', '');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    @include('pharmacy.partials.print-odoo-font')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Customer Payment Report</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm 6mm;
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
            padding: {{ $pdfMode ? '0' : '0' }};
        }
        .toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            align-items: center;
            margin: 0;
            padding: 0.65rem 0.85rem;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        .toolbar a, .toolbar button {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.4rem 0.75rem;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #0f172a;
            text-decoration: none;
            font: inherit;
            cursor: pointer;
        }
        .toolbar button.is-primary {
            background: #1a8a34;
            border-color: #178a2f;
            color: #fff;
            font-weight: 700;
        }
        .report-shell {
            width: 100%;
            max-width: none;
            margin: 0;
            padding: 0.85rem 0.75rem 1.25rem;
            background: #fff;
        }
        .report-shell:fullscreen,
        .report-shell:-webkit-full-screen {
            width: 100%;
            height: 100%;
            overflow: auto;
            background: #fff;
            padding: 1rem;
        }
        .report-title {
            text-align: center;
            font-size: 20pt;
            font-weight: 700;
            margin: 0 0 2mm;
            color: #111;
        }
        .report-range {
            text-align: center;
            font-size: 12pt;
            font-weight: 600;
            margin: 0 0 5mm;
            color: #111;
        }
        .cpr-table-wrap {
            width: 100%;
            overflow-x: visible;
        }
        table.cpr-detail {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 0.7pt solid #777;
        }
        table.cpr-detail th,
        table.cpr-detail td {
            border: 0.45pt solid #888;
            padding: 2.2mm 1.6mm;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
            word-break: break-word;
            font-size: 9pt;
            line-height: 1.3;
        }
        table.cpr-detail th {
            background: #e8e8e8;
            font-weight: 700;
            text-align: center;
            white-space: normal;
        }
        table.cpr-detail td.text {
            text-align: left;
        }
        table.cpr-detail td.center,
        table.cpr-detail th.center {
            text-align: center;
        }
        table.cpr-detail td.num,
        table.cpr-detail th.num {
            text-align: right;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }
        table.cpr-detail tfoot td {
            font-weight: 700;
            background: #f5f5f5;
        }
        table.cpr-detail tfoot td.total-label {
            text-align: right;
            padding-right: 3mm;
        }
        /* Full-width 15-column layout. */
        col.c-sl { width: 3.5%; }
        col.c-date { width: 6%; }
        col.c-receipt { width: 7%; }
        col.c-user { width: 7.5%; }
        col.c-customer { width: 12.5%; }
        col.c-responsible { width: 9.5%; }
        col.c-bill { width: 6.5%; }
        col.c-credit { width: 5%; }
        col.c-cash { width: 5%; }
        col.c-upi { width: 4.5%; }
        col.c-cheque { width: 5%; }
        col.c-card { width: 4.5%; }
        col.c-bill-amt { width: 9%; }
        col.c-paid { width: 8%; }
        @media print {
            .toolbar { display: none !important; }
            body { padding: 0 !important; }
            .report-shell {
                padding: 0 !important;
            }
            .report-shell,
            .cpr-table-wrap,
            table.cpr-detail {
                width: 100% !important;
                max-width: none !important;
            }
            table.cpr-detail th,
            table.cpr-detail td {
                font-size: 7.5pt !important;
                padding: 1.5mm 1mm !important;
            }
        }
        @media screen {
            html, body {
                width: 100%;
                min-height: 100%;
                overflow-x: hidden;
            }
            .report-shell {
                width: 100%;
                max-width: none;
            }
            table.cpr-detail {
                width: 100% !important;
                min-width: 0 !important;
            }
        }
    </style>
</head>
<body>
@unless ($pdfMode)
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print</button>
        <a href="{{ route('reports.customer-payments.print', request()->except(['html', 'noprint', 'print', 'view'])) }}">Open PDF</a>
        <button type="button" class="is-primary" id="cpr-fullscreen-btn" aria-pressed="false">Full Screen</button>
        <a href="{{ route('reports.customer-payments', request()->except(['html', 'noprint', 'print'])) }}">Back</a>
    </div>
@endunless

<div class="report-shell" id="cpr-report-shell">
    <h1 class="report-title">Customer Payment Report</h1>
    <p class="report-range">{{ $fromLabel }} To {{ $toLabel }}</p>

    <div class="cpr-table-wrap">
        <table class="cpr-detail">
            <colgroup>
                <col class="c-sl">
                <col class="c-date">
                <col class="c-receipt">
                <col class="c-user">
                <col class="c-customer">
                <col class="c-responsible">
                <col class="c-bill">
                <col class="c-credit">
                <col class="c-cash">
                <col class="c-cash">
                <col class="c-upi">
                <col class="c-cheque">
                <col class="c-card">
                <col class="c-bill-amt">
                <col class="c-paid">
            </colgroup>
            <thead>
            <tr>
                <th class="center">SL No</th>
                <th>Date</th>
                <th>Receipt No</th>
                <th>User</th>
                <th>Customer Name</th>
                <th>Responsible Person</th>
                <th>Bill Number</th>
                <th class="num">Credit</th>
                <th class="num">Cash</th>
                <th class="num">Advance</th>
                <th class="num">UPI</th>
                <th class="num">Cheque</th>
                <th class="num">Card</th>
                <th class="num">Total Bill Amount</th>
                <th class="num">Paid Amount</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($rows as $index => $row)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td class="center">{{ $row['date'] }}</td>
                    <td class="text">{{ $row['receipt_no'] }}</td>
                    <td class="text">{{ $row['user'] }}</td>
                    <td class="text">{{ $row['customer_name'] }}</td>
                    <td class="text">{{ $row['responsible'] }}</td>
                    <td class="text">{{ $row['bill_number'] }}</td>
                    <td class="num">{{ $fmtAmt($row['credit']) }}</td>
                    <td class="num">{{ $fmtAmt($row['cash']) }}</td>
                    <td class="num">{{ $fmtAmt($row['advance']) }}</td>
                    <td class="num">{{ $fmtAmt($row['upi']) }}</td>
                    <td class="num">{{ $fmtAmt($row['cheque']) }}</td>
                    <td class="num">{{ $fmtAmt($row['card']) }}</td>
                    <td class="num">{{ $fmtAmt($row['total_bill_amount']) }}</td>
                    <td class="num">{{ $fmtAmt($row['paid_amount']) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="15" style="text-align:center;padding:1rem;">No customer payments for the selected filters.</td>
                </tr>
            @endforelse
            </tbody>
            <tfoot>
            <tr>
                <td colspan="7" class="total-label">Total</td>
                <td class="num">{{ $fmtAmt($totals['credit']) }}</td>
                <td class="num">{{ $fmtAmt($totals['cash']) }}</td>
                <td class="num">{{ $fmtAmt($totals['advance']) }}</td>
                <td class="num">{{ $fmtAmt($totals['upi']) }}</td>
                <td class="num">{{ $fmtAmt($totals['cheque']) }}</td>
                <td class="num">{{ $fmtAmt($totals['card']) }}</td>
                <td class="num">{{ $fmtAmt($totals['total_bill_amount']) }}</td>
                <td class="num">{{ $fmtAmt($totals['paid_amount']) }}</td>
            </tr>
            </tfoot>
        </table>
    </div>
</div>

@unless ($pdfMode)
<script>
(function () {
    var style = document.createElement('style');
    style.setAttribute('media', 'print');
    style.textContent = '@page { size: A4 landscape; margin: 8mm 6mm; }';
    document.head.appendChild(style);

    var shell = document.getElementById('cpr-report-shell');
    var btn = document.getElementById('cpr-fullscreen-btn');
    if (!shell || !btn) {
        return;
    }

    function isFullscreen() {
        return document.fullscreenElement === shell
            || document.webkitFullscreenElement === shell;
    }

    function syncLabel() {
        var on = isFullscreen();
        btn.textContent = on ? 'Exit Full Screen' : 'Full Screen';
        btn.setAttribute('aria-pressed', on ? 'true' : 'false');
    }

    btn.addEventListener('click', function () {
        if (isFullscreen()) {
            if (document.exitFullscreen) {
                document.exitFullscreen();
            } else if (document.webkitExitFullscreen) {
                document.webkitExitFullscreen();
            }
            return;
        }
        if (shell.requestFullscreen) {
            shell.requestFullscreen();
        } else if (shell.webkitRequestFullscreen) {
            shell.webkitRequestFullscreen();
        }
    });

    ['fullscreenchange', 'webkitfullscreenchange'].forEach(function (evt) {
        document.addEventListener(evt, syncLabel);
    });
    syncLabel();
})();
</script>
@endunless

@if ($autoPrint && ! $pdfMode)
    <script>window.addEventListener('load', function () { window.print(); });</script>
@endif
</body>
</html>
