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
@endphp
<div class="list-page customer-master-page">
    @include('pharmacy.masters._flash')

    <div class="cm-page-head">
        <div class="cm-page-title-wrap">
            <div>
                <h1 class="cm-page-title">{{ $pageTitle }}</h1>
                <p class="cm-page-subtitle">Create and manage customer master details easily.</p>
            </div>
        </div>
        <div class="cm-head-actions">
            <a class="cm-btn cm-btn-outline" href="{{ route('masters.customers.index') }}"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</a>
            <button type="submit" form="customer-form" class="cm-btn cm-btn-primary"><i class="fa fa-check" aria-hidden="true"></i> Save</button>
        </div>
    </div>

    <form method="post" action="{{ $item->exists ? route('masters.customers.update', $item) : route('masters.customers.store') }}" enctype="multipart/form-data" class="master-form customer-master-form" id="customer-form">
        @csrf
        @if ($item->exists) @method('PUT') @endif

        <section class="cm-card cm-flags-card">
            <div class="cm-card-head">
                <h2 class="cm-card-title"><i class="fa fa-tags" aria-hidden="true"></i> Type</h2>
            </div>
            <div class="cm-card-body customer-flags-bar">
                <div class="customer-flags">
                    <label class="customer-flag"><input type="checkbox" name="is_b2b" value="1" @checked(old('is_b2b', $item->is_b2b))> B2B</label>
                    <label class="customer-flag"><input type="checkbox" name="is_b2c" value="1" @checked(old('is_b2c', $item->is_b2c))> B2C</label>
                    <label class="customer-flag"><input type="checkbox" name="is_interstate" value="1" @checked(old('is_interstate', $item->is_interstate))> Interstate Customer</label>
                    <label class="customer-flag"><input type="checkbox" name="is_credit_customer" value="1" @checked(old('is_credit_customer', $item->is_credit_customer))> Credit Customer</label>
                </div>
            </div>
        </section>

        <div class="customer-form-grid">
            <section class="cm-card customer-form-col">
                <div class="cm-card-head">
                    <h2 class="cm-card-title"><i class="fa fa-user" aria-hidden="true"></i> Contact</h2>
                </div>
                <div class="cm-card-body">
                    <div class="form-row">
                        <label for="name">Name</label>
                        <input id="name" name="name" value="{{ old('name', $item->exists ? explode(',', (string) $item->name)[0] : $item->name) }}" required autofocus>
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
                        <label for="address">Address</label>
                        <textarea id="address" name="address" rows="3">{{ old('address', $item->address) }}</textarea>
                    </div>
                    <div class="form-row">
                        <label for="photo">Photo</label>
                        @if($item->photo_path)
                            <img src="{{ str_starts_with($item->photo_path, 'http') ? $item->photo_path : '/storage/'.ltrim($item->photo_path, '/') }}" alt="" style="width:96px;height:96px;border-radius:4px;object-fit:cover;border:2px solid #dee2e6;display:block;margin-bottom:0.5rem;">
                        @endif
                        <input id="photo" type="file" name="photo" accept="image/*">
                    </div>
                    <div class="form-row">
                        <label for="state_code">Statewise Number</label>
                        <input id="state_code" type="text" value="{{ $selectedStateCode }}" readonly placeholder="—" data-state-code>
                    </div>
                </div>
            </section>

            <section class="cm-card customer-form-col">
                <div class="cm-card-head">
                    <h2 class="cm-card-title"><i class="fa fa-id-card-o" aria-hidden="true"></i> Registration</h2>
                </div>
                <div class="cm-card-body">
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
                </div>
            </section>

            <section class="cm-card customer-form-col customer-credit-col">
                <div class="cm-card-head">
                    <h2 class="cm-card-title"><i class="fa fa-credit-card" aria-hidden="true"></i> Credit Limit</h2>
                </div>
                <div class="cm-card-body">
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
                            <input
                                id="credit_end_date"
                                class="rpt-date-input"
                                type="text"
                                name="credit_end_date"
                                value="{{ $creditEndDate }}"
                                placeholder="DD/MM/YYYY"
                                autocomplete="off"
                            >
                        </div>
                    </div>
                    <small class="form-hint">Days auto-fills End Date from today.</small>
                    <div class="form-row credit-add-row" style="margin-top:0.85rem">
                        <label for="credit_add_amount">Add Credit</label>
                        <input id="credit_add_amount" type="number" step="0.01" min="0" name="credit_add_amount" value="{{ old('credit_add_amount', 0) }}" placeholder="e.g. 100">
                        <small class="form-hint">Raises limit; remaining = new limit − used.</small>
                    </div>
                </div>
            </section>
        </div>

        <div class="customer-form-actions">
            <button type="submit" class="cm-btn cm-btn-primary"><i class="fa fa-check" aria-hidden="true"></i> Save</button>
            <a class="cm-btn cm-btn-outline" href="{{ route('masters.customers.index') }}">Cancel</a>
            <a class="cm-btn cm-btn-outline" href="{{ route('masters.customers.index') }}">Discard</a>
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

    // A customer is B2B or B2C, never both.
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

    // Enter in a field moves to the next field instead of submitting the form.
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

