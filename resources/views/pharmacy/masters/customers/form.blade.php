@extends('layouts.pharmacy')
@section('title', $item->exists ? 'Edit Customer' : 'New Customer')
@section('content')
@php
    $creditUsed = $item->exists ? $item->effectiveCreditUsed() : 0.0;
    $creditRemaining = $item->exists
        ? $item->effectiveCreditRemaining()
        : (float) ($item->credit_limit_amount ?? 0);
    $pageTitle = $item->exists ? 'Edit Customer' : 'New Customer';
    $creditEndDate = old('credit_end_date');
    $creditEndDate = $creditEndDate
        ? (\Illuminate\Support\Carbon::hasFormat($creditEndDate, 'd/m/Y')
            ? $creditEndDate
            : \Illuminate\Support\Carbon::parse($creditEndDate)->format('d/m/Y'))
        : optional($item->credit_end_date)->format('d/m/Y');
    $photoName = $item->exists ? trim(explode(',', (string) $item->name)[0]) : trim((string) $item->name);
    $photoParts = preg_split('/\s+/', $photoName, -1, PREG_SPLIT_NO_EMPTY);
    $photoInitials = count($photoParts) >= 2
        ? mb_strtoupper(mb_substr($photoParts[0], 0, 1) . mb_substr($photoParts[1], 0, 1))
        : mb_strtoupper(mb_substr($photoName, 0, 2));
    $photoUrl = $item->photo_path
        ? (str_starts_with($item->photo_path, 'http') ? $item->photo_path : '/storage/'.ltrim($item->photo_path, '/'))
        : null;
