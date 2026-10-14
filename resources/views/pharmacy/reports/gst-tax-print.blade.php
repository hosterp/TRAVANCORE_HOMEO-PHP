<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page {
            size: A4 {{ $mode === 'b2c' && ($filters['report_type'] ?? 'sales') === 'sales' ? 'landscape' : 'portrait' }};
            margin: {{ $mode === 'b2c' && ($filters['report_type'] ?? 'sales') === 'sales' ? '8mm' : '10mm' }};
        }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #000; margin: 0.4rem; }
        h1 {
            text-align: center;
            font-size: 15px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 0.1rem;
            letter-spacing: 0.02em;
        }
        .date-range {
            text-align: center;
            font-size: 11px;
            margin: 0 0 0.55rem;
        }
        .gst_table {
            width: 100%;
            border-collapse: collapse;
            border-spacing: 0;
            font-size: 9px;
            table-layout: fixed;
            border: 1px solid #000;
        }
        .gst_table th,
        .gst_table td {
            border: 1px solid #000 !important;
            padding: 2px 3px;
            vertical-align: middle;
            word-wrap: break-word;
        }
        .gst_table th {
            font-weight: 700;
            text-align: center;
            background: #fff;
        }
        .gst_table tfoot td {
            font-weight: 700;
        }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .text-left { text-align: left !important; }
        .meta { margin-bottom: 0.75rem; font-size: 12px; }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; }
            .gst_table th,
            .gst_table td {
                border: 1px solid #000 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <p class="no-print"><button type="button" onclick="window.print()">Print</button></p>

    @if ($mode === 'b2c' && ($filters['report_type'] ?? 'sales') === 'sales')
        <h1>ATHURASRAMAM BTOC TAX REPORT</h1>
        <div class="date-range">{{ $dateRangeLabel ?? '' }}</div>

        <table class="gst_table" border="1" cellspacing="0" cellpadding="2">
            <thead>
            <tr>
                <th rowspan="2" style="width: 4%;">SI NO</th>
                <th rowspan="2" style="width: 8%;">BILL DATE</th>
                <th colspan="3">Sales 5%</th>
                <th colspan="3">Sales 12%</th>
                <th colspan="3">Sales 18%</th>
                <th rowspan="2" style="width: 9%;">BILL AMOUNT</th>
                <th rowspan="2" style="width: 14%;">BILL NO</th>
            </tr>
            <tr>
                <th class="text-right">Sales 5%</th>
                <th class="text-right">CGST</th>
                <th class="text-right">SGST</th>
                <th class="text-right">Sales 12%</th>
                <th class="text-right">CGST</th>
                <th class="text-right">SGST</th>
                <th class="text-right">Sales 18%</th>
                <th class="text-right">CGST</th>
                <th class="text-right">SGST</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($rows as $i => $row)
                <tr>
                    <td class="text-center">{{ $row['si_no'] ?? ($i + 1) }}</td>
                    <td class="text-center">{{ $row['date'] }}</td>
                    <td class="text-right">{{ number_format((float) $row['sales_5'], 1, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['cgst_5'], 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['sgst_5'], 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['sales_12'], 1, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['cgst_12'], 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['sgst_12'], 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['sales_18'], 1, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['cgst_18'], 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['sgst_18'], 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['total_amount'], 2, '.', '') }}</td>
                    <td class="text-left">{{ $row['bill_no'] }}</td>
                </tr>
            @empty
                <tr><td colspan="13" class="text-center">No records found.</td></tr>
            @endforelse
            </tbody>
            @if ($rows->isNotEmpty())
                <tfoot>
                <tr>
                    <td colspan="2" class="text-center">Total</td>
                    <td class="text-right">{{ number_format((float) $rows->sum('sales_5'), 1, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $rows->sum('cgst_5'), 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $rows->sum('sgst_5'), 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $rows->sum('sales_12'), 1, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $rows->sum('cgst_12'), 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $rows->sum('sgst_12'), 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $rows->sum('sales_18'), 1, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $rows->sum('cgst_18'), 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $rows->sum('sgst_18'), 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $rows->sum('total_amount'), 2, '.', '') }}</td>
                    <td></td>
                </tr>
                </tfoot>
            @endif
        </table>
    @elseif (in_array($mode, ['b2c_hsn_code', 'b2b_hsn_code'], true))
        <h1>{{ $title }}</h1>
        <div class="meta">
            <div><strong>From:</strong> {{ $filters['date_from'] ?: '—' }}</div>
            <div><strong>To:</strong> {{ $filters['date_to'] ?: '—' }}</div>
        </div>
        <table class="gst_table">
            <thead>
            <tr>
                <th>SI No</th>
                <th>HSN</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Tax %</th>
                <th class="text-right">Tax Amt</th>
                <th class="text-right">Total</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($rows as $i => $row)
                <tr>
                    <td class="text-center">{{ $row['si_no'] ?? ($i + 1) }}</td>
                    <td>{{ $row['hsn'] }}</td>
                    <td class="text-right">{{ number_format((float) $row['qty'], 2) }}</td>
                    <td class="text-right">{{ number_format((float) $row['tax'], 2) }}</td>
                    <td class="text-right">{{ number_format((float) $row['tax_amt'], 2) }}</td>
                    <td class="text-right">{{ number_format((float) $row['total'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center">No records found.</td></tr>
            @endforelse
            </tbody>
        </table>
    @elseif ($mode === 'b2b_hsn_bill')
        <h1>{{ $title }}</h1>
        <div class="meta">
            <div><strong>From:</strong> {{ $filters['date_from'] ?: '—' }}</div>
            <div><strong>To:</strong> {{ $filters['date_to'] ?: '—' }}</div>
        </div>
        <table class="gst_table">
            <thead>
            <tr>
                <th>SI No</th>
                <th>Customer/Supplier</th>
                <th>GSTIN</th>
                <th>Bill No</th>
                <th>Date</th>
                <th>HSN</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Tax %</th>
                <th class="text-right">Tax Amt</th>
                <th class="text-right">Total</th>
            </tr>
            </thead>
            <tbody>
            @php $any = false; @endphp
            @foreach ($rows as $row)
                @foreach ($row['lines'] as $line)
                    @php $any = true; @endphp
                    <tr>
                        <td class="text-center">{{ $row['si_no'] }}</td>
                        <td>{{ $row['partner'] }}</td>
                        <td>{{ $row['gstin'] }}</td>
                        <td>{{ $row['bill_no'] }}</td>
                        <td class="text-center">{{ $row['date'] }}</td>
                        <td>{{ $line['hsn'] }}</td>
                        <td class="text-right">{{ number_format((float) $line['qty'], 2) }}</td>
                        <td class="text-right">{{ number_format((float) $line['tax'], 2) }}</td>
                        <td class="text-right">{{ number_format((float) $line['tax_amt'], 2) }}</td>
                        <td class="text-right">{{ number_format((float) $line['total'], 2) }}</td>
                    </tr>
                @endforeach
            @endforeach
            @unless ($any)
                <tr><td colspan="10" class="text-center">No records found.</td></tr>
            @endunless
            </tbody>
        </table>
    @else
        <h1>{{ $title }}</h1>
        <div class="meta">
            <div><strong>From:</strong> {{ $filters['date_from'] ?: '—' }}</div>
            <div><strong>To:</strong> {{ $filters['date_to'] ?: '—' }}</div>
            <div><strong>Section:</strong> {{ strtoupper(str_replace('_', ' ', (string) $mode)) }}</div>
        </div>
        <table class="gst_table">
            <thead>
            <tr>
                <th rowspan="2">Sl No</th>
                <th rowspan="2">Bill Date</th>
                <th rowspan="2">Bill No</th>
                <th rowspan="2">Customer</th>
                <th rowspan="2">GST NO</th>
                <th colspan="3">Sales5%</th>
                <th colspan="3">Sales12%</th>
                <th colspan="3">Sales18%</th>
                <th rowspan="2" class="text-right">BILL AMOUNT</th>
            </tr>
            <tr>
                <th class="text-right">Sales5%</th>
                <th class="text-right">CGST</th>
                <th class="text-right">SGST</th>
                <th class="text-right">Sales12%</th>
                <th class="text-right">CGST</th>
                <th class="text-right">SGST</th>
                <th class="text-right">Sales18%</th>
                <th class="text-right">CGST</th>
                <th class="text-right">SGST</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($rows as $i => $row)
                <tr>
                    <td class="text-center">{{ $row['si_no'] ?? ($i + 1) }}</td>
                    <td class="text-center">{{ $row['date'] }}</td>
                    <td>{{ $row['bill_no'] }}</td>
                    <td>{{ $row['partner'] ?? $row['customer'] ?? '—' }}</td>
                    <td>{{ $row['gstin'] ?? '—' }}</td>
                    <td class="text-right">{{ number_format((float) ($row['sales_5'] ?? 0), 1, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) ($row['cgst_5'] ?? 0), 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) ($row['sgst_5'] ?? 0), 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) ($row['sales_12'] ?? 0), 1, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) ($row['cgst_12'] ?? 0), 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) ($row['sgst_12'] ?? 0), 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) ($row['sales_18'] ?? 0), 1, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) ($row['cgst_18'] ?? 0), 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) ($row['sgst_18'] ?? 0), 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) ($row['total_amount'] ?? $row['total'] ?? 0), 2, '.', '') }}</td>
                </tr>
            @empty
                <tr><td colspan="15" class="text-center">No records found.</td></tr>
            @endforelse
            </tbody>
        </table>
    @endif

    <script>window.addEventListener('load', function () { window.print(); });</script>
</body>
</html>
