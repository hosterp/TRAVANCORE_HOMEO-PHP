@extends('layouts.pharmacy')

@section('title', $item->exists ? 'Edit Supplier' : 'New Supplier')

@section('content')
@php
    $displayName = old('name', $item->exists ? explode(',', (string) $item->name)[0] : $item->name) ?: 'New';
    $selectedState = \App\Support\IndianStates::normalize(old('state', $item->state));
    $selectedStateCode = \App\Support\IndianStates::codeFrom($selectedState);
    $photoUrl = $item->photo_path
        ? (str_starts_with($item->photo_path, 'http') ? $item->photo_path : '/storage/'.ltrim($item->photo_path, '/'))
        : null;
    $photoName = $item->exists ? trim(explode(',', (string) $item->name)[0]) : trim((string) $item->name);
    $photoParts = preg_split('/\s+/', $photoName, -1, PREG_SPLIT_NO_EMPTY);
    $photoInitials = count($photoParts) >= 2
        ? mb_strtoupper(mb_substr($photoParts[0], 0, 1) . mb_substr($photoParts[1], 0, 1))
        : mb_strtoupper(mb_substr($photoName, 0, 2));
@endphp
<div class="cu-page">
    @include('pharmacy.masters._flash')

    <div class="cu-header">
        <div>
            <h1>{{ $item->exists ? 'Edit Supplier' : 'New Supplier' }}</h1>
            <p>Create and manage supplier master details easily.</p>
        </div>
        <div class="cu-actions">
            <a href="{{ route('masters.suppliers.index') }}">Back</a>
            <button type="submit" form="supplier-form" class="save">Save</button>
        </div>
    </div>

    <form method="post"
          action="{{ $item->exists ? route('masters.suppliers.update', $item) : route('masters.suppliers.store') }}"
          enctype="multipart/form-data"
          id="supplier-form"
          style="display:block; width:100%; max-width:none; grid-column:1 / -1;">
        @csrf
        @if ($item->exists) @method('PUT') @endif

        <div class="cu-layout">
            <aside class="cu-side">
                @if ($photoUrl)
                    <img src="{{ $photoUrl }}" alt="">
                @else
                    <div style="width:100%;aspect-ratio:1;border-radius:12px;background:#e3ecfd;display:flex;align-items:center;justify-content:center;color:#1d4ed8;font-size:40px;font-weight:700;">{{ $photoInitials }}</div>
                @endif
                <button type="button" onclick="document.getElementById('photo').click();">Change photo</button>
                <input id="photo" type="file" name="photo" accept="image/*" style="display:none;">

                <label class="cu-check"><input type="checkbox" name="is_b2b" value="1" @checked(old('is_b2b', $item->is_b2b))> <span>B2B</span></label>
                <label class="cu-check"><input type="checkbox" name="is_b2c" value="1" @checked(old('is_b2c', $item->is_b2c))> <span>B2C</span></label>
                <label class="cu-check"><input type="checkbox" name="is_interstate" value="1" @checked(old('is_interstate', $item->is_interstate))> <span>Interstate</span></label>
            </aside>

            <div class="cu-main">
                <section class="cu-card">
                    <h2>Contact</h2>
                    <div class="cu-grid">
                        <div class="cu-field span2">
                            <label for="name">Name</label>
                            <input id="name" name="name" value="{{ old('name', $item->exists ? explode(',', (string) $item->name)[0] : $item->name) }}" required autofocus>
                        </div>
                        <div class="cu-field">
                            <label for="place">Place</label>
                            <input id="place" name="place" value="{{ old('place', $item->place) }}">
                        </div>
                        <div class="cu-field">
                            <label for="state">State</label>
                            <select id="state" name="state">
                                <option value="">— Select state —</option>
                                @foreach ($states as $stateValue => $stateLabel)
                                    <option value="{{ $stateValue }}" @selected($selectedState === $stateValue)>{{ $stateLabel }}</option>
                                @endforeach
                            </select>
                            <small class="form-hint">Includes GST statewise number (e.g. Kerala-32).</small>
                        </div>
                        <div class="cu-field">
                            <label for="state_code">Statewise Number</label>
                            <input id="state_code" type="text" value="{{ $selectedStateCode }}" readonly placeholder="—" data-state-code>
                        </div>
                        <div class="cu-field span3">
                            <label for="address">Address</label>
                            <textarea id="address" name="address" rows="3">{{ old('address', $item->address) }}</textarea>
                        </div>
                        <div class="cu-field">
                            <label for="mobile">Mobile</label>
                            <input id="mobile" name="mobile" value="{{ old('mobile', $item->mobile) }}">
                        </div>
                        <div class="cu-field span2">
                            <label for="email">Email</label>
                            <input id="email" type="email" name="email" value="{{ old('email', $item->email) }}">
                        </div>
                    </div>
                </section>

                <section class="cu-card">
                    <h2>Registration</h2>
                    <div class="cu-grid">
                        <div class="cu-field">
                            <label for="reg_no">Reg No</label>
                            <input id="reg_no" name="reg_no" value="{{ old('reg_no', $item->reg_no) }}">
                        </div>
                        <div class="cu-field">
                            <label for="dl_no">DL No</label>
                            <input id="dl_no" name="dl_no" value="{{ old('dl_no', $item->dl_no) }}">
                        </div>
                        <div class="cu-field span2">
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
                            <small class="form-hint">Format: 2 digit state + PAN + entity + Z + check digit (15 chars).</small>
                        </div>
                    </div>
                </section>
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

    function keepOneType(source, other) {
        if (source.checked) {
            other.checked = false;
        }
    }

    if (b2bEl && b2cEl) {
        b2bEl.addEventListener('change', function () { keepOneType(b2bEl, b2cEl); });
        b2cEl.addEventListener('change', function () { keepOneType(b2cEl, b2bEl); });
    }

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
    if (stateEl && stateCodeEl) {
        function syncStateCode() {
            var value = String(stateEl.value || '');
            var match = value.match(/-(\d{2})$/);
            stateCodeEl.value = match ? match[1] : '';
        }
        stateEl.addEventListener('change', syncStateCode);
        syncStateCode();
    }
})();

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

