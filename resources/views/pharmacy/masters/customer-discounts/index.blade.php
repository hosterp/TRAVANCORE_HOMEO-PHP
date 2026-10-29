@extends('layouts.pharmacy')

@section('title', 'Discount Category')

@section('content')
@php
    $from = $items->firstItem() ?? 0;
    $to = $items->lastItem() ?? 0;
    $total = $items->total();
@endphp
<div class="odoo-list-page">
    @if(session('success'))
        <div class="flash flash-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="flash flash-error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="odoo-control-panel odoo-list-cp">
        <div class="odoo-cp-left">
            <a class="odoo-btn-new" href="{{ route('masters.customer-discounts.create') }}">New</a>
            <span class="odoo-list-title">Discount Category</span>
        </div>
        <form method="get" class="odoo-search" role="search">
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="Search..." autocomplete="off">
        </form>
        <div class="odoo-cp-right">
            <span class="odoo-pager-count">{{ $from }}-{{ $to }} / {{ $total }}</span>
            <div class="odoo-pager">
                @if($items->onFirstPage())
                    <span class="odoo-pager-btn is-disabled">‹</span>
                @else
                    <a class="odoo-pager-btn" href="{{ $items->previousPageUrl() }}">‹</a>
                @endif
                @if($items->hasMorePages())
                    <a class="odoo-pager-btn" href="{{ $items->nextPageUrl() }}">›</a>
                @else
                    <span class="odoo-pager-btn is-disabled">›</span>
                @endif
            </div>
        </div>
    </div>

    <div class="odoo-list-sheet">
        <div class="table-scroll">
            <table class="odoo-list-table">
                <thead>
                <tr>
                    <th class="col-check"><input type="checkbox" id="discount-check-all" title="Select all"></th>
                    <th>Discount Category</th>
                    <th>Discount Type</th>
                    <th class="num">Value</th>
                    <th class="col-actions"></th>
                </tr>
                </thead>
                <tbody>
                @forelse($items as $item)
                    <tr class="odoo-clickable-row" data-href="{{ route('masters.customer-discounts.edit', $item) }}" role="link" tabindex="0">
                        <td class="col-check"><input type="checkbox" class="discount-row-check" value="{{ $item->id }}"></td>
                        <td>
                            <a class="odoo-row-link" href="{{ route('masters.customer-discounts.edit', $item) }}">{{ $item->name }}</a>
                        </td>
                        <td>{{ $item->discount_type === 'amount' ? 'Amount' : 'Percentage' }}</td>
                        <td class="num">{{ number_format((float) $item->value, 2) }}</td>
                        <td class="col-actions">
                            <form method="post" action="{{ route('masters.customer-discounts.destroy', $item) }}" onsubmit="return confirm('Delete this discount category?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="odoo-row-delete" title="Delete"><i class="fa fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-row">No discount categories found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var all = document.getElementById('discount-check-all');
    if (!all) return;
    all.addEventListener('change', function () {
        document.querySelectorAll('.discount-row-check').forEach(function (el) { el.checked = all.checked; });
    });
})();
</script>
@endpush
