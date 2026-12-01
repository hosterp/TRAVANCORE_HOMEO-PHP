@extends('layouts.pharmacy')

@section('title', ($item->exists ? $item->name : 'New').' — Group')

@section('content')
@php
    $displayName = old('name', $item->name) ?: 'New';
    $activeTab = old('active_tab', 'group_link');
    $medicineCreateUrl = route('masters.medicines.quick-store');
    $medicineEditUrl = route('masters.medicines.quick-update', ['medicine' => '__ID__']);
    $potencyCreateUrl = route('masters.potencies.quick-store');
    $potencyEditUrl = route('masters.potencies.quick-update', ['potency' => '__ID__']);
    $packingCreateUrl = route('masters.packings.quick-store');
    $packingEditUrl = route('masters.packings.quick-update', ['packing' => '__ID__']);
    $companyCreateUrl = route('masters.companies.quick-store');
    $companyEditUrl = route('masters.companies.quick-update', ['company' => '__ID__']);
@endphp
<div class="odoo-form-page">
    @if($errors->any())
        <div class="flash flash-error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @if(session('success'))
        <div class="flash flash-success">{{ session('success') }}</div>
    @endif

    <div class="odoo-control-panel">
        <div class="odoo-cp-left">
            <a class="btn-ghost" href="{{ route('masters.groups.index') }}">Back</a>
            <a class="odoo-btn-new" href="{{ route('masters.groups.create') }}"><i class="fa fa-plus" aria-hidden="true"></i> Create</a>
            <nav class="odoo-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('masters.groups.index') }}">Group</a>
                <span class="odoo-bc-sep">/</span>
                <span class="odoo-bc-current">{{ $displayName }}</span>
            </nav>
        </div>
        <div class="odoo-cp-right">
            @if($item->exists && isset($position, $total) && $total > 0)
                <span class="odoo-pager-count">{{ $position }} / {{ $total }}</span>
                <div class="odoo-pager">
                    @if($prevId)
                        <a class="odoo-pager-btn" href="{{ route('masters.groups.edit', $prevId) }}">‹</a>
                    @else
                        <span class="odoo-pager-btn is-disabled">‹</span>
                    @endif
                    @if($nextId)
                        <a class="odoo-pager-btn" href="{{ route('masters.groups.edit', $nextId) }}">›</a>
                    @else
                        <span class="odoo-pager-btn is-disabled">›</span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <form method="post"
          action="{{ $item->exists ? route('masters.groups.update', $item) : route('masters.groups.store') }}"
          class="odoo-form-sheet-wrap"
          id="group-form">
        @csrf
        @if($item->exists) @method('PUT') @endif
        <input type="hidden" name="active_tab" id="active_tab" value="{{ $activeTab }}">

        <div class="odoo-form-sheet">
            <h2 class="odoo-sheet-heading">Group and Potency-Product Link</h2>

            <div class="odoo-form-group-grid odoo-form-group-grid-2">
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="group_name">Group</label>
                    <input id="group_name" class="odoo-input" type="text" name="name" value="{{ old('name', $item->name) }}" required autofocus>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="group_type">Type</label>
                    <select id="group_type" name="type" class="odoo-input">
                        <option value="rate" @selected(old('type', $item->type ?? 'rate') === 'rate')>Rate Tax</option>
                        <option value="mrp" @selected(old('type', $item->type) === 'mrp')>MRP Tax</option>
                    </select>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="group_hsn">HSN</label>
                    <input id="group_hsn" class="odoo-input" type="text" name="hsn" value="{{ old('hsn', $item->hsn) }}">
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="group_tax">Tax</label>
                    <select id="group_tax" name="tax" class="odoo-input" required>
                        @foreach([5, 12, 18] as $taxOpt)
                            <option value="{{ $taxOpt }}" @selected((float) old('tax', $item->tax ?? 12) === (float) $taxOpt)>{{ number_format($taxOpt, 2) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="odoo-notebook">
                <div class="odoo-notebook-headers">
                    <button type="button" class="odoo-notebook-tab {{ $activeTab === 'group_link' ? 'is-active' : '' }}" data-tab="group_link">Group Link</button>
                    <button type="button" class="odoo-notebook-tab {{ $activeTab === 'potency_link' ? 'is-active' : '' }}" data-tab="potency_link">Potency Link</button>
                </div>

                <div class="odoo-notebook-content odoo-tab-panel {{ $activeTab === 'group_link' ? 'is-active' : '' }}" data-panel="group_link">
                    <div class="odoo-embed-table-wrap">
                        <table class="odoo-embed-table odoo-embed-table-combobox" id="product-links-table">
                            <thead>
                            <tr>
                                <th>Product</th>
                                <th>Potency</th>
                                <th>Packing</th>
                                <th>Company</th>
                                <th class="num">Tax</th>
                                <th>HSN</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($productLinks as $i => $line)
                                <tr>
                                    <td>
                                        @include('pharmacy.masters.partials.master-combobox-cell', [
                                            'fieldName' => "product_links[{$i}][medicine_id]",
                                            'options' => $medicines,
                                            'selectedId' => $line['medicine_id'] ?? null,
                                            'optionsType' => 'medicines',
                                            'createRoute' => $medicineCreateUrl,
                                            'editRoute' => $medicineEditUrl,
                                            'ariaLabel' => 'Product',
                                        ])
                                    </td>
                                    <td>
                                        @include('pharmacy.masters.partials.master-combobox-cell', [
                                            'fieldName' => "product_links[{$i}][potency_id]",
                                            'options' => $potencies,
                                            'selectedId' => $line['potency_id'] ?? null,
                                            'optionsType' => 'potencies',
                                            'createRoute' => $potencyCreateUrl,
                                            'editRoute' => $potencyEditUrl,
                                            'ariaLabel' => 'Potency',
                                        ])
                                    </td>
                                    <td>
                                        @include('pharmacy.masters.partials.master-combobox-cell', [
                                            'fieldName' => "product_links[{$i}][packing_id]",
                                            'options' => $packings,
                                            'selectedId' => $line['packing_id'] ?? null,
                                            'optionsType' => 'packings',
                                            'createRoute' => $packingCreateUrl,
                                            'editRoute' => $packingEditUrl,
                                            'ariaLabel' => 'Packing',
                                        ])
                                    </td>
                                    <td>
                                        @include('pharmacy.masters.partials.master-combobox-cell', [
                                            'fieldName' => "product_links[{$i}][company_id]",
                                            'options' => $companies,
                                            'selectedId' => $line['company_id'] ?? null,
                                            'optionsType' => 'companies',
                                            'createRoute' => $companyCreateUrl,
                                            'editRoute' => $companyEditUrl,
                                            'ariaLabel' => 'Company',
                                        ])
                                    </td>
                                    <td><input class="odoo-input num" type="number" step="0.01" name="product_links[{{ $i }}][tax]" value="{{ $line['tax'] ?? 0 }}"></td>
                                    <td><input class="odoo-input" type="text" name="product_links[{{ $i }}][hsn]" value="{{ $line['hsn'] ?? '' }}"></td>
                                    <td class="col-actions"><button type="button" class="odoo-row-delete js-remove-row" title="Remove"><i class="fa fa-trash"></i></button></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        <button type="button" class="odoo-add-line" id="add-product-link">Add a line</button>
                    </div>
                </div>

                <div class="odoo-notebook-content odoo-tab-panel {{ $activeTab === 'potency_link' ? 'is-active' : '' }}" data-panel="potency_link" @if($activeTab !== 'potency_link') style="display:none" @endif>
                    <div class="odoo-embed-table-wrap">
                        <table class="odoo-embed-table odoo-embed-table-combobox" id="potency-links-table">
                            <thead>
                            <tr>
                                <th>Potency</th>
                                <th class="num">Tax</th>
                                <th>HSN</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($potencyLinks as $i => $line)
                                <tr>
                                    <td>
                                        @include('pharmacy.masters.partials.master-combobox-cell', [
                                            'fieldName' => "potency_links[{$i}][potency_id]",
                                            'options' => $potencies,
                                            'selectedId' => $line['potency_id'] ?? null,
                                            'optionsType' => 'potencies',
                                            'createRoute' => $potencyCreateUrl,
                                            'editRoute' => $potencyEditUrl,
                                            'ariaLabel' => 'Potency',
                                        ])
                                    </td>
                                    <td><input class="odoo-input num" type="number" step="0.01" name="potency_links[{{ $i }}][tax]" value="{{ $line['tax'] ?? 0 }}"></td>
                                    <td><input class="odoo-input" type="text" name="potency_links[{{ $i }}][hsn]" value="{{ $line['hsn'] ?? '' }}"></td>
                                    <td class="col-actions"><button type="button" class="odoo-row-delete js-remove-row" title="Remove"><i class="fa fa-trash"></i></button></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        <button type="button" class="odoo-add-line" id="add-potency-link">Add a line</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="odoo-form-footer">
            <button class="btn-primary" type="submit">Save</button>
            <a class="btn-ghost" href="{{ route('masters.groups.index') }}">Discard</a>
        </div>
    </form>
</div>

<template id="product-link-row-tpl">
    <tr>
        <td>
            @include('pharmacy.masters.partials.master-combobox-cell', [
                'fieldName' => 'product_links[__I__][medicine_id]',
                'options' => $medicines,
                'selectedId' => null,
                'optionsType' => 'medicines',
                'createRoute' => $medicineCreateUrl,
                'editRoute' => $medicineEditUrl,
                'ariaLabel' => 'Product',
            ])
        </td>
        <td>
            @include('pharmacy.masters.partials.master-combobox-cell', [
                'fieldName' => 'product_links[__I__][potency_id]',
                'options' => $potencies,
                'selectedId' => null,
                'optionsType' => 'potencies',
                'createRoute' => $potencyCreateUrl,
                'editRoute' => $potencyEditUrl,
                'ariaLabel' => 'Potency',
            ])
        </td>
        <td>
            @include('pharmacy.masters.partials.master-combobox-cell', [
                'fieldName' => 'product_links[__I__][packing_id]',
                'options' => $packings,
                'selectedId' => null,
                'optionsType' => 'packings',
                'createRoute' => $packingCreateUrl,
                'editRoute' => $packingEditUrl,
                'ariaLabel' => 'Packing',
            ])
        </td>
        <td>
            @include('pharmacy.masters.partials.master-combobox-cell', [
                'fieldName' => 'product_links[__I__][company_id]',
                'options' => $companies,
                'selectedId' => null,
                'optionsType' => 'companies',
                'createRoute' => $companyCreateUrl,
                'editRoute' => $companyEditUrl,
                'ariaLabel' => 'Company',
            ])
        </td>
        <td><input class="odoo-input num" type="number" step="0.01" name="product_links[__I__][tax]" value="0"></td>
        <td><input class="odoo-input" type="text" name="product_links[__I__][hsn]" value=""></td>
        <td class="col-actions"><button type="button" class="odoo-row-delete js-remove-row" title="Remove"><i class="fa fa-trash"></i></button></td>
    </tr>
</template>

<template id="potency-link-row-tpl">
    <tr>
        <td>
            @include('pharmacy.masters.partials.master-combobox-cell', [
                'fieldName' => 'potency_links[__I__][potency_id]',
                'options' => $potencies,
                'selectedId' => null,
                'optionsType' => 'potencies',
                'createRoute' => $potencyCreateUrl,
                'editRoute' => $potencyEditUrl,
                'ariaLabel' => 'Potency',
            ])
        </td>
        <td><input class="odoo-input num" type="number" step="0.01" name="potency_links[__I__][tax]" value="0"></td>
        <td><input class="odoo-input" type="text" name="potency_links[__I__][hsn]" value=""></td>
        <td class="col-actions"><button type="button" class="odoo-row-delete js-remove-row" title="Remove"><i class="fa fa-trash"></i></button></td>
    </tr>
</template>
@endsection

@push('scripts')
<script src="{{ asset('js/pharmacy/invoice-master-combobox.js') }}?v={{ @filemtime(public_path('js/pharmacy/invoice-master-combobox.js')) ?: time() }}"></script>
<script>
(function () {
    var activeInput = document.getElementById('active_tab');
    document.querySelectorAll('.odoo-notebook-tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            var key = tab.getAttribute('data-tab');
            document.querySelectorAll('.odoo-notebook-tab').forEach(function (t) { t.classList.toggle('is-active', t === tab); });
            document.querySelectorAll('.odoo-tab-panel').forEach(function (p) {
                var on = p.getAttribute('data-panel') === key;
                p.classList.toggle('is-active', on);
                p.style.display = on ? '' : 'none';
            });
            if (activeInput) activeInput.value = key;
        });
    });

    function bindMasterComboboxes(root) {
        if (window.PharmacyInvoiceMasterCombobox && typeof window.PharmacyInvoiceMasterCombobox.bindAll === 'function') {
            window.PharmacyInvoiceMasterCombobox.bindAll(root || document);
        }
    }

    /**
     * Enter walks the product link row instead of submitting the form:
     * Product → Potency → Packing → Company → Tax → HSN.
     */
    function nextFieldInRow(input) {
        var row = input.closest ? input.closest('tr') : null;
        if (!row) {
            return null;
        }
        var fields = row.querySelectorAll('.js-master-combobox-search, input.odoo-input');
        for (var i = 0; i < fields.length; i += 1) {
            if (fields[i] === input) {
                return fields[i + 1] || null;
            }
        }
        return null;
    }

    function focusField(field) {
        field.focus();
        if (typeof field.select === 'function') {
            field.select();
        }
    }

    /**
     * Walks the header fields in DOM order: Group → Type → HSN → Tax.
     */
    function bindFieldEnterWalk(container, selector) {
        if (!container) {
            return;
        }
        container.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' || e.shiftKey || e.altKey || e.ctrlKey || e.metaKey) {
                return;
            }
            var fields = container.querySelectorAll(selector);
            var index = Array.prototype.indexOf.call(fields, e.target);
            if (index < 0 || index >= fields.length - 1) {
                return;
            }
            // Do not submit while there is still a field to fill.
            e.preventDefault();
            window.setTimeout(function () {
                focusField(fields[index + 1]);
            }, 0);
        }, true);
    }

    function bindEnterWalk(tableId, addButtonId) {
        var table = document.getElementById(tableId);
        if (!table) {
            return;
        }
        // Capture phase: the combobox stops propagation once it picks a suggestion,
        // so a bubbling listener would never see that Enter.
        table.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' || e.shiftKey || e.altKey || e.ctrlKey || e.metaKey) {
                return;
            }
            var target = e.target;
            if (!target || !target.matches || !target.matches('.js-master-combobox-search, input.odoo-input')) {
                return;
            }
            // Stop the browser's implicit submit; the combobox pick still runs after this.
            var next = nextFieldInRow(target);
            if (next) {
                e.preventDefault();
                window.setTimeout(function () {
                    focusField(next);
                }, 0);
                return;
            }

            // End of the line: continue on the next line, or start a new line.
            var row = target.closest('tr');
            var tbody = row ? row.parentElement : null;
            if (!row || !tbody) {
                return;
            }
            e.preventDefault();
            var nextRow = row.nextElementSibling;
            var nextRowField = nextRow
                ? nextRow.querySelector('.js-master-combobox-search, input.odoo-input')
                : null;
            if (nextRowField) {
                window.setTimeout(function () {
                    focusField(nextRowField);
                }, 0);
                return;
            }
            var addButton = document.getElementById(addButtonId);
            if (!addButton) {
                return;
            }
            addButton.click();
            var newRow = tbody.rows[tbody.rows.length - 1];
            var newField = newRow
                ? newRow.querySelector('.js-master-combobox-search, input.odoo-input')
                : null;
            if (newField) {
                window.setTimeout(function () {
                    focusField(newField);
                }, 0);
            }
        }, true);
    }

    bindFieldEnterWalk(document.querySelector('.odoo-form-group-grid'), 'input.odoo-input, select.odoo-input');
    bindEnterWalk('product-links-table', 'add-product-link');
    bindEnterWalk('potency-links-table', 'add-potency-link');

    function bindRemove(root) {
        (root || document).querySelectorAll('.js-remove-row').forEach(function (btn) {
            btn.onclick = function () {
                var tr = btn.closest('tr');
                var tbody = tr.parentElement;
                if (tbody.rows.length > 1) tr.remove();
            };
        });
    }
    bindRemove(document);
    bindMasterComboboxes(document);

    function addRow(tableId, tplId) {
        var tbody = document.querySelector('#' + tableId + ' tbody');
        var tpl = document.getElementById(tplId).innerHTML;
        var idx = tbody.rows.length;
        var html = tpl.replace(/__I__/g, String(idx));
        tbody.insertAdjacentHTML('beforeend', html);
        var row = tbody.rows[tbody.rows.length - 1];
        bindRemove(row);
        bindMasterComboboxes(row);
    }

    var addProduct = document.getElementById('add-product-link');
    if (addProduct) addProduct.addEventListener('click', function () { addRow('product-links-table', 'product-link-row-tpl'); });
    var addPotency = document.getElementById('add-potency-link');
    if (addPotency) addPotency.addEventListener('click', function () { addRow('potency-links-table', 'potency-link-row-tpl'); });

    // Keep lists fresh when returning from Master create in another tab.
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible'
            && window.PharmacyInvoiceMasterCombobox
            && typeof window.PharmacyInvoiceMasterCombobox.refreshAllOptions === 'function') {
            window.PharmacyInvoiceMasterCombobox.refreshAllOptions(true);
        }
    });
    window.addEventListener('storage', function (ev) {
        if (ev && ev.key === 'pharmacy-masters-rev'
            && window.PharmacyInvoiceMasterCombobox
            && typeof window.PharmacyInvoiceMasterCombobox.refreshAllOptions === 'function') {
            window.PharmacyInvoiceMasterCombobox.refreshAllOptions(true);
        }
    });
    try {
        if (typeof BroadcastChannel !== 'undefined') {
            var mastersChannel = new BroadcastChannel('pharmacy-masters');
            mastersChannel.onmessage = function (ev) {
                if (ev && ev.data && ev.data.type === 'masters-changed'
                    && window.PharmacyInvoiceMasterCombobox
                    && typeof window.PharmacyInvoiceMasterCombobox.refreshAllOptions === 'function') {
                    window.PharmacyInvoiceMasterCombobox.refreshAllOptions(true);
                }
            };
        }
    } catch (e) {}
})();
</script>
@endpush
