@extends('layouts.pharmacy')

@section('title', 'Medicine Stock Details')

@push('styles')
<style>
    .pharmacy-main:has(.medicine-stock-page) {
        max-width: none !important;
        width: 100% !important;
        padding: 0.85rem 1.25rem 1.5rem !important;
        box-sizing: border-box !important;
    }
    .medicine-stock-page {
        max-width: none !important;
        width: 100% !important;
        margin: 0 !important;
    }
    .medicine-stock-page .list-panel,
    .medicine-stock-page .table-scroll {
        width: 100%;
        max-width: none;
    }
    .medicine-stock-table {
        width: 100%;
        min-width: 1100px;
    }
    .medicine-stock-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem 1rem;
        align-items: end;
        margin-bottom: 0.85rem;
    }
    .medicine-stock-toolbar label {
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #64748b;
    }
    .medicine-stock-toolbar .odoo-input,
    .medicine-stock-toolbar input[type="search"],
    .medicine-stock-toolbar select {
        min-width: 14rem;
        min-height: 2.35rem;
        padding: 0.4rem 0.65rem;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font: inherit;
        color: #0f172a;
        background: #fff;
    }
    .medicine-group-row td {
        background: #f1f5f9 !important;
        border-top: 1px solid #cbd5e1;
        border-bottom: 1px solid #cbd5e1;
        font-weight: 800;
        color: #0f172a;
        padding-top: 0.55rem !important;
        padding-bottom: 0.55rem !important;
    }
    .medicine-group-toggle {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        border: 0;
        background: transparent;
        padding: 0;
        font: inherit;
        font-weight: 800;
        color: inherit;
        cursor: pointer;
    }
    .medicine-group-toggle .fa {
        width: 0.85rem;
        color: #64748b;
    }
    .medicine-group-totals {
        font-variant-numeric: tabular-nums;
    }
    .medicine-stock-actions {
        display: inline-flex;
        gap: 0.5rem;
        align-items: center;
    }
</style>
@endpush

@section('content')
@php
    $legend = [
        'expired' => ['label' => 'Expired', 'dot' => '#dc2626'],
        'expiring_30' => ['label' => 'Expiring in 30 Days', 'dot' => '#be123c'],
        'expiring_60' => ['label' => 'Expiring in 60 Days', 'dot' => '#e11d48'],
        'expiring_90' => ['label' => 'Expiring in 90 Days', 'dot' => '#f59e0b'],
        'expiring_120' => ['label' => 'Expiring in 120 Days', 'dot' => '#2563eb'],
        'expiring_150' => ['label' => 'Expiring in 150 Days', 'dot' => '#0891b2'],
        'expiring_180' => ['label' => 'Expiring in 180 Days', 'dot' => '#7c3aed'],
        'expiring_210' => ['label' => 'Expiring in 210 Days', 'dot' => '#db2777'],
        'safe' => ['label' => 'Safe Medicine', 'dot' => '#16a34a'],
        'no_expiry' => ['label' => 'No Expiry', 'dot' => '#94a3b8'],
    ];
