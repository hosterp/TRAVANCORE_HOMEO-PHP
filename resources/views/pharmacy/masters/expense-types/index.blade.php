@extends('layouts.pharmacy')

@section('title', 'Expense Types')

@section('content')
<div class="list-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Expense Types</h1>
            <p class="list-page-subtitle">Master for expense book lines</p>
        </div>
        <a class="btn-new" href="{{ route('masters.expense-types.create') }}"><i class="fa fa-plus"></i> New</a>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    @include('pharmacy.masters._list_search', [
        'items' => $items,
        'q' => $q ?? '',
        'placeholder' => 'Search expense type…',
        'clearRoute' => route('masters.expense-types.index'),
    ])

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Active</th>
                    <th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($items as $item)
                    <tr class="odoo-clickable-row" data-href="{{ route('masters.expense-types.edit', $item) }}" role="link" tabindex="0">
                        <td class="cell-strong">{{ $item->name }}</td>
                        <td>{{ $item->active ? 'Yes' : 'No' }}</td>
                        <td class="actions-col">
                            <a class="btn-ghost" href="{{ route('masters.expense-types.edit', $item) }}">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty-row">No expense types yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="list-pagination">{{ $items->links() }}</div>
    </div>
</div>
@endsection
