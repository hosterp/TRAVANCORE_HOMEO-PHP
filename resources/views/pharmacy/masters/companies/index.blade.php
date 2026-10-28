@extends('layouts.pharmacy')

@section('title', 'Company')

@section('content')
@php
    $from = method_exists($items, 'firstItem') ? ($items->firstItem() ?? 0) : 0;
    $to = method_exists($items, 'lastItem') ? ($items->lastItem() ?? 0) : 0;
    $total = method_exists($items, 'total') ? $items->total() : $items->count();
@endphp
<div class="list-page master-page-wrap">
    @if(session('success'))
        <div class="flash flash-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="flash flash-error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Company</h1>
            <p class="list-page-subtitle">Master data</p>
        </div>
        <a class="btn-new" href="{{ route('masters.companies.create') }}"><i class="fa fa-plus"></i> Create</a>
    </div>

    <div class="company-list-toolbar">
        <form method="get" class="odoo-search company-list-search" role="search">
            <i class="fa fa-search" aria-hidden="true"></i>
            <input
                type="search"
                name="q"
                value="{{ $q ?? '' }}"
                placeholder="Search company name…"
                autocomplete="off"
            >
            <button type="submit" class="btn-primary btn-sm">Search</button>
            @if (! empty($q))
                <a class="btn-ghost btn-sm" href="{{ route('masters.companies.index') }}">Clear</a>
            @endif
        </form>
        <span class="company-list-count">{{ $from }}-{{ $to }} / {{ $total }}</span>
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Name</th>
                    <th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                @forelse($items as $item)
                    <tr>
                        <td class="cell-strong">{{ $item->name }}</td>
                        <td class="actions-col">
                            <a class="btn-ghost" href="{{ route('masters.companies.edit', $item) }}">Edit</a>
                            <form style="display:inline" method="post" action="{{ route('masters.companies.destroy', $item) }}" onsubmit="return confirm('Delete?')">
                                @csrf @method('DELETE')
                                <button class="btn-danger btn-sm" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="empty-row">No records yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($items, 'links'))
            <div class="list-pagination">{{ $items->links() }}</div>
        @endif
    </div>
</div>
<style>
.company-list-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin: 0 0 0.85rem;
    flex-wrap: wrap;
}
.company-list-search {
    flex: 1 1 280px;
    max-width: 520px;
}
.company-list-search button,
.company-list-search a {
    margin-left: 0.35rem;
}
.company-list-count {
    color: #64748b;
    font-size: 0.9rem;
    white-space: nowrap;
}
</style>
@endsection
