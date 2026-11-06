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
        padding: 2rem 1rem;
        background: rgba(15, 23, 42, 0.35);
    }
    .pr-dialog {
        width: min(760px, 100%);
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
        padding: 0.85rem 1.1rem;
        border-bottom: 1px solid #e5e7eb;
        background: #fff;
    }
    .pr-dialog-header h1 {
        margin: 0;
        font-size: 1.35rem;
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
        padding: 1.15rem 1.25rem 0.5rem;
    }
    .pr-col {
        display: grid;
        gap: 0.85rem;
        align-content: start;
    }
    .pr-field {
        display: grid;
        grid-template-columns: 6.5rem minmax(0, 1fr);
        gap: 0.65rem;
        align-items: center;
    }
    .pr-field label {
        font-size: 0.95rem;
        font-weight: 700;
        color: #111;
    }
    .pr-field input.rpt-date-input,
    .pr-field input[type="text"],
    .pr-field select {
        width: 100%;
        height: 36px;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        padding: 0 0.55rem;
        font: inherit;
        background: #fff;
        box-sizing: border-box;
    }
    .pr-field input.rpt-date-input {
        background: #e2e2ff;
        border-color: #c4c4f5;
    }
    .pr-footer {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        padding: 0.85rem 1.25rem 1.15rem;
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
    .pr-btn-cancel:hover {
        background: #e2e8f0 !important;
        color: #0f172a !important;
    }
    @media (max-width: 720px) {
        .pr-body {
            grid-template-columns: 1fr;
        }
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

            <div class="pr-footer">
                <button
                    type="submit"
                    class="btn-primary pr-btn-print"
                    formaction="{{ route('reports.purchase.print') }}"
                    formtarget="_blank"
                >Print</button>
                <button
                    type="submit"
                    class="btn-primary pr-btn-excel"
                    formaction="{{ route('reports.purchase.excel') }}"
                >Excel</button>
                <button
                    type="submit"
                    class="btn-primary pr-btn-view"
                    formaction="{{ route('reports.purchase.view') }}"
                >View</button>
                <a class="pr-btn-cancel" href="{{ route('pharmacy.home') }}">Cancel</a>
            </div>
        </form>
    </div>
</div>
@include('pharmacy.reports.partials.report-datalist-sync')
@endsection
