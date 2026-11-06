@extends('layouts.pharmacy')

@section('title', 'Customers')

@section('content')
@php
    $from = method_exists($items, 'firstItem') ? ($items->firstItem() ?? 0) : 0;
    $to = method_exists($items, 'lastItem') ? ($items->lastItem() ?? 0) : 0;
    $total = method_exists($items, 'total') ? $items->total() : $items->count();
@endphp
<div class="list-page master-page-wrap">
    @include('pharmacy.masters._flash')

    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Customers</h1>
            <p class="list-page-subtitle">Master data</p>
        </div>
        <a class="btn-new" href="{{ route('masters.customers.create') }}"><i class="fa fa-plus"></i> Create</a>
    </div>

    <div class="customer-list-toolbar">
        <form method="get" class="odoo-search customer-list-search" role="search">
            <i class="fa fa-search" aria-hidden="true"></i>
            <input
                type="search"
                name="q"
                value="{{ $q ?? '' }}"
                placeholder="Search name, mobile, phone, email, place, GST…"
                autocomplete="off"
            >
            <button type="submit" class="btn-primary btn-sm">Search</button>
            @if (! empty($q))
                <a class="btn-ghost btn-sm" href="{{ route('masters.customers.index') }}">Clear</a>
            @endif
        </form>
        <span class="customer-list-count">{{ $from }}-{{ $to }} / {{ $total }}</span>
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Mobile</th>
                    <th class="num">Old Balance</th>
                    <th class="num">Credit Limit</th>
                    <th class="num">Remaining</th>
                    <th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($items as $item)
                    <tr class="odoo-clickable-row" data-href="{{ route('masters.customers.edit', $item) }}" role="link" tabindex="0">
                        <td class="cell-strong">{{ $item->name }}</td>
                        <td>{{ $item->mobile }}</td>
                        <td class="num">{{ number_format((float) ($item->old_balance ?? 0), 2, '.', '') }}</td>
                        <td class="num">{{ number_format($item->creditLimitValue(), 2, '.', '') }}</td>
                        <td class="num">{{ number_format($item->effectiveCreditRemaining(), 2, '.', '') }}</td>
                        <td class="actions-col">
                            <a class="btn-ghost" href="{{ route('masters.customers.edit', $item) }}">Edit</a>
                            <form style="display:inline" method="post" action="{{ route('masters.customers.destroy', $item) }}" onsubmit="return confirm('Delete?')">
                                @csrf @method('DELETE')
                                <button class="btn-danger btn-sm" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-row">
                            @if (! empty($q))
                                No customers match “{{ $q }}”.
                            @else
                                No records yet.
                            @endif
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($items, 'links'))
            <div class="list-pagination">{{ $items->links() }}</div>
        @endif
    </div>
</div>
@endsection

@push('styles')
<style>
.customer-list-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin: 0 0 0.85rem;
}
.customer-list-search {
    flex: 1;
    max-width: 520px;
}
.customer-list-search button,
.customer-list-search a {
    flex-shrink: 0;
}
.customer-list-count {
    font-size: 0.85rem;
    font-weight: 600;
    color: #64748b;
}
</style>
@endpush
