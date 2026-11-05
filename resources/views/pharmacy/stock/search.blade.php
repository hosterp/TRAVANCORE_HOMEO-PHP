@extends($wizard ?? false ? 'layouts.pharmacy-wizard' : 'layouts.pharmacy')

@section('title', 'Stock Search')

@section('content')
@php
    $rows = $items ?? $stocks ?? collect();
    $q = $q ?? ($filters['search'] ?? '');
    $selectedRack = $rack_id ?? ($filters['rack_id'] ?? null);
    $isWizard = (bool) ($wizard ?? false);
    $expiryBucket = $expiryBucket ?? request('expiry');
    $legend = [
        'expired' => ['label' => 'Expired', 'dot' => '#dc2626'],
        'expiring_30' => ['label' => '30 Days', 'dot' => '#be123c'],
        'expiring_60' => ['label' => '60 Days', 'dot' => '#e11d48'],
        'expiring_90' => ['label' => '90 Days', 'dot' => '#f59e0b'],
        'expiring_120' => ['label' => '120 Days', 'dot' => '#2563eb'],
        'expiring_150' => ['label' => '150 Days', 'dot' => '#0891b2'],
        'expiring_180' => ['label' => '180 Days', 'dot' => '#7c3aed'],
        'expiring_210' => ['label' => '210 Days', 'dot' => '#db2777'],
    ];
    $baseQuery = array_filter([
        'wizard' => $isWizard ? 1 : null,
        'q' => $q !== '' ? $q : null,
        'rack_id' => $selectedRack ?: null,
    ], fn ($v) => $v !== null && $v !== '');
@endphp
<div class="list-page stock-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Stock Search</h1>
            <p class="list-page-subtitle">Live batch inventory across racks</p>
        </div>
    </div>

    <form method="get" class="toolbar" action="{{ route('stock.search') }}">
        @if ($isWizard)
            <input type="hidden" name="wizard" value="1">
        @endif
        @if ($expiryBucket)
            <input type="hidden" name="expiry" value="{{ $expiryBucket }}">
        @endif
        <label>Search <input type="text" name="q" value="{{ $q }}" placeholder="Medicine or batch" autofocus></label>
        <label>Rack
            <select name="rack_id">
                <option value="">All racks</option>
                @foreach ($racks as $r)
                    <option value="{{ $r->id }}" @selected($selectedRack == $r->id)>{{ $r->name }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn-primary" type="submit"><i class="fa fa-search"></i> Search</button>
    </form>

    <div class="stock-expiry-legend" aria-label="Expiry day filters">
        <span class="stock-expiry-legend-title">Expiring in</span>
        @foreach ($legend as $key => $item)
            @php
                $isActiveBucket = $expiryBucket === $key;
                $bucketQuery = $isActiveBucket
                    ? $baseQuery
                    : array_merge($baseQuery, ['expiry' => $key]);
            @endphp
            <a
                class="stock-expiry-legend-item{{ $isActiveBucket ? ' is-active' : '' }}"
                href="{{ route('stock.search', $bucketQuery) }}"
                title="{{ $item['label'] }}"
            >
                <span class="stock-expiry-dot" style="background: {{ $item['dot'] }}"></span>
                {{ $item['label'] }}
            </a>
        @endforeach
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Medicine</th><th>Batch</th><th>Rack</th>
                    <th class="num">Stock</th><th class="num">Hold</th><th class="num">Avail</th>
                    <th class="num">MRP</th><th>Expiry</th><th>Alert</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($rows as $s)
                    <tr class="expiry-{{ $s->expiry_color_state }}">
                        <td class="cell-strong">{{ $s->medicine?->name }}</td>
                        <td>{{ $s->batch }}</td>
                        <td>{{ $s->rack?->name }}</td>
                        <td class="num">{{ number_format($s->stock, 2) }}</td>
                        <td class="num">{{ number_format($s->hold_qty, 2) }}</td>
                        <td class="num">{{ number_format($s->availableQty(), 2) }}</td>
                        <td class="num">₹ {{ number_format($s->mrp, 2) }}</td>
                        <td>{{ optional($s->exp_date)->format('d M Y') }}</td>
                        <td><span class="badge badge-{{ $s->expiry_color_state }}">{{ str_replace('_', ' ', $s->expiry_color_state) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-row">No stock found for this filter.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