@endphp
<div class="cu-page">
    @include('pharmacy.masters._flash')

    <div class="cu-header">
        <div>
            <h1>{{ $pageTitle }}</h1>
            <p>Create and manage customer master details easily.</p>
        </div>
        <div class="cu-actions">
            <a href="{{ route('masters.customers.index') }}">Back</a>
            <button type="submit" form="customer-form" class="save">Save</button>
        </div>
    </div>

    <form method="post" action="{{ $item->exists ? route('masters.customers.update', $item) : route('masters.customers.store') }}" enctype="multipart/form-data" id="customer-form" style="display:block; width:100%; max-width:none; grid-column:1 / -1;">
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
                <label class="cu-check"><input type="checkbox" name="is_interstate" value="1" @checked(old('is_interstate', $item->is_interstate))> <span>Interstate Customer</span></label>
                <label class="cu-check"><input type="checkbox" name="is_credit_customer" value="1" @checked(old('is_credit_customer', $item->is_credit_customer))> <span>Credit Customer</span></label>
            </aside>

            <div class="cu-main">
                <section class="cu-card">
                    <h2>Contact</h2>
                    <div class="cu-grid">
                        <div class="cu-field span2">
                            <label for="name">Name</label>
                            <input id="name" name="name" value="{{ old('name', $item->name) }}" required autofocus>
                        </div>
                        <div class="cu-field">
                            <label for="phone">Phone</label>
                            <input id="phone" name="phone" value="{{ old('phone', $item->phone) }}">
                        </div>
                        <div class="cu-field">
                            <label for="mobile">Mobile</label>
                            <input id="mobile" name="mobile" value="{{ old('mobile', $item->mobile) }}">
                        </div>
                        <div class="cu-field span2">
                            <label for="email">Email</label>
                            <input id="email" type="email" name="email" value="{{ old('email', $item->email) }}">
                        </div>
                        <div class="cu-field">
                            <label for="place">Place</label>
                            <input id="place" name="place" value="{{ old('place', $item->place) }}">
                        </div>
                        <div class="cu-field">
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
                        <div class="cu-field span3">
                            <label for="address">Address</label>
                            <textarea id="address" name="address" rows="3">{{ old('address', $item->address) }}</textarea>
                        </div>
                        <div class="cu-field">
                            <label for="state_code">Statewise Number</label>
                            <input id="state_code" type="text" value="{{ $selectedStateCode }}" readonly placeholder="—" data-state-code>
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
                            <small class="form-hint">15-char GSTIN · e.g. 32AAAAA0000A1Z5</small>
                        </div>
                        <div class="cu-field span2">
                            <label for="discount_category_id">Discount Category</label>
                            <select id="discount_category_id" name="discount_category_id">
                                <option value="">—</option>
                                @foreach ($discounts as $discount)
                                    <option value="{{ $discount->id }}" @selected(old('discount_category_id', $item->discount_category_id) == $discount->id)>{{ $discount->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="cu-field">
                            <label for="old_balance">Old Balance</label>
                            <input id="old_balance" type="number" step="0.01" name="old_balance" value="{{ old('old_balance', $item->old_balance ?? 0) }}">
                        </div>
                        <div class="cu-field">
                            <label for="advance_amount">Advance Amount</label>
                            <input id="advance_amount" type="number" step="0.01" min="0" name="advance_amount" value="{{ old('advance_amount', $item->advance_amount ?? 0) }}">
                            <small class="form-hint">Advance is available for future payments (Use Advance).</small>
                        </div>
                    </div>
                </section>

                <section class="cu-card">
                    <h2>Credit Limit</h2>
                    <div class="cu-grid">
                        <div class="cu-field span2">
                            <label for="credit_limit_amount">Credit Limit Amount</label>
                            <input id="credit_limit_amount" type="number" step="0.01" min="0" name="credit_limit_amount" value="{{ old('credit_limit_amount', $item->credit_limit_amount ?? 0) }}">
                        </div>
                        <div class="cu-field">
                            <label for="credit_used_amount">Credit Used</label>
                            <input id="credit_used_amount" type="number" step="0.01" value="{{ number_format((float) old('credit_used_amount', $creditUsed), 2, '.', '') }}" readonly data-credit-used="{{ number_format($creditUsed, 2, '.', '') }}">
                        </div>
                        <div class="cu-field">
                            <label for="credit_remaining_amount">Credit Remaining</label>
                            <input id="credit_remaining_amount" type="number" step="0.01" name="credit_remaining_amount" value="{{ number_format((float) old('credit_remaining_amount', $creditRemaining), 2, '.', '') }}" readonly>
                            <small class="form-hint">Remaining = Limit − Used (includes open draft/holding credit bills).</small>
                        </div>
                        <div class="cu-field">
                            <label for="credit_limit_days">Credit Limit Days</label>
                            <input id="credit_limit_days" type="number" min="0" step="1" name="credit_limit_days" value="{{ old('credit_limit_days', $item->credit_limit_days ?? 0) }}">
                        </div>
                        <div class="cu-field">
                            <label for="credit_end_date">Credit End Date</label>
                            <input
                                id="credit_end_date"
                                class="rpt-date-input"
                                type="text"
                                name="credit_end_date"
                                value="{{ $creditEndDate }}"
                                placeholder="DD/MM/YYYY"
                                autocomplete="off"
                            >
                            <small class="form-hint">Days auto-fills End Date from today.</small>
                        </div>
                        <div class="cu-field span2">
                            <label for="credit_add_amount">Add Credit</label>
                            <input id="credit_add_amount" type="number" step="0.01" min="0" name="credit_add_amount" value="{{ old('credit_add_amount', 0) }}" placeholder="e.g. 100">
                            <small class="form-hint">Raises limit; remaining = new limit − used.</small>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </form>
</div>
@include('pharmacy.reports.partials.report-datalist-sync')
@endsection

@push('scripts')
<script src="{{ asset('js/pharmacy/gst-input.js') }}"></script>
<script>
(function () {
    var limitEl = document.getElementById('credit_limit_amount');
    var usedEl = document.getElementById('credit_used_amount');
    var remainingEl = document.getElementById('credit_remaining_amount');
    var addEl = document.getElementById('credit_add_amount');
    var daysEl = document.getElementById('credit_limit_days');
    var endDateEl = document.getElementById('credit_end_date');
    var stateEl = document.getElementById('state');
    var stateCodeEl = document.querySelector('[data-state-code]');
    var b2bEl = document.querySelector('#customer-form input[name="is_b2b"]');
    var b2cEl = document.querySelector('#customer-form input[name="is_b2c"]');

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
        var form = document.getElementById('customer-form');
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

    var customerForm = document.getElementById('customer-form');
    if (customerForm) {
        customerForm.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' || event.defaultPrevented || event.shiftKey || event.ctrlKey || event.altKey || event.metaKey) {
                return;
            }
            var field = event.target;
            if (!field || field.tagName === 'TEXTAREA' || field.tagName === 'BUTTON' || field.type === 'submit') {
                return;
            }
            var fields = Array.prototype.slice.call(
                customerForm.querySelectorAll('input, select, textarea, button[type="submit"]')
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

    function syncStateCode() {
        if (!stateEl || !stateCodeEl) {
            return;
        }
        var value = String(stateEl.value || '');
        var match = value.match(/-(\d{2})$/);
        stateCodeEl.value = match ? match[1] : '';
    }

    if (stateEl && stateCodeEl) {
        stateEl.addEventListener('change', syncStateCode);
        syncStateCode();
    }

    function syncRemaining() {
        if (!limitEl || !usedEl || !remainingEl) {
            return;
        }
        var limit = Number(limitEl.value || 0);
        var add = addEl ? Number(addEl.value || 0) : 0;
        var used = Number(usedEl.getAttribute('data-credit-used') || usedEl.value || 0);
        var remaining = Math.max(0, limit + add - used);
        remainingEl.value = remaining.toFixed(2);
    }

    function pad2(value) {
        return value < 10 ? '0' + value : String(value);
    }

    function formatDateLocal(date) {
        return pad2(date.getDate()) + '/' + pad2(date.getMonth() + 1) + '/' + date.getFullYear();
    }

    function syncEndDateFromDays() {
        if (!daysEl || !endDateEl) {
            return;
        }
        var raw = String(daysEl.value || '').trim();
        if (raw === '') {
            return;
        }
        var days = parseInt(raw, 10);
        if (!Number.isFinite(days) || days < 0) {
            return;
        }
        if (days === 0) {
            endDateEl.value = '';
            return;
        }
        var end = new Date();
        end.setHours(0, 0, 0, 0);
        end.setDate(end.getDate() + days);
        endDateEl.value = formatDateLocal(end);
    }

    if (limitEl && usedEl && remainingEl) {
        limitEl.addEventListener('input', syncRemaining);
        limitEl.addEventListener('change', syncRemaining);
        if (addEl) {
            addEl.addEventListener('input', syncRemaining);
            addEl.addEventListener('change', syncRemaining);
        }
        syncRemaining();
    }

    if (daysEl && endDateEl) {
        daysEl.addEventListener('input', syncEndDateFromDays);
        daysEl.addEventListener('change', syncEndDateFromDays);
    }
})();

(function () {
    var nameEl = document.getElementById('name');
    var placeEl = document.getElementById('place');
    if (!nameEl || !placeEl) return;
    var sync = function () {
        var nm = String(nameEl.value || '');
        var pl = String(placeEl.value || '').trim();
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
