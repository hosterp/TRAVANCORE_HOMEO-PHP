@extends('layouts.pharmacy')

@section('title', 'Rack Stock Details')

@push('styles')
<style>
    .pharmacy-main:has(.rack-stock-page) {
        max-width: none !important;
        width: 100% !important;
        padding: 0.85rem 1.25rem 1.5rem !important;
        box-sizing: border-box !important;
    }
    .rack-stock-page {
        max-width: none !important;
        width: 100% !important;
        margin: 0 !important;
    }
    .rack-stock-page .list-panel,
    .rack-stock-page .table-scroll {
        width: 100%;
        max-width: none;
    }
    .rack-stock-table {
        width: 100%;
        min-width: 1100px;
    }
    .rack-stock-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem 1rem;
        align-items: end;
        margin-bottom: 0.85rem;
    }
    .rack-stock-toolbar label {
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #64748b;
    }
    .rack-stock-toolbar .odoo-input,
    .rack-stock-toolbar input[type="search"],
    .rack-stock-toolbar select {
        min-width: 14rem;
        min-height: 2.35rem;
        padding: 0.4rem 0.65rem;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font: inherit;
        color: #0f172a;
        background: #fff;
    }
    .rack-group-row td {
        background: #f1f5f9 !important;
        border-top: 1px solid #cbd5e1;
        border-bottom: 1px solid #cbd5e1;
        font-weight: 800;
        color: #0f172a;
        padding-top: 0.55rem !important;
        padding-bottom: 0.55rem !important;
    }
    .rack-group-toggle {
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
    .rack-group-toggle .fa {
        width: 0.85rem;
        color: #64748b;
    }
    .rack-group-totals {
        font-variant-numeric: tabular-nums;
    }
    .rack-stock-actions {
        display: inline-flex;
        gap: 0.5rem;
        align-items: center;
    }
</style>
@endpush

@section('content')
@php
    $expiryBucket = $expiryBucket ?? null;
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
    $legendBaseQuery = array_filter([
        'q' => ($q ?? '') !== '' ? $q : null,
        'rack' => ($rackFilter ?? '') !== '' ? $rackFilter : null,
    ], fn ($v) => $v !== null && $v !== '');
@endphp
<div class="list-page stock-page stock-entry-page rack-stock-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Rack Stock Details</h1>
            <p class="list-page-subtitle">Stock entries grouped rack-wise</p>
        </div>
        <div class="stock-entry-count" aria-live="polite">
            {{ number_format($totalCount) }} records · {{ number_format($rackTotal) }} racks
        </div>
    </div>

    <form method="get" action="{{ route('stock.rack-details') }}" class="rack-stock-toolbar" id="rack-stock-filter-form">
        @if ($expiryBucket)
            <input type="hidden" name="expiry" value="{{ $expiryBucket }}">
        @endif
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
            Rack
            <select class="odoo-input" name="rack">
                <option value="">All racks</option>
                @foreach ($racks as $rack)
                    <option value="{{ $rack->name }}" @selected($rackFilter === $rack->name)>{{ $rack->name }}</option>
                @endforeach
            </select>
        </label>
        <div class="rack-stock-actions">
            <button class="btn-primary" type="submit">View</button>
            <a class="btn-ghost" href="{{ route('stock.rack-details') }}">Clear</a>
        </div>
        <div class="stock-expiry-legend stock-expiry-legend-toolbar" aria-label="Expiring medicine filter">
            <span class="stock-expiry-legend-title">Expiring medicine</span>
            @foreach ($legend as $key => $item)
                @php
                    $isActiveBucket = $expiryBucket === $key;
                    $bucketQuery = $isActiveBucket
                        ? $legendBaseQuery
                        : array_merge($legendBaseQuery, ['expiry' => $key]);
                @endphp
                <a
                    class="stock-expiry-legend-item{{ $isActiveBucket ? ' is-active' : '' }}"
                    href="{{ route('stock.rack-details', $bucketQuery) }}"
                    title="{{ $isActiveBucket ? 'Clear expiry filter' : 'Filter: '.$item['label'] }}"
                >
                    <span class="stock-expiry-dot" style="background: {{ $item['dot'] }}"></span>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </div>
    </form>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table stock-entry-table rack-stock-table" id="rack-stock-table">
                <thead>
                <tr>
                    <th class="col-check"><input type="checkbox" disabled title="Select"></th>
                    <th class="num">Stock ID</th>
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
                </tr>
                </thead>
                <tbody>
                @forelse ($groups as $index => $group)
                    @php
                        $groupKey = 'rack-'.md5($group['rack']);
                        $expanded = $index === 0;
                    @endphp
                    <tr class="rack-group-row{{ $expanded ? '' : ' is-collapsed' }}" data-rack-group="{{ $groupKey }}">
                        <td colspan="8">
                            <button
                                type="button"
                                class="rack-group-toggle"
                                data-rack-toggle="{{ $groupKey }}"
                                aria-expanded="{{ $expanded ? 'true' : 'false' }}"
                            >
                                <i class="fa {{ $expanded ? 'fa-caret-down' : 'fa-caret-right' }}" aria-hidden="true"></i>
                                <span>{{ $group['rack'] }} ({{ $group['count'] }})</span>
                            </button>
                        </td>
                        <td class="num rack-group-totals">{{ number_format($group['item_qty'], 2) }}</td>
                        <td class="num rack-group-totals">{{ number_format($group['stock'], 2) }}</td>
                        <td class="num rack-group-totals">{{ number_format($group['mrp'], 2) }}</td>
                        <td colspan="5"></td>
                        <td></td>
                        <td class="num rack-group-totals">{{ number_format($group['gst'], 2) }}</td>
                    </tr>
                    @foreach ($group['lines'] as $s)
                        @php
                            $state = $s->expiry_color_state ?: $s->computeExpiryColorState();
                            $location = $s->rack?->stockLocations?->first()?->name ?? '—';
                        @endphp
                        <tr
                            class="expiry-{{ $state }} rack-line-row"
                            data-rack-group="{{ $groupKey }}"
                            @if (! $expanded) hidden @endif
                        >
                            <td class="col-check"><input type="checkbox" disabled></td>
                            <td class="num cell-strong">{{ number_format($s->id) }}</td>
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
                        </tr>
                    @endforeach
                    @if ($rackFilter === '' && $group['count'] > $group['lines']->count())
                        <tr class="rack-line-row" data-rack-group="{{ $groupKey }}" @if (! $expanded) hidden @endif>
                            <td colspan="16" class="empty-row">
                                Showing latest {{ $group['lines']->count() }} of {{ number_format($group['count']) }} lines.
                                Choose "{{ $group['rack'] }}" in the Rack filter to see all of them.
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="18" class="empty-row">
                            @if ($q !== '' || $rackFilter !== '')
                                No stock entries match the selected filters.
                            @else
                                No stock entries yet. Save a supplier invoice with medicines to populate this list.
                            @endif
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="list-pagination">{{ $pager->links() }}</div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var table = document.getElementById('rack-stock-table');
    if (!table) {
        return;
    }

    table.querySelectorAll('[data-rack-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var key = btn.getAttribute('data-rack-toggle');
            var groupRow = table.querySelector('.rack-group-row[data-rack-group="' + key + '"]');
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
            table.querySelectorAll('.rack-line-row[data-rack-group="' + key + '"]').forEach(function (row) {
                row.hidden = collapsed;
            });
        });
    });
})();
</script>
@endpush
