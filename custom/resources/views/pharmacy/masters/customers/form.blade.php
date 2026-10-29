@extends('layouts.pharmacy')
@section('title', $item->exists ? 'Edit Customer' : 'New Customer')
@section('content')
<div class="list-page">
    @include('pharmacy.masters._flash')
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $item->exists ? 'Edit' : 'New' }} Customer</h1>
            <p class="list-page-subtitle">Master form</p>
        </div>
        <a class="btn-ghost" href="{{ route('masters.customers.index') }}">Back</a>
    </div>
    <div class="list-panel form-panel">
<form method="post" action="{{ $item->exists ? route('masters.customers.update', $item) : route('masters.customers.store') }}" class="master-form" id="customer-form">
        @csrf
        @if ($item->exists) @method('PUT') @endif

        <div class="customer-form-grid">
            <div class="customer-form-col">
                <h3 class="customer-form-section-title">Basic</h3>
                <div class="form-row"><label for="name">Name</label><input id="name" name="name" value="{{ old('name', $item->name) }}" required></div>
                <div class="form-row"><label for="phone">Phone</label><input id="phone" name="phone" value="{{ old('phone', $item->phone) }}"></div>
                <div class="form-row"><label for="mobile">Mobile</label><input id="mobile" name="mobile" value="{{ old('mobile', $item->mobile) }}"></div>
                <div class="form-row"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $item->email) }}"></div>
                <div class="form-row"><label for="address">Address</label><textarea id="address" name="address">{{ old('address', $item->address) }}</textarea></div>
                <div class="form-row"><label for="place">Place</label><input id="place" name="place" value="{{ old('place', $item->place) }}"></div>
                <div class="form-row">
                    <label for="state">State</label>
                    <select id="state" name="state">
                        <option value="">— Select state —</option>
                        @foreach ($states as $stateName)
                            <option value="{{ $stateName }}" @selected(old('state', $item->state) === $stateName)>{{ $stateName }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="customer-form-col">
                <h3 class="customer-form-section-title">Classification</h3>
                <div class="form-row checkboxes">
                    <label><input type="checkbox" name="is_b2b" value="1" @checked(old('is_b2b', $item->is_b2b))> B2B</label>
                    <label><input type="checkbox" name="is_b2c" value="1" @checked(old('is_b2c', $item->is_b2c))> B2C</label>
                    <label><input type="checkbox" name="is_interstate" value="1" @checked(old('is_interstate', $item->is_interstate))> Interstate Customer</label>
                    <label><input type="checkbox" name="is_credit_customer" value="1" @checked(old('is_credit_customer', $item->is_credit_customer))> Credit Customer</label>
                </div>
                <div class="form-row"><label for="reg_no">Reg No</label><input id="reg_no" name="reg_no" value="{{ old('reg_no', $item->reg_no) }}"></div>
                <div class="form-row"><label for="dl_no">DL No</label><input id="dl_no" name="dl_no" value="{{ old('dl_no', $item->dl_no) }}"></div>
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
                    <small class="form-hint">Format: 2 digit state + PAN + entity + Z + check digit (15 chars).</small>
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
                <div class="form-row"><label for="old_balance">Old Balance</label><input id="old_balance" type="number" step="0.01" name="old_balance" value="{{ old('old_balance', $item->old_balance ?? 0) }}"></div>
                <div class="form-row">
                    <label for="advance_amount">Advance Amount</label>
                    <input id="advance_amount" type="number" step="0.01" min="0" name="advance_amount" value="{{ old('advance_amount', $item->advance_amount ?? 0) }}">
                    <small class="form-hint">Customer advance available for future payments (Use Advance).</small>
                </div>
            </div>

            <div class="customer-form-col customer-credit-col">
                <h3 class="customer-form-section-title">Credit Limit</h3>
                <div class="form-row">
                    <label for="credit_limit_amount">Credit Limit Amount</label>
                    <input id="credit_limit_amount" type="number" step="0.01" min="0" name="credit_limit_amount" value="{{ old('credit_limit_amount', $item->credit_limit_amount ?? 0) }}">
                </div>
                @php
                    $creditUsed = $item->exists ? $item->effectiveCreditUsed() : 0.0;
                    $creditRemaining = $item->exists
                        ? $item->effectiveCreditRemaining()
                        : (float) ($item->credit_limit_amount ?? 0);
                @endphp
                <div class="form-row">
                    <label for="credit_used_amount">Credit Used</label>
                    <input id="credit_used_amount" type="number" step="0.01" value="{{ number_format((float) old('credit_used_amount', $creditUsed), 2, '.', '') }}" readonly data-credit-used="{{ number_format($creditUsed, 2, '.', '') }}">
                </div>
                <div class="form-row">
                    <label for="credit_remaining_amount">Credit Remaining</label>
                    <input id="credit_remaining_amount" type="number" step="0.01" name="credit_remaining_amount" value="{{ number_format((float) old('credit_remaining_amount', $creditRemaining), 2, '.', '') }}" readonly>
                    <small class="form-hint">Remaining = Limit − Used. Used includes posted credit bills and open draft/holding credit invoices.</small>
                </div>
                <div class="form-row">
                    <label for="credit_limit_days">Credit Limit Days</label>
                    <input id="credit_limit_days" type="number" min="0" step="1" name="credit_limit_days" value="{{ old('credit_limit_days', $item->credit_limit_days ?? 0) }}">
                    <small class="form-hint">Entering days auto-fills Credit End Date from today.</small>
                </div>
                <div class="form-row">
                    <label for="credit_end_date">Credit End Date</label>
                    <input id="credit_end_date" type="date" name="credit_end_date" value="{{ old('credit_end_date', optional($item->credit_end_date)->format('Y-m-d')) }}">
                </div>
                <div class="form-row credit-add-row">
                    <label for="credit_add_amount">Add Credit</label>
                    <input id="credit_add_amount" type="number" step="0.01" min="0" name="credit_add_amount" value="{{ old('credit_add_amount', 0) }}" placeholder="e.g. 100">
                    <small class="form-hint">Example: Limit 50, Used 50 (Remaining 0), Add 100 → Limit 150, Remaining 100. If Used is still 0, Add 100 → Remaining 150.</small>
                </div>
            </div>
        </div>

        <button type="submit" class="btn-primary">Save</button>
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
.customer-form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 1.25rem 1.5rem;
    margin-bottom: 1rem;
}
.customer-form-section-title {
    margin: 0 0 0.75rem;
    font-size: 0.85rem;
    font-weight: 800;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #5b21b6;
}
.customer-credit-col {
    background: #f5f3ff;
    border: 1px solid #ddd6fe;
    border-radius: 10px;
    padding: 0.85rem 1rem;
}
.form-hint {
    display: block;
    margin-top: 0.25rem;
    color: #64748b;
    font-size: 0.78rem;
    font-weight: 500;
}
.credit-add-row input {
    border-color: #a78bfa;
    background: #fff;
}
</style>
@endpush
