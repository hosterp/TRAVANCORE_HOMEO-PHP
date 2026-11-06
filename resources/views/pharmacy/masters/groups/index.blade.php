@extends('layouts.pharmacy')

@section('title', 'Group')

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
            <a class="odoo-btn-new" href="{{ route('masters.groups.create') }}"><i class="fa fa-plus" aria-hidden="true"></i> Create</a>
            <span class="odoo-list-title">Group</span>
        </div>
        <form method="get" class="odoo-search" role="search" action="{{ route('masters.groups.index') }}">
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="Search group, HSN, type…" autocomplete="off" aria-label="Search groups">
            <button type="submit" class="btn-primary btn-sm">Search</button>
            @if (! empty($q))
                <a class="btn-ghost btn-sm" href="{{ route('masters.groups.index') }}">Clear</a>
            @endif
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
                    <th class="col-check"><input type="checkbox" id="group-check-all" title="Select all"></th>
                    <th>Group Name</th>
                    <th>HSN</th>
                    <th>Type</th>
                    <th class="num">Tax</th>
                    <th class="col-actions"></th>
                </tr>
                </thead>
                <tbody>
                @forelse($items as $item)
                    <tr class="odoo-clickable-row" data-href="{{ route('masters.groups.edit', $item) }}" role="link" tabindex="0">
                        <td class="col-check"><input type="checkbox" class="group-row-check" value="{{ $item->id }}"></td>
                        <td><a class="odoo-row-link" href="{{ route('masters.groups.edit', $item) }}">{{ $item->name }}</a></td>
                        <td>{{ $item->hsn ?: '—' }}</td>
                        <td>{{ $item->typeLabel() }}</td>
                        <td class="num">{{ number_format((float) $item->tax, 2) }}</td>
                        <td class="col-actions">
                            <form method="post" action="{{ route('masters.groups.destroy', $item) }}" onsubmit="return confirm('Delete this group?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="odoo-row-delete" title="Delete"><i class="fa fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">No groups found. Click Create to add one.</td></tr>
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
    var all = document.getElementById('group-check-all');
    if (!all) return;
    all.addEventListener('change', function () {
        document.querySelectorAll('.group-row-check').forEach(function (el) { el.checked = all.checked; });
    });
})();
</script>
@endpush
