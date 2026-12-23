@php
    $medicines = $medicines ?? collect();
    $potencies = $potencies ?? collect();
    $companies = $companies ?? collect();
    $packings = $packings ?? collect();
    $groups = $groups ?? collect();
    $racks = $racks ?? collect();
    $medicineLabel = optional($medicines->firstWhere('id', $line->medicine_id ?? null))->name ?? '';
    $potencyLabel = optional($potencies->firstWhere('id', $line->potency_id ?? null))->name ?? '';
    $companyLabel = optional($companies->firstWhere('id', $line->company_id ?? null))->name ?? '';
    $packingLabel = optional($packings->firstWhere('id', $line->packing_id ?? null))->name ?? '';
    $groupLabel = optional($groups->firstWhere('id', $line->group_id ?? null))->name ?? '';
    $rackLabel = optional($racks->firstWhere('id', $line->rack_id ?? null))->name ?? '';
    $receivedQty = $line->received_qty ?? $line->qty ?? '';
@endphp
<tr
    class="invoice-line-row"
    data-line-id="{{ $line->id ?? '' }}"
    data-entry-stock-id="{{ $line->entry_stock_id ?? '' }}"
>
    <td>
        <input type="hidden" name="lines[{{ $i }}][entry_stock_id]" class="js-line-stock-id" value="{{ $line->entry_stock_id ?? '' }}">
        <div class="invoice-master-combobox" data-options-url="{{ route('masters.options', ['type' => 'medicines']) }}" data-create-url="{{ route('masters.medicines.quick-store') }}" data-edit-url="{{ route('masters.medicines.quick-update', ['medicine' => '__ID__']) }}">
            <select name="lines[{{ $i }}][medicine_id]" class="js-line-medicine js-line-required invoice-master-select-sr" data-required-label="Product" tabindex="-1" aria-hidden="true">
                <option value="">—</option>
                @foreach ($medicines as $m)
                    <option
                        value="{{ $m->id }}"
                        data-group-id="{{ $m->pharmacy_group_id }}"
                        @selected(($line->medicine_id ?? null) == $m->id)
                    >{{ $m->name }}</option>
                @endforeach
            </select>
            <input type="text" class="js-master-combobox-search js-line-medicine-search" value="{{ $medicineLabel }}" placeholder="" autocomplete="off" aria-label="Product" aria-autocomplete="list" aria-expanded="false">
            <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
        </div>
    </td>
    <td>
        <div class="invoice-master-combobox" data-options-url="{{ route('masters.options', ['type' => 'potencies']) }}" data-create-url="{{ route('masters.potencies.quick-store') }}" data-edit-url="{{ route('masters.potencies.quick-update', ['potency' => '__ID__']) }}">
            <select name="lines[{{ $i }}][potency_id]" class="js-line-potency js-line-required invoice-master-select-sr" data-required-label="Potency" tabindex="-1" aria-hidden="true">
                <option value="">—</option>
                @foreach ($potencies as $p)
                    <option value="{{ $p->id }}" @selected(($line->potency_id ?? null) == $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
            <input type="text" class="js-master-combobox-search" value="{{ $potencyLabel }}" placeholder="" autocomplete="off" aria-autocomplete="list" aria-expanded="false">
            <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
        </div>
    </td>
    <td>
        <div class="invoice-master-combobox" data-options-url="{{ route('masters.options', ['type' => 'companies']) }}" data-create-url="{{ route('masters.companies.quick-store') }}" data-edit-url="{{ route('masters.companies.quick-update', ['company' => '__ID__']) }}">
            <select name="lines[{{ $i }}][company_id]" class="js-line-company js-line-required invoice-master-select-sr" data-required-label="Company" tabindex="-1" aria-hidden="true">
                <option value="">—</option>
                @foreach ($companies as $c)
                    <option value="{{ $c->id }}" @selected(($line->company_id ?? null) == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
            <input type="text" class="js-master-combobox-search" value="{{ $companyLabel }}" placeholder="" autocomplete="off" aria-autocomplete="list" aria-expanded="false">
            <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
        </div>
    </td>
    <td><input name="lines[{{ $i }}][batch]" class="js-line-batch" value="{{ $line->batch ?? '' }}" aria-label="Batch"></td>
    <td>
        <div class="invoice-master-combobox" data-options-url="{{ route('masters.options', ['type' => 'packings']) }}" data-create-url="{{ route('masters.packings.quick-store') }}" data-edit-url="{{ route('masters.packings.quick-update', ['packing' => '__ID__']) }}">
            <select name="lines[{{ $i }}][packing_id]" class="js-line-packing js-line-required invoice-master-select-sr" data-required-label="Pack" tabindex="-1" aria-hidden="true">
                <option value="">—</option>
                @foreach ($packings as $p)
                    <option value="{{ $p->id }}" @selected(($line->packing_id ?? null) == $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
            <input type="text" class="js-master-combobox-search" value="{{ $packingLabel }}" placeholder="" autocomplete="off" aria-autocomplete="list" aria-expanded="false">
            <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
        </div>
    </td>
    <td>
        <div class="invoice-master-combobox" data-options-url="{{ route('masters.options', ['type' => 'groups']) }}" data-create-url="{{ route('masters.groups.quick-store') }}" data-edit-url="{{ route('masters.groups.quick-update', ['group' => '__ID__']) }}">
            <select name="lines[{{ $i }}][group_id]" class="js-line-group js-line-required invoice-master-select-sr" data-required-label="Group" tabindex="-1" aria-hidden="true">
                <option value="">—</option>
                @foreach ($groups as $g)
                    <option value="{{ $g->id }}" @selected(($line->group_id ?? null) == $g->id)>{{ $g->name }}</option>
                @endforeach
            </select>
            <input type="text" class="js-master-combobox-search" value="{{ $groupLabel }}" placeholder="" autocomplete="off" aria-autocomplete="list" aria-expanded="false">
            <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
        </div>
    </td>
    @php
        $mfgValue = $line->mfg ?? '';
        $expRaw = $line->exp ?? null;
        if (is_object($expRaw) && method_exists($expRaw, 'format')) {
            $expValue = $expRaw->format('m/Y');
        } elseif (is_string($expRaw) && preg_match('/^(\d{4})-(\d{2})(?:-\d{2})?$/', $expRaw, $expMatch)) {
            $expValue = $expMatch[2].'/'.$expMatch[1];
        } else {
            $expValue = is_string($expRaw) ? $expRaw : '';
        }
    @endphp
    <td><input name="lines[{{ $i }}][mfg]" class="js-line-mfg js-month-year" placeholder="MM/YYYY" inputmode="numeric" maxlength="7" autocomplete="off" value="{{ $mfgValue }}" aria-label="MFG"></td>
    <td><input name="lines[{{ $i }}][exp]" class="js-line-exp js-month-year" placeholder="MM/YYYY" inputmode="numeric" maxlength="7" autocomplete="off" value="{{ $expValue }}" aria-label="EXP"></td>
    <td class="num"><input type="number" step="0.01" min="0.01" name="lines[{{ $i }}][mrp]" class="js-line-mrp js-line-required" data-required-label="MRP" value="{{ $line->mrp ?? '' }}" aria-label="MRP"></td>
    <td class="num"><input type="number" step="0.01" name="lines[{{ $i }}][ordered_qty]" class="js-line-ordered" value="{{ (float) ($line->ordered_qty ?? 0) > 0 ? $line->ordered_qty : '' }}" aria-label="Ordered qty"></td>
    <td class="num">
        <input type="number" step="0.01" min="0.01" name="lines[{{ $i }}][received_qty]" class="js-line-received js-line-qty js-line-required" data-required-label="Received qty" value="{{ $receivedQty }}" aria-label="Received qty">
        <input type="hidden" name="lines[{{ $i }}][qty]" class="js-line-qty-sync" value="{{ $receivedQty }}">
    </td>
    <td class="num"><input type="number" step="0.01" name="lines[{{ $i }}][free_qty]" class="js-line-free" value="{{ (float) ($line->free_qty ?? 0) > 0 ? $line->free_qty : '' }}" aria-label="Free qty"></td>
    <td class="num"><input type="number" step="0.01" name="lines[{{ $i }}][discount_percent]" class="js-line-disc" value="{{ (float) ($line->discount_percent ?? 0) > 0 ? $line->discount_percent : '' }}" aria-label="Discount %"></td>
    <td class="num"><input type="number" step="0.01" name="lines[{{ $i }}][unit_p]" class="js-line-unit-p" value="{{ $line->unit_p ?? ($line->mrp ?? '') }}" aria-label="Unit price"></td>
    <td class="num"><input type="number" step="0.01" name="lines[{{ $i }}][tax_percent]" class="js-line-tax" value="{{ $line->tax_percent ?? '' }}" aria-label="Tax %"></td>
    <td class="num"><input type="number" step="0.01" name="lines[{{ $i }}][total]" class="js-line-total" value="{{ $line->total ?? '' }}" readonly aria-label="Line total"></td>
    <td>
        <div class="invoice-master-combobox" data-options-url="{{ route('masters.options', ['type' => 'racks']) }}" data-create-url="{{ route('masters.racks.quick-store') }}" data-edit-url="{{ route('masters.racks.quick-update', ['rack' => '__ID__']) }}">
            <select name="lines[{{ $i }}][rack_id]" class="js-line-rack invoice-master-select-sr" tabindex="-1" aria-hidden="true">
                <option value="">—</option>
                @foreach ($racks as $rack)
                    <option value="{{ $rack->id }}" @selected(($line->rack_id ?? null) == $rack->id)>{{ $rack->name }}</option>
                @endforeach
            </select>
            <input type="text" class="js-master-combobox-search" value="{{ $rackLabel }}" placeholder="" autocomplete="off" aria-autocomplete="list" aria-expanded="false">
            <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
        </div>
    </td>
    <td class="actions-col">
        <button type="button" class="btn-ghost btn-sm js-remove-line" title="Delete line">
            <i class="fa fa-trash"></i>
        </button>
    </td>
</tr>
