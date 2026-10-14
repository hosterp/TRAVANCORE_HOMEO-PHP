@extends('layouts.pharmacy')

@section('title', ($stockIn->exists ? $stockIn->name : 'New').' — Stock In')

@section('content')
@php
    $isEdit = $stockIn->exists;
    $action = $isEdit
        ? route('stock.stock-ins.update', $stockIn)
        : route('stock.stock-ins.store');
    $existingLines = $stockIn->exists ? $stockIn->lines : collect();
    $lines = old('lines', $existingLines->map(fn ($line) => [
        'medicine_id' => $line->medicine_id,
        'potency_id' => $line->potency_id,
        'packing_id' => $line->packing_id,
        'company_id' => $line->company_id,
        'group_id' => $line->group_id,
        'rack_id' => $line->rack_id,
        'batch' => $line->batch,
        'qty' => $line->qty,
        'mrp' => $line->mrp,
        'mfd_date' => $line->mfd_date,
        'exp_date' => optional($line->exp_date)->format('Y-m-d'),
        'hsn_code' => $line->hsn_code,
        'gst_percent' => $line->gst_percent,
    ])->values()->all());
    if ($lines === []) {
        $lines = [[
            'medicine_id' => '',
            'potency_id' => '',
            'packing_id' => '',
            'company_id' => '',
            'group_id' => '',
            'rack_id' => '',
            'batch' => '',
            'qty' => '',
            'mrp' => '',
            'mfd_date' => '',
            'exp_date' => '',
            'hsn_code' => '',
            'gst_percent' => '',
        ]];
    }
@endphp
<div class="list-page stock-page stock-in-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $isEdit ? $stockIn->name : 'Stock In' }}</h1>
            <p class="list-page-subtitle">Receive medicines into entry stock</p>
        </div>
        <div class="header-actions cci-actions">
            <a class="btn-primary" href="{{ route('stock.stock-ins.create') }}">New</a>
            <a class="btn-ghost" href="{{ route('stock.stock-ins.index') }}">Back</a>
            <span class="cci-status-pill is-active">Draft</span>
            <span class="cci-status-pill">Stocked In</span>
        </div>
    </div>

    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="post" action="{{ $action }}" id="stock-in-form">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="list-panel stock-in-header-panel">
            <div class="stock-in-header-grid">
                <label>
                    Location
                    <select name="stock_location_id" class="odoo-input" required>
                        <option value="">Select</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected((string) old('stock_location_id', $stockIn->stock_location_id) === (string) $location->id)>
                                {{ $location->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label class="stock-in-remarks">
                    Remarks
                    <input class="odoo-input" type="text" name="remarks" value="{{ old('remarks', $stockIn->remarks) }}">
                </label>
                <label>
                    Date
                    <input class="odoo-input" type="date" name="date" value="{{ old('date', optional($stockIn->date)->format('Y-m-d') ?: now()->toDateString()) }}" required>
                </label>
            </div>
        </div>

        <div class="list-panel">
            <div class="stock-in-tab">Medicines</div>
            <div class="table-scroll">
                <table class="pro-table stock-in-table" id="stock-in-table">
                    <thead>
                    <tr>
                        <th>Medicine</th>
                        <th>Potency</th>
                        <th>Packing</th>
                        <th>Company</th>
                        <th>Group</th>
                        <th>Batch</th>
                        <th class="num">Qty</th>
                        <th class="num">MRP</th>
                        <th>Mfd</th>
                        <th>Expiry</th>
                        <th>HSN</th>
                        <th class="num">GST(%)</th>
                        <th>Rack</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody id="stock-in-lines-body">
                    @foreach ($lines as $i => $line)
                        @include('pharmacy.stock.partials.stock-in-line-row', [
                            'i' => $i,
                            'line' => $line,
                            'medicines' => $medicines,
                            'potencies' => $potencies,
                            'packings' => $packings,
                            'companies' => $companies,
                            'groups' => $groups,
                            'racks' => $racks,
                        ])
                    @endforeach
                    </tbody>
                </table>
            </div>
            <button type="button" class="cci-add-line" id="add-stock-in-line">Add a line</button>
            <div class="form-actions stock-in-actions">
                <button class="btn-secondary" type="submit" name="action" value="draft">Save Draft</button>
                <button class="btn-primary" type="submit" name="action" value="stock_in">Stock In</button>
            </div>
        </div>
    </form>
</div>

<template id="stock-in-line-tpl">
@include('pharmacy.stock.partials.stock-in-line-row', [
    'i' => '__I__',
    'line' => [
        'medicine_id' => '',
        'potency_id' => '',
        'packing_id' => '',
        'company_id' => '',
        'group_id' => '',
        'rack_id' => '',
        'batch' => '',
        'qty' => '',
        'mrp' => '',
        'mfd_date' => '',
        'exp_date' => '',
        'hsn_code' => '',
        'gst_percent' => '',
    ],
    'medicines' => $medicines,
    'potencies' => $potencies,
    'packings' => $packings,
    'companies' => $companies,
    'groups' => $groups,
    'racks' => $racks,
])
</template>
@endsection

@push('styles')
<style>
.stock-in-header-panel { margin-bottom: 0.85rem; padding: 1rem; }
.stock-in-header-grid {
    display: grid;
    grid-template-columns: minmax(12rem, 1fr) minmax(16rem, 2fr) minmax(10rem, 1fr);
    gap: 0.85rem 1rem;
    align-items: end;
}
.stock-in-header-grid label,
.stock-in-page label {
    display: flex;
    flex-direction: column;
    gap: 0.3rem;
    font-size: 0.72rem;
    font-weight: 800;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #64748b;
}
.stock-in-tab {
    padding: 0.75rem 1rem 0.35rem;
    font-weight: 800;
    color: #0f172a;
}
.stock-in-table select,
.stock-in-table input {
    min-width: 6.5rem;
    width: 100%;
}
.stock-in-actions {
    display: flex;
    justify-content: flex-end;
    gap: 0.65rem;
    padding: 1rem;
}
.cci-add-line {
    margin: 0.5rem 1rem 0;
    border: 0;
    background: transparent;
    color: #2563eb;
    font-weight: 700;
    cursor: pointer;
}
@media (max-width: 900px) {
    .stock-in-header-grid { grid-template-columns: 1fr; }
}
</style>
@endpush

@push('scripts')
<script>
(function () {
    var tbody = document.getElementById('stock-in-lines-body');
    var tpl = document.getElementById('stock-in-line-tpl');
    var addBtn = document.getElementById('add-stock-in-line');
    if (!tbody || !tpl || !addBtn) {
        return;
    }

    function nextIndex() {
        return tbody.querySelectorAll('tr.stock-in-line-row').length;
    }

    function addLine() {
        var idx = nextIndex();
        var html = tpl.innerHTML.replace(/__I__/g, String(idx));
        tbody.insertAdjacentHTML('beforeend', html);
        return tbody.lastElementChild;
    }

    addBtn.addEventListener('click', function () {
        addLine();
    });

    tbody.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-remove-stock-in-line');
        if (!btn) {
            return;
        }
        var row = btn.closest('tr');
        if (row) {
            row.remove();
        }
        if (!tbody.querySelector('tr.stock-in-line-row')) {
            addLine();
        }
    });
})();
</script>
@endpush
