@extends('layouts.pharmacy')

@section('title', $title)

@section('content')
<div class="list-page stock-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $title }}</h1>
            <p class="list-page-subtitle">Dashboard stock alert drill-down</p>
        </div>
        <div class="list-page-header-actions" style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap;">
            @include('pharmacy.partials.tree-export-actions', ['exportKey' => $exportKey ?? null])
            <a class="btn-ghost" href="{{ route('pharmacy.home') }}"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</a>
        </div>
    </div>

    @if (! empty($showLowStockFilters))
        @php
            $lowStockSort = $lowStockSort ?? 'asc';
            $lowStockThreshold = $lowStockThreshold ?? 50;
            $lowStockFrom = $lowStockFrom ?? null;
            $lowStockTo = $lowStockTo ?? null;
        @endphp
        <form method="get" action="{{ route('stock-alerts.low-stock') }}" class="toolbar">
            <label>Stock Qty Below
                <input
                    id="low_stock_qty"
                    type="number"
                    name="stock_qty"
                    min="1"
                    step="0.01"
                    value="{{ (float) $lowStockThreshold }}"
                    placeholder="50"
                >
            </label>
            <label>Sort By
                <select name="sort">
                    <option value="asc" @selected($lowStockSort === 'asc')>Stock: Low to High</option>
                    <option value="desc" @selected($lowStockSort === 'desc')>Stock: High to Low</option>
                </select>
            </label>
            <label>Expiry From
                <input
                    id="low_stock_from"
                    class="rpt-date-input"
                    type="text"
                    name="from"
                    value="{{ $lowStockFrom ? \Illuminate\Support\Carbon::parse($lowStockFrom)->format('d/m/Y') : '' }}"
                    placeholder="DD/MM/YYYY"
                    autocomplete="off"
                >
            </label>
            <label>Expiry To
                <input
                    id="low_stock_to"
                    class="rpt-date-input"
                    type="text"
                    name="to"
                    value="{{ $lowStockTo ? \Illuminate\Support\Carbon::parse($lowStockTo)->format('d/m/Y') : '' }}"
                    placeholder="DD/MM/YYYY"
                    autocomplete="off"
                >
            </label>
            <button class="btn-primary" type="submit"><i class="fa fa-filter" aria-hidden="true"></i> Filter</button>
            @if ($lowStockSort === 'desc' || (float) $lowStockThreshold !== 50.0 || $lowStockFrom || $lowStockTo)
                <a class="btn-ghost" href="{{ route('stock-alerts.low-stock') }}">Reset</a>
            @endif
        </form>
        @include('pharmacy.reports.partials.report-datalist-sync')
    @endif

    @if (! empty($showExpiryRange))
        @php
            $expiryDays = $expiryDays ?? null;
            $expiryDots = [
                30 => '#be123c',
                60 => '#e11d48',
                90 => '#f59e0b',
                120 => '#2563eb',
                150 => '#0891b2',
                180 => '#7c3aed',
                210 => '#db2777',
            ];
        @endphp
        <div class="stock-expiry-legend" aria-label="Nearest expiry day range">
            <span class="stock-expiry-legend-title">Expiring within</span>
            @foreach ($expiryDayBuckets as $days)
                @php $isActiveDays = $expiryDays === $days; @endphp
                <a
                    class="stock-expiry-legend-item{{ $isActiveDays ? ' is-active' : '' }}"
                    href="{{ route('stock-alerts.nearest', $isActiveDays ? [] : ['days' => $days]) }}"
                    title="{{ $isActiveDays ? 'Clear day range' : 'Show items expiring within '.$days.' days' }}"
                >
                    <span class="stock-expiry-dot" style="background: {{ $expiryDots[$days] ?? '#64748b' }}"></span>
                    {{ $days }} Days
                </a>
            @endforeach
        </div>
    @endif

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Medicine</th>
                    <th>Batch</th>
                    <th class="num">Stock</th>
                    <th>Expiry</th>
                    <th class="num">MRP</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($items as $item)
                    @php $state = $item->expiry_color_state ?: $item->computeExpiryColorState(); @endphp
                    <tr class="expiry-{{ $state }}">
                        <td class="cell-strong">{{ $item->medicine?->name ?? ('#'.$item->id) }}</td>
                        <td>{{ $item->batch }}</td>
                        <td class="num stock-qty-{{ $state }}">{{ number_format($item->stock, 2) }}</td>
                        <td>{{ optional($item->exp_date)->format('d M Y') }}</td>
                        <td class="num">₹ {{ number_format($item->mrp, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-row">No stock rows match this alert.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($items, 'links') && $items->hasPages())
            <div class="list-pagination">{{ $items->links() }}</div>
        @endif
    </div>
</div>
@endsection
