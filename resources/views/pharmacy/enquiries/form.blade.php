@extends('layouts.pharmacy')

@section('title', 'Enquiry')

@php
    $state = strtolower((string) ($enquiry->state ?? 'draft'));
    $isDraft = $state === 'draft';
    $isOrder = $state === 'order';
    $isPurchased = $state === 'purchased';
    $lines = old('lines', $enquiry->lines->map(fn ($line) => [
        'medicine_id' => $line->medicine_id,
        'group_id' => $line->group_id,
        'potency_id' => $line->potency_id,
        'packing_id' => $line->packing_id,
        'quantity' => $line->quantity,
    ])->all());
    if ($lines === [] || $lines === null) {
        $lines = [['medicine_id' => '', 'group_id' => '', 'potency_id' => '', 'packing_id' => '', 'quantity' => 1]];
    }
    $customersJson = $customers->map(fn ($c) => [
        'id' => $c->id,
        'phone' => $c->mobile ?: $c->phone,
        'address' => $c->address,
    ])->values();
    $medicinesJson = $medicines->map(fn ($m) => [
        'id' => $m->id,
        'group_id' => $m->pharmacy_group_id,
    ])->values();
@endphp

@push('styles')
<style>
    .pharmacy-main:has(.enquiry-form-page) {
        max-width: none !important;
        width: 100% !important;
        padding: 0.85rem 1.25rem 1.5rem !important;
    }
    .enquiry-form-page .enq-topbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 0.85rem;
    }
    .enquiry-form-page .enq-actions {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 0.45rem;
        align-items: center;
    }
    .enquiry-form-page .enq-status {
        display: inline-flex;
        gap: 0.35rem;
        flex-wrap: wrap;
    }
    .enquiry-form-page .enq-status-pill {
        display: inline-flex;
        align-items: center;
        min-height: 30px;
        padding: 0.15rem 0.75rem;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #64748b;
        font-size: 0.78rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .enquiry-form-page .enq-status-pill.is-active {
        background: #ede9fe;
        border-color: #a78bfa;
        color: #5b21b6;
    }
    .enquiry-form-page .enq-title {
        margin: 0 0 0.85rem;
        font-size: 1.15rem;
        font-weight: 800;
        color: #0f172a;
    }
    .enquiry-form-page .enq-title span {
        color: #64748b;
        font-weight: 600;
    }
    .enquiry-form-page .enq-header-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.75rem 2rem;
        margin-bottom: 1rem;
        max-width: 920px;
    }
    .enquiry-form-page .enq-field {
        display: grid;
        grid-template-columns: 7.5rem minmax(0, 1fr);
        gap: 0.5rem;
        align-items: center;
    }
    .enquiry-form-page .enq-field label {
        font-size: 0.82rem;
        font-weight: 700;
        color: #334155;
    }
    .enquiry-form-page .enq-field input,
    .enquiry-form-page .enq-field select {
        height: 36px;
        width: 100%;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 0 0.55rem;
        font: inherit;
        background: #fff;
        box-sizing: border-box;
    }
    .enquiry-form-page .enq-field-date input {
        background: #dcfce7;
        border-color: #86efac;
    }
    .enquiry-form-page .enq-field-customer select {
        background: #f3e8ff;
        border-color: #c4b5fd;
    }
    .enquiry-form-page .enq-lines-table thead th {
        background: #2563eb !important;
        color: #fff !important;
        font-weight: 700;
        border-color: #1d4ed8 !important;
    }
    .enquiry-form-page .enq-lines-table td,
    .enquiry-form-page .enq-lines-table th {
        vertical-align: middle;
    }
    .enquiry-form-page .enq-lines-table select,
    .enquiry-form-page .enq-lines-table input {
        width: 100%;
        height: 34px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 0 0.35rem;
        font: inherit;
        box-sizing: border-box;
    }
    .enquiry-form-page .enq-add-line {
        color: #2563eb;
        font-weight: 600;
        cursor: pointer;
        background: none;
        border: 0;
        padding: 0.55rem 0;
        font: inherit;
    }
    .enquiry-form-page .enq-add-line:hover {
        text-decoration: underline;
    }
    @media (max-width: 800px) {
        .enquiry-form-page .enq-header-grid {
            grid-template-columns: 1fr;
        }
        .enquiry-form-page .enq-field {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<div class="list-page enquiry-form-page">
    @if (session('status'))
        <div class="flash flash-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash flash-error">
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="enq-topbar">
        <div class="enq-actions">
            <a class="btn-primary btn-sm" href="{{ route('enquiries.create') }}">New</a>
            <button type="submit" class="btn-primary btn-sm" form="enquiry-form">Save</button>
            <a class="btn-ghost btn-sm" href="{{ route('enquiries.index') }}">Discard</a>
            @if ($isDraft)
                <form method="post" action="{{ route('enquiries.order', $enquiry) }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn-primary btn-sm">Order</button>
                </form>
            @endif
            @if ($isOrder)
                <form method="post" action="{{ route('enquiries.purchased', $enquiry) }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn-primary btn-sm">Purchased</button>
                </form>
            @endif
            <a class="btn-primary btn-sm" href="{{ route('enquiries.print-excel', $enquiry) }}">Print Excel</a>
            <a class="btn-primary btn-sm" href="{{ route('enquiries.print-pdf', $enquiry) }}" target="_blank">Print PDF</a>
        </div>
        <div class="enq-status" aria-label="Enquiry status">
            <span class="enq-status-pill {{ $isDraft ? 'is-active' : '' }}">Draft</span>
            <span class="enq-status-pill {{ $isOrder ? 'is-active' : '' }}">Order</span>
            <span class="enq-status-pill {{ $isPurchased ? 'is-active' : '' }}">Purchased</span>
        </div>
    </div>

    <h1 class="enq-title">Enquiry / <span>{{ $enquiry->exists ? $enquiry->displayNumber() : 'New' }}</span></h1>

    <form method="post" action="{{ route('enquiries.update', $enquiry) }}" id="enquiry-form" class="list-panel form-panel">
        @csrf
        @method('PUT')

        <div class="enq-header-grid">
            <div class="enq-field enq-field-date">
                <label for="enquiry-date">Date</label>
                <input
                    id="enquiry-date"
                    type="date"
                    name="enquiry_date"
                    value="{{ old('enquiry_date', optional($enquiry->enquiry_date)->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
                >
            </div>
            <div class="enq-field">
                <label for="enquiry-phone">Phone Number</label>
                <input
                    id="enquiry-phone"
                    type="text"
                    name="phone_number"
                    value="{{ old('phone_number', $enquiry->phone_number) }}"
                    maxlength="50"
                >
            </div>
            <div class="enq-field enq-field-customer">
                <label for="enquiry-customer">Customer</label>
                <select id="enquiry-customer" name="pharmacy_customer_id">
                    <option value="">—</option>
                    @foreach ($customers as $customer)
                        <option
                            value="{{ $customer->id }}"
                            @selected((string) old('pharmacy_customer_id', $enquiry->pharmacy_customer_id) === (string) $customer->id)
                        >{{ $customer->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="enq-field">
                <label for="enquiry-address">Address</label>
                <input
                    id="enquiry-address"
                    type="text"
                    name="address"
                    value="{{ old('address', $enquiry->address) }}"
                    maxlength="255"
                >
            </div>
        </div>

        <div class="table-scroll">
            <table class="pro-table enq-lines-table" id="enquiry-lines-table">
                <thead>
                <tr>
                    <th>Medicine</th>
                    <th>Group</th>
                    <th>Potency</th>
                    <th>Packing</th>
                    <th class="num">Quantity</th>
                    <th class="actions-col"></th>
                </tr>
                </thead>
                <tbody id="enquiry-lines-body">
                @foreach ($lines as $i => $line)
                    <tr class="enq-line-row">
                        <td>
                            <select name="lines[{{ $i }}][medicine_id]" class="js-enq-medicine">
                                <option value="">—</option>
                                @foreach ($medicines as $medicine)
                                    <option
                                        value="{{ $medicine->id }}"
                                        data-group-id="{{ $medicine->pharmacy_group_id }}"
                                        @selected((string) ($line['medicine_id'] ?? '') === (string) $medicine->id)
                                    >{{ $medicine->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <select name="lines[{{ $i }}][group_id]" class="js-enq-group">
                                <option value="">—</option>
                                @foreach ($groups as $group)
                                    <option value="{{ $group->id }}" @selected((string) ($line['group_id'] ?? '') === (string) $group->id)>{{ $group->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <select name="lines[{{ $i }}][potency_id]">
                                <option value="">—</option>
                                @foreach ($potencies as $potency)
                                    <option value="{{ $potency->id }}" @selected((string) ($line['potency_id'] ?? '') === (string) $potency->id)>{{ $potency->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <select name="lines[{{ $i }}][packing_id]">
                                <option value="">—</option>
                                @foreach ($packings as $packing)
                                    <option value="{{ $packing->id }}" @selected((string) ($line['packing_id'] ?? '') === (string) $packing->id)>{{ $packing->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="num">
                            <input type="number" step="0.01" min="0" name="lines[{{ $i }}][quantity]" value="{{ $line['quantity'] ?? 1 }}">
                        </td>
                        <td class="actions-col">
                            <button type="button" class="btn-ghost btn-sm js-enq-remove-line" title="Remove line">&times;</button>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <button type="button" class="enq-add-line" id="enquiry-add-line">Add a line</button>
        </div>
    </form>
</div>

<template id="enquiry-line-template">
    <tr class="enq-line-row">
        <td>
            <select name="lines[__INDEX__][medicine_id]" class="js-enq-medicine">
                <option value="">—</option>
                @foreach ($medicines as $medicine)
                    <option value="{{ $medicine->id }}" data-group-id="{{ $medicine->pharmacy_group_id }}">{{ $medicine->name }}</option>
                @endforeach
            </select>
        </td>
        <td>
            <select name="lines[__INDEX__][group_id]" class="js-enq-group">
                <option value="">—</option>
                @foreach ($groups as $group)
                    <option value="{{ $group->id }}">{{ $group->name }}</option>
                @endforeach
            </select>
        </td>
        <td>
            <select name="lines[__INDEX__][potency_id]">
                <option value="">—</option>
                @foreach ($potencies as $potency)
                    <option value="{{ $potency->id }}">{{ $potency->name }}</option>
                @endforeach
            </select>
        </td>
        <td>
            <select name="lines[__INDEX__][packing_id]">
                <option value="">—</option>
                @foreach ($packings as $packing)
                    <option value="{{ $packing->id }}">{{ $packing->name }}</option>
                @endforeach
            </select>
        </td>
        <td class="num">
            <input type="number" step="0.01" min="0" name="lines[__INDEX__][quantity]" value="1">
        </td>
        <td class="actions-col">
            <button type="button" class="btn-ghost btn-sm js-enq-remove-line" title="Remove line">&times;</button>
        </td>
    </tr>
</template>
@endsection

@push('scripts')
<script>
(function () {
    var body = document.getElementById('enquiry-lines-body');
    var template = document.getElementById('enquiry-line-template');
    var addBtn = document.getElementById('enquiry-add-line');
    var customerEl = document.getElementById('enquiry-customer');
    var phoneEl = document.getElementById('enquiry-phone');
    var addressEl = document.getElementById('enquiry-address');
    var customers = @json($customersJson);
    var nextIndex = body ? body.querySelectorAll('.enq-line-row').length : 0;

    function customerById(id) {
        return customers.find(function (c) { return String(c.id) === String(id); }) || null;
    }

    if (customerEl) {
        customerEl.addEventListener('change', function () {
            var customer = customerById(customerEl.value);
            if (!customer) {
                return;
            }
            if (phoneEl) {
                phoneEl.value = customer.phone || '';
            }
            if (addressEl) {
                addressEl.value = customer.address || '';
            }
        });
    }

    function reindexRows() {
        if (!body) {
            return;
        }
        Array.prototype.forEach.call(body.querySelectorAll('.enq-line-row'), function (row, index) {
            Array.prototype.forEach.call(row.querySelectorAll('[name]'), function (input) {
                input.name = input.name.replace(/lines\[\d+]/, 'lines[' + index + ']');
            });
        });
        nextIndex = body.querySelectorAll('.enq-line-row').length;
    }

    function bindRow(row) {
        var medicine = row.querySelector('.js-enq-medicine');
        var group = row.querySelector('.js-enq-group');
        if (medicine && group) {
            medicine.addEventListener('change', function () {
                var option = medicine.options[medicine.selectedIndex];
                var groupId = option ? option.getAttribute('data-group-id') : '';
                if (groupId) {
                    group.value = groupId;
                }
            });
        }
        var removeBtn = row.querySelector('.js-enq-remove-line');
        if (removeBtn) {
            removeBtn.addEventListener('click', function () {
                if (!body || body.querySelectorAll('.enq-line-row').length <= 1) {
                    row.querySelectorAll('select').forEach(function (el) { el.value = ''; });
                    var qty = row.querySelector('input[type="number"]');
                    if (qty) {
                        qty.value = '1';
                    }
                    return;
                }
                row.remove();
                reindexRows();
            });
        }
    }

    if (body) {
        Array.prototype.forEach.call(body.querySelectorAll('.enq-line-row'), bindRow);
    }

    if (addBtn && template && body) {
        addBtn.addEventListener('click', function () {
            var html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex));
            var wrap = document.createElement('tbody');
            wrap.innerHTML = html.trim();
            var row = wrap.firstElementChild;
            body.appendChild(row);
            bindRow(row);
            nextIndex += 1;
            var medicine = row.querySelector('.js-enq-medicine');
            if (medicine) {
                medicine.focus();
            }
        });
    }
})();
</script>
@endpush
