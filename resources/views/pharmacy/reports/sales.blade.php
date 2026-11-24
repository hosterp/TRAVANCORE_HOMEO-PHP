@extends('layouts.pharmacy')

@section('title', 'Sales Report')

@php
    $f = $filters ?? [];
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
    $qtyTotal = collect($rows)->sum('qty');
    $balanceTotal = collect($rows)->sum('balance');
    $amountTotal = collect($rows)->sum('total');
@endphp

@push('styles')
<style>
    .pharmacy-main:has(.sales-report-page) {
        max-width: none !important;
        width: 100% !important;
        padding: 0.85rem 1.25rem 1.5rem !important;
    }
    .sales-report-page .sr-topbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 0.85rem;
    }
    .sales-report-page .sr-actions {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 0.45rem;
        align-items: center;
    }
    .sales-report-page .sr-btn-excel {
        background: #198754 !important;
        border-color: #157347 !important;
        color: #fff !important;
    }
    .sales-report-page .sr-btn-primary {
        background: #1a4d6e !important;
        border-color: #163f59 !important;
        color: #fff !important;
    }
    .sales-report-page .sr-title {
        margin: 0 0 0.85rem;
        font-size: 1.2rem;
        font-weight: 800;
        color: #0f172a;
    }
    .sales-report-page .sr-filters {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0;
        margin-bottom: 1rem;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        overflow: hidden;
    }
    .sales-report-page .sr-filter-col {
        padding: 0.85rem 1.1rem;
        display: grid;
        gap: 0.55rem;
        border-right: 2px solid #dee2e6;
    }
    .sales-report-page .sr-filter-col:last-child {
        border-right: 0;
    }
    .sales-report-page .sr-field {
        display: grid;
        grid-template-columns: 8.5rem minmax(0, 1fr);
        gap: 0.45rem;
        align-items: center;
    }
    .sales-report-page .sr-field label {
        font-size: 0.8rem;
        font-weight: 700;
        color: #111;
    }
    .sales-report-page .sr-field input,
    .sales-report-page .sr-field select {
        width: 100%;
        height: 34px;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        padding: 0 0.5rem;
        background: #fff;
        font: inherit;
        box-sizing: border-box;
    }
    .sales-report-page .sr-field input:focus,
    .sales-report-page .sr-field select:focus {
        border-color: #1a4d6e;
        box-shadow: 0 0 0 2px rgba(26, 77, 110, 0.12);
        outline: none;
    }
    .sales-report-page .sr-tabs {
        display: flex;
        gap: 0.15rem;
        border-bottom: 2px solid #e2e8f0;
        margin-bottom: 0.65rem;
    }
    .sales-report-page .sr-tab {
        border: 0;
        background: transparent;
        padding: 0.55rem 0.9rem;
        font-weight: 700;
        color: #64748b;
        border-top: 4px solid transparent;
        cursor: default;
    }
    .sales-report-page .sr-tab.is-active {
        color: #1a4d6e;
        border-top-color: #1a4d6e;
    }
    .sales-report-page .sr-table thead th {
        background: #1a4d6e !important;
        color: #fff !important;
        text-transform: uppercase;
        font-size: 0.75rem;
        font-weight: 700;
        text-align: center !important;
        border-color: #163f59 !important;
    }
    .sales-report-page .sr-table td {
        text-align: center;
        vertical-align: middle;
    }
    .sales-report-page .sr-table td.num,
    .sales-report-page .sr-table th.num {
        text-align: right !important;
    }
    .sales-report-page .sr-table tfoot td {
        font-weight: 800;
        background: #f8fafc;
    }
    .sales-report-page .sr-table-wrap {
        max-height: 700px;
        overflow: auto;
    }
    @media (max-width: 1100px) {
        .sales-report-page .sr-filters {
            grid-template-columns: 1fr;
        }
        .sales-report-page .sr-filter-col {
            border-right: 0;
            border-bottom: 2px solid #dee2e6;
        }
        .sales-report-page .sr-filter-col:last-child {
            border-bottom: 0;
        }
    }
    @media print {
        .pharmacy-nav, .sr-topbar, .sr-actions, .logout-form { display: none !important; }
        .sales-report-page .sr-filters { break-inside: avoid; }
    }
</style>
@endpush

