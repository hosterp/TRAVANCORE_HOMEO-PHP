@extends('layouts.pharmacy')

@section('title', $item->exists ? 'Edit Supplier' : 'New Supplier')

@section('content')
@php
    $displayName = old('name', $item->exists ? explode(',', (string) $item->name)[0] : $item->name) ?: 'New';
@endphp
<div class="odoo-form-page">
    @include('pharmacy.masters._flash')
    @if($errors->any())
        <div class="flash flash-error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="odoo-control-panel">
        <div class="odoo-cp-left">
            <a class="btn-ghost" href="{{ route('masters.suppliers.index') }}">Back</a>
            <a class="odoo-btn-new" href="{{ route('masters.suppliers.create') }}">New</a>
            <nav class="odoo-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('masters.suppliers.index') }}">Supplier</a>
                <span class="odoo-bc-sep">/</span>
                <span class="odoo-bc-current">{{ $displayName }}</span>
            </nav>
        </div>
    </div>

    <form method="post"
          action="{{ $item->exists ? route('masters.suppliers.update', $item) : route('masters.suppliers.store') }}"
          enctype="multipart/form-data"
          class="odoo-form-sheet-wrap"
          id="supplier-form">
        @csrf
        @if ($item->exists) @method('PUT') @endif

        <div class="odoo-form-sheet">
            <h2 class="odoo-sheet-heading">{{ $item->exists ? 'Edit Supplier' : 'Create Supplier' }}</h2>

            <div class="customer-form-grid">
                <div class="customer-form-col">
                    <h3 class="customer-form-section-title">Basic</h3>
                    <div class="form-row">
                        <label for="name">Name</label>
                        <input id="name" name="name" value="{{ old('name', $item->exists ? explode(',', (string) $item->name)[0] : $item->name) }}" required autofocus>
                    </div>
                    <div class="form-row">
                        <label for="place">Place</label>
                        <input id="place" name="place" value="{{ old('place', $item->place) }}">
                    </div>
                    <div class="form-row">
                        <label for="state">State</label>
                        @php
                            $selectedState = \App\Support\IndianStates::normalize(old('state', $item->state));
                            $selectedStateCode = \App\Support\IndianStates::codeFrom($selectedState);
                        @endphp
                        <select id="state" name="state">
                            <option value="">— Select state —</option>
                            @foreach ($states as $stateValue => $stateLabel)
                                <option value="{{ $stateValue }}" @selected($selectedState === $stateValue)>{{ $stateLabel }}</option>
                            @endforeach
                        </select>
                        <small class="form-hint">Includes GST statewise number (e.g. Kerala-32).</small>
                    </div>
                    <div class="form-row">
                        <label for="state_code">Statewise Number</label>
                        <input id="state_code" type="text" value="{{ $selectedStateCode }}" readonly placeholder="—" data-state-code>
                    </div>
                    <div class="form-row">
                        <label for="address">Address</label>
                        <textarea id="address" name="address">{{ old('address', $item->address) }}</textarea>
                    </div>
                    <div class="form-row">
                        <label for="photo">Photo</label>
                        @if($item->photo_path)
                            <img src="{{ str_starts_with($item->photo_path, 'http') ? $item->photo_path : '/storage/'.ltrim($item->photo_path, '/') }}" alt="" style="width:96px;height:96px;border-radius:4px;object-fit:cover;border:2px solid #dee2e6;display:block;margin-bottom:0.5rem;">
                        @endif
                        <input id="photo" type="file" name="photo" accept="image/*">
                    </div>
                    <div class="form-row">
                        <label for="mobile">Mobile</label>
                        <input id="mobile" name="mobile" value="{{ old('mobile', $item->mobile) }}">
                    </div>
                    <div class="form-row">
                        <label for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $item->email) }}">
                    </div>
                </div>

                <div class="customer-form-col">
                    <h3 class="customer-form-section-title">Registration</h3>
                    <div class="form-row">
                        <label for="reg_no">Reg No</label>
                        <input id="reg_no" name="reg_no" value="{{ old('reg_no', $item->reg_no) }}">
                    </div>
                    <div class="form-row">
                        <label for="dl_no">DL No</label>
                        <input id="dl_no" name="dl_no" value="{{ old('dl_no', $item->dl_no) }}">
                    </div>
                    <div class="form-row">
                        <label for="gst_no">GST No</label>
                        <input
                            id="gst_no"
                            class="js-gst-input"
                            name="gst_no"
                            value="{{ old('gst_no', $item->gst_no) }}"
                            maxlength="15"
                            placeholder="32AAAAA0000A1Z5"
                            title="Indian GSTIN: 15 characters (e.g. 32AAAAA0000A1Z5)"
                            autocomplete="off"
                            spellcheck="false"
                        >
                        <small class="form-hint" style="display:block;margin-top:0.25rem;color:#64748b;font-size:0.78rem">Format: 2 digit state + PAN + entity + Z + check digit (15 chars).</small>
                    </div>
                    <div class="form-row checkboxes">
                        <label><input type="checkbox" name="is_b2b" value="1" @checked(old('is_b2b', $item->is_b2b))> B2B</label>
                        <label><input type="checkbox" name="is_b2c" value="1" @checked(old('is_b2c', $item->is_b2c))> B2C</label>
                        <label><input type="checkbox" name="is_interstate" value="1" @checked(old('is_interstate', $item->is_interstate))> Interstate</label>
                    </div>
                </div>
            </div>

            <div class="odoo-form-actions" style="margin-top:1rem">
                <button type="submit" class="btn-primary">Save</button>
                <a class="btn-ghost" href="{{ route('masters.suppliers.index') }}">Discard</a>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/pharmacy/gst-input.js') }}"></script>
