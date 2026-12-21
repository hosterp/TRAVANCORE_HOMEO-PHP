@extends('layouts.pharmacy')

@section('title', ($item->exists ? $item->name : 'New').' — Responsible Person')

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
            <a class="btn-ghost" href="{{ route('masters.responsibles.index') }}">Back</a>
            <a class="odoo-btn-new" href="{{ route('masters.responsibles.create') }}">New</a>
            <nav class="odoo-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('masters.responsibles.index') }}">Responsible Person</a>
                <span class="odoo-bc-sep">/</span>
                <span class="odoo-bc-current">{{ $displayName }}</span>
            </nav>
        </div>
        <div class="odoo-cp-right">
            @if($item->exists && isset($position, $total) && $total > 0)
                <span class="odoo-pager-count">{{ $position }} / {{ $total }}</span>
                <div class="odoo-pager">
                    @if($prevId)
                        <a class="odoo-pager-btn" href="{{ route('masters.responsibles.edit', $prevId) }}" title="Previous">‹</a>
                    @else
                        <span class="odoo-pager-btn is-disabled">‹</span>
                    @endif
                    @if($nextId)
                        <a class="odoo-pager-btn" href="{{ route('masters.responsibles.edit', $nextId) }}" title="Next">›</a>
                    @else
                        <span class="odoo-pager-btn is-disabled">›</span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <form method="post"
          action="{{ $item->exists ? route('masters.responsibles.update', $item) : route('masters.responsibles.store') }}"
          enctype="multipart/form-data"
          class="odoo-form-sheet-wrap">
        @csrf
        @if($item->exists) @method('PUT') @endif

        <div class="odoo-form-sheet">
            <h2 class="odoo-sheet-heading">Responsible Person</h2>

            <div class="odoo-form-group-grid odoo-form-group-grid-2">
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="responsible_name">Name</label>
                    <input id="responsible_name" class="odoo-input" type="text" name="name" value="{{ old('name', $item->name) }}" required autofocus>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="responsible_mobile">Mobile</label>
                    <input id="responsible_mobile" class="odoo-input" type="text" name="mobile" value="{{ old('mobile', $item->mobile) }}">
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="responsible_email">Email</label>
                    <input id="responsible_email" class="odoo-input" type="email" name="email" value="{{ old('email', $item->email) }}">
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="responsible_address">Address</label>
                    <textarea id="responsible_address" class="odoo-input" name="address" rows="3">{{ old('address', $item->address) }}</textarea>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="responsible_photo">Photo</label>
                    @if($item->photo_path)
                        <img src="{{ str_starts_with($item->photo_path, 'http') ? $item->photo_path : '/storage/'.ltrim($item->photo_path, '/') }}" alt="" style="width:96px;height:96px;border-radius:4px;object-fit:cover;border:2px solid #dee2e6;display:block;margin-bottom:0.5rem;">
                    @endif
                    <input id="responsible_photo" class="odoo-input" type="file" name="photo" accept="image/*">
                </div>
            </div>
        </div>

        <div class="odoo-form-footer">
            <button class="btn-primary" type="submit">Save</button>
            <a class="btn-ghost" href="{{ route('masters.responsibles.index') }}">Discard</a>
        </div>
    </form>
</div>
@endsection
