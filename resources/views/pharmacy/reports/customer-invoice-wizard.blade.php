@extends('layouts.pharmacy')

@section('title', 'Customer Invoice Report')

@php
    $f = $filters ?? [];
@endphp

@push('styles')
<style>
    .cir-page {
        min-height: calc(100vh - 7rem);
        display: flex;
        align-items: flex-start;
        justify-content: center;
        padding: 2rem 1rem;
        background: rgba(15, 23, 42, 0.35);
    }
    .cir-dialog {
        width: min(760px, 100%);
        background: #fff;
        border: 1px solid #d4d4d4;
        border-radius: 4px;
        box-shadow: 0 12px 40px rgba(15, 23, 42, 0.28);
        overflow: hidden;
    }
    .cir-dialog-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.85rem 1.1rem;
        border-bottom: 1px solid #e5e7eb;
        background: #fff;
    }
    .cir-dialog-header h1 {
        margin: 0;
        font-size: 1.35rem;
        font-weight: 700;
        color: #0f172a;
    }
    .cir-close {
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
    .cir-close:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .cir-body {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.85rem 1.5rem;
        padding: 1.15rem 1.25rem 0.5rem;
    }
    .cir-field {
        display: grid;
        grid-template-columns: 6.5rem minmax(0, 1fr);
        gap: 0.65rem;
        align-items: center;
    }
    .cir-field label {
        font-size: 0.95rem;
        font-weight: 700;
        color: #111;
    }
    .cir-field input.rpt-date-input,
    .cir-field input[type="text"],
    .cir-field select {
        width: 100%;
        height: 36px;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        padding: 0 0.55rem;
        font: inherit;
        background: #fff;
        box-sizing: border-box;
    }
    .cir-field input.rpt-date-input {
        background: #e2e2ff;
        border-color: #c4c4f5;
    }
    .cir-footer {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        padding: 0.85rem 1.25rem 1.15rem;
    }
    .cir-btn-print {
        background: #00acc1 !important;
        border-color: #0097a7 !important;
        color: #fff !important;
        font-weight: 600 !important;
        padding: 0.45rem 0.95rem !important;
        border-radius: 4px !important;
    }
    .cir-btn-print:hover {
        filter: brightness(0.96);
    }
    .cir-btn-cancel {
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
    .cir-btn-cancel:hover {
        background: #e2e8f0 !important;
        color: #0f172a !important;
    }
    @media (max-width: 720px) {
        .cir-body {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<div class="cir-page">
    <div class="cir-dialog" role="dialog" aria-modal="true" aria-labelledby="cir-title">
        <div class="cir-dialog-header">
            <h1 id="cir-title">Customer Invoice Report</h1>
            <a class="cir-close" href="{{ route('pharmacy.home') }}" title="Close" aria-label="Close">&times;</a>
        </div>

        <form method="get" action="{{ route('reports.customer-invoices.print') }}" id="cir-form" target="_blank">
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
            <div class="cir-body">
                <div class="cir-field">
                    <label for="cir-date-from">Date From</label>
                    <input id="cir-date-from" class="rpt-date-input" type="text" name="date_from" value="{{ $fmtDate($f['date_from'] ?? '') }}" placeholder="dd/mm/yyyy" autocomplete="off">
                </div>
                <div class="cir-field">
                    <label for="cir-date-to">Date To</label>
                    <input id="cir-date-to" class="rpt-date-input" type="text" name="date_to" value="{{ $fmtDate($f['date_to'] ?? '') }}" placeholder="dd/mm/yyyy" autocomplete="off">
                </div>

                <div class="cir-field">
                    <label for="cir-customer">Customer</label>
                    <input type="hidden" name="pharmacy_customer_id" id="cir-customer-id" value="{{ $f['pharmacy_customer_id'] ?? '' }}">
                    <input
                        id="cir-customer"
                        type="text"
                        list="cir-customer-options"
                        value="{{ $selectedName($customers, $f['pharmacy_customer_id'] ?? null) }}"
                        placeholder="Type to filter…"
                        autocomplete="off"
                        data-rpt-master="cir-customer-id"
                        data-rpt-list="cir-customer-options"
                    >
                    <datalist id="cir-customer-options">
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->name }}" data-id="{{ $customer->id }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="cir-field">
                    <label for="cir-product">Product</label>
                    <input type="hidden" name="medicine_id" id="cir-product-id" value="{{ $f['medicine_id'] ?? '' }}">
                    <input
                        id="cir-product"
                        type="text"
                        list="cir-product-options"
                        value="{{ $selectedName($medicines, $f['medicine_id'] ?? null) }}"
                        placeholder="Type to filter…"
                        autocomplete="off"
                        data-rpt-master="cir-product-id"
                        data-rpt-list="cir-product-options"
                    >
                    <datalist id="cir-product-options">
                        @foreach ($medicines as $medicine)
                            <option value="{{ $medicine->name }}" data-id="{{ $medicine->id }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <div class="cir-field">
                    <label for="cir-potency">Potency</label>
                    <input type="hidden" name="potency_id" id="cir-potency-id" value="{{ $f['potency_id'] ?? '' }}">
                    <input
                        id="cir-potency"
                        type="text"
                        list="cir-potency-options"
                        value="{{ $selectedName($potencies, $f['potency_id'] ?? null) }}"
                        placeholder="Type to filter…"
                        autocomplete="off"
                        data-rpt-master="cir-potency-id"
                        data-rpt-list="cir-potency-options"
                    >
                    <datalist id="cir-potency-options">
                        @foreach ($potencies as $potency)
                            <option value="{{ $potency->name }}" data-id="{{ $potency->id }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="cir-field">
                    <label for="cir-group">Group</label>
                    <input type="hidden" name="group_id" id="cir-group-id" value="{{ $f['group_id'] ?? '' }}">
                    <input
                        id="cir-group"
                        type="text"
                        list="cir-group-options"
                        value="{{ $selectedName($groups, $f['group_id'] ?? null) }}"
                        placeholder="Type to filter…"
                        autocomplete="off"
                        data-rpt-master="cir-group-id"
                        data-rpt-list="cir-group-options"
                    >
                    <datalist id="cir-group-options">
                        @foreach ($groups as $group)
                            <option value="{{ $group->name }}" data-id="{{ $group->id }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <div class="cir-field">
                    <label for="cir-company">Company</label>
                    <input type="hidden" name="company_id" id="cir-company-id" value="{{ $f['company_id'] ?? '' }}">
                    <input
                        id="cir-company"
                        type="text"
                        list="cir-company-options"
                        value="{{ $selectedName($companies, $f['company_id'] ?? null) }}"
                        placeholder="Type to filter…"
                        autocomplete="off"
                        data-rpt-master="cir-company-id"
                        data-rpt-list="cir-company-options"
                    >
                    <datalist id="cir-company-options">
                        @foreach ($companies as $company)
                            <option value="{{ $company->name }}" data-id="{{ $company->id }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="cir-field">
                    <label for="cir-packing">Packing</label>
                    <input type="hidden" name="packing_id" id="cir-packing-id" value="{{ $f['packing_id'] ?? '' }}">
                    <input
                        id="cir-packing"
                        type="text"
                        list="cir-packing-options"
                        value="{{ $selectedName($packings, $f['packing_id'] ?? null) }}"
                        placeholder="Type to filter…"
                        autocomplete="off"
                        data-rpt-master="cir-packing-id"
                        data-rpt-list="cir-packing-options"
                    >
                    <datalist id="cir-packing-options">
                        @foreach ($packings as $packing)
                            <option value="{{ $packing->name }}" data-id="{{ $packing->id }}"></option>
                        @endforeach
                    </datalist>
                </div>
            </div>

            <div class="cir-footer">
                <button type="submit" class="btn-primary cir-btn-print">Print</button>
                <a class="cir-btn-cancel" href="{{ route('pharmacy.home') }}">Cancel</a>
            </div>
        </form>
    </div>
</div>
@include('pharmacy.reports.partials.report-datalist-sync')
@endsection
