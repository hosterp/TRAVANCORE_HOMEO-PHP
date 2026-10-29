@extends('layouts.pharmacy')

@section('title', 'Product / Medicine')

@section('content')
<div class="list-page master-page-wrap">
    @if(session('success'))
        <div class="flash flash-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="flash flash-error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Product / Medicine</h1>
            <p class="list-page-subtitle">Master data</p>
        </div>
        <div class="actions">
            <a class="btn-ghost" href="{{ route('pharmacy.home') }}">Back</a>
            <a class="btn-new" href="{{ route('masters.medicines.create') }}"><i class="fa fa-plus"></i> Create</a>
        </div>
    </div>

    @include('pharmacy.masters._list_search', [
        'items' => $items,
        'q' => $q ?? '',
        'placeholder' => 'Search product / medicine…',
        'clearRoute' => route('masters.medicines.index'),
    ])

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Is Available</th>
                    <th>Can Be Sold</th>
                    <th>Can Be Purchased</th>
                    <th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                @forelse($items as $item)
                    <tr class="odoo-clickable-row" data-href="{{ route('masters.medicines.edit', $item) }}" role="link" tabindex="0">
                        <td class="cell-strong">{{ $item->name }}</td>
                        <td>{{ $item->is_available }}</td>
                        <td>{{ $item->can_be_sold }}</td>
                        <td>{{ $item->can_be_purchased }}</td>
                        <td class="actions-col">
                            <a class="btn-ghost" href="{{ route('masters.medicines.edit', $item) }}">Edit</a>
                            <form style="display:inline" method="post" action="{{ route('masters.medicines.destroy', $item) }}" onsubmit="return confirm('Delete?')">
                                @csrf @method('DELETE')
                                <button class="btn-danger btn-sm" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-row">No records yet.</td></tr>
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