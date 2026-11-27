@extends('layouts.pharmacy')

@section('title', 'New Purchase & Sales Details')

@push('styles')
<style>
    .pharmacy-main:has(.psd-page) {
        max-width: none !important;
        width: 100% !important;
        padding: 0.85rem 1.25rem 1.5rem !important;
        box-sizing: border-box !important;
    }
    .psd-page {
        max-width: none !important;
        width: 100% !important;
        margin: 0 !important;
    }
    .psd-topbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 0.75rem;
    }
    .psd-title {
        margin: 0;
        color: #dc2626;
        font-weight: 800;
        font-size: 1.45rem;
        letter-spacing: 0.02em;
        text-transform: uppercase;
        text-align: center;
        flex: 1 1 auto;
    }
    .psd-actions {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 0.45rem;
        align-items: center;
    }
    .psd-status {
        display: inline-flex;
        gap: 0.35rem;
        flex-wrap: wrap;
    }
    .psd-status-pill {
        display: inline-flex;
        align-items: center;
        min-height: 28px;
        padding: 0.15rem 0.7rem;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #64748b;
        font-size: 0.75rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .psd-status-pill.is-active {
        background: #ede9fe;
        border-color: #a78bfa;
        color: #5b21b6;
    }
    .psd-filter-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.65rem 1rem;
        margin-bottom: 1rem;
        padding: 0.85rem 1rem;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #fff;
    }
    .psd-col {
        display: grid;
        gap: 0.55rem;
        align-content: start;
    }
    .psd-field {
        display: grid;
        grid-template-columns: 7.5rem minmax(0, 1fr);
        gap: 0.45rem;
        align-items: center;
    }
    .psd-field label {
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        color: #334155;
    }
    .psd-field select,
    .psd-field input {
        height: 36px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 0 0.55rem;
        background: #fff;
        font: inherit;
        width: 100%;
        box-sizing: border-box;
    }
    .psd-supplier-picker {
        position: relative;
        min-width: 0;
    }
    .psd-supplier-picker input {
        padding-right: 2.15rem;
        border-color: #86cda5;
        box-shadow: 0 0 0 2px rgb(34 197 94 / 8%);
    }
    .psd-supplier-picker input:focus {
        outline: none;
        border-color: #16a34a;
        box-shadow: 0 0 0 3px rgb(34 197 94 / 16%);
    }
    .psd-supplier-toggle {
        position: absolute;
        top: 1px;
        right: 1px;
        display: grid;
        place-items: center;
        width: 34px;
        height: 34px;
        border: 0;
        border-radius: 0 7px 7px 0;
        background: transparent;
        color: #64748b;
        cursor: pointer;
    }
    .psd-supplier-toggle:hover {
        background: #f0fdf4;
        color: #15803d;
    }
    .psd-supplier-toggle svg {
        width: 15px;
        height: 15px;
        transition: transform 150ms ease;
    }
    .psd-supplier-picker.is-open .psd-supplier-toggle svg {
        transform: rotate(180deg);
    }
    .psd-supplier-options {
        position: absolute;
        z-index: 30;
        top: calc(100% + 5px);
        left: 0;
        right: 0;
        max-height: 280px;
        overflow-y: auto;
        padding: 5px;
        border: 1px solid #dbe4ee;
        border-radius: 10px;
        background: #fff;
        box-shadow: 0 14px 30px rgb(15 23 42 / 16%), 0 3px 8px rgb(15 23 42 / 8%);
    }
    .psd-supplier-options[hidden] { display: none; }
    .psd-supplier-option {
        display: block;
        width: 100%;
        padding: 0.58rem 0.7rem;
        border: 0;
        border-radius: 6px;
        background: transparent;
        color: #1e293b;
        font: inherit;
        text-align: left;
        cursor: pointer;
    }
    .psd-supplier-option:hover,
    .psd-supplier-option.is-active {
        background: #ecfdf3;
        color: #166534;
    }
    .psd-supplier-option.is-clear {
        margin-bottom: 4px;
        border-bottom: 1px solid #edf1f5;
        border-radius: 5px 5px 0 0;
        color: #64748b;
    }
    .psd-supplier-empty {
        padding: 0.7rem;
        color: #64748b;
        font-size: 0.84rem;
    }
    .psd-field-accent select,
    .psd-field-accent input {
        background: #f3e8ff;
        border-color: #c4b5fd;
    }
    .psd-delivery-block {
        margin-top: 0.35rem;
        padding-top: 0.45rem;
        border-top: 1px dashed #e2e8f0;
    }
    .psd-delivery-label {
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        color: #334155;
        margin-bottom: 0.4rem;
    }
    .psd-delivery-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.45rem;
    }
    .psd-delivery-row label {
        display: block;
        font-size: 0.68rem;
        font-weight: 700;
        color: #64748b;
        margin-bottom: 0.2rem;
    }
    .psd-tabs {
        display: flex;
        gap: 0.15rem;
        border-bottom: 2px solid #e2e8f0;
        margin-bottom: 0.65rem;
    }
    .psd-tab {
        appearance: none;
        border: 0;
        background: transparent;
        padding: 0.45rem 0.9rem;
        font: inherit;
        font-weight: 800;
        color: #64748b;
        border-bottom: 2px solid transparent;
        margin-bottom: -2px;
    }
    .psd-tab.is-active {
        color: #16a34a;
        border-bottom-color: #16a34a;
    }
    .psd-empty {
        text-align: center;
        color: #64748b;
        padding: 1.25rem;
    }
    .psd-page .pro-table thead th {
        background: #1e3a8a;
        color: #fff;
        border-bottom-color: #1e40af;
        font-size: 0.72rem;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        white-space: nowrap;
    }
    @media (max-width: 1100px) {
        .psd-filter-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
@php $f = $filters; @endphp
<div class="list-page psd-page">
    <div class="psd-topbar">
        <div class="psd-status" aria-label="Document status">
            <span class="psd-status-pill is-active">Draft</span>
            <span class="psd-status-pill">Order</span>
            <span class="psd-status-pill">Purchased</span>
        </div>
        <h1 class="psd-title">New Purchase &amp; Sales Details</h1>
        <div class="psd-actions">
            <button type="submit" form="psd-new-form" class="btn-primary btn-sm">Search</button>
            <a class="btn-ghost btn-sm" href="{{ route('stock.purchase-sales.create') }}">+ New</a>
            <a class="btn-ghost btn-sm" href="{{ route('stock.purchase-sales') }}">Back</a>
        </div>
    </div>

    <form method="get" action="{{ route('stock.purchase-sales') }}" id="psd-new-form" class="psd-filter-grid">
        <input type="hidden" name="search" value="1">
        <input type="hidden" name="tab" value="purchase">

        <div class="psd-col">
            <div class="psd-field">
                <label for="psd-supplier">Supplier</label>
                <div class="psd-supplier-picker" data-psd-supplier-picker>
                    <select id="psd-supplier-id" name="pharmacy_supplier_id" hidden>
                        <option value="">—</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((int) ($f['pharmacy_supplier_id'] ?? 0) === (int) $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                    <input
                        id="psd-supplier"
                        type="text"
                        value="{{ $suppliers->firstWhere('id', (int) ($f['pharmacy_supplier_id'] ?? 0))?->name ?? '' }}"
                        placeholder="Type to search suppliers…"
                        autocomplete="off"
                        role="combobox"
                        aria-autocomplete="list"
                        aria-expanded="false"
                        aria-controls="psd-supplier-options"
                    >
                    <button type="button" class="psd-supplier-toggle" aria-label="Show supplier options" aria-controls="psd-supplier-options" tabindex="-1">
                        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="m5.5 7.5 4.5 4.5 4.5-4.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"></path>
                        </svg>
                    </button>
                    <div class="psd-supplier-options" id="psd-supplier-options" role="listbox" hidden>
                        <button type="button" class="psd-supplier-option is-clear" data-supplier-id="">All suppliers</button>
                        @foreach ($suppliers as $supplier)
                            <button type="button" class="psd-supplier-option" role="option" data-supplier-id="{{ $supplier->id }}">{{ $supplier->name }}</button>
                        @endforeach
                        <div class="psd-supplier-empty" hidden>No suppliers match your search.</div>
                    </div>
                </div>
            </div>
            <div class="psd-field">
                <label for="psd-product">Product</label>
                <select id="psd-product" name="medicine_id">
                    <option value="">SELECT</option>
                    @foreach ($medicines as $medicine)
                        <option value="{{ $medicine->id }}" @selected((int) ($f['medicine_id'] ?? 0) === (int) $medicine->id)>{{ $medicine->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="psd-field">
                <label for="psd-company">Company</label>
                <select id="psd-company" name="company_id">
                    <option value="">SELECT</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}" @selected((int) ($f['company_id'] ?? 0) === (int) $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="psd-col">
            <div class="psd-field psd-field-accent">
                <label for="psd-potency">Potency</label>
                <select id="psd-potency" name="potency_id">
                    <option value="">SELECT</option>
                    @foreach ($potencies as $potency)
                        <option value="{{ $potency->id }}" @selected((int) ($f['potency_id'] ?? 0) === (int) $potency->id)>{{ $potency->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="psd-field psd-field-accent">
                <label for="psd-packing">Packing</label>
                <select id="psd-packing" name="packing_id">
                    <option value="">SELECT</option>
                    @foreach ($packings as $packing)
                        <option value="{{ $packing->id }}" @selected((int) ($f['packing_id'] ?? 0) === (int) $packing->id)>{{ $packing->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="psd-field psd-field-accent">
                <label for="psd-group">Group</label>
                <select id="psd-group" name="group_id">
                    <option value="">SELECT</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}" @selected((int) ($f['group_id'] ?? 0) === (int) $group->id)>{{ $group->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="psd-field psd-field-accent">
                <label for="psd-batch">Batch</label>
                <input id="psd-batch" type="text" name="batch" value="{{ $f['batch'] ?? '' }}" placeholder="SEARCH BATCH">
            </div>
        </div>

        <div class="psd-col">
            <div class="psd-field">
                <label for="psd-date-from">From Date</label>
                <input id="psd-date-from" type="date" name="date_from" value="{{ $f['date_from'] ?? '' }}">
            </div>
            <div class="psd-field">
                <label for="psd-date-to">To Date</label>
                <input id="psd-date-to" type="date" name="date_to" value="{{ $f['date_to'] ?? '' }}">
            </div>
            <div class="psd-delivery-block">
                <div class="psd-delivery-label">Delivery Date (Invoices Only)</div>
                <div class="psd-delivery-row">
                    <div>
                        <label for="psd-del-from">From</label>
                        <input id="psd-del-from" type="date" name="delivery_date_from" value="{{ $f['delivery_date_from'] ?? '' }}">
                    </div>
                    <div>
                        <label for="psd-del-to">To</label>
                        <input id="psd-del-to" type="date" name="delivery_date_to" value="{{ $f['delivery_date_to'] ?? '' }}">
                    </div>
                </div>
            </div>
        </div>
    </form>

    <div class="psd-tabs" role="tablist">
        <span class="psd-tab is-active" role="tab">Purchase Details</span>
        <span class="psd-tab" role="tab">Sales Details</span>
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Stock ID</th>
                    <th>Date</th>
                    <th>Invoice No.</th>
                    <th>Supplier</th>
                    <th>Product</th>
                    <th>Batch</th>
                    <th>Potency</th>
                    <th>Packing</th>
                    <th>Group</th>
                    <th>Company</th>
                    <th class="num">Qty</th>
                    <th class="num">Stock</th>
                    <th>Open</th>
                </tr>
                </thead>
                <tbody>
                    <tr><td colspan="13" class="psd-empty">Set filters and click Search to load purchase &amp; sales details.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@push('scripts')
<script>
(() => {
    const picker = document.querySelector('[data-psd-supplier-picker]');
    if (!picker) {
        return;
    }

    const input = picker.querySelector('#psd-supplier');
    const toggle = picker.querySelector('.psd-supplier-toggle');
    const select = picker.querySelector('#psd-supplier-id');
    const dropdown = picker.querySelector('#psd-supplier-options');
    const options = Array.from(dropdown.querySelectorAll('.psd-supplier-option'));
    const emptyState = dropdown.querySelector('.psd-supplier-empty');
    let activeIndex = -1;

    const visibleOptions = () => options.filter((option) => !option.hidden);
    const open = () => {
        picker.classList.add('is-open');
        dropdown.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    };
    const close = () => {
        picker.classList.remove('is-open');
        dropdown.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        activeIndex = -1;
        options.forEach((option) => option.classList.remove('is-active'));
    };
    const filter = () => {
        const query = input.value.trim().toLocaleLowerCase();
        options.forEach((option) => {
            const isClear = option.classList.contains('is-clear');
            option.hidden = !isClear && !option.textContent.trim().toLocaleLowerCase().includes(query);
        });
        emptyState.hidden = visibleOptions().some((option) => !option.classList.contains('is-clear'));
        activeIndex = -1;
        options.forEach((option) => option.classList.remove('is-active'));
    };
    const choose = (option) => {
        select.value = option.dataset.supplierId || '';
        input.value = select.selectedOptions[0]?.textContent.trim() || '';
        close();
    };

    input.addEventListener('focus', () => {
        filter();
        open();
    });
    toggle.addEventListener('click', () => {
        if (dropdown.hidden) {
            filter();
            input.focus();
            open();
        } else {
            close();
            input.focus();
        }
    });
    input.addEventListener('input', () => {
        select.value = '';
        filter();
        open();
    });
    input.addEventListener('keydown', (event) => {
        const available = visibleOptions();
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            open();
            activeIndex = (activeIndex + (event.key === 'ArrowDown' ? 1 : -1) + available.length) % available.length;
            options.forEach((option) => option.classList.remove('is-active'));
            available[activeIndex]?.classList.add('is-active');
            available[activeIndex]?.scrollIntoView({ block: 'nearest' });
        } else if (event.key === 'Enter' && !dropdown.hidden) {
            const activeOption = available[activeIndex];
            if (activeOption) {
                event.preventDefault();
                choose(activeOption);
            }
        } else if (event.key === 'Escape') {
            close();
        }
    });
    options.forEach((option) => option.addEventListener('click', () => choose(option)));
    document.addEventListener('click', (event) => {
        if (!picker.contains(event.target)) {
            close();
        }
    });
})();
</script>
@endpush
@endsection
