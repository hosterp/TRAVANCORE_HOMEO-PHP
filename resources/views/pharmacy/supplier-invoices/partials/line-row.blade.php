@php
    $medicines = $medicines ?? collect();
    $potencies = $potencies ?? collect();
    $companies = $companies ?? collect();
    $packings = $packings ?? collect();
    $groups = $groups ?? collect();
    $racks = $racks ?? collect();
    $invoice = $invoice ?? null;
    $medicineLabel = optional($medicines->firstWhere('id', $line->medicine_id ?? null))->name
        ?? ($line->medicine_name ?? '');
    $potencyLabel = optional($potencies->firstWhere('id', $line->potency_id ?? null))->name
        ?? ($line->potency_name ?? '');
    $companyLabel = optional($companies->firstWhere('id', $line->company_id ?? null))->name
        ?? ($line->company_name ?? '');
    $packingLabel = optional($packings->firstWhere('id', $line->packing_id ?? null))->name
        ?? ($line->packing_name ?? '');
    $groupLabel = optional($groups->firstWhere('id', $line->group_id ?? null))->name
        ?? ($line->group_name ?? '');
    $rackLabel = optional($racks->firstWhere('id', $line->rack_id ?? null))->name
        ?? ($line->rack_name ?? '');
@endphp
<tr
    class="invoice-line-row"
    data-line-id="{{ $line->id ?? '' }}"
    data-line-uid="{{ $line->line_uid ?? '' }}"
    data-entry-stock-id="{{ $line->entry_stock_id ?? '' }}"
