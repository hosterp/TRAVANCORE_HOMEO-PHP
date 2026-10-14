@extends('layouts.pharmacy')

@section('title', 'Purchase & Sales Details')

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
        cursor: pointer;
        border-bottom: 2px solid transparent;
        margin-bottom: -2px;
        text-decoration: none;
    }
    .psd-tab.is-active {
        color: #16a34a;
        border-bottom-color: #16a34a;
    }
    .psd-panel { display: none; }
    .psd-panel.is-active { display: block; }
    .psd-page .pro-table thead th {
        background: #1e3a8a;
        color: #fff;
        border-bottom-color: #1e40af;
        font-size: 0.72rem;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .psd-page .pro-table tfoot td {
        background: #dbeafe;
        font-weight: 800;
    }
    .psd-open-link {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        color: #2563eb;
        font-weight: 700;
        text-decoration: none;
    }
    .psd-open-link:hover { text-decoration: underline; }
    .psd-empty {
        text-align: center;
        color: #64748b;
        padding: 1.25rem;
    }
    @media (max-width: 1100px) {
        .psd-filter-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
@php
    $f = $filters;
    $tabQuery = array_filter([
        'pharmacy_supplier_id' => $f['pharmacy_supplier_id'] ?? null,
        'medicine_id' => $f['medicine_id'] ?? null,
        'classification' => $f['classification'] ?? null,
        'company_id' => $f['company_id'] ?? null,
        'potency_id' => $f['potency_id'] ?? null,
        'packing_id' => $f['packing_id'] ?? null,
        'group_id' => $f['group_id'] ?? null,
        'batch' => $f['batch'] ?? null,
        'date_from' => $f['date_from'] ?? null,
        'date_to' => $f['date_to'] ?? null,
        'delivery_date_from' => $f['delivery_date_from'] ?? null,
        'delivery_date_to' => $f['delivery_date_to'] ?? null,
        'search' => $search ? 1 : null,
    ], fn ($v) => $v !== null && $v !== '');
@endphp
<div class="list-page psd-page">
    <div class="psd-topbar">
        <div class="psd-status" aria-label="Document status">
            <span class="psd-status-pill is-active">Draft</span>
            <span class="psd-status-pill">Order</span>
            <span class="psd-status-pill">Purchased</span>
        </div>
        <h1 class="psd-title">Purchase &amp; Sales Details</h1>
        <div class="psd-actions">
            <button type="submit" form="psd-search-form" class="btn-primary btn-sm">Search</button>
            <a class="btn-ghost btn-sm" href="{{ route('purchase-orders.create') }}">+ New</a>
            <a class="btn-ghost btn-sm" href="{{ route('stock.entries.index') }}"><i class="fa fa-cubes"></i> Batch Details</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="flash flash-danger" style="margin-bottom:0.75rem;">{{ $errors->first() }}</div>
    @endif

    <form method="get" action="{{ route('stock.purchase-sales') }}" id="psd-search-form" class="psd-filter-grid">
        <input type="hidden" name="search" value="1">
        <input type="hidden" name="tab" value="{{ $tab }}">

        <div class="psd-col">
            <div class="psd-field">
                <label for="psd-supplier">Supplier</label>
                <select id="psd-supplier" name="pharmacy_supplier_id">
                    <option value="">—</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((int) ($f['pharmacy_supplier_id'] ?? 0) === (int) $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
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
                <label for="psd-classification">Classification</label>
                <select id="psd-classification" name="classification">
                    <option value="">Select Type</option>
                    @foreach ($classifications as $classification)
                        <option value="{{ $classification }}" @selected(($f['classification'] ?? '') === $classification)>{{ $classification }}</option>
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
        <a
            class="psd-tab {{ $tab === 'purchase' ? 'is-active' : '' }}"
            href="{{ route('stock.purchase-sales', array_merge($tabQuery, ['tab' => 'purchase'])) }}"
            role="tab"
        >Purchase Details</a>
        <a
            class="psd-tab {{ $tab === 'sales' ? 'is-active' : '' }}"
            href="{{ route('stock.purchase-sales', array_merge($tabQuery, ['tab' => 'sales'])) }}"
            role="tab"
        >Sales Details</a>
    </div>

    <div class="list-panel psd-panel {{ $tab === 'purchase' ? 'is-active' : '' }}" id="psd-purchase-panel">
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
                    <th>Del. Date</th>
                </tr>
                </thead>
                <tbody>
                @if (! $search)
                    <tr><td colspan="13" class="psd-empty">Set filters and click Search.</td></tr>
                @else
                    @forelse ($purchaseRows as $row)
                        <tr>
                            <td>{{ $row['stock_id'] ? number_format($row['stock_id'], 0, '.', ',') : '—' }}</td>
                            <td>{{ $row['date'] }}</td>
                            <td class="cell-strong">{{ $row['invoice_no'] }}</td>
                            <td>{{ $row['partner'] }}</td>
                            <td>{{ $row['product'] }}</td>
                            <td>{{ $row['batch'] }}</td>
                            <td>{{ $row['potency'] }}</td>
                            <td>{{ $row['packing'] }}</td>
                            <td>{{ $row['group'] }}</td>
                            <td>{{ $row['company'] }}</td>
                            <td class="num">{{ number_format($row['qty'], 2) }}</td>
                            <td class="num">{{ number_format($row['stock'], 2) }}</td>
                            <td>
                                @if ($row['open_url'])
                                    <a class="psd-open-link" href="{{ $row['open_url'] }}">
                                        {{ $row['delivery_date'] ?: 'Open' }}
                                        <i class="fa fa-external-link" aria-hidden="true"></i>
                                    </a>
                                @else
                                    {{ $row['delivery_date'] ?: '—' }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="13" class="psd-empty">No purchase details found.</td></tr>
                    @endforelse
                @endif
                </tbody>
                @if ($search && $purchaseRows->isNotEmpty())
                    <tfoot>
                    <tr>
                        <td colspan="10"></td>
                        <td class="num">{{ number_format($purchaseQtyTotal, 2) }}</td>
                        <td colspan="2"></td>
                    </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <div class="list-panel psd-panel {{ $tab === 'sales' ? 'is-active' : '' }}" id="psd-sales-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Stock ID</th>
                    <th>Date</th>
                    <th>Invoice No.</th>
                    <th>Customer</th>
                    <th>Product</th>
                    <th>Batch</th>
                    <th>Potency</th>
                    <th>Packing</th>
                    <th>Group</th>
                    <th>Company</th>
                    <th class="num">Qty</th>
                    <th class="num">Stock</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @if (! $search)
                    <tr><td colspan="13" class="psd-empty">Set filters and click Search.</td></tr>
                @else
                    @forelse ($salesRows as $row)
                        <tr>
                            <td>{{ $row['stock_id'] ? number_format($row['stock_id'], 0, '.', ',') : '—' }}</td>
                            <td>{{ $row['date'] }}</td>
                            <td class="cell-strong">{{ $row['invoice_no'] }}</td>
                            <td>{{ $row['partner'] }}</td>
                            <td>{{ $row['product'] }}</td>
                            <td>{{ $row['batch'] }}</td>
                            <td>{{ $row['potency'] }}</td>
                            <td>{{ $row['packing'] }}</td>
                            <td>{{ $row['group'] }}</td>
                            <td>{{ $row['company'] }}</td>
                            <td class="num">{{ number_format($row['qty'], 2) }}</td>
                            <td class="num">{{ number_format($row['stock'], 2) }}</td>
                            <td>
                                @if ($row['open_url'])
                                    <a class="psd-open-link" href="{{ $row['open_url'] }}">
                                        Open <i class="fa fa-external-link" aria-hidden="true"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="13" class="psd-empty">No sales details found.</td></tr>
                    @endforelse
                @endif
                </tbody>
                @if ($search && $salesRows->isNotEmpty())
                    <tfoot>
                    <tr>
                        <td colspan="10"></td>
                        <td class="num">{{ number_format($salesQtyTotal, 2) }}</td>
                        <td colspan="2"></td>
                    </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
