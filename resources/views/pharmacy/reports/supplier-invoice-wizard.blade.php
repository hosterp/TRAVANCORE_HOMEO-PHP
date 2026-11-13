@extends('layouts.pharmacy')

@section('title', 'Supplier Invoice Report')

@php
    $f = $filters ?? [];
@endphp

@push('styles')
<style>
    .sir-page {
        min-height: calc(100vh - 7rem);
        display: flex;
        align-items: flex-start;
        justify-content: center;
        padding: 2rem 1rem;
        background: rgba(15, 23, 42, 0.35);
    }
    .sir-dialog {
        width: min(520px, 100%);
        background: #fff;
        border: 1px solid #d4d4d4;
        border-radius: 4px;
        box-shadow: 0 12px 40px rgba(15, 23, 42, 0.28);
        overflow: hidden;
    }
    .sir-dialog-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.85rem 1.1rem;
        border-bottom: 1px solid #e5e7eb;
        background: #fff;
    }
    .sir-dialog-header h1 {
        margin: 0;
        font-size: 1.35rem;
        font-weight: 700;
        color: #0f172a;
    }
    .sir-close {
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
    .sir-close:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .sir-body {
        display: grid;
        gap: 0.85rem;
        padding: 1.15rem 1.25rem 0.5rem;
    }
    .sir-field {
        display: grid;
        grid-template-columns: 7.5rem minmax(0, 1fr);
        gap: 0.65rem;
        align-items: center;
    }
    .sir-field label {
        font-size: 0.95rem;
        font-weight: 700;
        color: #111;
    }
    .sir-field input.rpt-date-input,
    .sir-field input[type="text"],
    .sir-field select {
        width: 100%;
        height: 36px;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        padding: 0 0.55rem;
        font: inherit;
        background: #fff;
        box-sizing: border-box;
    }
    .sir-field input.rpt-date-input {
        background: #e2e2ff;
        border-color: #c4c4f5;
    }
    .sir-footer {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        padding: 0.85rem 1.25rem 1.15rem;
    }
    .sir-btn-print {
        background: #00acc1 !important;
        border-color: #0097a7 !important;
        color: #fff !important;
        font-weight: 600 !important;
        padding: 0.45rem 0.95rem !important;
        border-radius: 4px !important;
    }
    .sir-btn-print:hover {
        filter: brightness(0.96);
    }
    .sir-btn-cancel {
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
    .sir-btn-cancel:hover {
        background: #e2e8f0 !important;
        color: #0f172a !important;
    }
</style>
@endpush

@section('content')
<div class="sir-page">
    <div class="sir-dialog" role="dialog" aria-modal="true" aria-labelledby="sir-title">
        <div class="sir-dialog-header">
            <h1 id="sir-title">Supplier Invoice Report</h1>
            <a class="sir-close" href="{{ route('pharmacy.home') }}" title="Close" aria-label="Close">&times;</a>
        </div>

        <form method="get" action="{{ route('reports.supplier-invoices.print') }}" id="sir-form" target="_blank">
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
            <div class="sir-body">
                <div class="sir-field">
                    <label for="sir-supplier">Supplier Name</label>
                    <input type="hidden" name="pharmacy_supplier_id" id="sir-supplier-id" value="{{ $f['pharmacy_supplier_id'] ?? '' }}">
                    <input
                        id="sir-supplier"
                        type="text"
                        list="sir-supplier-options"
                        value="{{ $selectedName($suppliers, $f['pharmacy_supplier_id'] ?? null) }}"
                        placeholder="Type to filter…"
                        autocomplete="off"
                        data-rpt-master="sir-supplier-id"
                        data-rpt-list="sir-supplier-options"
                    >
                    <datalist id="sir-supplier-options">
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->name }}" data-id="{{ $supplier->id }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="sir-field">
                    <label for="sir-date-from">Date From</label>
                    <input id="sir-date-from" class="rpt-date-input" type="text" name="date_from" value="{{ $fmtDate($f['date_from'] ?? '') }}" placeholder="DD/MM/YYYY" autocomplete="off">
                </div>
                <div class="sir-field">
                    <label for="sir-date-to">Date To</label>
                    <input id="sir-date-to" class="rpt-date-input" type="text" name="date_to" value="{{ $fmtDate($f['date_to'] ?? '') }}" placeholder="DD/MM/YYYY" autocomplete="off">
                </div>
            </div>

            <div class="sir-footer">
                <button type="submit" class="btn-primary sir-btn-print">Print</button>
                <a class="sir-btn-cancel" href="{{ route('pharmacy.home') }}">Cancel</a>
            </div>
        </form>
    </div>
</div>
@include('pharmacy.reports.partials.report-datalist-sync')
@endsection