@section('content')
<div class="list-page sales-report-page">
    <div class="sr-topbar">
        <div class="sr-actions">
            <a class="btn-primary btn-sm" href="{{ route('reports.sales') }}">New</a>
        </div>
        <div class="sr-actions">
            <button type="submit" class="btn-primary btn-sm sr-btn-excel" form="sales-report-form" formaction="{{ route('reports.sales.excel') }}">Excel</button>
            <button type="submit" class="btn-primary btn-sm sr-btn-primary" form="sales-report-form" formaction="{{ route('reports.sales.pdf') }}" formtarget="_blank">Print</button>
            <button type="submit" class="btn-primary btn-sm sr-btn-primary" form="sales-report-form" name="get_sales" value="1">Get Sales</button>
        </div>
    </div>

    <h1 class="sr-title">Sales Report</h1>

    <form method="get" action="{{ route('reports.sales') }}" id="sales-report-form">
        <div class="sr-filters">
            <div class="sr-filter-col">
                <div class="sr-field">
                    <label for="sr-customer">Customer</label>
                    <input type="hidden" name="pharmacy_customer_id" id="sr-customer-id" value="{{ $f['pharmacy_customer_id'] ?? '' }}">
                    <input
                        id="sr-customer"
                        type="text"
                        list="sr-customer-options"
                        value="{{ $selectedName($customers, $f['pharmacy_customer_id'] ?? null) }}"
                        placeholder="Type to filter…"
                        autocomplete="off"
                        data-rpt-master="sr-customer-id"
                        data-rpt-list="sr-customer-options"
                    >
                    <datalist id="sr-customer-options">
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->name }}" data-id="{{ $customer->id }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="sr-field">
                    <label for="sr-responsible">Responsible Person</label>
                    <input type="hidden" name="responsible_person_id" id="sr-responsible-id" value="{{ $f['responsible_person_id'] ?? '' }}">
                    <input
                        id="sr-responsible"
                        type="text"
                        list="sr-responsible-options"
                        value="{{ $selectedName($responsibles, $f['responsible_person_id'] ?? null) }}"
                        placeholder="Type to filter…"
                        autocomplete="off"
                        data-rpt-master="sr-responsible-id"
                        data-rpt-list="sr-responsible-options"
                    >
                    <datalist id="sr-responsible-options">
                        @foreach ($responsibles as $responsible)
                            <option value="{{ $responsible->name }}" data-id="{{ $responsible->id }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="sr-field">
                    <label for="sr-product">Product</label>
                    <input type="hidden" name="medicine_id" id="sr-product-id" value="{{ $f['medicine_id'] ?? '' }}">
                    <input
                        id="sr-product"
                        type="text"
                        list="sr-product-options"
                        value="{{ $selectedName($medicines, $f['medicine_id'] ?? null) }}"
                        placeholder="Type to filter…"
                        autocomplete="off"
                        data-rpt-master="sr-product-id"
                        data-rpt-list="sr-product-options"
                    >
                    <datalist id="sr-product-options">
                        @foreach ($medicines as $medicine)
                            <option value="{{ $medicine->name }}" data-id="{{ $medicine->id }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="sr-field">
                    <label for="sr-date-from">Date From</label>
                    <input id="sr-date-from" class="rpt-date-input" type="text" name="date_from" value="{{ $fmtDate($f['date_from'] ?? '') }}" placeholder="DD/MM/YYYY" autocomplete="off">
                </div>
            </div>

            <div class="sr-filter-col">
                <div class="sr-field">
                    <label for="sr-company">Company</label>
                    <input type="hidden" name="company_id" id="sr-company-id" value="{{ $f['company_id'] ?? '' }}">
                    <input
                        id="sr-company"
                        type="text"
                        list="sr-company-options"
                        value="{{ $selectedName($companies, $f['company_id'] ?? null) }}"
                        placeholder="Type to filter…"
                        autocomplete="off"
                        data-rpt-master="sr-company-id"
                        data-rpt-list="sr-company-options"
                    >
                    <datalist id="sr-company-options">
                        @foreach ($companies as $company)
                            <option value="{{ $company->name }}" data-id="{{ $company->id }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="sr-field">
                    <label for="sr-payment-mode">Payment Mode</label>
                    <select id="sr-payment-mode" name="payment_mode">
                        <option value="">—</option>
                        @foreach (['cash' => 'Cash', 'credit' => 'Credit', 'upi' => 'UPI', 'card' => 'Card', 'cheque' => 'Cheque'] as $value => $label)
                            <option value="{{ $value }}" @selected((string) ($f['payment_mode'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sr-field">
                    <label for="sr-group">Group</label>
                    <input type="hidden" name="group_id" id="sr-group-id" value="{{ $f['group_id'] ?? '' }}">
                    <input
                        id="sr-group"
                        type="text"
                        list="sr-group-options"
                        value="{{ $selectedName($groups, $f['group_id'] ?? null) }}"
                        placeholder="Type to filter…"
                        autocomplete="off"
                        data-rpt-master="sr-group-id"
                        data-rpt-list="sr-group-options"
                    >
                    <datalist id="sr-group-options">
                        @foreach ($groups as $group)
                            <option value="{{ $group->name }}" data-id="{{ $group->id }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="sr-field">
                    <label for="sr-date-to">Date To</label>
                    <input id="sr-date-to" class="rpt-date-input" type="text" name="date_to" value="{{ $fmtDate($f['date_to'] ?? '') }}" placeholder="DD/MM/YYYY" autocomplete="off">
                </div>
            </div>

            <div class="sr-filter-col">
                <div class="sr-field">
                    <label for="sr-state">State</label>
                    <input type="hidden" name="state_id" id="sr-state-id" value="{{ $f['state_id'] ?? '' }}">
                    <input
                        id="sr-state"
                        type="text"
                        list="sr-state-options"
                        value="{{ $f['state_id'] ?? '' }}"
                        placeholder="Type to filter…"
                        autocomplete="off"
                        data-rpt-master="sr-state-id"
                        data-rpt-list="sr-state-options"
                    >
                    <datalist id="sr-state-options">
                        @foreach ($states as $state)
                            <option value="{{ $state }}" data-id="{{ $state }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="sr-field">
                    <label for="sr-potency">Potency</label>
                    <input type="hidden" name="potency_id" id="sr-potency-id" value="{{ $f['potency_id'] ?? '' }}">
                    <input
                        id="sr-potency"
                        type="text"
                        list="sr-potency-options"
                        value="{{ $selectedName($potencies, $f['potency_id'] ?? null) }}"
                        placeholder="Type to filter…"
                        autocomplete="off"
                        data-rpt-master="sr-potency-id"
                        data-rpt-list="sr-potency-options"
                    >
                    <datalist id="sr-potency-options">
                        @foreach ($potencies as $potency)
                            <option value="{{ $potency->name }}" data-id="{{ $potency->id }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="sr-field">
                    <label for="sr-packing">Packing</label>
                    <input type="hidden" name="packing_id" id="sr-packing-id" value="{{ $f['packing_id'] ?? '' }}">
                    <input
                        id="sr-packing"
                        type="text"
                        list="sr-packing-options"
                        value="{{ $selectedName($packings, $f['packing_id'] ?? null) }}"
                        placeholder="Type to filter…"
                        autocomplete="off"
                        data-rpt-master="sr-packing-id"
                        data-rpt-list="sr-packing-options"
                    >
                    <datalist id="sr-packing-options">
                        @foreach ($packings as $packing)
                            <option value="{{ $packing->name }}" data-id="{{ $packing->id }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="sr-field">
                    <label for="sr-doctor">Doctor</label>
                    <input type="hidden" name="pharmacy_doctor_id" id="sr-doctor-id" value="{{ $f['pharmacy_doctor_id'] ?? '' }}">
                    <input
                        id="sr-doctor"
                        type="text"
                        list="sr-doctor-options"
                        value="{{ $selectedName($doctors, $f['pharmacy_doctor_id'] ?? null) }}"
                        placeholder="Type to filter…"
                        autocomplete="off"
                        data-rpt-master="sr-doctor-id"
                        data-rpt-list="sr-doctor-options"
                    >
                    <datalist id="sr-doctor-options">
                        @foreach ($doctors as $doctor)
                            <option value="{{ $doctor->name }}" data-id="{{ $doctor->id }}"></option>
                        @endforeach
                    </datalist>
                </div>
            </div>
        </div>
    </form>

    @include('pharmacy.reports.partials.report-datalist-sync')

    <div class="list-panel">
        <div class="sr-tabs" role="tablist">
            <span class="sr-tab is-active" role="tab">Invoices</span>
        </div>
        <div class="sr-table-wrap table-scroll">
            <table class="pro-table sr-table" id="sales-report-table">
                <thead>
                <tr>
                    <th>Partner</th>
                    <th>Invoice Date</th>
                    <th>Number</th>
                    <th class="num">Qty</th>
                    <th class="num">Balance</th>
                    <th class="num">Total</th>
                    <th>Pay Mode</th>
                    <th>Responsible Person</th>
                    <th>Due Days</th>
                    <th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $row['partner'] }}</td>
                        <td>{{ $row['invoice_date'] }}</td>
                        <td>{{ $row['number'] }}</td>
                        <td class="num">{{ number_format((float) $row['qty'], 2) }}</td>
                        <td class="num">{{ number_format((float) $row['balance'], 2) }}</td>
                        <td class="num">{{ number_format((float) $row['total'], 2) }}</td>
                        <td>{{ $row['pay_mode'] }}</td>
                        <td>{{ $row['responsible'] }}</td>
                        <td>{{ $row['due_days'] }}</td>
                        <td class="actions-col">
                            <a class="btn-primary btn-sm" href="{{ $row['url'] }}">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="empty-row">
                            {{ ($run ?? false) ? 'No invoices match the selected filters.' : 'Set filters and click Get Sales.' }}
                        </td>
                    </tr>
                @endforelse
                </tbody>
                @if (($rows ?? collect())->isNotEmpty())
                    <tfoot>
                    <tr>
                        <td colspan="3" class="num">TOTAL</td>
                        <td class="num">{{ number_format((float) $qtyTotal, 2) }}</td>
                        <td class="num">{{ number_format((float) $balanceTotal, 2) }}</td>
                        <td class="num">{{ number_format((float) $amountTotal, 2) }}</td>
                        <td colspan="4"></td>
                    </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
