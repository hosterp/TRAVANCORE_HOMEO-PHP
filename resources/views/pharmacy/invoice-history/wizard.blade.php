@extends('layouts.pharmacy')

@section('title', 'Customer Invoice History')

@php
    $f = old() ?: ($filters ?? []);
@endphp

@push('styles')
<style>
    .cih-page {
        min-height: calc(100vh - 5.5rem);
        display: flex;
        align-items: flex-start;
        justify-content: center;
        padding: 2.5rem 1rem 2rem;
        background: #5a5a5a;
    }
    .cih-dialog {
        width: min(720px, 100%);
        background: #fff;
        border: 1px solid #c8c8c8;
        border-radius: 2px;
        box-shadow: 0 8px 28px rgba(0, 0, 0, 0.35);
        overflow: hidden;
    }
    .cih-dialog-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.75rem 1rem;
        border-bottom: 1px solid #e5e5e5;
        background: #fff;
    }
    .cih-dialog-header h1 {
        margin: 0;
        font-size: 1.35rem;
        font-weight: 700;
        color: #212529;
    }
    .cih-close {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 2px;
        color: #6c757d;
        text-decoration: none;
        font-size: 1.4rem;
        line-height: 1;
    }
    .cih-close:hover {
        background: #e9ecef;
        color: #212529;
    }
    .cih-subtitle {
        margin: 0;
        padding: 0.85rem 1.15rem 0.35rem;
        font-size: 1.05rem;
        font-weight: 700;
        color: #212529;
    }
    .cih-body {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.75rem 1.75rem;
        padding: 0.5rem 1.15rem 0.35rem;
    }
    .cih-field {
        display: grid;
        grid-template-columns: 7.25rem minmax(0, 1fr);
        gap: 0.55rem;
        align-items: center;
    }
    .cih-field label {
        font-size: 0.95rem;
        font-weight: 700;
        color: #111;
    }
    .cih-field input,
    .cih-field select {
        width: 100%;
        height: 34px;
        border: 1px solid #ced4da;
        border-radius: 2px;
        padding: 0 0.5rem;
        font: inherit;
        background: #fff;
        box-sizing: border-box;
    }
    .cih-field input[type="date"] {
        background: #e8e8ff;
        border-color: #c5c5f0;
    }
    .cih-or {
        grid-column: 1 / -1;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin: 0.35rem 0 0.15rem;
        color: #6f42c1;
        font-weight: 800;
        font-size: 0.95rem;
        letter-spacing: 0.04em;
    }
    .cih-or::before,
    .cih-or::after {
        content: "";
        flex: 1;
        height: 1px;
        background: #dee2e6;
    }
    .cih-invoice-row {
        grid-column: 1 / -1;
    }
    .cih-invoice-row input::placeholder {
        color: #adb5bd;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        font-size: 0.85rem;
    }
    .cih-footer {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        padding: 0.85rem 1.15rem 1.15rem;
    }
    .cih-btn-open {
        background: #2185d0 !important;
        border: 1px solid #1678c2 !important;
        color: #fff !important;
        font-weight: 700 !important;
        padding: 0.45rem 1.1rem !important;
        border-radius: 2px !important;
        cursor: pointer;
        font: inherit;
    }
    .cih-btn-open:hover {
        background: #1678c2 !important;
    }
    .cih-btn-cancel {
        background: #f1f3f5 !important;
        border: 1px solid #ced4da !important;
        color: #495057 !important;
        font-weight: 600 !important;
        padding: 0.45rem 1rem !important;
        border-radius: 2px !important;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
    }
    .cih-btn-cancel:hover {
        background: #e9ecef !important;
        color: #212529 !important;
    }
    .cih-errors {
        margin: 0 1.15rem 0.5rem;
        padding: 0.55rem 0.75rem;
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
        border-radius: 2px;
        font-size: 0.9rem;
    }
    .cih-errors ul {
        margin: 0;
        padding-left: 1.1rem;
    }
    @media (max-width: 720px) {
        .cih-body { grid-template-columns: 1fr; }
        .cih-field { grid-template-columns: 1fr; gap: 0.25rem; }
    }
</style>
@endpush

@section('content')
<div class="cih-page">
    <div class="cih-dialog" role="dialog" aria-modal="true" aria-labelledby="cih-title">
        <div class="cih-dialog-header">
            <h1 id="cih-title">Customer Invoice History</h1>
            <a class="cih-close" href="{{ route('pharmacy.home') }}" title="Close" aria-label="Close">&times;</a>
        </div>

        <h2 class="cih-subtitle">Customer Invoice History</h2>

        @if ($errors->any())
            <div class="cih-errors">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="get" action="{{ route('invoice-history.open') }}" id="cih-form">
            <div class="cih-body">
                <div class="cih-field">
                    <label for="cih-customer">Customer</label>
                    <select id="cih-customer" name="pharmacy_customer_id">
                        <option value=""></option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) ($f['pharmacy_customer_id'] ?? '') === (string) $customer->id)>{{ $customer->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="cih-field">
                    <label for="cih-fy">Financial Year</label>
                    <select id="cih-fy" name="fiscal_year_id">
                        <option value=""></option>
                        @foreach ($fiscalYears as $fy)
                            <option value="{{ $fy->id }}" @selected((string) ($f['fiscal_year_id'] ?? '') === (string) $fy->id)>{{ $fy->name ?: $fy->code }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="cih-field">
                    <label for="cih-date-from">Date From</label>
                    <input id="cih-date-from" type="date" name="date_from" value="{{ $f['date_from'] ?? '' }}">
                </div>
                <div class="cih-field">
                    <label for="cih-date-to">Date To</label>
                    <input id="cih-date-to" type="date" name="date_to" value="{{ $f['date_to'] ?? '' }}">
                </div>

                <div class="cih-or" aria-hidden="true">OR</div>

                <div class="cih-field cih-invoice-row">
                    <label for="cih-invoice-no">Invoice No</label>
                    <input
                        id="cih-invoice-no"
                        type="text"
                        name="invoice_no"
                        value="{{ $f['invoice_no'] ?? '' }}"
                        placeholder="TYPE INVOICE NUMBER"
                        autocomplete="off"
                    >
                </div>
            </div>

            <div class="cih-footer">
                <button type="submit" class="cih-btn-open">Open</button>
                <a class="cih-btn-cancel" href="{{ route('pharmacy.home') }}">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
