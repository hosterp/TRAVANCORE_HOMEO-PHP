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
    .cir-field input[type="date"],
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
    .cir-field input[type="date"] {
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
            <div class="cir-body">
                <div class="cir-field">
                    <label for="cir-date-from">Date From</label>
                    <input id="cir-date-from" type="date" name="date_from" value="{{ $f['date_from'] ?? '' }}">
                </div>
                <div class="cir-field">
                    <label for="cir-date-to">Date To</label>
                    <input id="cir-date-to" type="date" name="date_to" value="{{ $f['date_to'] ?? '' }}">
                </div>

                <div class="cir-field">
                    <label for="cir-customer">Customer</label>
                    <select id="cir-customer" name="pharmacy_customer_id">
                        <option value=""></option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) ($f['pharmacy_customer_id'] ?? '') === (string) $customer->id)>{{ $customer->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="cir-field">
                    <label for="cir-product">Product</label>
                    <select id="cir-product" name="medicine_id">
                        <option value=""></option>
                        @foreach ($medicines as $medicine)
                            <option value="{{ $medicine->id }}" @selected((string) ($f['medicine_id'] ?? '') === (string) $medicine->id)>{{ $medicine->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="cir-field">
                    <label for="cir-potency">Potency</label>
                    <select id="cir-potency" name="potency_id">
                        <option value=""></option>
                        @foreach ($potencies as $potency)
                            <option value="{{ $potency->id }}" @selected((string) ($f['potency_id'] ?? '') === (string) $potency->id)>{{ $potency->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="cir-field">
                    <label for="cir-group">Group</label>
                    <select id="cir-group" name="group_id">
                        <option value=""></option>
                        @foreach ($groups as $group)
                            <option value="{{ $group->id }}" @selected((string) ($f['group_id'] ?? '') === (string) $group->id)>{{ $group->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="cir-field">
                    <label for="cir-company">Company</label>
                    <select id="cir-company" name="company_id">
                        <option value=""></option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}" @selected((string) ($f['company_id'] ?? '') === (string) $company->id)>{{ $company->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="cir-field">
                    <label for="cir-packing">Packing</label>
                    <select id="cir-packing" name="packing_id">
                        <option value=""></option>
                        @foreach ($packings as $packing)
                            <option value="{{ $packing->id }}" @selected((string) ($f['packing_id'] ?? '') === (string) $packing->id)>{{ $packing->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="cir-footer">
                <button type="submit" class="btn-primary cir-btn-print">Print</button>
                <a class="cir-btn-cancel" href="{{ route('pharmacy.home') }}">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
