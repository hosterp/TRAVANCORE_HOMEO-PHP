@extends('layouts.pharmacy')

@section('title', 'Account Period')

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
            <h1 class="list-page-title">Account Period</h1>
            <p class="list-page-subtitle">Master data</p>
        </div>
        <a class="btn-new" href="{{ route('masters.periods.create') }}"><i class="fa fa-plus"></i> Create</a>
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Fiscal Year Id</th>
                    <th>Name</th>
                    <th>Code</th>
                    <th>Date Start</th>
                    <th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                @forelse($items as $item)
                    <tr class="odoo-clickable-row" data-href="{{ route('masters.periods.edit', $item) }}" role="link" tabindex="0">
                        <td class="cell-strong">{{ $item->fiscal_year_id }}</td>
                        <td>{{ $item->name }}</td>
                        <td>{{ $item->code }}</td>
                        <td>{{ $item->date_start }}</td>
                        <td class="actions-col">
                            <a class="btn-ghost" href="{{ route('masters.periods.edit', $item) }}">Edit</a>
                            <form style="display:inline" method="post" action="{{ route('masters.periods.destroy', $item) }}" onsubmit="return confirm('Delete?')">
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