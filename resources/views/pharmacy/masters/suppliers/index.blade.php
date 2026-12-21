@extends('layouts.pharmacy')

@section('title', 'Suppliers')

@section('content')
<div class="list-page master-page-wrap">
    @include('pharmacy.masters._flash')

    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Suppliers</h1>
            <p class="list-page-subtitle">Master data</p>
        </div>
        <a class="btn-new" href="{{ route('masters.suppliers.create') }}"><i class="fa fa-plus"></i> Create</a>
    </div>

    @include('pharmacy.masters._list_search', [
        'items' => $items,
        'q' => $q ?? '',
        'placeholder' => 'Search name, reg no, DL no, mobile, email, GST…',
        'clearRoute' => route('masters.suppliers.index'),
    ])

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Reg No</th>
                    <th>B2B</th>
                    <th>B2C</th>
                    <th>GST No</th>
                    <th>DL No</th>
                    <th>Mobile</th>
                    <th>Email</th>
                    <th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($items as $item)
                    <tr class="odoo-clickable-row" data-href="{{ route('masters.suppliers.edit', $item) }}" role="link" tabindex="0">
                        <td class="cell-strong">{{ $item->name }}</td>
                        <td>{{ $item->reg_no }}</td>
                        <td>{{ $item->is_b2b ? 'Yes' : 'No' }}</td>
                        <td>{{ $item->is_b2c ? 'Yes' : 'No' }}</td>
                        <td>{{ $item->gst_no }}</td>
                        <td>{{ $item->dl_no }}</td>
                        <td>{{ $item->mobile }}</td>
                        <td>{{ $item->email }}</td>
                        <td class="actions-col">
                            <a class="btn-ghost" href="{{ route('masters.suppliers.edit', $item) }}">Edit</a>
                            <form style="display:inline" method="post" action="{{ route('masters.suppliers.destroy', $item) }}" onsubmit="return confirm('Delete?')">
                                @csrf @method('DELETE')
                                <button class="btn-danger btn-sm" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-row">No records yet.</td></tr>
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
