@extends('layouts.pharmacy')

@section('title', 'Customer Group Discount')

@section('content')
@php
    $categoryName = old('customer_discount_id')
        ? ($discounts->firstWhere('id', (int) old('customer_discount_id'))?->name)
        : ($item->category?->name ?? null);
    $displayName = $categoryName ?: ($item->exists ? '#'.$item->id : 'New');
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
            <a class="odoo-btn-new" href="{{ route('masters.customer-group-discounts.create') }}">New</a>
            <nav class="odoo-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('masters.customer-group-discounts.index') }}">Customer Group Discount</a>
                <span class="odoo-bc-sep">/</span>
                <span class="odoo-bc-current">{{ $displayName }}</span>
            </nav>
        </div>
        <div class="odoo-cp-right">
            @if($item->exists && isset($position, $total) && $total > 0)
                <span class="odoo-pager-count">{{ $position }} / {{ $total }}</span>
                <div class="odoo-pager">
                    @if($prevId)
                        <a class="odoo-pager-btn" href="{{ route('masters.customer-group-discounts.edit', $prevId) }}">‹</a>
                    @else
                        <span class="odoo-pager-btn is-disabled">‹</span>
                    @endif
                    @if($nextId)
                        <a class="odoo-pager-btn" href="{{ route('masters.customer-group-discounts.edit', $nextId) }}">›</a>
                    @else
                        <span class="odoo-pager-btn is-disabled">›</span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <form method="post"
          action="{{ $item->exists ? route('masters.customer-group-discounts.update', $item) : route('masters.customer-group-discounts.store') }}"
          class="odoo-form-sheet-wrap"
          id="cgd-form">
        @csrf
        @if($item->exists) @method('PUT') @endif

        <div class="odoo-form-sheet">
            <h2 class="odoo-sheet-heading">Customer Group Discount</h2>

            <div class="odoo-form-group-grid" style="max-width:480px;margin-bottom:1rem">
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="customer_discount_id">Price Category</label>
                    @include('pharmacy.masters.partials.master-combobox-cell', [
                        'fieldName' => 'customer_discount_id',
                        'options' => $discounts,
                        'selectedId' => old('customer_discount_id', $item->customer_discount_id),
                        'createRoute' => route('masters.customer-discounts.quick-store'),
                        'editRoute' => route('masters.customer-discounts.quick-update', ['customer_discount' => '__ID__']),
                        'ariaLabel' => 'Price Category',
                    ])
                </div>
            </div>

            <div class="odoo-notebook">
                <div class="odoo-notebook-headers">
                    <button type="button" class="odoo-notebook-tab is-active">Group Discount</button>
                </div>
                <div class="odoo-notebook-content odoo-tab-panel is-active">
                    <div class="odoo-embed-table-wrap">
                        <table class="odoo-embed-table" id="cgd-lines-table">
                            <thead>
                            <tr>
                                <th>Company</th>
                                <th>Group</th>
                                <th>Potency</th>
                                <th>Packing</th>
                                <th class="num">Discount (%)</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($lines as $i => $line)
                                <tr class="invoice-line-row">
                                    <td>
                                        @include('pharmacy.masters.partials.master-combobox-cell', [
                                            'fieldName' => "lines[{$i}][company_id]",
                                            'options' => $companies,
                                            'selectedId' => $line['company_id'] ?? null,
                                            'optionsType' => 'companies',
                                            'createRoute' => route('masters.companies.quick-store'),
                                            'editRoute' => route('masters.companies.quick-update', ['company' => '__ID__']),
                                            'ariaLabel' => 'Company',
                                        ])
                                    </td>
                                    <td>
                                        @include('pharmacy.masters.partials.master-combobox-cell', [
                                            'fieldName' => "lines[{$i}][group_id]",
                                            'options' => $groups,
                                            'selectedId' => $line['group_id'] ?? null,
                                            'optionsType' => 'groups',
                                            'createRoute' => route('masters.groups.quick-store'),
                                            'editRoute' => route('masters.groups.quick-update', ['group' => '__ID__']),
                                            'ariaLabel' => 'Group',
                                        ])
                                    </td>
                                    <td>
                                        @include('pharmacy.masters.partials.master-combobox-cell', [
                                            'fieldName' => "lines[{$i}][potency_id]",
                                            'options' => $potencies,
                                            'selectedId' => $line['potency_id'] ?? null,
                                            'optionsType' => 'potencies',
                                            'createRoute' => route('masters.potencies.quick-store'),
                                            'editRoute' => route('masters.potencies.quick-update', ['potency' => '__ID__']),
                                            'ariaLabel' => 'Potency',
                                        ])
                                    </td>
                                    <td>
                                        @include('pharmacy.masters.partials.master-combobox-cell', [
                                            'fieldName' => "lines[{$i}][packing_id]",
                                            'options' => $packings,
                                            'selectedId' => $line['packing_id'] ?? null,
                                            'optionsType' => 'packings',
                                            'createRoute' => route('masters.packings.quick-store'),
                                            'editRoute' => route('masters.packings.quick-update', ['packing' => '__ID__']),
                                            'ariaLabel' => 'Packing',
                                        ])
                                    </td>
                                    <td>
                                        <input class="odoo-input num" type="number" step="0.01" min="0" max="100"
                                               name="lines[{{ $i }}][discount_percent]"
                                               value="{{ $line['discount_percent'] ?? '' }}">
                                    </td>
                                    <td class="col-actions">
                                        <button type="button" class="odoo-row-delete js-remove-row" title="Remove"><i class="fa fa-trash"></i></button>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        <button type="button" class="odoo-add-line" id="add-cgd-line">Add a line</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="odoo-form-footer">
            <button class="btn-primary" type="submit">Save</button>
            <a class="btn-ghost" href="{{ route('masters.customer-group-discounts.index') }}">Discard</a>
        </div>
    </form>
