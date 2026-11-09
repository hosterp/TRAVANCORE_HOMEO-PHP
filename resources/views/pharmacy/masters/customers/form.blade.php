@extends('layouts.pharmacy')
@section('title', $item->exists ? 'Edit Customer' : 'New Customer')
@section('content')
@php
    $creditUsed = $item->exists ? $item->effectiveCreditUsed() : 0.0;
    $creditRemaining = $item->exists
        ? $item->effectiveCreditRemaining()
        : (float) ($item->credit_limit_amount ?? 0);
@endphp
<div class="list-page customer-master-page">
    @include('pharmacy.masters._flash')
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $item->exists ? 'Edit' : 'New' }} Customer</h1>
            <p class="list-page-subtitle">Master form</p>
        </div>
        <a class="btn-ghost" href="{{ route('masters.customers.index') }}">Back</a>
    </div>
    <div class="list-panel form-panel customer-form-panel">
<form method="post" action="{{ $item->exists ? route('masters.customers.update', $item) : route('masters.customers.store') }}" class="master-form customer-master-form" id="customer-form">
        @csrf
        @if ($item->exists) @method('PUT') @endif

        <div class="customer-flags-bar">
            <span class="customer-flags-label">Type</span>
            <div class="customer-flags">
                <label class="customer-flag"><input type="checkbox" name="is_b2b" value="1" @checked(old('is_b2b', $item->is_b2b))> B2B</label>
                <label class="customer-flag"><input type="checkbox" name="is_b2c" value="1" @checked(old('is_b2c', $item->is_b2c))> B2C</label>
                <label class="customer-flag"><input type="checkbox" name="is_interstate" value="1" @checked(old('is_interstate', $item->is_interstate))> Interstate Customer</label>
                <label class="customer-flag"><input type="checkbox" name="is_credit_customer" value="1" @checked(old('is_credit_customer', $item->is_credit_customer))> Credit Customer</label>
            </div>
        </div>

        <div class="customer-form-grid">
            <section class="customer-form-col">
                <h3 class="customer-form-section-title">Contact</h3>
                <div class="form-row">
                    <label for="name">Name</label>
                    <input id="name" name="name" value="{{ old('name', $item->name) }}" required autofocus>
                </div>
                <div class="customer-field-pair">
                    <div class="form-row">
                        <label for="phone">Phone</label>
                        <input id="phone" name="phone" value="{{ old('phone', $item->phone) }}">
                    </div>
                    <div class="form-row">
                        <label for="mobile">Mobile</label>
                        <input id="mobile" name="mobile" value="{{ old('mobile', $item->mobile) }}">
                    </div>
                </div>
                <div class="form-row">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $item->email) }}">
                </div>
                <div class="form-row">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" rows="3">{{ old('address', $item->address) }}</textarea>
                </div>
                <div class="customer-field-pair">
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
                </div>
                <div class="form-row">
                    <label for="state_code">Statewise Number</label>
                    <input id="state_code" type="text" value="{{ $selectedStateCode }}" readonly placeholder="—" data-state-code>
                </div>
            </section>

            <section class="customer-form-col">
                <h3 class="customer-form-section-title">Registration</h3>
                <div class="customer-field-pair">
                    <div class="form-row">
                        <label for="reg_no">Reg No</label>
                        <input id="reg_no" name="reg_no" value="{{ old('reg_no', $item->reg_no) }}">
                    </div>
                    <div class="form-row">
                        <label for="dl_no">DL No</label>
                        <input id="dl_no" name="dl_no" value="{{ old('dl_no', $item->dl_no) }}">
                    </div>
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
                    <small class="form-hint">15-char GSTIN · e.g. 32AAAAA0000A1Z5</small>
                </div>
                <div class="form-row">
                    <label for="discount_category_id">Discount Category</label>
                    <select id="discount_category_id" name="discount_category_id">
                        <option value="">—</option>
                        @foreach ($discounts as $discount)
                            <option value="{{ $discount->id }}" @selected(old('discount_category_id', $item->discount_category_id) == $discount->id)>{{ $discount->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="customer-field-pair">
                    <div class="form-row">
                        <label for="old_balance">Old Balance</label>
                        <input id="old_balance" type="number" step="0.01" name="old_balance" value="{{ old('old_balance', $item->old_balance ?? 0) }}">
                    </div>
                    <div class="form-row">
                        <label for="advance_amount">Advance Amount</label>
                        <input id="advance_amount" type="number" step="0.01" min="0" name="advance_amount" value="{{ old('advance_amount', $item->advance_amount ?? 0) }}">
                    </div>
                </div>
                <small class="form-hint">Advance is available for future payments (Use Advance).</small>
            </section>

            <section class="customer-form-col customer-credit-col">
                <h3 class="customer-form-section-title">Credit Limit</h3>
                <div class="form-row">
                    <label for="credit_limit_amount">Credit Limit Amount</label>
                    <input id="credit_limit_amount" type="number" step="0.01" min="0" name="credit_limit_amount" value="{{ old('credit_limit_amount', $item->credit_limit_amount ?? 0) }}">
                </div>
                <div class="customer-field-pair">
                    <div class="form-row">
                        <label for="credit_used_amount">Credit Used</label>
                        <input id="credit_used_amount" type="number" step="0.01" value="{{ number_format((float) old('credit_used_amount', $creditUsed), 2, '.', '') }}" readonly data-credit-used="{{ number_format($creditUsed, 2, '.', '') }}">
                    </div>
                    <div class="form-row">
                        <label for="credit_remaining_amount">Credit Remaining</label>
                        <input id="credit_remaining_amount" type="number" step="0.01" name="credit_remaining_amount" value="{{ number_format((float) old('credit_remaining_amount', $creditRemaining), 2, '.', '') }}" readonly>
                    </div>
                </div>
                <small class="form-hint">Remaining = Limit − Used (includes open draft/holding credit bills).</small>
                <div class="customer-field-pair" style="margin-top:0.85rem">
                    <div class="form-row">
                        <label for="credit_limit_days">Credit Limit Days</label>
                        <input id="credit_limit_days" type="number" min="0" step="1" name="credit_limit_days" value="{{ old('credit_limit_days', $item->credit_limit_days ?? 0) }}">
                    </div>
                    <div class="form-row">
                        <label for="credit_end_date">Credit End Date</label>
                        <input id="credit_end_date" type="date" name="credit_end_date" value="{{ old('credit_end_date', optional($item->credit_end_date)->format('Y-m-d')) }}">
                    </div>
                </div>
                <small class="form-hint">Days auto-fills End Date from today.</small>
                <div class="form-row credit-add-row" style="margin-top:0.85rem">
                    <label for="credit_add_amount">Add Credit</label>
                    <input id="credit_add_amount" type="number" step="0.01" min="0" name="credit_add_amount" value="{{ old('credit_add_amount', 0) }}" placeholder="e.g. 100">
                    <small class="form-hint">Raises limit; remaining = new limit − used.</small>
                </div>
            </section>
        </div>

        <div class="customer-form-actions">
            <button type="submit" class="btn-primary">Save</button>
            <a class="btn-ghost" href="{{ route('masters.customers.index') }}">Cancel</a>
        </div>
    </form>
    </div>
</div>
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
        return date.getFullYear() + '-' + pad2(date.getMonth() + 1) + '-' + pad2(date.getDate());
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
</script>
@endpush

@push('styles')
<style>
.customer-master-page .customer-form-panel {
    overflow: visible;
}
.customer-master-form {
    max-width: none !important;
    width: 100%;
}
.customer-flags-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.75rem 1.25rem;
    margin: 0 0 1.25rem;
    padding: 0.75rem 1rem;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
}
.customer-flags-label {
    font-size: 0.72rem;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #64748b;
}
.customer-flags {
    display: flex;
    flex-wrap: wrap;
    gap: 0.55rem 0.85rem;
}
.customer-flag {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    margin: 0;
    padding: 0.35rem 0.7rem;
    border: 1px solid #cbd5e1;
    border-radius: 999px;
    background: #fff;
    font-size: 0.82rem;
    font-weight: 650;
    color: #334155;
    cursor: pointer;
}
.customer-flag:has(input:checked) {
    border-color: #0f766e;
    background: #ecfdf5;
    color: #115e59;
}
.customer-flag input {
    width: 0.95rem;
    height: 0.95rem;
    margin: 0;
    accent-color: #0f766e;
}
.customer-form-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1.15rem;
    margin-bottom: 1.15rem;
    align-items: start;
}
.customer-form-col {
    min-width: 0;
    padding: 1rem 1.05rem 1.1rem;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    background: #fff;
}
.customer-form-section-title {
    margin: 0 0 0.95rem;
    padding-bottom: 0.55rem;
    border-bottom: 1px solid #e2e8f0;
    font-size: 0.78rem;
    font-weight: 800;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: #0f766e;
}
.customer-field-pair {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.75rem;
}
.customer-form-col .form-row {
    margin-bottom: 0.8rem;
}
.customer-form-col .form-row:last-child {
    margin-bottom: 0;
}
.customer-credit-col {
    background: linear-gradient(180deg, #f0fdfa 0%, #ffffff 42%);
    border-color: #99f6e4;
}
.customer-credit-col .customer-form-section-title {
    color: #0f766e;
    border-bottom-color: #ccfbf1;
}
.form-hint {
    display: block;
    margin-top: 0.2rem;
    color: #64748b;
    font-size: 0.75rem;
    font-weight: 500;
    line-height: 1.35;
}
.credit-add-row input {
    border-color: #5eead4;
    background: #fff;
}
.customer-form-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.65rem;
    align-items: center;
    padding-top: 0.25rem;
}
@media (max-width: 1100px) {
    .customer-form-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 720px) {
    .customer-form-grid,
    .customer-field-pair {
        grid-template-columns: 1fr;
    }
}
</style>
@endpush
