@php
    $from = method_exists($items, 'firstItem') ? ($items->firstItem() ?? 0) : 0;
    $to = method_exists($items, 'lastItem') ? ($items->lastItem() ?? 0) : 0;
    $total = method_exists($items, 'total') ? $items->total() : $items->count();
    $placeholder = $placeholder ?? 'Search…';
    $clearRoute = $clearRoute ?? null;
@endphp
<div class="master-list-toolbar">
    <form method="get" class="odoo-search master-list-search" role="search">
        <i class="fa fa-search" aria-hidden="true"></i>
        <input
            type="search"
            name="q"
            value="{{ $q ?? '' }}"
            placeholder="{{ $placeholder }}"
            autocomplete="off"
        >
        <button type="submit" class="btn-primary btn-sm">Search</button>
        @if (! empty($q) && $clearRoute)
            <a class="btn-ghost btn-sm" href="{{ $clearRoute }}">Clear</a>
        @endif
    </form>
    <span class="master-list-count">{{ $from }}-{{ $to }} / {{ $total }}</span>
</div>