</div>

<template id="cgd-line-row-tpl">
    <tr class="invoice-line-row">
        <td>
            @include('pharmacy.masters.partials.master-combobox-cell', [
                'fieldName' => 'lines[__I__][company_id]',
                'options' => $companies,
                'selectedId' => null,
                'optionsType' => 'companies',
                'createRoute' => route('masters.companies.quick-store'),
                'editRoute' => route('masters.companies.quick-update', ['company' => '__ID__']),
                'ariaLabel' => 'Company',
            ])
        </td>
        <td>
            @include('pharmacy.masters.partials.master-combobox-cell', [
                'fieldName' => 'lines[__I__][group_id]',
                'options' => $groups,
                'selectedId' => null,
                'optionsType' => 'groups',
                'createRoute' => route('masters.groups.quick-store'),
                'editRoute' => route('masters.groups.quick-update', ['group' => '__ID__']),
                'ariaLabel' => 'Group',
            ])
        </td>
        <td>
            @include('pharmacy.masters.partials.master-combobox-cell', [
                'fieldName' => 'lines[__I__][potency_id]',
                'options' => $potencies,
                'selectedId' => null,
                'optionsType' => 'potencies',
                'createRoute' => route('masters.potencies.quick-store'),
                'editRoute' => route('masters.potencies.quick-update', ['potency' => '__ID__']),
                'ariaLabel' => 'Potency',
            ])
        </td>
        <td>
            @include('pharmacy.masters.partials.master-combobox-cell', [
                'fieldName' => 'lines[__I__][packing_id]',
                'options' => $packings,
                'selectedId' => null,
                'optionsType' => 'packings',
                'createRoute' => route('masters.packings.quick-store'),
                'editRoute' => route('masters.packings.quick-update', ['packing' => '__ID__']),
                'ariaLabel' => 'Packing',
            ])
        </td>
        <td><input class="odoo-input num" type="number" step="0.01" min="0" max="100" name="lines[__I__][discount_percent]" value=""></td>
        <td class="col-actions"><button type="button" class="odoo-row-delete js-remove-row" title="Remove"><i class="fa fa-trash"></i></button></td>
    </tr>
</template>
@endsection

@push('scripts')
<script src="{{ asset('js/pharmacy/invoice-master-combobox.js') }}?v={{ @filemtime(public_path('js/pharmacy/invoice-master-combobox.js')) ?: time() }}"></script>
<script>
(function () {
    function bindRemove(root) {
        root.querySelectorAll('.js-remove-row').forEach(function (btn) {
            btn.onclick = function () {
                var tr = btn.closest('tr');
                var tbody = tr.parentElement;
                if (tbody.rows.length > 1) tr.remove();
            };
        });
    }
    function bindMasterComboboxes(root) {
        if (window.PharmacyInvoiceMasterCombobox && typeof window.PharmacyInvoiceMasterCombobox.bindAll === 'function') {
            window.PharmacyInvoiceMasterCombobox.bindAll(root || document);
        }
    }
    bindRemove(document);
    bindMasterComboboxes(document);

    var addBtn = document.getElementById('add-cgd-line');
    if (addBtn) {
        addBtn.addEventListener('click', function () {
            var tbody = document.querySelector('#cgd-lines-table tbody');
            var tpl = document.getElementById('cgd-line-row-tpl').innerHTML;
            var html = tpl.replace(/__I__/g, String(tbody.rows.length));
            tbody.insertAdjacentHTML('beforeend', html);
            bindRemove(tbody);
            bindMasterComboboxes(tbody);
        });
    }

    // Enter on the last field of a line moves to the next line, or adds a new one at the end.
    var linesTable = document.getElementById('cgd-lines-table');
    if (linesTable && addBtn) {
        linesTable.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' || e.shiftKey || e.ctrlKey || e.altKey || e.metaKey) {
                return;
            }
            var target = e.target;
            if (!target || !target.matches || !target.matches('input.odoo-input, select.odoo-input')) {
                return;
            }
            var row = target.closest('tr');
            var tbody = row ? row.parentElement : null;
            if (!row || !tbody) {
                return;
            }
            var fields = row.querySelectorAll('input.odoo-input, select.odoo-input');
            if (!fields.length || fields[fields.length - 1] !== target) {
                return;
            }
            e.preventDefault();
            var nextRow = row.nextElementSibling;
            var nextField = nextRow ? nextRow.querySelector('input.odoo-input, select.odoo-input') : null;
            if (nextField) {
                nextField.focus();
                return;
            }
            addBtn.click();
            var newRow = tbody.rows[tbody.rows.length - 1];
            var newField = newRow ? newRow.querySelector('input.odoo-input, select.odoo-input') : null;
            if (newField) {
                newField.focus();
            }
        }, true);
    }
})();
</script>
@endpush

