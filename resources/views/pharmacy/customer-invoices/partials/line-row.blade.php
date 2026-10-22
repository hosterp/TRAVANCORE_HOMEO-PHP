@php
    $medicines = $medicines ?? collect();
    $potencies = $potencies ?? collect();
    $companies = $companies ?? collect();
    $packings = $packings ?? collect();
    $groups = $groups ?? collect();
    $racks = $racks ?? collect();
@endphp
<tr
    class="invoice-line-row"
    data-line-id="{{ $line->id ?? '' }}"
    data-entry-stock-id="{{ $line->entry_stock_id ?? '' }}"
>
    <td>
        <input type="hidden" name="lines[{{ $i }}][entry_stock_id]" class="js-line-stock-id" value="{{ $line->entry_stock_id ?? '' }}">
        <div class="line-select-wrap">
            <select name="lines[{{ $i }}][medicine_id]" class="js-line-medicine js-line-required" data-required-label="Product">
                <option value="">—</option>
                @foreach ($medicines as $m)
                    <option
                        value="{{ $m->id }}"
                        data-group-id="{{ $m->pharmacy_group_id }}"
                        @selected(($line->medicine_id ?? null) == $m->id)
                    >{{ $m->name }}</option>
                @endforeach
            </select>
            <button type="button" class="line-select-caret" tabindex="-1" aria-label="Open product list"></button>
        </div>
    </td>
    <td>
        <div class="line-select-wrap">
            <select name="lines[{{ $i }}][potency_id]" class="js-line-potency js-line-required" data-required-label="Potency">
                <option value="">—</option>
                @foreach ($potencies as $p)
                    <option value="{{ $p->id }}" @selected(($line->potency_id ?? null) == $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
            <button type="button" class="line-select-caret" tabindex="-1" aria-label="Open potency list"></button>
        </div>
    </td>
    <td>
        <div class="line-select-wrap">
            <select name="lines[{{ $i }}][company_id]" class="js-line-company js-line-required" data-required-label="Company">
                <option value="">—</option>
                @foreach ($companies as $c)
                    <option value="{{ $c->id }}" @selected(($line->company_id ?? null) == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
            <button type="button" class="line-select-caret" tabindex="-1" aria-label="Open company list"></button>
        </div>
    </td>
    <td><input name="lines[{{ $i }}][batch]" class="js-line-batch" value="{{ $line->batch ?? '' }}"></td>
    <td><input name="lines[{{ $i }}][mfg]" class="js-line-mfg" placeholder="MM/YYYY" value="{{ $line->mfg ?? '' }}"></td>
    <td><input type="date" name="lines[{{ $i }}][exp]" class="js-line-exp" value="{{ optional($line->exp ?? null)->toDateString() }}"></td>
    <td>
        <div class="line-select-wrap">
            <select name="lines[{{ $i }}][packing_id]" class="js-line-packing js-line-required" data-required-label="Pack">
                <option value="">—</option>
                @foreach ($packings as $p)
                    <option value="{{ $p->id }}" @selected(($line->packing_id ?? null) == $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
            <button type="button" class="line-select-caret" tabindex="-1" aria-label="Open pack list"></button>
        </div>
    </td>
    <td>
        <div class="line-select-wrap">
            <select name="lines[{{ $i }}][group_id]" class="js-line-group js-line-required" data-required-label="Group">
                <option value="">—</option>
                @foreach ($groups as $g)
                    <option value="{{ $g->id }}" @selected(($line->group_id ?? null) == $g->id)>{{ $g->name }}</option>
                @endforeach
            </select>
            <button type="button" class="line-select-caret" tabindex="-1" aria-label="Open group list"></button>
        </div>
    </td>
    <td><input type="number" step="0.01" min="0.01" name="lines[{{ $i }}][qty]" class="js-line-qty js-line-required" data-required-label="Qty" value="{{ $line->qty ?? '' }}"></td>
    <td><input type="number" step="0.01" min="0.01" name="lines[{{ $i }}][mrp]" class="js-line-mrp js-line-required" data-required-label="MRP" value="{{ $line->mrp ?? '' }}"></td>
    <td><input type="number" step="0.01" name="lines[{{ $i }}][discount_percent]" class="js-line-disc" value="{{ $line->discount_percent ?? '0' }}"></td>
    <td><input type="number" step="0.01" name="lines[{{ $i }}][unit_tp]" class="js-line-unit-tp" value="{{ $line->unit_tp ?? '' }}" readonly></td>
    <td><input type="number" step="0.01" name="lines[{{ $i }}][unit_p]" class="js-line-unit-p" value="{{ $line->unit_p ?? ($line->mrp ?? '') }}" readonly></td>
    <td><input type="number" step="0.01" name="lines[{{ $i }}][tax_percent]" class="js-line-tax" value="{{ $line->tax_percent ?? '5' }}"></td>
    <td><input type="number" step="0.01" name="lines[{{ $i }}][tax_amt]" class="js-line-tax-amt" value="{{ $line->tax_amt ?? '' }}" readonly></td>
    <td><input type="number" step="0.01" name="lines[{{ $i }}][total]" class="js-line-total" value="{{ $line->total ?? '' }}" readonly></td>
    <td><input name="lines[{{ $i }}][hsn]" class="js-line-hsn" value="{{ $line->hsn ?? '' }}"></td>
    <td>
        <div class="line-select-wrap">
            <select name="lines[{{ $i }}][rack_id]" class="js-line-rack">
                <option value="">—</option>
                @foreach ($racks as $rack)
                    <option value="{{ $rack->id }}" @selected(($line->rack_id ?? null) == $rack->id)>{{ $rack->name }}</option>
                @endforeach
            </select>
            <button type="button" class="line-select-caret" tabindex="-1" aria-label="Open rack list"></button>
        </div>
    </td>
    @unless ($hideLineCheck ?? false)
        <td class="check-col">
            <input type="checkbox" class="js-line-check" title="Select line to delete">
        </td>
    @endunless
    <td class="actions-col">
        <button type="button" class="btn-ghost btn-sm js-remove-line" title="Delete line">
            <i class="fa fa-trash"></i>
        </button>
    </td>
</tr>
