@extends('layouts.pharmacy')

@section('title', 'Purchase Order')

@push('styles')
<style>
    .pharmacy-main:has(.po-form-page) {
        max-width: none !important;
        width: 100% !important;
        padding: 0.85rem 1.25rem 1.5rem !important;
        box-sizing: border-box !important;
    }
    .list-page.po-form-page,
    .po-form-page {
        max-width: none !important;
        width: 100% !important;
        margin: 0 !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        box-sizing: border-box !important;
    }
    .po-form-page .list-panel,
    .po-form-page .form-panel {
        max-width: none !important;
        width: 100% !important;
    }
    .po-form-page .po-topbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 0.85rem;
    }
    .po-form-page .po-actions {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 0.45rem;
        align-items: center;
    }
    .po-form-page .po-pager {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        margin: 0 0.25rem;
        font-size: 0.85rem;
        font-weight: 700;
        color: #334155;
    }
    .po-form-page .po-pager a {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        background: #fff;
        color: #334155;
        text-decoration: none;
    }
    .po-form-page .po-pager a.is-disabled {
        opacity: 0.4;
        pointer-events: none;
    }
    .po-form-page .po-status {
        display: inline-flex;
        gap: 0.35rem;
        flex-wrap: wrap;
    }
    .po-form-page .po-status-pill {
        display: inline-flex;
        align-items: center;
        min-height: 30px;
        padding: 0.15rem 0.7rem;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #64748b;
        font-size: 0.78rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .po-form-page .po-status-pill.is-active {
        background: #ede9fe;
        border-color: #a78bfa;
        color: #5b21b6;
    }
    .po-form-page .po-title {
        color: #dc2626;
        font-weight: 800;
        font-size: 1.35rem;
        letter-spacing: 0.01em;
        margin: 0 0 0.85rem;
    }
    /* Filter block: label / value cells inside the app's card styling. */
    .po-form-page .po-filter-grid {
        display: grid;
        grid-template-columns: 96px minmax(0, 1.4fr) 88px minmax(0, 1.1fr) 76px minmax(0, 1fr);
        margin-bottom: 1rem;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
        overflow: hidden;
    }
    .po-form-page .po-filter-label,
    .po-form-page .po-filter-value {
        border-right: 1px solid #eef2f7;
        border-bottom: 1px solid #eef2f7;
        box-sizing: border-box;
        min-width: 0;
    }
    /* Outer card border supplies the right / bottom edges — keep cells hairline-only. */
    .po-form-page .po-filter-grid > :nth-child(6n),
    .po-form-page .po-filter-grid > :nth-child(16) {
        border-right: 0;
    }
    .po-form-page .po-filter-grid > :nth-child(n+13) {
        border-bottom: 0;
    }
    .po-form-page .po-filter-label {
        display: flex;
        align-items: center;
        padding: 0.35rem 0.65rem;
        background: #f8fafc;
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #334155;
        white-space: nowrap;
    }
    .po-form-page .po-filter-label label {
        margin: 0;
        font: inherit;
        color: inherit;
        cursor: default;
    }
    .po-form-page .po-filter-value {
        display: flex;
        align-items: center;
        padding: 0.22rem 0.3rem;
    }
    .po-form-page .po-filter-value > input,
    .po-form-page .po-filter-value select:not(.invoice-master-select-sr),
    .po-form-page .po-filter-value .invoice-master-combobox .js-master-combobox-search {
        width: 100%;
        height: 34px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 0 0.5rem;
        background: #fff;
        font: inherit;
        color: #0f172a;
        box-sizing: border-box;
    }
    .po-form-page .po-filter-value > input:focus,
    .po-form-page .po-filter-value .invoice-master-combobox .js-master-combobox-search:focus {
        outline: none;
        border-color: #4facfe;
        box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.16);
    }
    .po-form-page .po-field-accent > input,
    .po-form-page .po-field-accent .invoice-master-combobox .js-master-combobox-search {
        background: #f3e8ff;
        border-color: #c4b5fd;
    }
    .po-form-page .po-filter-value.is-locked > input,
    .po-form-page .po-filter-value.is-locked select:not(.invoice-master-select-sr),
    .po-form-page .po-filter-value.is-locked .invoice-master-combobox .js-master-combobox-search {
        pointer-events: none;
        background: #f8fafc;
        border-color: #e2e8f0;
        color: #334155;
    }
    .po-form-page .po-field-accent.is-locked > input,
    .po-form-page .po-field-accent.is-locked .invoice-master-combobox .js-master-combobox-search {
        background: #f3e8ff;
        border-color: #c4b5fd;
    }
    .po-form-page .po-field {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        align-items: center;
    }
    /* Style only real inputs / non-combobox selects — never the hidden master <select>. */
    .po-form-page .po-field select:not(.invoice-master-select-sr),
    .po-form-page .po-field > input,
    .po-form-page .po-field .invoice-master-combobox .js-master-combobox-search {
        height: 36px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 0 0.55rem;
        background: #fff;
        font: inherit;
        width: 100%;
        box-sizing: border-box;
    }
    /* FTC-210: force-hide combobox backing selects so fields look/type like editable inputs. */
    .po-form-page .invoice-master-combobox > select.invoice-master-select-sr {
        position: absolute !important;
        width: 1px !important;
        height: 1px !important;
        min-width: 0 !important;
        max-width: none !important;
        padding: 0 !important;
        margin: -1px !important;
        overflow: hidden !important;
        clip: rect(0, 0, 0, 0) !important;
        clip-path: inset(50%) !important;
        border: 0 !important;
        opacity: 0 !important;
        pointer-events: none !important;
    }
    .po-form-page .po-filter-grid .invoice-master-combobox,
    .po-form-page #po-orders-body td:has(.invoice-master-combobox) {
        overflow: visible;
    }
    .po-form-page .po-line-select-wrap {
        min-width: 6.5rem;
        max-width: 12rem;
    }
    .po-form-page .po-line-select-wrap .js-master-combobox-search {
        height: 32px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 0 0.35rem;
        font: inherit;
        background: #fff;
        width: 100%;
        box-sizing: border-box;
    }
    .po-form-page .po-tabs {
        display: flex;
        gap: 0.15rem;
        border-bottom: 2px solid #e2e8f0;
        margin-bottom: 0.65rem;
    }
    .po-form-page .po-tab {
        appearance: none;
        border: 0;
        background: transparent;
        padding: 0.45rem 0.9rem;
        font: inherit;
        font-weight: 800;
        color: #64748b;
        cursor: pointer;
        border-bottom: 2px solid transparent;
        margin-bottom: -2px;
    }
    .po-form-page .po-tab.is-active {
        color: #dc2626;
        border-bottom-color: #dc2626;
    }
    .po-form-page .po-panel { display: none; }
    .po-form-page .po-panel.is-active { display: block; }
    .po-form-page .pro-table thead th {
        background: #38bdf8;
        color: #fff;
        border-bottom-color: #0ea5e9;
        font-size: 0.78rem;
        font-weight: 800;
        text-transform: none;
    }
    .po-form-page .po-new-order {
        width: 5.5rem;
        height: 32px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 0 0.35rem;
        text-align: right;
        font: inherit;
    }
    /* Focus highlight on the order-line grid: amber field, mint cell. */
    .po-form-page #po-orders-body .po-line-select-wrap .js-master-combobox-search:focus,
    .po-form-page #po-orders-body .po-new-order:focus {
        outline: none;
        border-color: #fcd34d;
        background: #fef3c7;
        box-shadow: 0 0 0 3px rgba(254, 243, 199, 0.45);
    }
    .po-form-page #po-orders-body td:has(input:focus),
    .po-form-page #po-orders-body td:has(select:focus) {
        background: #ecfdf5;
        box-shadow: inset 0 0 0 2px #22c55e;
    }
    .po-form-page select.po-line-select:not(.invoice-master-select-sr) {
        width: 100%;
        min-width: 6.5rem;
        max-width: 12rem;
        height: 32px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 0 0.35rem;
        font: inherit;
        background: #fff;
    }
    .po-form-page .po-line-actions {
        width: 4.5rem;
        text-align: center;
        white-space: nowrap;
    }
    .po-form-page .po-line-save {
        appearance: none;
        border: 0;
        background: #2563eb;
        color: #fff;
        border-radius: 4px;
        padding: 0.2rem 0.45rem;
        font-size: 0.72rem;
        font-weight: 700;
        cursor: pointer;
        margin-right: 0.2rem;
    }
    .po-form-page .po-line-delete {
        appearance: none;
        border: 0;
        background: transparent;
        color: #64748b;
        cursor: pointer;
        padding: 0.2rem;
    }
    .po-form-page .po-line-delete:hover { color: #dc2626; }

    /* ---- Redesigned order-line grid ---- */
    .po-form-page .po-lines-table {
        border-collapse: separate;
        border-spacing: 0;
        table-layout: fixed;
        width: 100%;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }
    .po-form-page .po-lines-table thead th {
        border: 0;
        padding: 0.5rem 0.4rem;
        font-size: 0.68rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        white-space: nowrap;
        position: sticky;
        top: 0;
        z-index: 2;
    }
    .po-form-page .po-lines-table thead th.num { text-align: right; }
    .po-form-page .po-lines-table tbody td {
        height: 46px;
        padding: 0.28rem 0.4rem;
        vertical-align: middle;
        border: 0;
        border-bottom: 1px solid #eef2f7;
        background: #fff;
        overflow: visible;
    }
    .po-form-page .po-lines-table tbody tr:last-child td { border-bottom: 0; }
    .po-form-page .po-lines-table tbody tr:nth-child(even) td { background: #fcfdfd; }
    .po-form-page .po-lines-table tbody tr:hover td { background: #f6fbf9; }
    .po-form-page .po-lines-table tbody td.num { text-align: right; }
    .po-form-page .po-lines-table .po-orders-empty td,
    .po-form-page .po-lines-table .empty-row {
        height: auto;
        padding: 1.1rem 0.75rem;
        color: #64748b;
        font-size: 0.82rem;
        text-align: center;
        background: #fff;
    }
    .po-form-page .po-lines-table .po-line-select-wrap {
        min-width: 0;
        max-width: none;
        width: 100%;
    }
    .po-form-page .po-lines-table .po-line-select-wrap .js-master-combobox-search {
        height: 32px;
        width: 100%;
        border: 1px solid #e2e8f0;
        border-radius: 7px;
        padding: 0 0.45rem;
        background: #fff;
        font-size: 0.85rem;
        color: #0f172a;
        transition: border-color 0.12s ease, background 0.12s ease, box-shadow 0.12s ease;
    }
    .po-form-page .po-lines-table .po-line-select-wrap .js-master-combobox-search:hover {
        border-color: #cbd5e1;
        background: #fbfdfc;
    }
    .po-form-page .po-lines-table .po-new-order {
        height: 32px;
        width: 100%;
        border: 1px solid #e2e8f0;
        border-radius: 7px;
        padding: 0 0.45rem;
        background: #fff;
        font-size: 0.85rem;
        font-weight: 700;
        text-align: right;
        transition: border-color 0.12s ease, background 0.12s ease;
    }
    .po-form-page .po-lines-table .po-new-order:hover { border-color: #cbd5e1; }
    .po-form-page .po-lines-table .po-line-actions {
        width: auto;
        padding-right: 0.55rem;
        text-align: right;
    }
    .po-form-page .po-lines-table .po-line-actions form { display: inline; }
    .po-form-page .po-lines-table .po-line-delete {
        width: 28px;
        height: 28px;
        border-radius: 7px;
        color: #94a3b8;
        line-height: 1;
        transition: color 0.12s ease, background 0.12s ease;
    }
    .po-form-page .po-lines-table .po-line-delete:hover {
        color: #dc2626;
        background: #fef2f2;
    }
    .po-form-page .po-lines-table .po-line-save {
        border-radius: 7px;
        padding: 0.25rem 0.55rem;
    }
    .po-form-page #po-orders-add-line {
        display: block;
        width: 100%;
        margin-top: 0.45rem;
        padding: 0.5rem 0.75rem;
        border: 1px dashed #94a3b8;
        border-radius: 9px;
        background: #fff;
        color: #0f766e;
        font-weight: 700;
        font-size: 0.82rem;
        text-align: left;
        cursor: pointer;
        transition: border-color 0.12s ease, background 0.12s ease, color 0.12s ease;
    }
    .po-form-page #po-orders-add-line:hover {
        border-color: #0d9488;
        background: #f0fdfa;
        color: #115e59;
    }
    .po-history-modal[hidden] { display: none !important; }
    .po-history-modal {
        position: fixed;
        inset: 0;
        z-index: 80;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }
    .po-history-backdrop {
        position: absolute;
        inset: 0;
        background: rgba(15, 23, 42, 0.45);
    }
    .po-history-dialog {
        position: relative;
        width: min(1100px, 96vw);
        max-height: 88vh;
        display: flex;
        flex-direction: column;
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.28);
        overflow: hidden;
    }
    .po-history-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.75rem 1rem;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .po-history-header h2 {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 800;
        color: #0f172a;
    }
    .po-history-close {
        appearance: none;
        border: 0;
        background: transparent;
        font-size: 1.4rem;
        line-height: 1;
        color: #64748b;
        cursor: pointer;
    }
    .po-history-body { padding: 0.85rem 1rem; overflow: auto; }
    .po-history-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem 1.25rem;
        align-items: end;
        margin-bottom: 0.85rem;
    }
    .po-history-meta .po-field { grid-template-columns: auto minmax(8rem, 12rem); }
    .po-history-supplier {
        color: #dc2626;
        font-weight: 800;
        font-size: 0.95rem;
    }
    .po-history-footer {
        display: flex;
        gap: 0.5rem;
        padding: 0.75rem 1rem;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .po-history-pick {
        appearance: none;
        border: 0;
        background: transparent;
        color: #2563eb;
        cursor: pointer;
        padding: 0.2rem 0.35rem;
    }
    .po-history-pick:hover { color: #1d4ed8; }
    .po-history-modal .pro-table thead th {
        background: #38bdf8;
        color: #fff;
        white-space: nowrap;
    }
    body.po-history-open { overflow: hidden; }
    @media (max-width: 1100px) {
        .po-form-page .po-filter-grid { grid-template-columns: 1fr; }
        .po-form-page .po-field { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
@php
    $isConfirmed = $purchaseOrder !== null;
    $state = $purchaseOrder?->state ?? 'draft';
    $filtersLocked = $isConfirmed;
    $filterSupplierLabel = optional($suppliers->firstWhere('id', $filters['pharmacy_supplier_id'] ?? null))->name ?? '';
    $filterMedicineLabel = optional($medicines->firstWhere('id', $filters['medicine_id'] ?? null))->name ?? '';
    $filterPotencyLabel = optional($potencies->firstWhere('id', $filters['potency_id'] ?? null))->name ?? '';
    $filterCompanyLabel = optional($companies->firstWhere('id', $filters['company_id'] ?? null))->name ?? '';
    $filterPackingLabel = optional($packings->firstWhere('id', $filters['packing_id'] ?? null))->name ?? '';
    $filterGroupLabel = optional($groups->firstWhere('id', $filters['group_id'] ?? null))->name ?? '';
@endphp
<div class="list-page invoice-page po-form-page">
    @if (session('status'))
        <div class="alert alert-success" style="margin-bottom: 0.75rem;">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" style="margin-bottom: 0.75rem;">{{ $errors->first() }}</div>
    @endif

    <div class="po-topbar">
        <div class="po-actions">
            <a class="btn-ghost btn-sm" href="{{ route('purchase-orders.index') }}">Back</a>
            <a class="btn-primary btn-sm" href="{{ route('purchase-orders.create') }}">New</a>

            @if ($isConfirmed && $pager)
                <span class="po-pager" aria-label="Purchase order pager">
                    @if ($pager['previous_id'])
                        <a href="{{ route('purchase-orders.show', $pager['previous_id']) }}" title="Previous">&lsaquo;</a>
                    @else
                        <a href="#" class="is-disabled" aria-disabled="true">&lsaquo;</a>
                    @endif
                    <span>{{ $pager['position'] }} / {{ $pager['total'] }}</span>
                    @if ($pager['next_id'])
                        <a href="{{ route('purchase-orders.show', $pager['next_id']) }}" title="Next">&rsaquo;</a>
                    @else
                        <a href="#" class="is-disabled" aria-disabled="true">&rsaquo;</a>
                    @endif
                </span>
            @endif

            @if ($isConfirmed)
                @if ($state !== 'purchased')
                    <form method="post" action="{{ route('purchase-orders.purchase', $purchaseOrder) }}" style="display:inline;">
                        @csrf
                        <button type="submit" class="btn-primary btn-sm">Purchase</button>
                    </form>
                @endif
                <button type="button" class="btn-ghost btn-sm" id="po-history-open">Previous Purchase History</button>
                <a class="btn-ghost btn-sm" href="{{ route('purchase-orders.print-excel', $purchaseOrder) }}">Print Excel</a>
                <a class="btn-ghost btn-sm" href="{{ route('purchase-orders.print-pdf', $purchaseOrder) }}" target="_blank">Print PDF</a>
            @else
                <button type="button" class="btn-primary btn-sm" id="po-stock-load">Stock Load</button>
                <button type="submit" class="btn-primary btn-sm" id="po-create-order" form="po-create-form">Create Order</button>
                <button type="button" class="btn-ghost btn-sm" id="po-history-open">Previous Purchase History</button>
            @endif
        </div>
        <div class="po-status" aria-label="Purchase order status">
            <span class="po-status-pill {{ $state === 'draft' ? 'is-active' : '' }}">Draft</span>
            <span class="po-status-pill {{ $state === 'order' ? 'is-active' : '' }}">Order</span>
            <span class="po-status-pill {{ $state === 'purchased' ? 'is-active' : '' }}">Purchased</span>
        </div>
    </div>

    <h1 class="po-title">Purchase Order{{ $isConfirmed ? ' / '.$purchaseOrder->name : '' }}</h1>

    <form
        method="{{ $isConfirmed ? 'get' : 'post' }}"
        action="{{ $isConfirmed ? '#' : route('purchase-orders.store') }}"
        id="po-create-form"
    >
        @unless ($isConfirmed)
            @csrf
        @endunless

        <div class="po-filter-grid">
            <div class="po-filter-label"><label for="po-supplier-search">Supplier</label></div>
            <div class="po-filter-value po-field-accent {{ $filtersLocked ? 'is-locked' : '' }}">
                <div class="invoice-master-combobox" data-create-url="{{ route('masters.suppliers.quick-store') }}">
                    <select
                        id="po-supplier"
                        name="pharmacy_supplier_id"
                        class="invoice-master-select-sr"
                        @disabled($filtersLocked)
                        @unless($filtersLocked) required @endunless
                        tabindex="-1"
                        aria-hidden="true"
                    >
                        <option value="">—</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((string) ($filters['pharmacy_supplier_id'] ?? '') === (string) $supplier->id)>
                                {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                    <input
                        type="text"
                        id="po-supplier-search"
                        class="js-master-combobox-search"
                        value="{{ $filterSupplierLabel }}"
                        aria-label="Supplier"
                        autocomplete="off"
                        aria-autocomplete="list"
                        aria-expanded="false"
                        @disabled($filtersLocked)
                    >
                    <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
                </div>
            </div>
            <div class="po-filter-label"><label for="po-medicine-search">Medicine</label></div>
            <div class="po-filter-value {{ $filtersLocked ? 'is-locked' : '' }}">
                <div class="invoice-master-combobox" data-create-url="{{ route('masters.medicines.quick-store') }}">
                    <select id="po-medicine" name="medicine_id" class="invoice-master-select-sr" @disabled($filtersLocked) tabindex="-1" aria-hidden="true">
                        <option value="">—</option>
                        @foreach ($medicines as $medicine)
                            <option value="{{ $medicine->id }}" @selected((string) ($filters['medicine_id'] ?? '') === (string) $medicine->id)>
                                {{ $medicine->name }}
                            </option>
                        @endforeach
                    </select>
                    <input type="text" id="po-medicine-search" class="js-master-combobox-search" value="{{ $filterMedicineLabel }}" aria-label="Medicine" autocomplete="off" aria-autocomplete="list" aria-expanded="false" @disabled($filtersLocked)>
                    <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
                </div>
            </div>
            <div class="po-filter-label"><label for="po-potency-search">Potency</label></div>
            <div class="po-filter-value {{ $filtersLocked ? 'is-locked' : '' }}">
                <div class="invoice-master-combobox" data-create-url="{{ route('masters.potencies.quick-store') }}">
                    <select id="po-potency" name="potency_id" class="invoice-master-select-sr" @disabled($filtersLocked) tabindex="-1" aria-hidden="true">
                        <option value="">—</option>
                        @foreach ($potencies as $potency)
                            <option value="{{ $potency->id }}" @selected((string) ($filters['potency_id'] ?? '') === (string) $potency->id)>
                                {{ $potency->name }}
                            </option>
                        @endforeach
                    </select>
                    <input type="text" id="po-potency-search" class="js-master-combobox-search" value="{{ $filterPotencyLabel }}" aria-label="Potency" autocomplete="off" aria-autocomplete="list" aria-expanded="false" @disabled($filtersLocked)>
                    <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
                </div>
            </div>

            <div class="po-filter-label"><label for="po-company-search">Company</label></div>
            <div class="po-filter-value {{ $filtersLocked ? 'is-locked' : '' }}">
                <div class="invoice-master-combobox" data-create-url="{{ route('masters.companies.quick-store') }}">
                    <select id="po-company" name="company_id" class="invoice-master-select-sr" @disabled($filtersLocked) tabindex="-1" aria-hidden="true">
                        <option value="">—</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}" @selected((string) ($filters['company_id'] ?? '') === (string) $company->id)>
                                {{ $company->name }}
                            </option>
                        @endforeach
                    </select>
                    <input type="text" id="po-company-search" class="js-master-combobox-search" value="{{ $filterCompanyLabel }}" aria-label="Company" autocomplete="off" aria-autocomplete="list" aria-expanded="false" @disabled($filtersLocked)>
                    <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
                </div>
            </div>
            <div class="po-filter-label"><label for="po-packing-search">Packing</label></div>
            <div class="po-filter-value {{ $filtersLocked ? 'is-locked' : '' }}">
                <div class="invoice-master-combobox" data-create-url="{{ route('masters.packings.quick-store') }}">
                    <select id="po-packing" name="packing_id" class="invoice-master-select-sr" @disabled($filtersLocked) tabindex="-1" aria-hidden="true">
                        <option value="">—</option>
                        @foreach ($packings as $packing)
                            <option value="{{ $packing->id }}" @selected((string) ($filters['packing_id'] ?? '') === (string) $packing->id)>
                                {{ $packing->name }}
                            </option>
                        @endforeach
                    </select>
                    <input type="text" id="po-packing-search" class="js-master-combobox-search" value="{{ $filterPackingLabel }}" aria-label="Packing" autocomplete="off" aria-autocomplete="list" aria-expanded="false" @disabled($filtersLocked)>
                    <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
                </div>
            </div>
            <div class="po-filter-label"><label for="po-group-search">Group</label></div>
            <div class="po-filter-value {{ $filtersLocked ? 'is-locked' : '' }}">
                <div class="invoice-master-combobox" data-create-url="{{ route('masters.groups.quick-store') }}">
                    <select id="po-group" name="group_id" class="invoice-master-select-sr" @disabled($filtersLocked) tabindex="-1" aria-hidden="true">
                        <option value="">—</option>
                        @foreach ($groups as $group)
                            <option value="{{ $group->id }}" @selected((string) ($filters['group_id'] ?? '') === (string) $group->id)>
                                {{ $group->name }}
                            </option>
                        @endforeach
                    </select>
                    <input type="text" id="po-group-search" class="js-master-combobox-search" value="{{ $filterGroupLabel }}" aria-label="Group" autocomplete="off" aria-autocomplete="list" aria-expanded="false" @disabled($filtersLocked)>
                    <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
                </div>
            </div>

            <div class="po-filter-label"><label for="po-date-from">Date From</label></div>
            <div class="po-filter-value {{ $filtersLocked ? 'is-locked' : '' }}">
                <input id="po-date-from" type="date" name="date_from" value="{{ $filters['date_from'] }}" aria-label="Date From" title="Date From" @disabled($filtersLocked)>
            </div>
            <div class="po-filter-label"><label for="po-date-to">Date To</label></div>
            <div class="po-filter-value {{ $filtersLocked ? 'is-locked' : '' }}">
                <input id="po-date-to" type="date" name="date_to" value="{{ $filters['date_to'] }}" aria-label="Date To" title="Date To" @disabled($filtersLocked)>
            </div>
        </div>

        @unless ($isConfirmed)
            {{-- Stock New Order qty inputs use form="po-create-form" --}}
        @endunless
    </form>

    @unless ($isConfirmed)
        <form method="get" action="{{ route('purchase-orders.create') }}" id="po-load-form" style="display:none;">
            <input type="hidden" name="tab" value="stock">
            <input type="hidden" name="load" value="1">
            <input type="hidden" name="pharmacy_supplier_id" id="po-load-supplier">
            <input type="hidden" name="medicine_id" id="po-load-medicine">
            <input type="hidden" name="potency_id" id="po-load-potency">
            <input type="hidden" name="company_id" id="po-load-company">
            <input type="hidden" name="packing_id" id="po-load-packing">
            <input type="hidden" name="group_id" id="po-load-group">
            <input type="hidden" name="date_from" id="po-load-date-from">
            <input type="hidden" name="date_to" id="po-load-date-to">
        </form>
    @endunless

    <div class="list-panel">
        <div class="po-tabs" role="tablist">
            <button
                type="button"
                class="po-tab {{ $tab === 'stock' ? 'is-active' : '' }}"
                data-po-tab="stock"
                role="tab"
                @disabled($isConfirmed)
            >Stock</button>
            <button type="button" class="po-tab {{ $tab === 'orders' ? 'is-active' : '' }}" data-po-tab="orders" role="tab">Orders</button>
        </div>

        <div class="po-panel {{ $tab === 'stock' ? 'is-active' : '' }}" id="po-panel-stock" data-po-panel="stock">
            <div class="table-scroll">
                <table class="pro-table" id="po-stock-table">
                    <thead>
                    <tr>
                        <th>Medicine</th>
                        <th>Potency</th>
                        <th>Company</th>
                        <th>Group</th>
                        <th>Packing</th>
                        <th>Batch</th>
                        <th class="num">In Stock</th>
                        <th class="num">Sale Qty</th>
                        <th>Expire</th>
                        <th class="num">Mrp</th>
                        <th class="num">New Order</th>
                    </tr>
                    </thead>
                    <tbody id="po-stock-body">
                    @forelse ($stocks as $stock)
                        <tr class="po-stock-row">
                            <td class="cell-strong">{{ $stock->medicine?->name ?: '—' }}</td>
                            <td>{{ $stock->potency?->name ?: '—' }}</td>
                            <td>{{ $stock->company?->name ?: '—' }}</td>
                            <td>{{ $stock->group?->name ?: '—' }}</td>
                            <td>{{ $stock->packing?->name ?: '—' }}</td>
                            <td>{{ $stock->batch ?: '—' }}</td>
                            <td class="num">{{ number_format((float) $stock->availableQty(), 2) }}</td>
                            <td class="num">0.00</td>
                            <td>{{ optional($stock->exp_date)->format('d/m/Y') ?: '—' }}</td>
                            <td class="num">{{ number_format((float) ($stock->mrp ?? 0), 2) }}</td>
                            <td class="num">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    class="po-new-order"
                                    name="order_qty[{{ $stock->id }}]"
                                    value=""
                                    form="po-create-form"
                                >
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="empty-row">
                                @if ($isConfirmed)
                                    Confirmed order lines are on the Orders tab.
                                @elseif ($loadStock)
                                    @if (empty($filters['pharmacy_supplier_id']))
                                        Select a Supplier, then click Stock Load.
                                    @else
                                        No stock rows matched these filters for this supplier.
                                    @endif
                                @else
                                    Select a Supplier, set filters, and click Stock Load.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @unless ($isConfirmed)
                <button type="button" class="cci-add-line" id="po-add-line">Add a line</button>
            @endunless
        </div>

        <div class="po-panel {{ $tab === 'orders' ? 'is-active' : '' }}" id="po-panel-orders" data-po-panel="orders">
            <div class="table-scroll">
                <table class="pro-table po-lines-table" id="po-lines-table">
                    <colgroup>
                        <col style="width:23%">
                        <col style="width:10%">
                        <col style="width:10%">
                        <col style="width:13%">
                        <col style="width:11%">
                        <col style="width:10%">
                        <col style="width:10%">
                        <col>
                    </colgroup>
                    <thead>
                    <tr>
                        <th>Medicine</th>
                        <th>Potency</th>
                        <th>Packing</th>
                        <th>Company</th>
                        <th>Group</th>
                        <th>Rack</th>
                        <th class="num">New Order</th>
                        <th class="po-line-actions"></th>
                    </tr>
                    </thead>
                    <tbody id="po-orders-body">
                    @forelse ($orderLines as $line)
                        <tr data-po-order-line="{{ $line->id }}">
                            <td class="cell-strong">{{ $line->medicine?->name ?: '—' }}</td>
                            <td>{{ $line->potency?->name ?: '—' }}</td>
                            <td>{{ $line->packing?->name ?: '—' }}</td>
                            <td>{{ $line->company?->name ?: '—' }}</td>
                            <td>{{ $line->group?->name ?: '—' }}</td>
                            <td>{{ $line->rack?->name ?: '—' }}</td>
                            <td class="num">
                                @if ($state === 'purchased')
                                    {{ number_format((float) $line->qty, 2) }}
                                @else
                                    <form method="post" action="{{ route('purchase-orders.lines.update', [$purchaseOrder, $line]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            class="po-new-order"
                                            name="qty"
                                            value="{{ number_format((float) $line->qty, 2, '.', '') }}"
                                            onchange="this.form.requestSubmit()"
                                        >
                                    </form>
                                @endif
                            </td>
                            <td class="po-line-actions">
                                @if ($state !== 'purchased')
                                    <form method="post" action="{{ route('purchase-orders.lines.destroy', [$purchaseOrder, $line]) }}" onsubmit="return confirm('Remove this line?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="po-line-delete" title="Remove line">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr class="po-orders-empty">
                            <td colspan="8" class="empty-row">
                                @if ($isConfirmed)
                                    No order lines. Click Add a line, or use Previous Purchase History.
                                @else
                                    Enter New Order qty on Stock lines, click Add a line, or use Previous Purchase History.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if (! $isConfirmed || $state !== 'purchased')
                <button type="button" class="cci-add-line" id="po-orders-add-line">Add a line</button>
            @endif
        </div>
    </div>
</div>

<div class="po-history-modal" id="po-history-modal" hidden aria-hidden="true">
    <div class="po-history-backdrop" data-po-history-close></div>
    <div class="po-history-dialog" role="dialog" aria-modal="true" aria-labelledby="po-history-title">
        <div class="po-history-header">
            <h2 id="po-history-title">Previous Purchase History</h2>
            <button type="button" class="po-history-close" data-po-history-close aria-label="Close">&times;</button>
        </div>
        <div class="po-history-body">
            <div class="po-history-meta">
                <div>
                    <div style="font-size:0.75rem;font-weight:800;text-transform:uppercase;color:#64748b;">Supplier</div>
                    <div class="po-history-supplier" id="po-history-supplier-name">—</div>
                </div>
                <div class="po-field">
                    <label for="po-history-date-from">Date From</label>
                    <input id="po-history-date-from" type="date" value="{{ $filters['date_from'] }}">
                </div>
                <div class="po-field">
                    <label for="po-history-date-to">Date To</label>
                    <input id="po-history-date-to" type="date" value="{{ $filters['date_to'] }}">
                </div>
            </div>
            <div class="table-scroll">
                <table class="pro-table">
                    <thead>
                    <tr>
                        <th style="width:2.5rem;"></th>
                        <th>Invoice Date</th>
                        <th>Bill No</th>
                        <th>Medicine</th>
                        <th>Potency</th>
                        <th>Company</th>
                        <th>Packing</th>
                        <th>Batch</th>
                        <th>Expiry</th>
                        <th>Rack</th>
                        <th class="num">Purchased</th>
                        <th class="num">Mrp</th>
                    </tr>
                    </thead>
                    <tbody id="po-history-body">
                        <tr><td colspan="12" class="empty-row">Click Search to load history.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="po-history-footer">
            <button type="button" class="btn-primary btn-sm" id="po-history-search">Search</button>
            <button type="button" class="btn-ghost btn-sm" data-po-history-close>Close</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/pharmacy/invoice-master-combobox.js') }}?v={{ @filemtime(public_path('js/pharmacy/invoice-master-combobox.js')) ?: time() }}"></script>
<script>
(function () {
    var isConfirmed = @json($isConfirmed);
    var canEditOrders = @json($state !== 'purchased');
    var historyUrl = @json(route('purchase-orders.purchase-history'));
    var addFromHistoryUrl = @json($purchaseOrder ? route('purchase-orders.lines.from-history', $purchaseOrder) : null);
    var addLineUrl = @json($purchaseOrder ? route('purchase-orders.lines.store', $purchaseOrder) : null);
    var csrfToken = @json(csrf_token());
    var createForm = document.getElementById('po-create-form');
    var stockLoadBtn = document.getElementById('po-stock-load');
    var loadForm = document.getElementById('po-load-form');
    var historyModal = document.getElementById('po-history-modal');
    var historyBody = document.getElementById('po-history-body');
    var ordersBody = document.getElementById('po-orders-body');
    var historyIndex = 0;
    var masterCreateUrls = {
        medicines: @json(route('masters.medicines.quick-store')),
        potencies: @json(route('masters.potencies.quick-store')),
        packings: @json(route('masters.packings.quick-store')),
        companies: @json(route('masters.companies.quick-store')),
        groups: @json(route('masters.groups.quick-store')),
        racks: @json(route('masters.racks.quick-store'))
    };
    var masterOptions = {
        medicines: @json($medicines->map(fn ($m) => ['id' => $m->id, 'name' => $m->name])->values()),
        potencies: @json($potencies->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])->values()),
        packings: @json($packings->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])->values()),
        companies: @json($companies->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values()),
        groups: @json($groups->map(fn ($g) => ['id' => $g->id, 'name' => $g->name])->values()),
        racks: @json(($racks ?? collect())->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->values())
    };

    if (window.PharmacyInvoiceMasterCombobox) {
        window.PharmacyInvoiceMasterCombobox.bindAll(document);
    }

    function focusComboboxSearch(selectOrId) {
        var select = typeof selectOrId === 'string' ? document.getElementById(selectOrId) : selectOrId;
        if (!select) {
            return;
        }
        var wrap = select.closest('.invoice-master-combobox');
        var search = wrap ? wrap.querySelector('.js-master-combobox-search') : null;
        if (search) {
            search.focus();
            return;
        }
        select.focus();
    }

    // Order-line keyboard order: Enter (and the combobox advance event) walk
    // these left to right; Enter on the last cell starts the next line.
    var poLineFieldOrder = ['medicine_id', 'potency_id', 'packing_id', 'company_id', 'group_id', 'rack_id', 'qty'];

    function poLineFieldControl(row, field) {
        if (!row) {
            return null;
        }
        if (field === 'qty') {
            return row.querySelector('[data-field="qty"]');
        }
        var select = row.querySelector('select[data-field="' + field + '"]');
        if (!select) {
            return null;
        }
        var wrap = select.closest('.invoice-master-combobox');
        return (wrap && wrap.querySelector('.js-master-combobox-search')) || select;
    }

    function focusNextPoLineField(row, from) {
        var controls = poLineFieldOrder
            .map(function (field) { return poLineFieldControl(row, field); })
            .filter(function (el) { return !!el; });
        var index = controls.indexOf(from);
        if (index === -1 || index === controls.length - 1) {
            return false;
        }
        var next = controls[index + 1];
        next.focus();
        if (next.type === 'number' && typeof next.select === 'function') {
            next.select();
        }
        return true;
    }

    if (ordersBody) {
        ordersBody.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' || e.shiftKey) {
                return;
            }
            var target = e.target;
            if (!target || !target.closest) {
                return;
            }
            var row = target.closest('tr.po-manual-draft-line');
            if (!row || row.parentNode !== ordersBody) {
                return;
            }
            if (target.tagName === 'BUTTON' || target.tagName === 'TEXTAREA') {
                return;
            }
            // Enter never submits the PO from a line cell.
            e.preventDefault();
            if (target.getAttribute('data-field') !== 'qty') {
                return;
            }
            if (!focusNextPoLineField(row, target) && canEditOrders) {
                appendManualOrderLine({});
            }
        });

        // The shared combobox fires this after a pick; walk to the next cell.
        ordersBody.addEventListener('invoice-master-advance', function (e) {
            var select = e.target;
            var row = select && select.closest ? select.closest('tr.po-manual-draft-line') : null;
            if (!row || row.parentNode !== ordersBody) {
                return;
            }
            var from = poLineFieldControl(row, select.getAttribute('data-field'));
            if (from) {
                focusNextPoLineField(row, from);
            }
        });
    }

    function activateOrdersTab() {
        document.querySelectorAll('[data-po-tab]').forEach(function (el) {
            el.classList.toggle('is-active', el.getAttribute('data-po-tab') === 'orders');
        });
        document.querySelectorAll('[data-po-panel]').forEach(function (panel) {
            panel.classList.toggle('is-active', panel.getAttribute('data-po-panel') === 'orders');
        });
    }

    document.querySelectorAll('[data-po-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (btn.disabled) {
                return;
            }
            var tab = btn.getAttribute('data-po-tab');
            document.querySelectorAll('[data-po-tab]').forEach(function (el) {
                el.classList.toggle('is-active', el === btn);
            });
            document.querySelectorAll('[data-po-panel]').forEach(function (panel) {
                panel.classList.toggle('is-active', panel.getAttribute('data-po-panel') === tab);
            });
        });
    });

    function copyFiltersToLoadForm() {
        if (!loadForm || !createForm) {
            return;
        }
        [
            ['po-supplier', 'po-load-supplier'],
            ['po-medicine', 'po-load-medicine'],
            ['po-potency', 'po-load-potency'],
            ['po-company', 'po-load-company'],
            ['po-packing', 'po-load-packing'],
            ['po-group', 'po-load-group'],
            ['po-date-from', 'po-load-date-from'],
            ['po-date-to', 'po-load-date-to']
        ].forEach(function (pair) {
            var source = document.getElementById(pair[0]);
            var target = document.getElementById(pair[1]);
            if (source && target) {
                target.value = source.value || '';
            }
        });
    }

    if (stockLoadBtn && loadForm) {
        stockLoadBtn.addEventListener('click', function () {
            var supplier = document.getElementById('po-supplier');
            if (!supplier || !String(supplier.value || '').trim()) {
                window.alert('Select a Supplier before Stock Load.');
                focusComboboxSearch('po-supplier');
                return;
            }
            copyFiltersToLoadForm();
            loadForm.submit();
        });
    }

    function selectedSupplier() {
        var supplier = document.getElementById('po-supplier');
        if (!supplier || !supplier.value) {
            return null;
        }
        var option = supplier.options[supplier.selectedIndex];
        return {
            id: supplier.value,
            name: option ? option.textContent.trim() : ''
        };
    }

    function openHistoryModal() {
        var supplier = selectedSupplier();
        if (!supplier) {
            alert('Select a supplier first.');
            focusComboboxSearch('po-supplier');
            return;
        }
        var nameEl = document.getElementById('po-history-supplier-name');
        if (nameEl) {
            nameEl.textContent = supplier.name || '—';
        }
        if (historyModal) {
            historyModal.hidden = false;
            historyModal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('po-history-open');
        }
        searchPurchaseHistory();
    }

    function closeHistoryModal() {
        if (!historyModal) {
            return;
        }
        historyModal.hidden = true;
        historyModal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('po-history-open');
    }

    function searchPurchaseHistory() {
        var supplier = selectedSupplier();
        if (!supplier || !historyBody) {
            return;
        }
        var dateFrom = document.getElementById('po-history-date-from');
        var dateTo = document.getElementById('po-history-date-to');
        var url = historyUrl
            + '?pharmacy_supplier_id=' + encodeURIComponent(supplier.id)
            + '&date_from=' + encodeURIComponent(dateFrom ? dateFrom.value : '')
            + '&date_to=' + encodeURIComponent(dateTo ? dateTo.value : '');
        historyBody.innerHTML = '<tr><td colspan="12" class="empty-row">Searching…</td></tr>';
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (res) {
                if (!res.ok) {
                    throw new Error('Could not load purchase history.');
                }
                return res.json();
            })
            .then(function (data) {
                var lines = data.lines || [];
                if (!lines.length) {
                    historyBody.innerHTML = '<tr><td colspan="12" class="empty-row">No previous purchase lines for this supplier.</td></tr>';
                    return;
                }
                historyBody.innerHTML = '';
                lines.forEach(function (line) {
                    var tr = document.createElement('tr');
                    tr.innerHTML =
                        '<td><button type="button" class="po-history-pick" title="Add to order"><i class="fa fa-pencil-square-o"></i></button></td>'
                        + '<td>' + escapeHtml(line.invoice_date) + '</td>'
                        + '<td>' + escapeHtml(line.bill_no) + '</td>'
                        + '<td class="cell-strong">' + escapeHtml(line.medicine) + '</td>'
                        + '<td>' + escapeHtml(line.potency) + '</td>'
                        + '<td>' + escapeHtml(line.company) + '</td>'
                        + '<td>' + escapeHtml(line.packing) + '</td>'
                        + '<td>' + escapeHtml(line.batch) + '</td>'
                        + '<td>' + escapeHtml(line.expiry) + '</td>'
                        + '<td>' + escapeHtml(line.rack) + '</td>'
                        + '<td class="num">' + escapeHtml(line.purchased_qty) + '</td>'
                        + '<td class="num">' + escapeHtml(line.mrp) + '</td>';
                    var btn = tr.querySelector('.po-history-pick');
                    if (btn) {
                        btn.addEventListener('click', function () {
                            addHistoryLine(line);
                        });
                    }
                    historyBody.appendChild(tr);
                });
            })
            .catch(function (err) {
                historyBody.innerHTML = '<tr><td colspan="12" class="empty-row">' + escapeHtml(err.message || 'Search failed.') + '</td></tr>';
            });
    }

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function clearOrdersEmptyRow() {
        if (!ordersBody) {
            return;
        }
        var empty = ordersBody.querySelector('.po-orders-empty');
        if (empty) {
            empty.remove();
        }
    }

    function appendConfirmedOrderLine(line) {
        if (!ordersBody) {
            return;
        }
        clearOrdersEmptyRow();
        var tr = document.createElement('tr');
        tr.setAttribute('data-po-order-line', String(line.id));
        tr.innerHTML =
            '<td class="cell-strong">' + escapeHtml(line.medicine) + '</td>'
            + '<td>' + escapeHtml(line.potency) + '</td>'
            + '<td>' + escapeHtml(line.packing) + '</td>'
            + '<td>' + escapeHtml(line.company) + '</td>'
            + '<td>' + escapeHtml(line.group) + '</td>'
            + '<td>' + escapeHtml(line.rack) + '</td>'
            + '<td class="num">'
            + '<form method="post" action="' + escapeHtml(line.update_url) + '">'
            + '<input type="hidden" name="_token" value="' + escapeHtml(csrfToken) + '">'
            + '<input type="hidden" name="_method" value="PATCH">'
            + '<input type="number" step="0.01" min="0" class="po-new-order" name="qty" value="' + escapeHtml(line.qty) + '" onchange="this.form.requestSubmit()">'
            + '</form></td>'
            + '<td class="po-line-actions">'
            + '<form method="post" action="' + escapeHtml(line.destroy_url) + '" onsubmit="return confirm(\'Remove this line?\');">'
            + '<input type="hidden" name="_token" value="' + escapeHtml(csrfToken) + '">'
            + '<input type="hidden" name="_method" value="DELETE">'
            + '<button type="submit" class="po-line-delete" title="Remove line"><i class="fa fa-trash"></i></button>'
            + '</form></td>';
        ordersBody.appendChild(tr);
    }

    function optionHtml(list, selectedId) {
        var html = '<option value="">—</option>';
        (list || []).forEach(function (item) {
            var selected = String(selectedId || '') === String(item.id) ? ' selected' : '';
            html += '<option value="' + escapeHtml(item.id) + '"' + selected + '>' + escapeHtml(item.name) + '</option>';
        });
        return html;
    }

    function optionsFromFilterSelect(selectId, fallbackList) {
        var select = document.getElementById(selectId);
        if (!select) {
            return fallbackList || [];
        }
        var list = [];
        Array.prototype.forEach.call(select.options, function (opt) {
            if (!opt.value) {
                return;
            }
            list.push({ id: opt.value, name: String(opt.textContent || '').trim() });
        });
        return list.length ? list : (fallbackList || []);
    }

    function labelForOption(list, selectedId) {
        var id = String(selectedId || '');
        if (!id) {
            return '';
        }
        for (var i = 0; i < (list || []).length; i += 1) {
            if (String(list[i].id) === id) {
                return list[i].name || '';
            }
        }
        return '';
    }

    function lineCombobox(field, selectClass, createUrl, options, selectedId, inputName) {
        var label = labelForOption(options, selectedId);
        var attrs = ' class="' + escapeHtml(selectClass) + ' invoice-master-select-sr" data-field="' + escapeHtml(field) + '" tabindex="-1" aria-hidden="true"';
        if (inputName) {
            attrs += ' name="' + escapeHtml(inputName) + '" form="po-create-form"';
        }
        return '<div class="invoice-master-combobox po-line-select-wrap" data-create-url="' + escapeHtml(createUrl) + '">'
            + '<select' + attrs + '>' + optionHtml(options, selectedId) + '</select>'
            + '<input type="text" class="js-master-combobox-search" value="' + escapeHtml(label) + '" autocomplete="off" aria-autocomplete="list" aria-expanded="false">'
            + '<ul class="invoice-master-suggestions" role="listbox" hidden></ul>'
            + '</div>';
    }

    function restoreOrdersEmptyRow() {
        if (!ordersBody || ordersBody.querySelector('tr')) {
            return;
        }
        var message = isConfirmed
            ? 'No order lines. Click Add a line, or use Previous Purchase History.'
            : 'Enter New Order qty on Stock lines, click Add a line, or use Previous Purchase History.';
        ordersBody.innerHTML = '<tr class="po-orders-empty"><td colspan="8" class="empty-row">' + message + '</td></tr>';
    }

    function appendDraftHistoryLine(line) {
        appendManualOrderLine({
            medicine_id: line.medicine_id || '',
            potency_id: line.potency_id || '',
            packing_id: line.packing_id || '',
            company_id: line.company_id || '',
            group_id: line.group_id || '',
            rack_id: line.rack_id || '',
            qty: line.qty || line.purchased_qty || 1
        });
    }

    function appendManualOrderLine(prefill) {
        if (!ordersBody || !canEditOrders) {
            return;
        }
        activateOrdersTab();
        clearOrdersEmptyRow();
        prefill = prefill || {};
        var idx = historyIndex++;
        var qty = Number(prefill.qty || 0);
        if (!qty) {
            qty = 1;
        }
        var tr = document.createElement('tr');
        tr.className = 'po-manual-draft-line';
        var medicineOpts = optionsFromFilterSelect('po-medicine', masterOptions.medicines);
        var potencyOpts = optionsFromFilterSelect('po-potency', masterOptions.potencies);
        var packingOpts = optionsFromFilterSelect('po-packing', masterOptions.packings);
        var companyOpts = optionsFromFilterSelect('po-company', masterOptions.companies);
        var groupOpts = optionsFromFilterSelect('po-group', masterOptions.groups);
        var prefix = isConfirmed ? null : 'history_lines[' + idx + ']';
        var medicineHtml = lineCombobox('medicine_id', 'js-line-medicine', masterCreateUrls.medicines, medicineOpts, prefill.medicine_id, prefix ? prefix + '[medicine_id]' : null);
        var potencyHtml = lineCombobox('potency_id', 'js-line-potency', masterCreateUrls.potencies, potencyOpts, prefill.potency_id, prefix ? prefix + '[potency_id]' : null);
        var packingHtml = lineCombobox('packing_id', 'js-line-packing', masterCreateUrls.packings, packingOpts, prefill.packing_id, prefix ? prefix + '[packing_id]' : null);
        var companyHtml = lineCombobox('company_id', 'js-line-company', masterCreateUrls.companies, companyOpts, prefill.company_id, prefix ? prefix + '[company_id]' : null);
        var groupHtml = lineCombobox('group_id', 'js-line-group', masterCreateUrls.groups, groupOpts, prefill.group_id, prefix ? prefix + '[group_id]' : null);
        var rackHtml = lineCombobox('rack_id', 'js-line-rack', masterCreateUrls.racks, masterOptions.racks, prefill.rack_id, prefix ? prefix + '[rack_id]' : null);
        var qtyInput = '<input type="number" step="0.01" min="0.01" class="po-new-order" data-field="qty" '
            + (isConfirmed ? '' : 'name="history_lines[' + idx + '][qty]" form="po-create-form" ')
            + 'value="' + qty.toFixed(2) + '">';
        tr.innerHTML =
            '<td>' + medicineHtml + '</td>'
            + '<td>' + potencyHtml + '</td>'
            + '<td>' + packingHtml + '</td>'
            + '<td>' + companyHtml + '</td>'
            + '<td>' + groupHtml + '</td>'
            + '<td>' + rackHtml + '</td>'
            + '<td class="num">' + qtyInput + '</td>'
            + '<td class="po-line-actions">'
            + (isConfirmed ? '<button type="button" class="po-line-save" title="Save line">Add</button>' : '')
            + '<button type="button" class="po-line-delete" title="Remove line"><i class="fa fa-trash"></i></button>'
            + '</td>';

        var removeBtn = tr.querySelector('.po-line-delete');
        if (removeBtn) {
            removeBtn.addEventListener('click', function () {
                tr.remove();
                restoreOrdersEmptyRow();
            });
        }

        var saveBtn = tr.querySelector('.po-line-save');
        if (saveBtn) {
            saveBtn.addEventListener('click', function () {
                saveConfirmedManualLine(tr);
            });
        }

        ordersBody.appendChild(tr);
        if (window.PharmacyInvoiceMasterCombobox) {
            window.PharmacyInvoiceMasterCombobox.bindAll(tr);
        }
        focusComboboxSearch(tr.querySelector('[data-field="medicine_id"]'));
    }

    function readManualLine(tr) {
        var fields = {};
        tr.querySelectorAll('[data-field]').forEach(function (el) {
            fields[el.getAttribute('data-field')] = el.value;
        });
        return fields;
    }

    function saveConfirmedManualLine(tr) {
        if (!addLineUrl) {
            return;
        }
        var fields = readManualLine(tr);
        if (!fields.medicine_id) {
            alert('Select a product (medicine) before adding the line.');
            focusComboboxSearch(tr.querySelector('[data-field="medicine_id"]'));
            return;
        }
        var qty = Number(fields.qty || 0);
        if (!qty) {
            qty = 1;
        }
        fetch(addLineUrl, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                medicine_id: fields.medicine_id,
                potency_id: fields.potency_id || null,
                packing_id: fields.packing_id || null,
                company_id: fields.company_id || null,
                group_id: fields.group_id || null,
                rack_id: fields.rack_id || null,
                qty: qty
            })
        })
            .then(function (res) {
                if (!res.ok) {
                    return res.json().then(function (data) {
                        throw new Error((data && data.message) || 'Could not add line.');
                    }).catch(function (err) {
                        if (err.message) {
                            throw err;
                        }
                        throw new Error('Could not add line.');
                    });
                }
                return res.json();
            })
            .then(function (data) {
                tr.remove();
                if (data.line) {
                    appendConfirmedOrderLine(data.line);
                }
                restoreOrdersEmptyRow();
            })
            .catch(function (err) {
                alert(err.message || 'Could not add line.');
            });
    }

    function addHistoryLine(line) {
        if (!canEditOrders) {
            alert('Purchased orders cannot be edited.');
            return;
        }
        activateOrdersTab();
        if (isConfirmed && addFromHistoryUrl) {
            fetch(addFromHistoryUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ supplier_invoice_line_id: line.id })
            })
                .then(function (res) {
                    if (!res.ok) {
                        return res.json().then(function (data) {
                            throw new Error((data && data.message) || 'Could not add line.');
                        }).catch(function () {
                            throw new Error('Could not add line.');
                        });
                    }
                    return res.json();
                })
                .then(function (data) {
                    if (data.line) {
                        appendConfirmedOrderLine(data.line);
                    }
                })
                .catch(function (err) {
                    alert(err.message || 'Could not add line.');
                });
            return;
        }
        appendDraftHistoryLine(line);
    }

    var historyOpenBtn = document.getElementById('po-history-open');
    if (historyOpenBtn) {
        historyOpenBtn.addEventListener('click', openHistoryModal);
    }
    var historySearchBtn = document.getElementById('po-history-search');
    if (historySearchBtn) {
        historySearchBtn.addEventListener('click', searchPurchaseHistory);
    }
    document.querySelectorAll('[data-po-history-close]').forEach(function (el) {
        el.addEventListener('click', closeHistoryModal);
    });

    if (createForm && !isConfirmed) {
        createForm.addEventListener('submit', function (event) {
            var supplier = document.getElementById('po-supplier');
            if (supplier && !supplier.value) {
                event.preventDefault();
                focusComboboxSearch(supplier);
                if (supplier.reportValidity) {
                    supplier.reportValidity();
                }
                alert('Select a supplier before creating an order.');
                return;
            }
            var qtyInputs = document.querySelectorAll('#po-stock-body .po-new-order');
            var hasQty = false;
            qtyInputs.forEach(function (input) {
                if (Number(input.value || 0) > 0) {
                    hasQty = true;
                }
            });
            var historyQty = document.querySelectorAll('#po-orders-body input[name*="[qty]"]');
            historyQty.forEach(function (input) {
                if (Number(input.value || 0) > 0) {
                    hasQty = true;
                }
            });
            var manualMedicine = document.querySelectorAll('#po-orders-body select[name*="[medicine_id]"]');
            manualMedicine.forEach(function (select) {
                if (select.value) {
                    var row = select.closest('tr');
                    var qtyField = row ? row.querySelector('input[name*="[qty]"]') : null;
                    if (qtyField && Number(qtyField.value || 0) > 0) {
                        hasQty = true;
                    }
                }
            });
            if (!hasQty) {
                event.preventDefault();
                alert('Enter New Order qty on at least one stock line, add a product line, or use Previous Purchase History.');
            }
        });
    }

    function onAddLineClick() {
        if (!canEditOrders) {
            alert('Purchased orders cannot be edited.');
            return;
        }
        appendManualOrderLine();
    }

    var ordersAddLine = document.getElementById('po-orders-add-line');
    if (ordersAddLine) {
        ordersAddLine.addEventListener('click', onAddLineClick);
    }
    var addLine = document.getElementById('po-add-line');
    if (addLine) {
        addLine.addEventListener('click', onAddLineClick);
    }
})();
</script>
@endpush
