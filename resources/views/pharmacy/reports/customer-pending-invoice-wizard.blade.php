@extends('layouts.pharmacy')

@section('title', 'Customer Pending Invoice Report')

@php
    $f = $filters ?? [];
@endphp

@push('styles')
<style>
    .cpir-page {
        min-height: calc(100vh - 7rem);
        display: flex;
        align-items: flex-start;
        justify-content: center;
        padding: 2rem 1rem;
        background: rgba(15, 23, 42, 0.35);
    }
    .cpir-dialog {
        width: min(720px, 100%);
        background: #fff;
        border: 1px solid #d4d4d4;
        border-radius: 4px;
        box-shadow: 0 12px 40px rgba(15, 23, 42, 0.28);
        overflow: hidden;
    }
    .cpir-dialog-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.85rem 1.1rem;
        border-bottom: 1px solid #e5e7eb;
        background: #fff;
    }
    .cpir-dialog-header h1 {
        margin: 0;
        font-size: 1.35rem;
        font-weight: 700;
        color: #0f172a;
    }
    .cpir-close {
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
    .cpir-close:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .cpir-body {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.85rem 1.5rem;
        padding: 1.15rem 1.25rem 0.5rem;
    }
    .cpir-field {
        display: grid;
        grid-template-columns: 8.5rem minmax(0, 1fr);
        gap: 0.65rem;
        align-items: center;
    }
    .cpir-field label {
        font-size: 0.95rem;
        font-weight: 700;
        color: #111;
    }
    .cpir-field input.rpt-date-input,
    .cpir-field input[type="text"],
    .cpir-field select {
        width: 100%;
        height: 36px;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        padding: 0 0.55rem;
        font: inherit;
        background: #fff;
        box-sizing: border-box;
    }
    .cpir-field input.rpt-date-input {
        background: #e2e2ff;
        border-color: #c4c4f5;
    }
    .cpir-footer {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        padding: 0.85rem 1.25rem 1.15rem;
    }
    .cpir-btn-view {
        background: #00acc1 !important;
        border-color: #0097a7 !important;
        color: #fff !important;
        font-weight: 600 !important;
        padding: 0.45rem 0.95rem !important;
        border-radius: 4px !important;
    }
    .cpir-btn-view:hover {
        filter: brightness(0.96);
    }
    .cpir-btn-secondary {
        background: #f1f5f9 !important;
        border: 1px solid #cbd5e1 !important;
        color: #334155 !important;
        font-weight: 600 !important;
        padding: 0.45rem 0.95rem !important;
        border-radius: 4px !important;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        cursor: pointer;
        font: inherit;
    }
    .cpir-btn-secondary:hover {
        background: #e2e8f0 !important;
        color: #0f172a !important;
    }
    @media (max-width: 720px) {
        .cpir-body {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<div class="cpir-page">
    <div class="cpir-dialog" role="dialog" aria-modal="true" aria-labelledby="cpir-title">
        <div class="cpir-dialog-header">
            <h1 id="cpir-title">Customer Pending Invoice Report</h1>
            <a class="cpir-close" href="{{ route('pharmacy.home') }}" title="Close" aria-label="Close">&times;</a>
        </div>

        <form method="get" id="cpir-form">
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
            <div class="cpir-body">
                <div class="cpir-field">
                    <label for="cpir-customer">Customer</label>
                    <input type="hidden" name="pharmacy_customer_id" id="cpir-customer-id" value="{{ $f['pharmacy_customer_id'] ?? '' }}">
                    <input
                        id="cpir-customer"
                        type="text"
                        list="cpir-customer-options"
                        value="{{ $selectedName($customers, $f['pharmacy_customer_id'] ?? null) }}"
                        placeholder="Type to filter…"
                        autocomplete="off"
                        data-rpt-master="cpir-customer-id"
                        data-rpt-list="cpir-customer-options"
                    >
                    <datalist id="cpir-customer-options">
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->name }}" data-id="{{ $customer->id }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="cpir-field">
                    <label for="cpir-date-from">Date From</label>
                    <input id="cpir-date-from" class="rpt-date-input" type="text" name="date_from" value="{{ $fmtDate($f['date_from'] ?? '') }}" placeholder="DD/MM/YYYY" autocomplete="off">
                </div>

                <div class="cpir-field">
                    <label for="cpir-responsible">Responsible Person</label>
                    <input type="hidden" name="responsible_person_id" id="cpir-responsible-id" value="{{ $f['responsible_person_id'] ?? '' }}">
                    <input
                        id="cpir-responsible"
                        type="text"
                        list="cpir-responsible-options"
                        value="{{ $selectedName($responsibles, $f['responsible_person_id'] ?? null) }}"
                        placeholder="Type to filter…"
                        autocomplete="off"
                        data-rpt-master="cpir-responsible-id"
                        data-rpt-list="cpir-responsible-options"
                    >
                    <datalist id="cpir-responsible-options">
                        @foreach ($responsibles as $responsible)
                            <option value="{{ $responsible->name }}" data-id="{{ $responsible->id }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="cpir-field">
                    <label for="cpir-date-to">Date To</label>
                    <input id="cpir-date-to" class="rpt-date-input" type="text" name="date_to" value="{{ $fmtDate($f['date_to'] ?? '') }}" placeholder="DD/MM/YYYY" autocomplete="off">
                </div>
            </div>

            <div class="cpir-footer">
                <button
                    type="submit"
                    class="btn-primary cpir-btn-view"
                    formaction="{{ route('reports.customer-pending-invoices.view') }}"
                >View</button>
                <button
                    type="submit"
                    class="cpir-btn-secondary"
                    formaction="{{ route('reports.customer-pending-invoices.print') }}"
                    formtarget="_blank"
                >Print PDF</button>
                <a class="cpir-btn-secondary" href="{{ route('pharmacy.home') }}">Cancel</a>
            </div>
        </form>
    </div>
</div>
@include('pharmacy.reports.partials.report-datalist-sync')
@endsection
