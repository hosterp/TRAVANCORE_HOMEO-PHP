@extends('layouts.pharmacy')

@section('title', 'Account Periods')

@section('content')
<div class="list-page master-page-wrap">
    @include('pharmacy.masters._flash')

    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Account Periods</h1>
            <p class="list-page-subtitle">Master data</p>
        </div>
        <a class="btn-new" href="{{ route('masters.account-periods.create') }}"><i class="fa fa-plus"></i> Create</a>
    </div>

    @include('pharmacy.masters._list_search', [
        'items' => $items,
        'q' => $q ?? '',
        'placeholder' => 'Search account period…',
        'clearRoute' => route('masters.account-periods.index'),
    ])

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Code</th>
                    <th>Fiscal Year</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>State</th>
                    <th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($items as $item)
                    <tr class="odoo-clickable-row" data-href="{{ route('masters.account-periods.edit', $item) }}" role="link" tabindex="0">
                <td class="cell-strong">{{ $item->name }}</td>
                <td>{{ $item->code }}</td>
                <td>{{ $item->fiscalYear?->name }}</td>
                <td>{{ $item->date_start?->format('Y-m-d') }}</td>
                <td>{{ $item->date_end?->format('Y-m-d') }}</td>
                <td>{{ $item->state }}</td>
                <td class="actions-col">
                    <a class="btn-ghost" href="{{ route('masters.account-periods.edit', $item) }}">Edit</a>
                    <form style="display:inline" method="post" action="{{ route('masters.account-periods.destroy', $item) }}" onsubmit="return confirm('Delete?')">
                        @csrf @method('DELETE')
                        <button class="btn-danger btn-sm" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
                @empty
                    <tr><td colspan="7" class="empty-row">No records yet.</td></tr>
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