>
    <td>
        <input type="hidden" name="lines[{{ $i }}][line_uid]" class="js-line-uid" value="{{ $line->line_uid ?? '' }}">
        <div class="invoice-master-combobox" data-create-url="{{ route('masters.medicines.quick-store') }}">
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
            <input type="hidden" name="lines[{{ $i }}][medicine_name]" class="js-master-name-snapshot" value="{{ $medicineLabel }}">
            <input type="text" class="js-master-combobox-search" value="{{ $medicineLabel }}" placeholder="Type to filter or create…" autocomplete="off" aria-label="Product" aria-autocomplete="list" aria-expanded="false">
            <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
        </div>
    </td>
    <td>
        <div class="invoice-master-combobox" data-create-url="{{ route('masters.potencies.quick-store') }}">
            <select name="lines[{{ $i }}][potency_id]" class="js-line-potency js-line-required invoice-master-select-sr" data-required-label="Potency" tabindex="-1" aria-hidden="true">
                <option value="">—</option>
                @foreach ($potencies as $p)
                    <option value="{{ $p->id }}" @selected(($line->potency_id ?? null) == $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
            <input type="hidden" name="lines[{{ $i }}][potency_name]" class="js-master-name-snapshot" value="{{ $potencyLabel }}">
            <input type="text" class="js-master-combobox-search" value="{{ $potencyLabel }}" placeholder="Type to filter or create…" autocomplete="off" aria-autocomplete="list" aria-expanded="false">
            <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
        </div>
    </td>
    <td>
        <div class="invoice-master-combobox" data-create-url="{{ route('masters.companies.quick-store') }}">
            <select name="lines[{{ $i }}][company_id]" class="js-line-company js-line-required invoice-master-select-sr" data-required-label="Company" tabindex="-1" aria-hidden="true">
                <option value="">—</option>
                @foreach ($companies as $c)
                    <option value="{{ $c->id }}" @selected(($line->company_id ?? null) == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
            <input type="hidden" name="lines[{{ $i }}][company_name]" class="js-master-name-snapshot" value="{{ $companyLabel }}">
            <input type="text" class="js-master-combobox-search" value="{{ $companyLabel }}" placeholder="Type to filter or create…" autocomplete="off" aria-autocomplete="list" aria-expanded="false">
            <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
        </div>
    </td>
    <td><input name="lines[{{ $i }}][batch]" class="js-line-batch" value="{{ $line->batch ?? '' }}" aria-label="Batch"></td>
    <td>
        <div class="invoice-master-combobox" data-create-url="{{ route('masters.packings.quick-store') }}">
            <select name="lines[{{ $i }}][packing_id]" class="js-line-packing js-line-required invoice-master-select-sr" data-required-label="Pack" tabindex="-1" aria-hidden="true">
                <option value="">—</option>
                @foreach ($packings as $p)
                    <option value="{{ $p->id }}" @selected(($line->packing_id ?? null) == $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
            <input type="hidden" name="lines[{{ $i }}][packing_name]" class="js-master-name-snapshot" value="{{ $packingLabel }}">
            <input type="text" class="js-master-combobox-search" value="{{ $packingLabel }}" placeholder="Type to filter or create…" autocomplete="off" aria-autocomplete="list" aria-expanded="false">
            <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
        </div>
    </td>
    <td>
        <div class="invoice-master-combobox" data-create-url="{{ route('masters.groups.quick-store') }}">
            <select name="lines[{{ $i }}][group_id]" class="js-line-group js-line-required invoice-master-select-sr" data-required-label="Group" tabindex="-1" aria-hidden="true">
                <option value="">—</option>
                @foreach ($groups as $g)
                    <option value="{{ $g->id }}" @selected(($line->group_id ?? null) == $g->id)>{{ $g->name }}</option>
                @endforeach
            </select>
            <input type="hidden" name="lines[{{ $i }}][group_name]" class="js-master-name-snapshot" value="{{ $groupLabel }}">
            <input type="text" class="js-master-combobox-search" value="{{ $groupLabel }}" placeholder="Type to filter or create…" autocomplete="off" aria-autocomplete="list" aria-expanded="false">
            <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
        </div>
    </td>
    <td><input name="lines[{{ $i }}][hsn]" class="js-line-hsn" value="{{ $line->hsn ?? '' }}" placeholder="HSN" aria-label="HSN"></td>
    @php
        $mfdValue = $line->mfd ?? '';
        $expRaw = $line->exp ?? null;
        if (is_object($expRaw) && method_exists($expRaw, 'format')) {
            $expValue = $expRaw->format('m/Y');
        } elseif (is_string($expRaw) && preg_match('/^(\d{4})-(\d{2})(?:-\d{2})?$/', $expRaw, $expMatch)) {
            $expValue = $expMatch[2].'/'.$expMatch[1];
        } else {
            $expValue = is_string($expRaw) ? $expRaw : '';
        }
    @endphp
    <td><input name="lines[{{ $i }}][mfd]" class="js-line-mfd js-month-year" placeholder="MM/YYYY" inputmode="numeric" maxlength="7" autocomplete="off" value="{{ $mfdValue }}" aria-label="MFG"></td>
    <td><input name="lines[{{ $i }}][exp]" class="js-line-exp js-month-year" placeholder="MM/YYYY" inputmode="numeric" maxlength="7" autocomplete="off" value="{{ $expValue }}" aria-label="EXP"></td>
    <td class="num"><input type="number" step="0.01" min="0.01" name="lines[{{ $i }}][mrp]" class="js-line-mrp js-line-required" data-required-label="MRP" value="{{ $line->mrp ?? '' }}" aria-label="MRP"></td>
    <td class="num"><input type="number" step="0.01" name="lines[{{ $i }}][ordered_qty]" class="js-line-ordered" value="{{ $line->ordered_qty ?? '0' }}" aria-label="Ordered qty"></td>
    <td class="num"><input type="number" step="0.01" min="0.01" name="lines[{{ $i }}][received_qty]" class="js-line-received js-line-required" data-required-label="Received qty" value="{{ $line->received_qty ?? ($line->qty ?? '') }}" aria-label="Received qty"></td>
    <td class="num"><input type="number" step="0.01" name="lines[{{ $i }}][free_qty]" class="js-line-free" value="{{ $line->free_qty ?? '0' }}" aria-label="Free qty"></td>
    <td class="num"><input type="number" step="0.01" name="lines[{{ $i }}][discount_percent]" class="js-line-disc" value="{{ $line->discount_percent ?? '0' }}" aria-label="Discount %"></td>
    <td class="num"><input type="number" step="0.01" name="lines[{{ $i }}][u_price]" class="js-line-uprice" value="{{ $line->u_price ?? '' }}" aria-label="Unit price"></td>
    <td class="num"><input type="number" step="0.01" name="lines[{{ $i }}][tax_percent]" class="js-line-tax" value="{{ $line->tax_percent ?? '' }}" aria-label="Tax %"></td>
    <td class="num"><input type="number" step="0.01" name="lines[{{ $i }}][grand_total]" class="js-line-total" value="{{ $line->grand_total ?? '' }}" readonly aria-label="Line total"></td>
    <td>
        <div class="invoice-master-combobox" data-create-url="{{ route('masters.racks.quick-store') }}">
            <select name="lines[{{ $i }}][rack_id]" class="js-line-rack invoice-master-select-sr" tabindex="-1" aria-hidden="true">
                <option value="">—</option>
                @foreach ($racks as $rack)
                    <option value="{{ $rack->id }}" @selected(($line->rack_id ?? null) == $rack->id)>{{ $rack->name }}</option>
                @endforeach
            </select>
            <input type="hidden" name="lines[{{ $i }}][rack_name]" class="js-master-name-snapshot" value="{{ $rackLabel }}">
            <input type="text" class="js-master-combobox-search" value="{{ $rackLabel }}" placeholder="Type to filter or create…" autocomplete="off" aria-autocomplete="list" aria-expanded="false">
            <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
        </div>
    </td>
    <td class="qr-col">
        @if (! empty($line?->id) && $invoice?->exists)
            <a
                class="si-qr-link"
                href="{{ route('supplier-invoices.qr', [$invoice, $line->id]) }}"
                target="_blank"
                rel="noopener"
                title="Generate QR for this product"
            >QR</a>
        @else
            <span class="text-muted" title="Save the invoice first, then click QR">—</span>
        @endif
    </td>
    <td class="actions-col">
        <button type="button" class="btn-ghost btn-sm js-remove-line" title="Delete line">
            <i class="fa fa-trash"></i>
        </button>
    </td>
</tr>
