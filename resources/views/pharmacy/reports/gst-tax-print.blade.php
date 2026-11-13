<!DOCTYPE html>
<html lang="en">
<head>
    @include('pharmacy.partials.print-odoo-font')
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @php
            $isPurchaseReport = ($filters['report_type'] ?? 'sales') === 'purchase';
            $isAthurasramamBillReport = (
                (! $isPurchaseReport && in_array($mode, ['b2c', 'b2b', 'b2b_hsn_bill'], true))
                || ($isPurchaseReport && in_array($mode, ['b2b', 'b2c'], true))
            );
        @endphp
        @page {
            size: A4 {{ $isAthurasramamBillReport ? 'landscape' : 'portrait' }};
            margin: {{ $isAthurasramamBillReport ? '8mm' : '10mm' }};
        }
        * { box-sizing: border-box; }
        body { font-family: Arial, "Liberation Sans", "Nimbus Sans", "DejaVu Sans", Helvetica, sans-serif; font-weight: 400; color: #000; margin: 0.4rem; }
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
        .hsn-company {
            text-align: center;
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
            margin: 0 0 0.1rem;
        }
        .hsn-gstin {
            text-align: center;
            font-size: 12px;
            font-weight: 700;
            margin: 0 0 0.25rem;
        }
        .hsn-title {
            text-align: center;
            font-size: 13px;
            font-weight: 700;
            margin: 0 0 0.1rem;
        }
        .hsn-bill-block {
            width: 100%;
            border-collapse: collapse;
            margin: 0 0 0.85rem;
            font-size: 10px;
        }
        .hsn-bill-block th,
        .hsn-bill-block td {
            border: 1px solid #000 !important;
            padding: 3px 5px;
            vertical-align: middle;
        }
        .hsn-bill-block .bill-head {
            background: #d9d9d9;
            font-weight: 700;
            text-align: center;
        }
        .hsn-bill-block .bill-meta td {
            font-weight: 700;
        }
        .hsn-bill-block .line-head {
            background: #e8e8e8;
            font-weight: 700;
            text-align: center;
        }
        .hsn-bill-block .bill-total td {
            font-weight: 700;
        }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; }
            .gst_table th,
            .gst_table td,
            .hsn-bill-block th,
            .hsn-bill-block td {
                border: 1px solid #000 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .hsn-bill-block .bill-head,
            .hsn-bill-block .line-head {
                background: #d9d9d9 !important;
            }
        }
    </style>
