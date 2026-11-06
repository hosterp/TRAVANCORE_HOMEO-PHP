@php
    $isWizard = (bool) ($wizard ?? false);
    $showOfficeColumn = (bool) ($showOfficeColumn ?? false);
    $colspan = ($isWizard ? 19 : 18) + ($showOfficeColumn ? 1 : 0);
@endphp
@forelse ($items as $s)
    @php
        $state = $s->expiry_color_state ?: $s->computeExpiryColorState();
        $location = $s->rack?->stockLocations?->first()?->name ?? '—';
        $available = $s->availableQty();
        $haystack = strtolower(implode(' ', array_filter([
            (string) $s->id,
            $s->medicine?->name,
            $s->potency?->name,
            $s->packing?->name,
            $s->company?->name,
            $s->group?->name,
            $s->batch,
            $s->rack?->name,
            $location,
            $s->hsn_code,
        ])));
        $expDate = optional($s->exp_date)->format('Y-m-d') ?: '';
        $mfg = $s->mfd_date ?: '';
    @endphp
    <tr
        class="expiry-{{ $state }} stock-entry-row{{ $isWizard ? ' stock-entry-row--pickable' : '' }}"
        data-search="{{ e($haystack) }}"
        @if ($isWizard)
            data-entry-stock-id="{{ $s->id }}"
            data-medicine-id="{{ $s->medicine_id }}"
            data-medicine-name="{{ e($s->medicine?->name ?? '') }}"
            data-potency-id="{{ $s->potency_id }}"
            data-potency-name="{{ e($s->potency?->name ?? '') }}"
            data-company-id="{{ $s->company_id }}"
            data-company-name="{{ e($s->company?->name ?? '') }}"
            data-packing-id="{{ $s->packing_id }}"
            data-packing-name="{{ e($s->packing?->name ?? '') }}"
            data-group-id="{{ $s->group_id }}"
            data-group-name="{{ e($s->group?->name ?? '') }}"
            data-rack-id="{{ $s->rack_id }}"
            data-rack-name="{{ e($s->rack?->name ?? '') }}"
            data-batch="{{ e($s->batch ?? '') }}"
            data-mfg="{{ e($mfg) }}"
            data-exp="{{ e($expDate) }}"
            data-mrp="{{ e((string) ((float) $s->mrp)) }}"
            data-hsn="{{ e($s->hsn_code ?? '') }}"
            data-tax="{{ e((string) ((float) ($s->gst_percent ?? 5))) }}"
            data-available="{{ e((string) $available) }}"
        @endif
    >
        <td class="num cell-strong">{{ number_format($s->id) }}</td>
        <td>{{ optional($s->stock_date)->format('d/m/Y') ?: '—' }}</td>
        <td class="cell-strong">{{ $s->medicine?->name ?? '—' }}</td>
        <td>{{ $s->potency?->name ?? '—' }}</td>
        <td>{{ $s->packing?->name ?? '—' }}</td>
        <td>{{ $s->company?->name ?? '—' }}</td>
        <td>{{ $s->group?->name ?? '—' }}</td>
        @if ($isWizard)
            <td class="num stock-entry-qty-cell">
                <input
                    type="number"
                    class="js-stock-pick-qty stock-entry-qty-input"
                    min="0.01"
                    step="0.01"
                    max="{{ $available > 0 ? $available : '' }}"
                    value=""
                    placeholder="0"
                    @disabled($available <= 0)
                    aria-label="Qty for {{ e($s->medicine?->name ?? 'stock') }}"
                >
            </td>
        @endif
        <td class="num">{{ number_format((float) $s->item_qty, 2) }}</td>
        <td class="num stock-qty-{{ $state }}">{{ number_format((float) $s->stock, 2) }}</td>
        <td class="num">{{ number_format((float) $s->mrp, 2) }}</td>
        <td>{{ $s->batch ?: '—' }}</td>
        <td>{{ $s->mfd_date ?: '—' }}</td>
        <td>{{ optional($s->exp_date)->format('d/m/Y') ?: '—' }}</td>
        <td>{{ $s->rack?->name ?? '—' }}</td>
        <td>{{ $location }}</td>
        @if ($showOfficeColumn)
            <td class="cell-strong">{{ $s->getAttribute('office_name') ?: '—' }}</td>
        @endif
        <td>{{ $s->hsn_code ?: '—' }}</td>
        <td class="num">{{ number_format((float) $s->gst_percent, 2) }}</td>
        @if ($isWizard)
            <td class="stock-entry-add-cell">
                <button
                    type="button"
                    class="btn-primary btn-sm js-stock-pick-add"
                    @disabled($available <= 0)
                    title="{{ $available > 0 ? 'Add to invoice (Space)' : 'No stock available' }}"
                >
                    Add
                </button>
            </td>
        @else
            <td class="actions-col">
                <a class="btn-ghost" href="{{ route('stock.entries.edit', $s) }}">Edit</a>
            </td>
        @endif
    </tr>
@empty
    <tr id="stock-entry-empty">
        <td colspan="{{ $colspan }}" class="empty-row">
            @if (($q ?? '') !== '')
                No stock entries match “{{ $q }}”.
            @else
                No stock entries yet. Save a supplier invoice with medicines to populate this list.
            @endif
        </td>
    </tr>
@endforelse
