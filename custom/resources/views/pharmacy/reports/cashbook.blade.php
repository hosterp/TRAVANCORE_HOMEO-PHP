@extends('layouts.pharmacy')

@section('title', 'Cashbook')

@section('content')
<div class="list-page report-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Cashbook</h1>
            <p class="list-page-subtitle">Cash sales vs supplier cash outs</p>
        </div>
        <button class="btn-ghost" type="button" onclick="window.print()"><i class="fa fa-print"></i> Print</button>
    </div>

    <form method="get" class="toolbar">
        <label>From <input type="date" name="from" value="{{ $from }}"></label>
        <label>To <input type="date" name="to" value="{{ $to }}"></label>
        <button class="btn-primary" type="submit"><i class="fa fa-refresh"></i> Refresh</button>
    </form>

    <div class="invoice-summary-cards">
        <div class="summary-card">
            <span class="summary-label">Opening</span>
            <strong>₹ 0.00</strong>
        </div>
        <div class="summary-card">
            <span class="summary-label">Cash Sales</span>
            <strong>₹ {{ number_format($salesTotal, 2) }}</strong>
        </div>
        <div class="summary-card">
            <span class="summary-label">Supplier Pays</span>
            <strong>₹ {{ number_format($purchaseTotal, 2) }}</strong>
        </div>
        <div class="summary-card highlight">
            <span class="summary-label">Ending Cash</span>
            <strong>₹ {{ number_format($salesTotal - $purchaseTotal, 2) }}</strong>
        </div>
    </div>

    <div class="list-panel" style="margin-bottom:1rem">
        <h3 class="panel-title" style="padding:1rem 1rem 0">Cash Sales</h3>
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr><th>Invoice</th><th>Date</th><th class="num">Amount</th></tr>
                </thead>
                <tbody>
                @forelse($cashSales as $row)
                    <tr>
                        <td class="cell-strong">{{ $row->invoice_number }}</td>
                        <td>{{ optional($row->invoice_date)->format('d M Y') }}</td>
                        <td class="num">₹ {{ number_format($row->total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty-row">No cash sales.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="list-panel">
        <h3 class="panel-title" style="padding:1rem 1rem 0">Supplier Payments</h3>
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr><th>Inv#</th><th>Date</th><th class="num">Amount</th></tr>
                </thead>
                <tbody>
                @forelse($supplierCash as $row)
                    <tr>
                        <td class="cell-strong">{{ $row->supplier_invoice_no }}</td>
                        <td>{{ optional($row->invoice_date)->format('d M Y') }}</td>
                        <td class="num">₹ {{ number_format($row->total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty-row">No supplier cash payments.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
