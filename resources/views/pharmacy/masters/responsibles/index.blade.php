@extends('layouts.pharmacy')

@section('title', 'Responsible Person')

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
            <a class="odoo-btn-new" href="{{ route('masters.responsibles.create') }}">New</a>
            <span class="odoo-list-title">Responsible Person</span>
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
                    <th>Name</th>
                    <th>Mobile</th>
                    <th>Email</th>
                    <th>Address</th>
                    <th class="col-actions"></th>
                </tr>
                </thead>
                <tbody>
                @forelse($items as $item)
                    <tr class="odoo-clickable-row" data-href="{{ route('masters.responsibles.edit', $item) }}" role="link" tabindex="0">
                        <td>
                            <a class="odoo-row-link" href="{{ route('masters.responsibles.edit', $item) }}">{{ $item->name }}</a>
                        </td>
                        <td>{{ $item->mobile ?: '—' }}</td>
                        <td>{{ $item->email ?: '—' }}</td>
                        <td>{{ $item->address ?: '—' }}</td>
                        <td class="col-actions">
                            <form method="post" action="{{ route('masters.responsibles.destroy', $item) }}" onsubmit="return confirm('Delete this responsible person?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="odoo-row-delete" title="Delete"><i class="fa fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty-row">No responsible persons yet. Click New to create one.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