<script>
(function () {
    var b2bEl = document.querySelector('#supplier-form input[name="is_b2b"]');
    var b2cEl = document.querySelector('#supplier-form input[name="is_b2c"]');

    // A supplier is B2B or B2C, never both.
    function keepOneType(source, other) {
        if (source.checked) {
            other.checked = false;
        }
    }

    if (b2bEl && b2cEl) {
        b2bEl.addEventListener('change', function () { keepOneType(b2bEl, b2cEl); });
        b2cEl.addEventListener('change', function () { keepOneType(b2cEl, b2bEl); });
    }

    // F12 saves the master form.
    document.addEventListener('keydown', function (event) {
        if (event.key !== 'F12' || event.defaultPrevented) {
            return;
        }
        var form = document.getElementById('supplier-form');
        if (!form) {
            return;
        }
        event.preventDefault();
        if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
            return;
        }
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    });

    // Enter in a field moves to the next field instead of submitting the form.
    var supplierForm = document.getElementById('supplier-form');
    if (supplierForm) {
        supplierForm.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' || event.defaultPrevented || event.shiftKey || event.ctrlKey || event.altKey || event.metaKey) {
                return;
            }
            var field = event.target;
            if (!field || field.tagName === 'TEXTAREA' || field.tagName === 'BUTTON' || field.type === 'submit') {
                return;
            }
            var fields = Array.prototype.slice.call(
                supplierForm.querySelectorAll('input, select, textarea, button[type="submit"]')
            ).filter(function (el) {
                return !el.disabled && !el.readOnly && el.type !== 'hidden' && el.offsetParent !== null;
            });
            var index = fields.indexOf(field);
            if (index === -1 || index === fields.length - 1) {
                return;
            }
            event.preventDefault();
            fields[index + 1].focus();
        });
    }

    var stateEl = document.getElementById('state');
    var stateCodeEl = document.querySelector('[data-state-code]');
    if (!stateEl || !stateCodeEl) {
        return;
    }
    function syncStateCode() {
        var value = String(stateEl.value || '');
        var match = value.match(/-(\d{2})$/);
        stateCodeEl.value = match ? match[1] : '';
    }
    stateEl.addEventListener('change', syncStateCode);
    syncStateCode();
})();

    // Combine place into the name field (e.g. "name, manamel").
    (function () {
        var nameEl = document.getElementById('name');
        var placeEl = document.getElementById('place');
        if (!nameEl || !placeEl) return;
        var sync = function () {
            var nm = (nameEl.value || '').trim();
            var pl = (placeEl.value || '').trim();
            if (pl === '') return;
            if (nm.toLowerCase().indexOf(pl.toLowerCase()) !== -1) return;
            nameEl.value = nm + ', ' + pl;
        };
        placeEl.addEventListener('change', sync);
        placeEl.addEventListener('blur', sync);
    })();
</script>
@endpush
