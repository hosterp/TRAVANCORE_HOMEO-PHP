@extends('layouts.pharmacy')

@section('title', ($item->exists ? $item->name : 'New').' — Product/Medicine')

@section('content')
@php
    $displayName = old('name', $item->name) ?: 'New';
    $isAvailable = (bool) old('is_available', $item->is_available ?? true);
    $imageUrl = null;
    if ($item->image_path) {
        $imageUrl = str_starts_with($item->image_path, 'http')
            ? $item->image_path
            : asset('storage/'.ltrim($item->image_path, '/'));
    }
    $groups = $groups ?? collect();
@endphp
<div class="odoo-form-page">
    @if($errors->any())
        <div class="flash flash-error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @if(session('success'))
        <div class="flash flash-success">{{ session('success') }}</div>
    @endif

    <div class="odoo-control-panel">
        <div class="odoo-cp-left">
            <a class="btn-ghost" href="{{ route('masters.medicines.index') }}">Back</a>
            <a class="odoo-btn-new" href="{{ route('masters.medicines.create') }}">New</a>
            <nav class="odoo-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('masters.medicines.index') }}">Product/Medicine</a>
                <span class="odoo-bc-sep">/</span>
                <span class="odoo-bc-current">{{ $displayName }}</span>
            </nav>
        </div>
        <div class="odoo-cp-right">
            @if($item->exists && isset($position, $total) && $total > 0)
                <span class="odoo-pager-count">{{ $position }} / {{ $total }}</span>
                <div class="odoo-pager">
                    @if($prevId)
                        <a class="odoo-pager-btn" href="{{ route('masters.medicines.edit', $prevId) }}" title="Previous">‹</a>
                    @else
                        <span class="odoo-pager-btn is-disabled">‹</span>
                    @endif
                    @if($nextId)
                        <a class="odoo-pager-btn" href="{{ route('masters.medicines.edit', $nextId) }}" title="Next">›</a>
                    @else
                        <span class="odoo-pager-btn is-disabled">›</span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <form method="post"
          action="{{ $item->exists ? route('masters.medicines.update', $item) : route('masters.medicines.store') }}"
          enctype="multipart/form-data"
          class="odoo-form-sheet-wrap"
          id="medicine-form">
        @csrf
        @if($item->exists) @method('PUT') @endif

        <div class="odoo-form-sheet">
            <div class="odoo-sheet-header">
                <div class="odoo-sheet-title-block">
                    <label class="odoo-field-label" for="medicine_name">Medicine Name</label>
                    <input id="medicine_name"
                           class="odoo-title-input"
                           type="text"
                           name="name"
                           value="{{ old('name', $item->name) }}"
                           placeholder="e.g. TABACUM"
                           required
                           autofocus>
                    <div class="odoo-flag-row">
                        <label class="odoo-check">
                            <input type="checkbox" name="can_be_sold" value="1" @checked(old('can_be_sold', $item->can_be_sold ?? true))>
                            <span>Can be Sold</span>
                        </label>
                        <label class="odoo-check">
                            <input type="checkbox" name="can_be_purchased" value="1" @checked(old('can_be_purchased', $item->can_be_purchased ?? true))>
                            <span>Can be Purchased</span>
                        </label>
                    </div>
                </div>
                <div class="odoo-avatar" id="medicine-avatar">
                    <img id="medicine-image-preview"
                         src="{{ $imageUrl ?: '' }}"
                         alt=""
                         @if (! $imageUrl) hidden @endif>
                    <div class="odoo-avatar-placeholder" id="medicine-image-placeholder" @if ($imageUrl) hidden @endif aria-hidden="true">
                        <i class="fa fa-camera"></i>
                        <i class="fa fa-plus odoo-avatar-plus"></i>
                    </div>
                    <input type="file" name="image" id="medicine_image" accept="image/*" class="odoo-avatar-file" title="Upload image">
                </div>
            </div>

            <div class="odoo-notebook">
                <div class="odoo-notebook-headers">
                    <button type="button" class="odoo-notebook-tab is-active">General Information</button>
                </div>
                <div class="odoo-notebook-content">
                    <div class="odoo-stat-box">
                        <span class="odoo-stat-label">AVAILABLE</span>
                        <label class="odoo-stat-value odoo-check">
                            <input type="checkbox"
                                   name="is_available"
                                   id="is_available"
                                   value="1"
                                   @checked($isAvailable)>
                            <span id="is_available_label">{{ $isAvailable ? 'True' : 'False' }}</span>
                        </label>
                    </div>

                    <div class="odoo-form-group odoo-inline-field"
                         id="pharmacy-group-field"
                         @unless($isAvailable) hidden @endunless>
                        <label class="odoo-field-label" for="pharmacy_group_id">Group</label>
                        <select id="pharmacy_group_id" name="pharmacy_group_id" class="odoo-input">
                            <option value=""></option>
                            @foreach ($groups as $group)
                                <option value="{{ $group->id }}" @selected((string) old('pharmacy_group_id', $item->pharmacy_group_id) === (string) $group->id)>
                                    {{ $group->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="odoo-form-footer">
            <button class="btn-primary" type="submit">Save</button>
            <a class="btn-ghost" href="{{ route('masters.medicines.index') }}">Discard</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var available = document.getElementById('is_available');
    var availableLabel = document.getElementById('is_available_label');
    var groupField = document.getElementById('pharmacy-group-field');
    var groupSelect = document.getElementById('pharmacy_group_id');
    var imageInput = document.getElementById('medicine_image');
    var imagePreview = document.getElementById('medicine-image-preview');
    var imagePlaceholder = document.getElementById('medicine-image-placeholder');
    var previewObjectUrl = null;

    function syncAvailableUi() {
        var checked = !!(available && available.checked);
        if (availableLabel) {
            availableLabel.textContent = checked ? 'True' : 'False';
        }
        if (groupField) {
            groupField.hidden = !checked;
            groupField.style.display = checked ? '' : 'none';
        }
        if (!checked && groupSelect) {
            groupSelect.value = '';
        }
    }

    function showImage(url) {
        if (!imagePreview) {
            return;
        }
        if (url) {
            imagePreview.src = url;
            imagePreview.hidden = false;
            if (imagePlaceholder) {
                imagePlaceholder.hidden = true;
            }
        } else {
            imagePreview.removeAttribute('src');
            imagePreview.hidden = true;
            if (imagePlaceholder) {
                imagePlaceholder.hidden = false;
            }
        }
    }

    if (available) {
        available.addEventListener('change', syncAvailableUi);
        syncAvailableUi();
    }

    if (imageInput) {
        imageInput.addEventListener('change', function () {
            var file = imageInput.files && imageInput.files[0];
            if (!file) {
                return;
            }
            if (previewObjectUrl) {
                URL.revokeObjectURL(previewObjectUrl);
            }
            previewObjectUrl = URL.createObjectURL(file);
            showImage(previewObjectUrl);
        });
    }

    if (imagePreview && imagePreview.getAttribute('src')) {
        imagePreview.addEventListener('error', function () {
            showImage('');
        });
    }
})();
</script>
@endpush
