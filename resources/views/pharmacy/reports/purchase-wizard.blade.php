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
    .pr-field input[type="date"],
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
    .pr-field input[type="date"] {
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
            <div class="pr-body">
                <div class="pr-col">
                    <div class="pr-field">
                        <label for="pr-date-from">Date From</label>
                        <input id="pr-date-from" type="date" name="date_from" value="{{ $f['date_from'] ?? '' }}">
                    </div>
                    <div class="pr-field">
                        <label for="pr-date-to">Date To</label>
                        <input id="pr-date-to" type="date" name="date_to" value="{{ $f['date_to'] ?? '' }}">
                    </div>
                    <div class="pr-field">
                        <label for="pr-product">Product</label>
                        <select id="pr-product" name="medicine_id">
                            <option value=""></option>
                            @foreach ($medicines as $medicine)
                                <option value="{{ $medicine->id }}" @selected((string) ($f['medicine_id'] ?? '') === (string) $medicine->id)>{{ $medicine->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pr-field">
                        <label for="pr-packing">Packing</label>
                        <select id="pr-packing" name="packing_id">
                            <option value=""></option>
                            @foreach ($packings as $packing)
                                <option value="{{ $packing->id }}" @selected((string) ($f['packing_id'] ?? '') === (string) $packing->id)>{{ $packing->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pr-col">
                    <div class="pr-field">
                        <label for="pr-potency">Potency</label>
                        <select id="pr-potency" name="potency_id">
                            <option value=""></option>
                            @foreach ($potencies as $potency)
                                <option value="{{ $potency->id }}" @selected((string) ($f['potency_id'] ?? '') === (string) $potency->id)>{{ $potency->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pr-field">
                        <label for="pr-company">Company</label>
                        <select id="pr-company" name="company_id">
                            <option value=""></option>
                            @foreach ($companies as $company)
                                <option value="{{ $company->id }}" @selected((string) ($f['company_id'] ?? '') === (string) $company->id)>{{ $company->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pr-field">
                        <label for="pr-group">Group</label>
                        <select id="pr-group" name="group_id">
                            <option value=""></option>
                            @foreach ($groups as $group)
                                <option value="{{ $group->id }}" @selected((string) ($f['group_id'] ?? '') === (string) $group->id)>{{ $group->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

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
@endsection
