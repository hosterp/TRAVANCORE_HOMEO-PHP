@extends('layouts.pharmacy')

@section('title', $title)

@section('content')
<div class="list-page stock-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $title }}</h1>
            <p class="list-page-subtitle">Dashboard stock alert drill-down</p>
        </div>
        <a class="btn-ghost" href="{{ route('pharmacy.home') }}"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</a>
    </div>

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
                    <tr>
                        <td class="cell-strong">{{ $item->medicine?->name ?? ('#'.$item->id) }}</td>
                        <td>{{ $item->batch }}</td>
                        <td class="num">{{ number_format($item->stock, 2) }}</td>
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
