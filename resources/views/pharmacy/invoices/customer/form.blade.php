@extends('layouts.pharmacy')

@section('title', 'Invoice Form')

@section('content')
<div class="invoice-page invoice-form-page">
    <h1>{{ ucfirst($type) }} Invoice</h1>
    @if ($errors->any())
        <ul class="errors">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    @endif
    @if (session('success'))<p class="flash">{{ session('success') }}</p>@endif
    <form method="post" action="{{ $invoice->exists ? route('invoices.customer.update', $invoice) : route('invoices.customer.store') }}" id="invoice-form" class="invoice-form">
        @csrf
        @if ($invoice->exists) @method('PUT') @endif
        <input type="hidden" name="is_holding_invoice" value="{{ ($type === 'holding' || $invoice->is_holding_invoice) ? 1 : 0 }}">
        <input type="hidden" name="is_packing_invoice" value="{{ ($type === 'packing' || $invoice->is_packing_invoice) ? 1 : 0 }}">
        <input type="hidden" name="is_quotation_invoice" value="{{ ($type === 'quotation' || $invoice->is_quotation_invoice) ? 1 : 0 }}">
        <div class="invoice-header-grid">
            <label>Customer
                <select name="pharmacy_customer_id" id="invoice-customer" autofocus>
                    <option value="">—</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}" @selected(old('pharmacy_customer_id', $invoice->pharmacy_customer_id) == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Phone No <input name="phone_no" value="{{ old('phone_no', $invoice->phone_no) }}"></label>
            <label>Payment Mode
                <select name="payment_mode">
                    @foreach (['cash','credit','upi','card','cheque'] as $mode)
                        <option value="{{ $mode }}" @selected(old('payment_mode', $invoice->payment_mode ?: 'cash') === $mode)>{{ ucfirst($mode) }}</option>
                    @endforeach
                </select>
            </label>
            <label>Responsible
                <select name="responsible_person_id">
                    <option value="">—</option>
                    @foreach ($responsibles as $r)
                        <option value="{{ $r->id }}" @selected(old('responsible_person_id', $invoice->responsible_person_id) == $r->id)>{{ $r->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>GST Type
                <select name="gst_type">
                    <option value="minus" @selected(old('gst_type', $invoice->gst_type ?: 'minus') === 'minus')>GST MINUS</option>
                    <option value="plus" @selected(old('gst_type', $invoice->gst_type) === 'plus')>GST PLUS</option>
                </select>
            </label>
            <label>Address <input name="address" value="{{ old('address', $invoice->address) }}"></label>
            <label class="invoice-check-field">Expiry Medicine
                <span class="invoice-check-wrap">
                    <input type="checkbox" name="expiry_medicine" value="1" @checked(old('expiry_medicine', $invoice->expiry_medicine))>
                </span>
            </label>
            <label>Doctor
                <select name="pharmacy_doctor_id">
                    <option value="">—</option>
                    @foreach ($doctors as $doctor)
                        <option value="{{ $doctor->id }}" @selected(old('pharmacy_doctor_id', $invoice->pharmacy_doctor_id) == $doctor->id)>{{ $doctor->name }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="invoice-header-grid invoice-header-grid-secondary">
            <label>Date <input type="date" name="invoice_date" value="{{ old('invoice_date', optional($invoice->invoice_date)->toDateString() ?? now()->toDateString()) }}"></label>
            <label>Discount
                <select name="discount_category_id">
                    <option value="">—</option>
                    @foreach ($discounts as $d)
                        <option value="{{ $d->id }}" @selected(old('discount_category_id', $invoice->discount_category_id) == $d->id)>{{ $d->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Expense <input type="number" step="0.01" name="expense" value="{{ old('expense', $invoice->expense ?? 0) }}"></label>
        </div>
        <div class="table-scroll">
            <table class="pro-table invoice-lines-table">
                <thead>
                <tr>
                    <th>Stock</th><th>Product</th><th>Potency</th><th>Company</th><th>BATCH</th>
                    <th>MANUF</th><th>EXPIRY</th><th>Pack</th><th>Group</th>
                    <th class="num">Qty</th><th class="num">Mrp</th><th class="num">Dis</th>
                    <th class="num">Unit TP</th><th class="num">Unit P</th><th class="num">Tax</th>
                    <th class="num">Tax Amt</th><th class="num">Total</th><th>Hsn</th>
                </tr>
                </thead>
                <tbody>
                @php $existing = $invoice->lines ?? collect(); @endphp
                @for ($i = 0; $i < max(3, $existing->count()); $i++)
                    @php $line = $existing[$i] ?? null; @endphp
                    <tr class="invoice-line-row">
                        <td>
                            <select name="lines[{{ $i }}][entry_stock_id]" class="js-line-stock">
                                <option value="">—</option>
                                @foreach ($stocks as $s)
                                    <option
                                        value="{{ $s->id }}"
                                        @selected(($line->entry_stock_id ?? null) == $s->id)
                                        data-medicine="{{ $s->medicine_id }}"
                                        data-potency="{{ $s->potency_id }}"
                                        data-company="{{ $s->company_id }}"
                                        data-packing="{{ $s->packing_id }}"
                                        data-group="{{ $s->group_id }}"
                                        data-batch="{{ $s->batch }}"
                                        data-mfg="{{ $s->mfd_date }}"
                                        data-exp="{{ optional($s->exp_date)->toDateString() }}"
                                        data-mrp="{{ $s->mrp }}"
                                        data-tax="{{ $s->gst_percent }}"
                                        data-hsn="{{ $s->hsn_code }}"
                                    >
                                        {{ $s->medicine?->name }} / {{ $s->batch }} ({{ $s->availableQty() }})
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <select name="lines[{{ $i }}][medicine_id]" class="js-line-medicine">
                                <option value="">—</option>
                                @foreach ($medicines as $m)
                                    <option value="{{ $m->id }}" @selected(($line->medicine_id ?? null) == $m->id)>{{ $m->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <select name="lines[{{ $i }}][potency_id]" class="js-line-potency">
                                <option value="">—</option>
                                @foreach ($potencies as $p)
                                    <option value="{{ $p->id }}" @selected(($line->potency_id ?? null) == $p->id)>{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <select name="lines[{{ $i }}][company_id]" class="js-line-company">
                                <option value="">—</option>
                                @foreach ($companies as $c)
                                    <option value="{{ $c->id }}" @selected(($line->company_id ?? null) == $c->id)>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td><input name="lines[{{ $i }}][batch]" class="js-line-batch" value="{{ $line->batch ?? '' }}"></td>
                        <td><input name="lines[{{ $i }}][mfg]" class="js-line-mfg" placeholder="MM/YYYY" value="{{ $line->mfg ?? '' }}"></td>
                        <td><input type="date" name="lines[{{ $i }}][exp]" class="js-line-exp" value="{{ optional($line->exp ?? null)->toDateString() }}"></td>
                        <td>
                            <select name="lines[{{ $i }}][packing_id]" class="js-line-packing">
                                <option value="">—</option>
                                @foreach ($packings as $p)
                                    <option value="{{ $p->id }}" @selected(($line->packing_id ?? null) == $p->id)>{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <select name="lines[{{ $i }}][group_id]" class="js-line-group">
                                <option value="">—</option>
                                @foreach ($groups as $g)
                                    <option value="{{ $g->id }}" @selected(($line->group_id ?? null) == $g->id)>{{ $g->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td><input type="number" step="0.01" name="lines[{{ $i }}][qty]" class="js-line-qty" value="{{ $line->qty ?? '' }}"></td>
                        <td><input type="number" step="0.01" name="lines[{{ $i }}][mrp]" class="js-line-mrp" value="{{ $line->mrp ?? '' }}"></td>
                        <td><input type="number" step="0.01" name="lines[{{ $i }}][discount_percent]" value="{{ $line->discount_percent ?? '0' }}"></td>
                        <td><input type="number" step="0.01" name="lines[{{ $i }}][unit_tp]" value="{{ $line->unit_tp ?? '' }}"></td>
                        <td><input type="number" step="0.01" name="lines[{{ $i }}][unit_p]" value="{{ $line->unit_p ?? ($line->mrp ?? '') }}" readonly></td>
                        <td><input type="number" step="0.01" name="lines[{{ $i }}][tax_percent]" class="js-line-tax" value="{{ $line->tax_percent ?? '5' }}"></td>
                        <td><input type="number" step="0.01" name="lines[{{ $i }}][tax_amt]" value="{{ $line->tax_amt ?? '' }}" readonly></td>
                        <td><input type="number" step="0.01" name="lines[{{ $i }}][total]" value="{{ $line->total ?? '' }}" readonly></td>
                        <td><input name="lines[{{ $i }}][hsn]" class="js-line-hsn" value="{{ $line->hsn ?? '' }}"></td>
                    </tr>
                @endfor
                </tbody>
            </table>
        </div>
        <p>Subtotal: {{ number_format($invoice->subtotal ?? 0, 2) }} | Tax: {{ number_format($invoice->tax_total ?? 0, 2) }} | Total: {{ number_format($invoice->total ?? 0, 2) }}</p>
        <button class="btn-primary" type="submit">Save</button>
    </form>

    @if ($invoice->exists && $invoice->state !== 'posted')
        <form method="post" action="{{ route('invoices.customer.hold', $invoice) }}" class="toolbar" style="margin-top:1rem">
            @csrf
            <div class="password-field password-field-inline">
                <input type="password" name="staff_password" placeholder="Staff password" required data-password-field="1">
                <button type="button" class="password-toggle" aria-label="Show password" tabindex="-1"><i class="fa fa-eye"></i></button>
            </div>
            <button type="submit">Hold Bill</button>
        </form>
        <form method="post" action="{{ route('invoices.customer.verify', $invoice) }}" class="toolbar">
            @csrf
            <div class="password-field password-field-inline">
                <input type="password" name="staff_password" placeholder="Staff password" required data-password-field="1">
                <button type="button" class="password-toggle" aria-label="Show password" tabindex="-1"><i class="fa fa-eye"></i></button>
            </div>
            <button class="btn-primary" type="submit">Verify &amp; Post</button>
        </form>
    @endif
    @if ($invoice->exists)
        <p><a href="{{ route('invoices.customer.print', $invoice) }}" target="_blank">Print</a></p>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('invoice-form');
    if (!form) {
        return;
    }

    var customerField = document.getElementById('invoice-customer');
    if (customerField) {
        customerField.focus();
    }

    function focusables() {
        return Array.prototype.slice.call(form.querySelectorAll(
            'input:not([type="hidden"]):not([disabled]):not([readonly]), select:not([disabled]), textarea:not([disabled]), button:not([disabled])'
        )).filter(function (el) {
            return el.offsetParent !== null || el.type === 'checkbox';
        });
    }

    form.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter') {
            return;
        }

        var target = e.target;
        if (!target || target.tagName === 'TEXTAREA') {
            return;
        }
        if (target.tagName === 'BUTTON' || (target.tagName === 'INPUT' && target.type === 'submit')) {
            return;
        }

        e.preventDefault();

        var fields = focusables();
        var index = fields.indexOf(target);
        if (index === -1) {
            return;
        }

        var next = fields[index + 1];
        if (next) {
            next.focus();
            if (typeof next.select === 'function' && next.type !== 'checkbox' && next.type !== 'date') {
                next.select();
            }
        }
    });

    function setSelectValue(select, value) {
        if (!select) {
            return;
        }
        select.value = value ? String(value) : '';
    }

    form.querySelectorAll('.js-line-stock').forEach(function (stockSelect) {
        stockSelect.addEventListener('change', function () {
            var option = stockSelect.options[stockSelect.selectedIndex];
            if (!option || !option.value) {
                return;
            }
            var row = stockSelect.closest('tr');
            if (!row) {
                return;
            }
            setSelectValue(row.querySelector('.js-line-medicine'), option.getAttribute('data-medicine'));
            setSelectValue(row.querySelector('.js-line-potency'), option.getAttribute('data-potency'));
            setSelectValue(row.querySelector('.js-line-company'), option.getAttribute('data-company'));
            setSelectValue(row.querySelector('.js-line-packing'), option.getAttribute('data-packing'));
            setSelectValue(row.querySelector('.js-line-group'), option.getAttribute('data-group'));
            var batch = row.querySelector('.js-line-batch');
            var mfg = row.querySelector('.js-line-mfg');
            var exp = row.querySelector('.js-line-exp');
            var mrp = row.querySelector('.js-line-mrp');
            var tax = row.querySelector('.js-line-tax');
            var hsn = row.querySelector('.js-line-hsn');
            var qty = row.querySelector('.js-line-qty');
            if (batch) batch.value = option.getAttribute('data-batch') || '';
            if (mfg) mfg.value = option.getAttribute('data-mfg') || '';
            if (exp) exp.value = option.getAttribute('data-exp') || '';
            if (mrp) mrp.value = option.getAttribute('data-mrp') || '';
            if (tax) tax.value = option.getAttribute('data-tax') || '0';
            if (hsn) hsn.value = option.getAttribute('data-hsn') || '';
            if (qty && !qty.value) qty.value = '1';
        });
    });
})();
</script>
@endpush
