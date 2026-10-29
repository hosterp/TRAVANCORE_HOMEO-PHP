@extends('layouts.pharmacy')

@section('title', ($item->exists ? $item->name : 'New').' — Rack')

@section('content')
@php $displayName = old('name', $item->name) ?: 'New'; @endphp
<div class="odoo-form-page">
    @if($errors->any())
        <div class="flash flash-error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @if(session('success'))
        <div class="flash flash-success">{{ session('success') }}</div>
    @endif

    <div class="odoo-control-panel">
        <div class="odoo-cp-left">
            <a class="btn-ghost" href="{{ route('masters.racks.index') }}">Back</a>
            <a class="odoo-btn-new" href="{{ route('masters.racks.create') }}">New</a>
            <nav class="odoo-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('masters.racks.index') }}">Rack</a>
                <span class="odoo-bc-sep">/</span>
                <span class="odoo-bc-current">{{ $displayName }}</span>
            </nav>
        </div>
        <div class="odoo-cp-right">
            @if($item->exists && isset($position, $total) && $total > 0)
                <span class="odoo-pager-count">{{ $position }} / {{ $total }}</span>
                <div class="odoo-pager">
                    @if($prevId)
                        <a class="odoo-pager-btn" href="{{ route('masters.racks.edit', $prevId) }}" title="Previous">‹</a>
                    @else
                        <span class="odoo-pager-btn is-disabled">‹</span>
                    @endif
                    @if($nextId)
                        <a class="odoo-pager-btn" href="{{ route('masters.racks.edit', $nextId) }}" title="Next">›</a>
                    @else
                        <span class="odoo-pager-btn is-disabled">›</span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <form method="post"
          action="{{ $item->exists ? route('masters.racks.update', $item) : route('masters.racks.store') }}"
          class="odoo-form-sheet-wrap">
        @csrf
        @if($item->exists) @method('PUT') @endif

        <div class="odoo-form-sheet">
            <h2 class="odoo-sheet-heading">Rack</h2>

            <div class="odoo-form-group-grid odoo-form-group-grid-2">
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="rack_name">Rack Name</label>
                    <input id="rack_name" class="odoo-input" type="text" name="name" value="{{ old('name', $item->name) }}" required autofocus>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="rack_position">Position</label>
                    <input id="rack_position" class="odoo-input" type="text" name="position" value="{{ old('position', $item->position) }}" placeholder="e.g. A-01">
                </div>
            </div>

            <div class="odoo-notebook">
                <div class="odoo-notebook-headers">
                    <button type="button" class="odoo-notebook-tab is-active">General Information</button>
                </div>
                <div class="odoo-notebook-content">
                    <div class="odoo-embed-table-wrap">
                        <table class="odoo-embed-table">
                            <thead>
                            <tr>
                                <th>Rack Name</th>
                                <th>Position</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr>
                                <td>{{ old('name', $item->name) ?: '—' }}</td>
                                <td>{{ old('position', $item->position) ?: '—' }}</td>
                                <td class="col-actions"><span class="odoo-row-delete is-muted" title="Current rack"><i class="fa fa-trash"></i></span></td>
                            </tr>
                            </tbody>
                        </table>
                        <a class="odoo-add-line" href="{{ route('masters.racks.create') }}">Add a line</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="odoo-form-footer">
            <button class="btn-primary" type="submit">Save</button>
            <a class="btn-ghost" href="{{ route('masters.racks.index') }}">Discard</a>
        </div>
    </form>
</div>
@endsection
