@extends('layouts.pharmacy')

@section('title', 'Supplier Discounts')

@section('content')
<div class="list-page master-page-wrap">
    @include('pharmacy.masters._flash')

    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Supplier Discounts</h1>
            <p class="list-page-subtitle">Master data</p>
        </div>
        <a class="btn-new" href="{{ route('masters.supplier-discounts.create') }}"><i class="fa fa-plus"></i> Create</a>
    </div>

    @include('pharmacy.masters._list_search', [
        'items' => $items,
        'q' => $q ?? '',
        'placeholder' => 'Search supplier…',
        'clearRoute' => route('masters.supplier-discounts.index'),
    ])

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Supplier</th>
                    <th>Lines</th>
                    <th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($items as $item)
                    <tr class="odoo-clickable-row" data-href="{{ route('masters.supplier-discounts.edit', $item) }}" role="link" tabindex="0">
                <td class="cell-strong">{{ $item->supplier?->name }}</td>
                <td>{{ $item->lines->count() }}</td>
                <td class="actions-col">
                    <a class="btn-ghost" href="{{ route('masters.supplier-discounts.edit', $item) }}">Edit</a>
                    <form style="display:inline" method="post" action="{{ route('masters.supplier-discounts.destroy', $item) }}" onsubmit="return confirm('Delete?')">
                        @csrf @method('DELETE')
                        <button class="btn-danger btn-sm" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
                @empty
                    <tr><td colspan="3" class="empty-row">No records yet.</td></tr>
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
