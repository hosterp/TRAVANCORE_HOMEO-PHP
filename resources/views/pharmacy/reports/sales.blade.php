@extends('layouts.pharmacy')

@section('title', 'Sales Report')

@php
    $f = $filters ?? [];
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
            <a
                class="btn-primary btn-sm sr-btn-excel"
                href="{{ route('reports.sales.excel', request()->query()) }}"
            >Excel</a>
            <button type="submit" class="btn-primary btn-sm sr-btn-primary" form="sales-report-form" name="print" value="1" formtarget="_blank">Print</button>
            <button type="submit" class="btn-primary btn-sm sr-btn-primary" form="sales-report-form" name="get_sales" value="1">Get Sales</button>
        </div>
    </div>

    <h1 class="sr-title">Sales Report</h1>

    <form method="get" action="{{ route('reports.sales') }}" id="sales-report-form">
        <div class="sr-filters">
            <div class="sr-filter-col">
                <div class="sr-field">
                    <label for="sr-customer">Customer</label>
                    <select id="sr-customer" name="pharmacy_customer_id">
                        <option value="">—</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) ($f['pharmacy_customer_id'] ?? '') === (string) $customer->id)>{{ $customer->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sr-field">
                    <label for="sr-responsible">Responsible Person</label>
                    <select id="sr-responsible" name="responsible_person_id">
                        <option value="">—</option>
                        @foreach ($responsibles as $responsible)
                            <option value="{{ $responsible->id }}" @selected((string) ($f['responsible_person_id'] ?? '') === (string) $responsible->id)>{{ $responsible->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sr-field">
                    <label for="sr-product">Product</label>
                    <select id="sr-product" name="medicine_id">
                        <option value="">—</option>
                        @foreach ($medicines as $medicine)
                            <option value="{{ $medicine->id }}" @selected((string) ($f['medicine_id'] ?? '') === (string) $medicine->id)>{{ $medicine->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sr-field">
                    <label for="sr-date-from">Date From</label>
                    <input id="sr-date-from" type="date" name="date_from" value="{{ $f['date_from'] ?? '' }}">
                </div>
            </div>

            <div class="sr-filter-col">
                <div class="sr-field">
                    <label for="sr-company">Company</label>
                    <select id="sr-company" name="company_id">
                        <option value="">—</option>
                        @foreach ($companies as $company)
                            <option value="{{ $company->id }}" @selected((string) ($f['company_id'] ?? '') === (string) $company->id)>{{ $company->name }}</option>
                        @endforeach
                    </select>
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
                    <select id="sr-group" name="group_id">
                        <option value="">—</option>
                        @foreach ($groups as $group)
                            <option value="{{ $group->id }}" @selected((string) ($f['group_id'] ?? '') === (string) $group->id)>{{ $group->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sr-field">
                    <label for="sr-date-to">Date To</label>
                    <input id="sr-date-to" type="date" name="date_to" value="{{ $f['date_to'] ?? '' }}">
                </div>
            </div>

            <div class="sr-filter-col">
                <div class="sr-field">
                    <label for="sr-state">State</label>
                    <select id="sr-state" name="state_id">
                        <option value="">—</option>
                        @foreach ($states as $state)
                            <option value="{{ $state }}" @selected((string) ($f['state_id'] ?? '') === $state)>{{ $state }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sr-field">
                    <label for="sr-potency">Potency</label>
                    <select id="sr-potency" name="potency_id">
                        <option value="">—</option>
                        @foreach ($potencies as $potency)
                            <option value="{{ $potency->id }}" @selected((string) ($f['potency_id'] ?? '') === (string) $potency->id)>{{ $potency->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sr-field">
                    <label for="sr-packing">Packing</label>
                    <select id="sr-packing" name="packing_id">
                        <option value="">—</option>
                        @foreach ($packings as $packing)
                            <option value="{{ $packing->id }}" @selected((string) ($f['packing_id'] ?? '') === (string) $packing->id)>{{ $packing->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sr-field">
                    <label for="sr-doctor">Doctor</label>
                    <select id="sr-doctor" name="pharmacy_doctor_id">
                        <option value="">—</option>
                        @foreach ($doctors as $doctor)
                            <option value="{{ $doctor->id }}" @selected((string) ($f['pharmacy_doctor_id'] ?? '') === (string) $doctor->id)>{{ $doctor->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </form>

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

@if (! empty($print))
@push('scripts')
<script>window.addEventListener('load', function () { window.print(); });</script>
@endpush
@endif
