@extends('layouts.pharmacy')

@section('title', 'Expiry Search')

@section('content')
@php $rows = $items ?? $stocks ?? collect(); @endphp
<div class="list-page stock-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Stock Expiry Search</h1>
            <p class="list-page-subtitle">Colour-coded batch risk view</p>
        </div>
    </div>

    <form method="get" class="toolbar">
        <label>From <input type="date" name="from" value="{{ $from ?? now()->toDateString() }}"></label>
        <label>To <input type="date" name="to" value="{{ $to ?? now()->addDays(40)->toDateString() }}"></label>
        <label>Filter
            <select name="filter_type">
                <option value="">Date range</option>
                <option value="40" @selected(($filter_type ?? '') === '40')>Next 40 days</option>
                <option value="expired" @selected(($filter_type ?? '') === 'expired')>Expired</option>
                <option value="60_120" @selected(($filter_type ?? '') === '60_120')>60–120 days</option>
                <option value="low" @selected(($filter_type ?? '') === 'low')>Low stock</option>
            </select>
        </label>
        <button class="btn-primary" type="submit"><i class="fa fa-filter"></i> Filter</button>
    </form>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Medicine</th><th>Batch</th><th>Rack</th>
                    <th class="num">Qty</th><th>Expiry</th><th>Alert</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($rows as $s)
                    <tr class="expiry-{{ $s->expiry_color_state }}">
                        <td class="cell-strong">{{ $s->medicine?->name }}</td>
                        <td>{{ $s->batch }}</td>
                        <td>{{ $s->rack?->name }}</td>
                        <td class="num">{{ number_format($s->availableQty(), 2) }}</td>
                        <td>{{ optional($s->exp_date)->format('d M Y') }}</td>
                        <td><span class="badge badge-{{ $s->expiry_color_state }}">{{ str_replace('_', ' ', $s->expiry_color_state) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">No matching rows.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($rows, 'links') && $rows->hasPages())
            <div class="list-pagination">{{ $rows->links() }}</div>
        @endif
    </div>
</div>
@endsection
