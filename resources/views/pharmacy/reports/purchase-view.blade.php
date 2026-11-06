@extends('layouts.pharmacy')

@section('title', 'Purchase Report')

@php
    $f = $filters ?? [];
@endphp

@push('styles')
<style>
    .pr-page {
        min-height: calc(100vh - 7rem);
        display: flex;
        align-items: flex-start;
        justify-content: center;
        padding: 1.5rem 1rem;
        background: rgba(15, 23, 42, 0.35);
    }
    .pr-dialog {
        width: min(1100px, 100%);
        background: #fff;
        border: 1px solid #d4d4d4;
        border-radius: 4px;
        box-shadow: 0 12px 40px rgba(15, 23, 42, 0.28);
        overflow: hidden;
    }
    .pr-dialog-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.7rem 1rem;
        border-bottom: 1px solid #e5e7eb;
    }
    .pr-dialog-header h1 {
        margin: 0;
        font-size: 1.15rem;
        font-weight: 700;
        color: #0f172a;
    }
    .pr-close {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 4px;
        color: #64748b;
        text-decoration: none;
        font-size: 1.35rem;
        line-height: 1;
    }
    .pr-close:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .pr-body {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0 1.5rem;
        padding: 1rem 1.1rem 0.5rem;
    }
    .pr-col {
        display: grid;
        gap: 0.65rem;
        align-content: start;
    }
    .pr-field {
        display: grid;
        grid-template-columns: 6.5rem minmax(0, 1fr);
        gap: 0.55rem;
        align-items: center;
    }
    .pr-field label {
        font-size: 0.9rem;
        font-weight: 700;
        color: #111;
    }
    .pr-field input.rpt-date-input,
    .pr-field input[type="text"],
    .pr-field select {
        width: 100%;
        height: 34px;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        padding: 0 0.5rem;
        font: inherit;
        background: #fff;
        box-sizing: border-box;
    }
    .pr-field input.rpt-date-input {
        background: #e2e2ff;
        border-color: #c4c4f5;
    }
    .pr-tabs {
        display: flex;
        border-bottom: 1px solid #d1d5db;
        padding: 0 1.1rem;
        margin-top: 0.35rem;
    }
    .pr-tab {
        padding: 0.55rem 0.85rem;
        font-weight: 700;
        color: #1a4d6e;
        border-bottom: 3px solid #1a4d6e;
        margin-bottom: -1px;
    }
    .pr-table-wrap {
        padding: 0.75rem 1.1rem;
        max-height: 420px;
        overflow: auto;
    }
    table.pr-lines {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }
    table.pr-lines th {
        background: #4a90c8;
        color: #fff;
        font-size: 0.78rem;
        font-weight: 700;
        text-align: left;
        padding: 0.45rem 0.4rem;
        white-space: nowrap;
        position: sticky;
        top: 0;
        z-index: 1;
    }
    table.pr-lines td {
        font-size: 0.8rem;
        padding: 0.4rem;
        border-bottom: 1px solid #e5e7eb;
        vertical-align: middle;
        word-wrap: break-word;
    }
    table.pr-lines tbody tr:nth-child(even) {
        background: #f8fafc;
    }
    table.pr-lines td.num,
    table.pr-lines th.num {
        text-align: right;
        white-space: nowrap;
    }
    .pr-footer {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        padding: 0.75rem 1.1rem 1rem;
        border-top: 1px solid #e5e7eb;
        background: #fafafa;
    }
    .pr-btn-print {
        background: #00acc1 !important;
        border-color: #0097a7 !important;
        color: #fff !important;
        font-weight: 600 !important;
        padding: 0.45rem 0.95rem !important;
        border-radius: 4px !important;
    }
    .pr-btn-excel {
        background: #17a2b8 !important;
        border-color: #138496 !important;
        color: #fff !important;
        font-weight: 600 !important;
        padding: 0.45rem 0.95rem !important;
        border-radius: 4px !important;
    }
    .pr-btn-view {
        background: #28a745 !important;
        border-color: #1e7e34 !important;
        color: #fff !important;
        font-weight: 600 !important;
        padding: 0.45rem 0.95rem !important;
        border-radius: 4px !important;
    }
    .pr-btn-cancel {
        background: #f1f5f9 !important;
        border: 1px solid #cbd5e1 !important;
        color: #334155 !important;
        font-weight: 600 !important;
        padding: 0.45rem 0.95rem !important;
        border-radius: 4px !important;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
    }
    @media (max-width: 900px) {
        .pr-body { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
<div class="pr-page">
    <div class="pr-dialog" role="dialog" aria-modal="true" aria-labelledby="pr-title">
        <div class="pr-dialog-header">
            <h1 id="pr-title">Purchase Report</h1>
            <a class="pr-close" href="{{ route('pharmacy.home') }}" title="Close" aria-label="Close">&times;</a>
        </div>

        <form method="get" id="pr-form">
            @php
                $fmtDate = function ($value) {
                    if (! $value) {
                        return '';
                    }
                    try {
                        return \Illuminate\Support\Carbon::parse($value)->format('d/m/Y');
                    } catch (\Throwable) {
                        return (string) $value;
                    }
                };
                $selectedName = function ($items, $id) {
                    if (! $id) {
                        return '';
                    }
                    foreach ($items as $item) {
                        if ((int) $item->id === (int) $id) {
                            return (string) $item->name;
                        }
                    }

                    return '';
                };
            @endphp
            @include('pharmacy.reports.partials.purchase-report-filter-fields')

            <div class="pr-tabs">
                <div class="pr-tab">Purchase Lines</div>
            </div>

            <div class="pr-table-wrap">
                <table class="pr-lines">
                    <thead>
                    <tr>
                        <th style="width:10%">Date</th>
                        <th style="width:12%">Bill No</th>
                        <th style="width:12%">Type</th>
                        <th style="width:18%">Product</th>
                        <th style="width:12%">Batch</th>
                        <th style="width:10%">Expiry</th>
                        <th style="width:10%">Rack</th>
                        <th class="num" style="width:12%">Purchased Qty</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td>{{ $row['date'] }}</td>
                            <td>{{ $row['bill_no'] }}</td>
                            <td>{{ $row['type'] }}</td>
                            <td>{{ $row['product'] }}</td>
                            <td>{{ $row['batch'] }}</td>
                            <td>{{ $row['expiry'] }}</td>
                            <td>{{ $row['rack'] }}</td>
                            <td class="num">{{ number_format((float) $row['purchased_qty'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align:center;padding:1rem;">No purchase lines found for the selected filters.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pr-footer">
                <button type="submit" class="btn-primary pr-btn-print" formaction="{{ route('reports.purchase.print') }}" formtarget="_blank">Print</button>
                <button type="submit" class="btn-primary pr-btn-excel" formaction="{{ route('reports.purchase.excel') }}">Excel</button>
                <button type="submit" class="btn-primary pr-btn-view" formaction="{{ route('reports.purchase.view') }}">View</button>
                <a class="pr-btn-cancel" href="{{ route('pharmacy.home') }}">Cancel</a>
            </div>
        </form>
    </div>
</div>
@include('pharmacy.reports.partials.report-datalist-sync')
@endsection
