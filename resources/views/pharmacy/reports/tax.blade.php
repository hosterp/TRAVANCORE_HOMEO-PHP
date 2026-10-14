@extends('layouts.pharmacy')

@php $taxFocus = $focus ?? 'sales'; @endphp
@section('title', $taxFocus === 'purchase' ? 'Purchase Tax Report' : 'GST TAX report (Sales)')

@section('content')
<div class="list-page report-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $taxFocus === 'purchase' ? 'Purchase Tax Report' : 'GST TAX report (Sales)' }}</h1>
            <p class="list-page-subtitle">B2B / B2C sales &amp; purchase tax summary</p>
        </div>
        <a class="btn-ghost" href="{{ route('reports.tax.export', request()->query()) }}"><i class="fa fa-download"></i> Export CSV</a>
    </div>

    <form method="get" class="toolbar">
        <label>From <input type="date" name="from" value="{{ \Illuminate\Support\Carbon::parse($from)->toDateString() }}"></label>
        <label>To <input type="date" name="to" value="{{ \Illuminate\Support\Carbon::parse($to)->toDateString() }}"></label>
        <button class="btn-primary" type="submit"><i class="fa fa-refresh"></i> View</button>
    </form>

    <div class="list-panel" style="margin-bottom:1rem">
        <h3 class="panel-title" style="padding:1rem 1rem 0">B2B / B2C Sales</h3>
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr><th>Invoice</th><th>Customer</th><th>Date</th><th class="num">Total</th><th class="num">Tax</th></tr>
                </thead>
                <tbody>
                @forelse($sales as $row)
                    <tr>
                        <td class="cell-strong">{{ $row->invoice_number }}</td>
                        <td>{{ $row->customer?->name }}</td>
                        <td>{{ optional($row->invoice_date)->format('d M Y') }}</td>
                        <td class="num">₹ {{ number_format($row->total, 2) }}</td>
                        <td class="num">₹ {{ number_format($row->tax_total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-row">No sales in range.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="list-panel">
        <h3 class="panel-title" style="padding:1rem 1rem 0">Purchase (Supplier)</h3>
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr><th>Inv#</th><th>Supplier</th><th>Date</th><th class="num">Total</th><th class="num">Tax</th></tr>
                </thead>
                <tbody>
                @forelse($purchases as $row)
                    <tr>
                        <td class="cell-strong">{{ $row->supplier_invoice_no }}</td>
                        <td>{{ $row->supplier?->name }}</td>
                        <td>{{ optional($row->invoice_date)->format('d M Y') }}</td>
                        <td class="num">₹ {{ number_format($row->total, 2) }}</td>
                        <td class="num">₹ {{ number_format($row->tax, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-row">No purchases in range.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