@push('scripts')
<script>
(function () {
    function focusField(el) {
        if (!el) return;
        window.setTimeout(function () {
            el.focus();
            if (typeof el.select === 'function') {
                el.select();
            }
        }, 0);
    }

    // F12 saves the customer group discount form.
    document.addEventListener('keydown', function (e) {
        if (!(e.key === 'F12' || e.code === 'F12' || e.keyCode === 123)) {
            return;
        }
        e.preventDefault();
        e.stopPropagation();
        if (typeof e.stopImmediatePropagation === 'function') {
            e.stopImmediatePropagation();
        }
        var form = document.getElementById('cgd-form');
        var saveBtn = form ? form.querySelector('button[type="submit"]') : null;
        if (saveBtn) {
            saveBtn.click();
        } else if (form) {
            form.submit();
        }
    }, true);

    var form = document.getElementById('cgd-form');
    if (!form) return;

    function companySearch(row) {
        var select = row ? row.querySelector('select[name$="[company_id]"]') : null;
        return select ? select.closest('.invoice-master-combobox')?.querySelector('.js-master-combobox-search') : null;
    }
    function groupSearch(row) {
        var select = row ? row.querySelector('select[name$="[group_id]"]') : null;
        return select ? select.closest('.invoice-master-combobox')?.querySelector('.js-master-combobox-search') : null;
    }
    function potencySearch(row) {
        var select = row ? row.querySelector('select[name$="[potency_id]"]') : null;
        return select ? select.closest('.invoice-master-combobox')?.querySelector('.js-master-combobox-search') : null;
    }
    function packingSearch(row) {
        var select = row ? row.querySelector('select[name$="[packing_id]"]') : null;
        return select ? select.closest('.invoice-master-combobox')?.querySelector('.js-master-combobox-search') : null;
    }
    function discountInput(row) {
        return row ? row.querySelector('input[name$="[discount_percent]"]') : null;
    }

    var priceWrap = document.querySelector('select[name="customer_discount_id"]')?.closest('.invoice-master-combobox');
    var priceSearch = priceWrap ? priceWrap.querySelector('.js-master-combobox-search') : null;
    var priceSelect = document.querySelector('select[name="customer_discount_id"]');

    if (priceSelect) {
        priceSelect.addEventListener('change', function () {
            focusField(companySearch(document.querySelector('.invoice-line-row')));
        });
    }
    if (priceSearch) {
        priceSearch.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                focusField(companySearch(document.querySelector('.invoice-line-row')));
            }
        });
    }

    form.addEventListener('invoice-master-advance', function (e) {
        var target = e.target;
        if (!target || target.tagName !== 'SELECT') return;
        var row = target.closest('tr');
        if (!row) return;
        var name = target.name || '';
        var next = null;
        if (name.indexOf('[company_id]') !== -1) {
            next = groupSearch(row);
        } else if (name.indexOf('[group_id]') !== -1) {
            next = potencySearch(row);
        } else if (name.indexOf('[potency_id]') !== -1) {
            next = packingSearch(row);
        } else if (name.indexOf('[packing_id]') !== -1) {
            next = discountInput(row);
        }
        if (next) {
            focusField(next);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' || e.shiftKey || e.ctrlKey || e.altKey || e.metaKey) {
            return;
        }
        var target = e.target;
        if (!target || !target.matches || !target.matches('input[name$="[discount_percent]"]')) {
            return;
        }
        var row = target.closest('tr');
        if (!row) return;
        e.preventDefault();
        var nextRow = row.nextElementSibling;
        var nextField = nextRow ? (companySearch(nextRow) || discountInput(nextRow)) : null;
        if (nextField) {
            focusField(nextField);
            return;
        }
        var addBtn = document.getElementById('add-cgd-line');
        if (addBtn) {
            addBtn.click();
            var tbody = document.querySelector('#cgd-lines-table tbody');
            var newRow = tbody ? tbody.rows[tbody.rows.length - 1] : null;
            focusField(newRow ? companySearch(newRow) : null);
        }
    }, true);
})();
</script>
@endpush
