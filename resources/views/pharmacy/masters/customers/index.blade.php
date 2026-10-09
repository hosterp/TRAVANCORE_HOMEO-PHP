@extends('layouts.pharmacy')

@section('title', 'Customers')

@section('content')
<div class="list-page master-page-wrap">
    @include('pharmacy.masters._flash')

    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Customers</h1>
            <p class="list-page-subtitle">Master data</p>
        </div>
        <a class="btn-new" href="{{ route('masters.customers.create') }}"><i class="fa fa-plus"></i> Create</a>
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Mobile</th>
                    <th>Credit Limit</th>
                    <th>Remaining</th>
                    <th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($items as $item)
                    <tr>
                <td class="cell-strong">{{ $item->name }}</td>
                <td>{{ $item->mobile }}</td>
                <td>{{ number_format($item->creditLimitValue(), 2, '.', '') }}</td>
                <td>{{ number_format($item->effectiveCreditRemaining(), 2, '.', '') }}</td>
                <td class="actions-col">
                    <a class="btn-ghost" href="{{ route('masters.customers.edit', $item) }}">Edit</a>
                    <form style="display:inline" method="post" action="{{ route('masters.customers.destroy', $item) }}" onsubmit="return confirm('Delete?')">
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
