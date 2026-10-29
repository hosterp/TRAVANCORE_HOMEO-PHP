@extends('layouts.pharmacy')

@section('title', 'Rack')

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
            <a class="odoo-btn-new" href="{{ route('masters.racks.create') }}">New</a>
            <span class="odoo-list-title">Rack</span>
        </div>
        <form method="get" class="odoo-search" role="search">
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="Search..." autocomplete="off">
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
                    <th class="col-check"><input type="checkbox" id="rack-check-all" title="Select all"></th>
                    <th>Rack Name</th>
                    <th>Position</th>
                    <th class="col-actions"></th>
                </tr>
                </thead>
                <tbody>
                @forelse($items as $item)
                    <tr class="odoo-clickable-row" data-href="{{ route('masters.racks.edit', $item) }}" role="link" tabindex="0">
                        <td class="col-check"><input type="checkbox" name="ids[]" value="{{ $item->id }}" class="rack-row-check"></td>
                        <td>
                            <a class="odoo-row-link" href="{{ route('masters.racks.edit', $item) }}">{{ $item->name }}</a>
                        </td>
                        <td>{{ $item->position ?: '—' }}</td>
                        <td class="col-actions">
                            <form method="post" action="{{ route('masters.racks.destroy', $item) }}" onsubmit="return confirm('Delete this rack?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="odoo-row-delete" title="Delete"><i class="fa fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="empty-row">No racks found.</td>
                    </tr>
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
    var all = document.getElementById('rack-check-all');
    if (all) {
        all.addEventListener('change', function () {
            document.querySelectorAll('.rack-row-check').forEach(function (el) {
                el.checked = all.checked;
            });
        });
    }

    function openRow(row) {
        var href = row && row.getAttribute('data-href');
        if (href) {
            if (typeof window.pharmacyAllowUnload === 'function') {
                window.pharmacyAllowUnload();
            }
            window.location.href = href;
        }
    }

    document.querySelectorAll('tr.odoo-clickable-row[data-href]').forEach(function (row) {
        row.addEventListener('click', function (e) {
            if (e.target.closest('a, button, input, label, form')) {
                return;
            }
            openRow(row);
        });
        row.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                openRow(row);
            }
        });
    });
})();
</script>
@endpush