</head>
<body>
    @unless ($pdfMode ?? false)
        @if (! empty($pdfUrl))
            <p class="no-print"><a href="{{ $pdfUrl }}" target="_blank" rel="noopener">Print</a></p>
        @endif
    @endunless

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
    @elseif ($mode === 'b2b' && ($filters['report_type'] ?? 'sales') === 'sales')
        <h1>ATHURASRAMAM BTOB TAX REPORT BY BILL</h1>
        <div class="date-range">{{ $dateRangeLabel ?? '' }}</div>

        <table class="gst_table" border="1" cellspacing="0" cellpadding="2">
            <thead>
            <tr>
                <th rowspan="2" style="width: 3%;">Sl No</th>
                <th rowspan="2" style="width: 7%;">Bill Date</th>
                <th rowspan="2" style="width: 9%;">Bill No</th>
                <th rowspan="2" style="width: 12%;">Customer</th>
                <th rowspan="2" style="width: 11%;">GST NO</th>
                <th colspan="3">Sales5%</th>
                <th colspan="3">Sales12%</th>
                <th colspan="3">Sales18%</th>
                <th rowspan="2" style="width: 8%;">BILL AMOUNT</th>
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
                    <td class="text-center">{{ $row['bill_no'] }}</td>
                    <td class="text-left">{{ $row['partner'] ?? $row['customer'] ?? '—' }}</td>
                    <td class="text-left">{{ $row['gstin'] ?? '—' }}</td>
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
            @if ($rows->isNotEmpty())
                <tfoot>
                <tr>
                    <td colspan="5" class="text-center">Total</td>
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
                </tr>
                </tfoot>
            @endif
        </table>
    @elseif ($mode === 'b2c' && ($filters['report_type'] ?? 'sales') === 'purchase')
        <h1>ATHURASRAMAM BTOC PURCHASE TAX REPORT</h1>
        <div class="date-range">{{ $dateRangeLabel ?? '' }}</div>

        <table class="gst_table" border="1" cellspacing="0" cellpadding="2">
            <thead>
            <tr>
                <th rowspan="2" style="width: 4%;">Sl No</th>
                <th rowspan="2" style="width: 8%;">Bill Date</th>
                <th colspan="3">Purchase 5%</th>
                <th colspan="3">Purchase 12%</th>
                <th colspan="3">Purchase 18%</th>
                <th rowspan="2" style="width: 9%;">BILL AMOUNT</th>
                <th rowspan="2" style="width: 14%;">BILL No</th>
            </tr>
            <tr>
                <th class="text-right">Purchase 5%</th>
                <th class="text-right">CGST</th>
                <th class="text-right">SGST</th>
                <th class="text-right">Purchase 12%</th>
                <th class="text-right">CGST</th>
                <th class="text-right">SGST</th>
                <th class="text-right">Purchase 18%</th>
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
    @elseif ($mode === 'b2b' && ($filters['report_type'] ?? 'sales') === 'purchase')
        <h1>{{ $title }}</h1>
        <div class="date-range">{{ $dateRangeLabel ?? '' }}</div>

        <table class="gst_table" border="1" cellspacing="0" cellpadding="2">
            <thead>
            <tr>
                <th rowspan="2" style="width: 3%;">Sl No</th>
                <th rowspan="2" style="width: 7%;">Bill Date</th>
                <th rowspan="2" style="width: 9%;">Bill No</th>
                <th rowspan="2" style="width: 12%;">Supplier</th>
                <th rowspan="2" style="width: 11%;">GST NO</th>
                <th colspan="3">Purchase5%</th>
                <th colspan="3">Purchase12%</th>
                <th colspan="3">Purchase18%</th>
                <th rowspan="2" style="width: 8%;">BILL AMOUNT</th>
            </tr>
            <tr>
                <th class="text-right">Purchase5%</th>
                <th class="text-right">CGST</th>
                <th class="text-right">SGST</th>
                <th class="text-right">Purchase12%</th>
                <th class="text-right">CGST</th>
                <th class="text-right">SGST</th>
                <th class="text-right">Purchase18%</th>
                <th class="text-right">CGST</th>
                <th class="text-right">SGST</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($rows as $i => $row)
                <tr>
                    <td class="text-center">{{ $row['si_no'] ?? ($i + 1) }}</td>
                    <td class="text-center">{{ $row['date'] }}</td>
                    <td class="text-center">{{ $row['bill_no'] }}</td>
                    <td class="text-left">{{ $row['partner'] ?? $row['customer'] ?? '—' }}</td>
                    <td class="text-left">{{ ($row['gstin'] ?? '') === '—' ? '' : ($row['gstin'] ?? '') }}</td>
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
            @if ($rows->isNotEmpty())
                <tfoot>
                <tr>
                    <td colspan="5" class="text-center">Total</td>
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
                </tr>
                </tfoot>
            @endif
        </table>
    @elseif ($mode === 'b2c_hsn_code' && ($filters['report_type'] ?? 'sales') === 'sales')
        <h1>{{ $title }}</h1>

        <table class="gst_table" border="1" cellspacing="0" cellpadding="4" style="font-size: 11px; table-layout: auto;">
            <thead>
            <tr>
                <th style="background: #e8e8e8; text-align: left;">Item Description</th>
                <th style="background: #e8e8e8; text-align: right;">Count Of Qty</th>
                <th style="background: #e8e8e8; text-align: right;">Tax Percent</th>
                <th style="background: #e8e8e8; text-align: right;">Total Tax</th>
                <th style="background: #e8e8e8; text-align: right;">Total Amount</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td class="text-left">{{ $row['item_descri'] ?? $row['hsn'] ?? '' }}</td>
                    <td class="text-right">{{ number_format((float) $row['qty'], 1, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['tax'], 1, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['tax_amt'], 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['total'], 1, '.', '') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center">No records found.</td></tr>
            @endforelse
            </tbody>
        </table>
    @elseif ($mode === 'b2b_hsn_code' && ($filters['report_type'] ?? 'sales') === 'sales')
        <div class="hsn-company">{{ $companyName ?? 'ATHURASRAMAM HOMOEO MEDICALS' }}, GSTIN :{{ $companyGstin ?? '32AGKPJ1493Q1ZX' }}</div>
        <div class="hsn-title">{{ $title }} {{ $hsnDateRangeLabel ?? $dateRangeLabel ?? '' }}</div>

        <table class="gst_table" border="1" cellspacing="0" cellpadding="4" style="font-size: 11px; table-layout: auto;">
            <thead>
            <tr>
                <th style="background: #e8e8e8; text-align: center;">SL No</th>
                <th style="background: #e8e8e8; text-align: left;">Item Description</th>
                <th style="background: #e8e8e8; text-align: right;">Count Of Qty</th>
                <th style="background: #e8e8e8; text-align: right;">Tax Percent</th>
                <th style="background: #e8e8e8; text-align: right;">Total Tax</th>
                <th style="background: #e8e8e8; text-align: right;">TOTAL</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($rows as $i => $row)
                <tr>
                    <td class="text-center">{{ $row['si_no'] ?? ($i + 1) }}</td>
                    <td class="text-left">{{ $row['item_descri'] ?? $row['hsn'] ?? '' }}</td>
                    <td class="text-right">{{ number_format((float) $row['qty'], 1, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['tax'], 1, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['tax_amt'], 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['total'], 1, '.', '') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center">No records found.</td></tr>
            @endforelse
            </tbody>
            <tfoot>
            <tr>
                <td colspan="4" class="text-left" style="font-weight: 700;">Total</td>
                <td class="text-right" style="font-weight: 700;">{{ number_format((float) $rows->sum('tax_amt'), 2, '.', '') }}</td>
                <td class="text-right" style="font-weight: 700;">{{ number_format((float) $rows->sum('total'), 1, '.', '') }}</td>
            </tr>
            </tfoot>
        </table>
    @elseif ($mode === 'b2b_hsn_code' && ($filters['report_type'] ?? 'sales') === 'purchase')
        <div class="hsn-company">{{ $companyName ?? 'ATHURASRAMAM HOMOEO MEDICALS' }}, GSTIN :{{ $companyGstin ?? '32AGKPJ1493Q1ZX' }}</div>
        <div class="hsn-title">{{ $title }} {{ $hsnDateRangeLabel ?? $dateRangeLabel ?? '' }}</div>

        <table class="gst_table" border="1" cellspacing="0" cellpadding="4" style="font-size: 11px; table-layout: auto;">
            <thead>
            <tr>
                <th style="background: #e8e8e8; text-align: center;">SL No</th>
                <th style="background: #e8e8e8; text-align: left;">ItemDescri</th>
                <th style="background: #e8e8e8; text-align: right;">CountOfQty</th>
                <th style="background: #e8e8e8; text-align: right;">TaxPer</th>
                <th style="background: #e8e8e8; text-align: right;">TotalTaxAmt</th>
                <th style="background: #e8e8e8; text-align: right;">TOTAL</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($rows as $i => $row)
                <tr>
                    <td class="text-center">{{ $row['si_no'] ?? ($i + 1) }}</td>
                    <td class="text-left">{{ $row['item_descri'] ?? $row['hsn'] ?? '' }}</td>
                    <td class="text-right">{{ number_format((float) $row['qty'], 1, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['tax'], 1, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['tax_amt'], 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['total'], 1, '.', '') }}</td>
                </tr>
            @empty
                {{-- Odoo still prints the Total row when empty --}}
            @endforelse
            </tbody>
            <tfoot>
            <tr>
                <td colspan="4" class="text-left" style="font-weight: 700;">Total</td>
                <td class="text-right" style="font-weight: 700;">{{ number_format((float) $rows->sum('tax_amt'), 2, '.', '') }}</td>
                <td class="text-right" style="font-weight: 700;">{{ number_format((float) $rows->sum('total'), 1, '.', '') }}</td>
            </tr>
            </tfoot>
        </table>
    @elseif ($mode === 'b2c_hsn_code' && ($filters['report_type'] ?? 'sales') === 'purchase')
        <div class="hsn-company">{{ $companyName ?? 'ATHURASRAMAM HOMOEO MEDICALS' }}, GSTIN :{{ $companyGstin ?? '32AGKPJ1493Q1ZX' }}</div>
        <div class="hsn-title">{{ $title }} {{ $hsnDateRangeLabel ?? $dateRangeLabel ?? '' }}</div>

        <table class="gst_table" border="1" cellspacing="0" cellpadding="4" style="font-size: 11px; table-layout: auto;">
            <thead>
            <tr>
                <th style="background: #e8e8e8; text-align: center;">SL No</th>
                <th style="background: #e8e8e8; text-align: left;">ItemDescri</th>
                <th style="background: #e8e8e8; text-align: right;">CountOfQty</th>
                <th style="background: #e8e8e8; text-align: right;">TaxPer</th>
                <th style="background: #e8e8e8; text-align: right;">TotalTaxAmt</th>
                <th style="background: #e8e8e8; text-align: right;">TOTAL</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($rows as $i => $row)
                <tr>
                    <td class="text-center">{{ $row['si_no'] ?? ($i + 1) }}</td>
                    <td class="text-left">{{ $row['item_descri'] ?? $row['hsn'] ?? '' }}</td>
                    <td class="text-right">{{ number_format((float) $row['qty'], 1, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['tax'], 1, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['tax_amt'], 2, '.', '') }}</td>
                    <td class="text-right">{{ number_format((float) $row['total'], 1, '.', '') }}</td>
                </tr>
            @empty
            @endforelse
            </tbody>
            <tfoot>
            <tr>
                <td colspan="4" class="text-left" style="font-weight: 700;">Total</td>
                <td class="text-right" style="font-weight: 700;">{{ number_format((float) $rows->sum('tax_amt'), 2, '.', '') }}</td>
                <td class="text-right" style="font-weight: 700;">{{ number_format((float) $rows->sum('total'), 1, '.', '') }}</td>
            </tr>
            </tfoot>
        </table>
    @elseif ($mode === 'b2b_hsn_bill')
        <div class="hsn-company">{{ $companyName ?? 'ATHURASRAMAM HOMOEO MEDICALS' }}</div>
        <div class="hsn-gstin">GSTIN:{{ $companyGstin ?? '32AGKPJ1493Q1ZX' }}</div>
        <div class="hsn-title">{{ $title }}</div>
        <div class="date-range">{{ $hsnDateRangeLabel ?? $dateRangeLabel ?? '' }}</div>

        <table class="gst_table" border="1" cellspacing="0" cellpadding="2">
            <thead>
            <tr>
                <th style="width: 5%;">Sl No</th>
                <th style="width: 16%;">Customer Name</th>
                <th style="width: 13%;">GSTIN</th>
                <th style="width: 11%;">Bill NO</th>
                <th style="width: 9%;">Bill Date</th>
                <th style="width: 8%;">HSN</th>
                <th style="width: 8%;">QTY</th>
                <th style="width: 8%;">TAX</th>
                <th style="width: 10%;">TAX AMT</th>
                <th style="width: 12%;">TOTAL</th>
            </tr>
            </thead>
            <tbody>
            @php $any = false; @endphp
            @foreach ($rows as $row)
                @forelse ($row['lines'] as $lineIndex => $line)
                    @php $any = true; @endphp
                    <tr>
                        <td class="text-center">{{ $lineIndex === 0 ? $row['si_no'] : '' }}</td>
                        <td class="text-left">{{ $lineIndex === 0 ? $row['partner'] : '' }}</td>
                        <td class="text-left">{{ $lineIndex === 0 ? ($row['gstin'] ?: '') : '' }}</td>
                        <td class="text-center">{{ $lineIndex === 0 ? $row['bill_no'] : '' }}</td>
                        <td class="text-center">{{ $lineIndex === 0 ? $row['date'] : '' }}</td>
                        <td class="text-center">{{ $line['hsn'] }}</td>
                        <td class="text-right">{{ number_format((float) $line['qty'], 1, '.', '') }}</td>
                        <td class="text-right">{{ number_format((float) $line['tax'], 1, '.', '') }}</td>
                        <td class="text-right">{{ number_format((float) $line['tax_amt'], 2, '.', '') }}</td>
                        <td class="text-right">{{ number_format((float) $line['total'], 1, '.', '') }}</td>
                    </tr>
                @empty
                    @php $any = true; @endphp
                    <tr>
                        <td class="text-center">{{ $row['si_no'] }}</td>
                        <td class="text-left">{{ $row['partner'] }}</td>
                        <td class="text-left">{{ $row['gstin'] ?: '' }}</td>
                        <td class="text-center">{{ $row['bill_no'] }}</td>
                        <td class="text-center">{{ $row['date'] }}</td>
                        <td colspan="5" class="text-center">No lines.</td>
                    </tr>
                @endforelse
                @if (count($row['lines']) > 0)
                    <tr style="font-weight: 700;">
                        <td colspan="8" class="text-right">Total</td>
                        <td class="text-right">{{ number_format((float) ($row['tax_amt_total'] ?? collect($row['lines'])->sum('tax_amt')), 2, '.', '') }}</td>
                        <td class="text-right">{{ number_format((float) ($row['bill_total'] ?? collect($row['lines'])->sum('total')), 1, '.', '') }}</td>
                    </tr>
                @endif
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
</body>
</html>