@push('styles')
<style>
.pharmacy-main:has(.customer-master-page) {
    max-width: none !important;
    width: 100% !important;
    padding: 0.75rem 1.1rem 1.5rem !important;
    box-sizing: border-box !important;
    background:
        url("{{ asset('images/supplier-invoice/leaves.svg') }}") right -20px top -10px / 340px no-repeat,
        url("{{ asset('images/supplier-invoice/leaves.svg') }}") left -50px bottom -30px / 300px no-repeat,
        linear-gradient(180deg, #f7fbf8 0%, #f3f6f4 100%) !important;
}
.customer-master-page {
    max-width: none !important;
    width: 100% !important;
    margin: 0 !important;
    --si-green: #1a8a34;
    --si-green-2: #2d8a39;
    --si-mint: #e8f5e9;
    --si-mint-2: #dcfce7;
    --si-ink: #1e293b;
    --si-muted: #64748b;
    --si-border: #e2e8f0;
    --si-card-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
    font-family: "Segoe UI", "Helvetica Neue", Arial, sans-serif;
    color: var(--si-ink);
}
.customer-master-form {
    max-width: none !important;
    width: 100%;
}
.cm-page-head {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.85rem 1.25rem;
    margin-bottom: 1rem;
}
.cm-page-title {
    margin: 0;
    font-size: 1.55rem;
    font-weight: 800;
    letter-spacing: -0.02em;
    color: var(--si-ink);
    line-height: 1.15;
}
.cm-page-subtitle {
    margin: 0.2rem 0 0;
    font-size: 0.88rem;
    color: var(--si-muted);
}
.cm-head-actions,
.customer-form-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    align-items: center;
}
.customer-form-actions {
    margin-top: 0.35rem;
    padding-top: 0.15rem;
}
.cm-btn {
    min-height: 38px;
    padding: 0.4rem 0.95rem;
    border-radius: 10px;
    font-size: 0.84rem;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    border: 1px solid transparent;
    cursor: pointer;
    text-decoration: none;
    white-space: nowrap;
    line-height: 1;
    font-family: inherit;
}
.cm-btn-outline {
    background: #fff;
    border-color: #cbd5e1;
    color: #1e3a5f;
}
.cm-btn-outline:hover { border-color: #94a3b8; background: #f8fafc; }
.cm-btn-primary {
    background: linear-gradient(180deg, #2ea043 0%, var(--si-green) 100%);
    color: #fff !important;
    border-color: #178a2f;
    box-shadow: 0 6px 14px rgba(26, 138, 52, 0.28);
}
.cm-btn-primary:hover { filter: brightness(1.05); }

.cm-card {
    background: #fff;
    border: 1px solid #e8eee9;
    border-radius: 14px;
    box-shadow: var(--si-card-shadow);
    padding: 0;
    min-width: 0;
    overflow: visible;
    display: flex;
    flex-direction: column;
    height: 100%;
}
.cm-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin: 0;
    padding: 0.72rem 1rem;
    background:
        url("{{ asset('images/supplier-invoice/leaves.svg') }}") right -18px center / 120px no-repeat,
        linear-gradient(180deg, #eef9f0 0%, #e5f5e8 100%);
    border-bottom: 1px solid #d7eedb;
    border-radius: 14px 14px 0 0;
}
.cm-card-title {
    margin: 0;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    font-size: 0.98rem;
    font-weight: 800;
    color: #14532d;
}
.cm-card-title i { color: var(--si-green-2); }
.cm-card-body {
    padding: 0.95rem 1rem 1.1rem;
    flex: 1 1 auto;
    min-width: 0;
}

.cm-flags-card {
    margin-bottom: 0.9rem;
    height: auto;
}
.customer-flags-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.75rem 1.25rem;
    margin: 0;
    padding: 0.85rem 1rem 1rem;
    background: transparent;
    border: none;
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
    padding: 0.4rem 0.8rem;
    border: 1px solid #cbd5e1;
    border-radius: 999px;
    background: #fff;
    font-size: 0.82rem;
    font-weight: 650;
    color: #334155;
    cursor: pointer;
}
.customer-flag:has(input:checked) {
    border-color: #86efac;
    background: var(--si-mint);
    color: #14532d;
}
.customer-flag input {
    width: 0.95rem;
    height: 0.95rem;
    margin: 0;
    accent-color: var(--si-green);
}

.customer-form-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0.9rem;
    margin-bottom: 1rem;
    align-items: stretch;
}
.customer-form-col {
    min-width: 0;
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
.customer-master-page .form-row label {
    font-size: 0.78rem;
    font-weight: 700;
    color: #0f2744;
    margin: 0 0 0.3rem;
    letter-spacing: 0;
    text-transform: none;
}
.customer-master-page .form-row input,
.customer-master-page .form-row select,
.customer-master-page .form-row textarea {
    width: 100%;
    min-height: 38px;
    border-radius: 10px;
    border: 1px solid #d0d7e2;
    background: #fff;
    padding: 0.45rem 0.7rem;
    font-size: 0.88rem;
    color: var(--si-ink);
    box-sizing: border-box;
    font-family: inherit;
}
.customer-master-page .form-row textarea {
    min-height: 5rem;
    resize: vertical;
}
.customer-master-page .form-row input:focus,
.customer-master-page .form-row select:focus,
.customer-master-page .form-row textarea:focus {
    outline: none;
    border-color: var(--si-green);
    box-shadow: 0 0 0 3px rgba(26, 138, 52, 0.2);
}
.customer-master-page .form-row input[readonly] {
    background: #f8fafc;
    color: #475569;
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
    border-color: #86efac;
    background: #fff;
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