@push('styles')
<style>
.cu-page { width:100%; max-width:none; box-sizing:border-box; padding:24px; flex:1 1 auto; }
.cu-page * { box-sizing:border-box; }
.cu-header { display:flex; justify-content:space-between; align-items:center; gap:16px; margin-bottom:20px; }
.cu-actions { display:flex; gap:10px; }
.cu-actions > * { min-height:44px; padding:0 20px; display:inline-flex; align-items:center; gap:6px; border:1px solid #cbd5e1; border-radius:8px; background:#fff; color:#1f2937; text-decoration:none; font-weight:600; }
.cu-actions .save { background:#15803d; border-color:#15803d; color:#fff; }
.cu-layout { display:grid; grid-template-columns:280px minmax(0,1fr); gap:16px; align-items:start; width:100%; }
.cu-side, .cu-card { background:#fff; border:1px solid #e5e7eb; border-radius:10px; padding:20px; }
.cu-side, .cu-main { display:flex; flex-direction:column; gap:12px; min-width:0; }
.cu-side img { width:100%; aspect-ratio:1; object-fit:cover; border-radius:12px; }
.cu-side button { min-height:44px; border:1px solid #15803d; border-radius:8px; background:#fff; color:#14532d; font-weight:600; }
.cu-check { display:flex; align-items:center; justify-content:flex-start; gap:10px; min-height:44px; padding:0 12px; border:1px solid #cbd5e1; border-radius:8px; }
.cu-check:has(input:checked) { background:#dcfce7; border-color:#4ade80; }
.cu-check input { width:18px; height:18px; margin:0; }
.cu-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; align-items:start; }
.cu-field { display:flex; flex-direction:column; gap:6px; min-width:0; }
.cu-field input, .cu-field select, .cu-field textarea { width:100%; min-width:0; height:44px; padding:0 12px; border:1px solid #cbd5e1; border-radius:8px; }
.cu-field textarea { height:88px; padding:10px 12px; }
.cu-field input[readonly] { background:#f1f5f9; color:#475569; }
.span2 { grid-column:span 2; }
.span3 { grid-column:span 3; }
@media (max-width:1000px) { .cu-layout { grid-template-columns:1fr; } .cu-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } .span3 { grid-column:span 2; } }
@media (max-width:600px) { .cu-grid { grid-template-columns:1fr; } .span2, .span3 { grid-column:auto; } }
.pharmacy-main:has(.cu-page) { max-width:none !important; width:100% !important; margin:0 !important; }
.cu-layout { display:grid !important; grid-template-columns:280px minmax(0,1fr) !important; width:100% !important; max-width:none !important; gap:16px !important; align-items:start !important; }
.cu-side { grid-column:1 !important; width:280px !important; }
.cu-layout > :not(.cu-side) { grid-column:2 !important; }
.cu-main, .cu-card, .cu-grid { width:100% !important; max-width:none !important; }
.cu-main { display:flex !important; flex-direction:column !important; min-width:0 !important; }
.cu-grid { display:grid !important; grid-template-columns:repeat(4,minmax(0,1fr)) !important; }
.cu-check { display:flex !important; justify-content:flex-start !important; gap:10px !important; white-space:nowrap; text-align:left !important; }
.cu-check input { flex:0 0 18px !important; width:18px !important; margin:0 !important; }
.cu-check span { flex:0 0 auto !important; width:auto !important; }
@media (max-width:1000px) {
  .cu-layout { grid-template-columns:1fr !important; }
  .cu-side, .cu-layout > :not(.cu-side) { grid-column:1 !important; width:100% !important; }
  .cu-grid { grid-template-columns:repeat(2,minmax(0,1fr)) !important; }
}
</style>
@endpush
