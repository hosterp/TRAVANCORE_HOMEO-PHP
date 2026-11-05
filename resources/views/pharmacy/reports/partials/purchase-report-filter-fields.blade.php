@php
    /** @var array<string, mixed> $f */
@endphp
<div class="pr-body">
    <div class="pr-col">
        <div class="pr-field">
            <label for="pr-date-from">Date From</label>
            <input id="pr-date-from" class="rpt-date-input" type="text" name="date_from" value="{{ $fmtDate($f['date_from'] ?? '') }}" placeholder="dd/mm/yyyy" autocomplete="off">
        </div>
        <div class="pr-field">
            <label for="pr-date-to">Date To</label>
            <input id="pr-date-to" class="rpt-date-input" type="text" name="date_to" value="{{ $fmtDate($f['date_to'] ?? '') }}" placeholder="dd/mm/yyyy" autocomplete="off">
        </div>
        <div class="pr-field">
            <label for="pr-product">Product</label>
            <input type="hidden" name="medicine_id" id="pr-product-id" value="{{ $f['medicine_id'] ?? '' }}">
            <input
                id="pr-product"
                type="text"
                list="pr-product-options"
                value="{{ $selectedName($medicines, $f['medicine_id'] ?? null) }}"
                placeholder="Type to filter…"
                autocomplete="off"
                data-rpt-master="pr-product-id"
                data-rpt-list="pr-product-options"
            >
            <datalist id="pr-product-options">
                @foreach ($medicines as $medicine)
                    <option value="{{ $medicine->name }}" data-id="{{ $medicine->id }}"></option>
                @endforeach
            </datalist>
        </div>
        <div class="pr-field">
            <label for="pr-packing">Packing</label>
            <input type="hidden" name="packing_id" id="pr-packing-id" value="{{ $f['packing_id'] ?? '' }}">
            <input
                id="pr-packing"
                type="text"
                list="pr-packing-options"
                value="{{ $selectedName($packings, $f['packing_id'] ?? null) }}"
                placeholder="Type to filter…"
                autocomplete="off"
                data-rpt-master="pr-packing-id"
                data-rpt-list="pr-packing-options"
            >
            <datalist id="pr-packing-options">
                @foreach ($packings as $packing)
                    <option value="{{ $packing->name }}" data-id="{{ $packing->id }}"></option>
                @endforeach
            </datalist>
        </div>
    </div>

    <div class="pr-col">
        <div class="pr-field">
            <label for="pr-potency">Potency</label>
            <input type="hidden" name="potency_id" id="pr-potency-id" value="{{ $f['potency_id'] ?? '' }}">
            <input
                id="pr-potency"
                type="text"
                list="pr-potency-options"
                value="{{ $selectedName($potencies, $f['potency_id'] ?? null) }}"
                placeholder="Type to filter…"
                autocomplete="off"
                data-rpt-master="pr-potency-id"
                data-rpt-list="pr-potency-options"
            >
            <datalist id="pr-potency-options">
                @foreach ($potencies as $potency)
                    <option value="{{ $potency->name }}" data-id="{{ $potency->id }}"></option>
                @endforeach
            </datalist>
        </div>
        <div class="pr-field">
            <label for="pr-company">Company</label>
            <input type="hidden" name="company_id" id="pr-company-id" value="{{ $f['company_id'] ?? '' }}">
            <input
                id="pr-company"
                type="text"
                list="pr-company-options"
                value="{{ $selectedName($companies, $f['company_id'] ?? null) }}"
                placeholder="Type to filter…"
                autocomplete="off"
                data-rpt-master="pr-company-id"
                data-rpt-list="pr-company-options"
            >
            <datalist id="pr-company-options">
                @foreach ($companies as $company)
                    <option value="{{ $company->name }}" data-id="{{ $company->id }}"></option>
                @endforeach
            </datalist>
        </div>
        <div class="pr-field">
            <label for="pr-group">Group</label>
            <input type="hidden" name="group_id" id="pr-group-id" value="{{ $f['group_id'] ?? '' }}">
            <input
                id="pr-group"
                type="text"
                list="pr-group-options"
                value="{{ $selectedName($groups, $f['group_id'] ?? null) }}"
                placeholder="Type to filter…"
                autocomplete="off"
                data-rpt-master="pr-group-id"
                data-rpt-list="pr-group-options"
            >
            <datalist id="pr-group-options">
                @foreach ($groups as $group)
                    <option value="{{ $group->name }}" data-id="{{ $group->id }}"></option>
                @endforeach
            </datalist>
        </div>
    </div>
</div>