@endphp
<div class="list-page stock-page stock-entry-page medicine-stock-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Medicine Stock Details</h1>
            <p class="list-page-subtitle">Stock entries grouped medicine-wise</p>
        </div>
        <div class="stock-entry-count" aria-live="polite">
            {{ number_format($totalCount) }} records · {{ number_format($medicinePage->total()) }} medicines
        </div>
    </div>

    <form method="get" action="{{ route('stock.medicine-details') }}" class="medicine-stock-toolbar" id="medicine-stock-filter-form">
        <label>
            Search
            <input
                class="odoo-input"
                type="search"
                name="q"
                value="{{ $q }}"
                placeholder="Medicine, batch, company…"
                autocomplete="off"
            >
        </label>
        <label>
            Medicine
            <select class="odoo-input" name="medicine_id">
                <option value="">All medicines</option>
                @foreach ($medicines as $medicine)
                    <option value="{{ $medicine->id }}" @selected((string) $medicineId === (string) $medicine->id)>{{ $medicine->name }}</option>
                @endforeach
            </select>
        </label>
        <div class="medicine-stock-actions">
            <button class="btn-primary" type="submit">View</button>
            <a class="btn-ghost" href="{{ route('stock.medicine-details') }}">Clear</a>
        </div>
    </form>

    <div class="stock-expiry-legend" aria-label="Color and status reference">
        <span class="stock-expiry-legend-title">Color &amp; Status Reference</span>
        @foreach ($legend as $item)
            <span class="stock-expiry-legend-item">
                <span class="stock-expiry-dot" style="background: {{ $item['dot'] }}"></span>
                {{ $item['label'] }}
            </span>
        @endforeach
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table stock-entry-table medicine-stock-table" id="medicine-stock-table">
                <thead>
                <tr>
                    <th class="col-check"><input type="checkbox" disabled title="Select"></th>
                    <th>Stock Date</th>
                    <th>Medicine</th>
                    <th>Potency</th>
                    <th>Packing</th>
                    <th>Company</th>
                    <th>Group</th>
                    <th class="num">Item Qty</th>
                    <th class="num">Stock</th>
                    <th class="num">Mrp</th>
                    <th>Batch</th>
                    <th>Mfd</th>
                    <th>Exp</th>
                    <th>Rack</th>
                    <th>Location</th>
                    <th>HSN(CODE)</th>
                    <th class="num">GST(%)</th>
                    <th class="actions-col">Edit</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($groups as $index => $group)
                    @php
                        $groupKey = 'med-'.md5($group['medicine']);
                        $expanded = $index === 0;
                    @endphp
                    <tr class="medicine-group-row{{ $expanded ? '' : ' is-collapsed' }}" data-medicine-group="{{ $groupKey }}">
                        <td colspan="7">
                            <button
                                type="button"
                                class="medicine-group-toggle"
                                data-medicine-toggle="{{ $groupKey }}"
                                aria-expanded="{{ $expanded ? 'true' : 'false' }}"
                            >
                                <i class="fa {{ $expanded ? 'fa-caret-down' : 'fa-caret-right' }}" aria-hidden="true"></i>
                                <span>{{ $group['medicine'] }} ({{ $group['count'] }})</span>
                            </button>
                        </td>
                        <td class="num medicine-group-totals">{{ number_format($group['item_qty'], 2) }}</td>
                        <td class="num medicine-group-totals">{{ number_format($group['stock'], 2) }}</td>
                        <td class="num medicine-group-totals">{{ number_format($group['mrp'], 2) }}</td>
                        <td colspan="5"></td>
                        <td></td>
                        <td class="num medicine-group-totals">{{ number_format($group['gst'], 2) }}</td>
                        <td></td>
                    </tr>
                    @foreach ($group['lines'] as $s)
                        @php
                            $state = $s->expiry_color_state ?: $s->computeExpiryColorState();
                            $location = $s->rack?->stockLocations?->first()?->name ?? '—';
                        @endphp
                        <tr
                            class="expiry-{{ $state }} medicine-line-row"
                            data-medicine-group="{{ $groupKey }}"
                            @if (! $expanded) hidden @endif
                        >
                            <td class="col-check"><input type="checkbox" disabled></td>
                            <td>{{ optional($s->stock_date)->format('d/m/Y') ?: '—' }}</td>
                            <td class="cell-strong">{{ $s->medicine?->name ?? '—' }}</td>
                            <td>{{ $s->potency?->name ?? '—' }}</td>
                            <td>{{ $s->packing?->name ?? '—' }}</td>
                            <td>{{ $s->company?->name ?? '—' }}</td>
                            <td>{{ $s->group?->name ?? '—' }}</td>
                            <td class="num">{{ number_format((float) $s->item_qty, 2) }}</td>
                            <td class="num">{{ number_format((float) $s->stock, 2) }}</td>
                            <td class="num">{{ number_format((float) $s->mrp, 2) }}</td>
                            <td>{{ $s->batch ?: '—' }}</td>
                            <td>{{ $s->mfd_date ?: '—' }}</td>
                            <td>{{ optional($s->exp_date)->format('d/m/Y') ?: '—' }}</td>
                            <td>{{ $s->rack?->name ?? '—' }}</td>
                            <td>{{ $location }}</td>
                            <td>{{ $s->hsn_code ?: '—' }}</td>
                            <td class="num">{{ number_format((float) $s->gst_percent, 2) }}</td>
                            <td class="actions-col">
                                <a class="btn-ghost" href="{{ route('stock.entries.edit', $s) }}">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                @empty
                    <tr>
                        <td colspan="18" class="empty-row">
                            @if ($q !== '' || $medicineId)
                                No stock entries match the selected filters.
                            @else
                                No stock entries yet. Save a supplier invoice or Stock In to populate this list.
                            @endif
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="list-pagination">{{ $medicinePage->links() }}</div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var table = document.getElementById('medicine-stock-table');
    if (!table) {
        return;
    }

    table.querySelectorAll('[data-medicine-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var key = btn.getAttribute('data-medicine-toggle');
            var groupRow = table.querySelector('.medicine-group-row[data-medicine-group="' + key + '"]');
            if (!groupRow) {
                return;
            }
            var collapsed = groupRow.classList.toggle('is-collapsed');
            btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            var icon = btn.querySelector('.fa');
            if (icon) {
                icon.classList.toggle('fa-caret-right', collapsed);
                icon.classList.toggle('fa-caret-down', !collapsed);
            }
            table.querySelectorAll('.medicine-line-row[data-medicine-group="' + key + '"]').forEach(function (row) {
                row.hidden = collapsed;
            });
        });
    });
})();
</script>
@endpush
