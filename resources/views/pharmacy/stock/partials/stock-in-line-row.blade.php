@php
    $line = $line ?? [];
@endphp
<tr class="stock-in-line-row">
    <td>
        <select name="lines[{{ $i }}][medicine_id]" class="odoo-input">
            <option value="">—</option>
            @foreach ($medicines as $medicine)
                <option value="{{ $medicine->id }}" @selected((string) ($line['medicine_id'] ?? '') === (string) $medicine->id)>{{ $medicine->name }}</option>
            @endforeach
        </select>
    </td>
    <td>
        <select name="lines[{{ $i }}][potency_id]" class="odoo-input">
            <option value="">—</option>
            @foreach ($potencies as $potency)
                <option value="{{ $potency->id }}" @selected((string) ($line['potency_id'] ?? '') === (string) $potency->id)>{{ $potency->name }}</option>
            @endforeach
        </select>
    </td>
    <td>
        <select name="lines[{{ $i }}][packing_id]" class="odoo-input">
            <option value="">—</option>
            @foreach ($packings as $packing)
                <option value="{{ $packing->id }}" @selected((string) ($line['packing_id'] ?? '') === (string) $packing->id)>{{ $packing->name }}</option>
            @endforeach
        </select>
    </td>
    <td>
        <select name="lines[{{ $i }}][company_id]" class="odoo-input">
            <option value="">—</option>
            @foreach ($companies as $company)
                <option value="{{ $company->id }}" @selected((string) ($line['company_id'] ?? '') === (string) $company->id)>{{ $company->name }}</option>
            @endforeach
        </select>
    </td>
    <td>
        <select name="lines[{{ $i }}][group_id]" class="odoo-input">
            <option value="">—</option>
            @foreach ($groups as $group)
                <option value="{{ $group->id }}" @selected((string) ($line['group_id'] ?? '') === (string) $group->id)>{{ $group->name }}</option>
            @endforeach
        </select>
    </td>
    <td><input class="odoo-input" type="text" name="lines[{{ $i }}][batch]" value="{{ $line['batch'] ?? '' }}"></td>
    <td class="num"><input class="odoo-input" type="number" step="0.01" min="0" name="lines[{{ $i }}][qty]" value="{{ $line['qty'] ?? '' }}"></td>
    <td class="num"><input class="odoo-input" type="number" step="0.01" min="0" name="lines[{{ $i }}][mrp]" value="{{ $line['mrp'] ?? '' }}"></td>
    <td><input class="odoo-input" type="text" name="lines[{{ $i }}][mfd_date]" value="{{ $line['mfd_date'] ?? '' }}" placeholder="1/12/2022"></td>
    <td><input class="odoo-input" type="date" name="lines[{{ $i }}][exp_date]" value="{{ $line['exp_date'] ?? '' }}"></td>
    <td><input class="odoo-input" type="text" name="lines[{{ $i }}][hsn_code]" value="{{ $line['hsn_code'] ?? '' }}"></td>
    <td class="num"><input class="odoo-input" type="number" step="0.01" min="0" name="lines[{{ $i }}][gst_percent]" value="{{ $line['gst_percent'] ?? '' }}"></td>
    <td>
        <select name="lines[{{ $i }}][rack_id]" class="odoo-input">
            <option value="">—</option>
            @foreach ($racks as $rack)
                <option value="{{ $rack->id }}" @selected((string) ($line['rack_id'] ?? '') === (string) $rack->id)>{{ $rack->name }}</option>
            @endforeach
        </select>
    </td>
    <td>
        <button type="button" class="btn-ghost btn-sm js-remove-stock-in-line" title="Remove line">&times;</button>
    </td>
</tr>
