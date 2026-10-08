@extends($wizard ?? false ? 'layouts.pharmacy-wizard' : 'layouts.pharmacy')

@section('title', 'Stock Search')

@section('content')
@php
    $rows = $items ?? $stocks ?? collect();
    $q = $q ?? ($filters['search'] ?? '');
    $selectedRack = $rack_id ?? ($filters['rack_id'] ?? null);
    $isWizard = (bool) ($wizard ?? false);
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
