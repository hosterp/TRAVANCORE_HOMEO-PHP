@extends('layouts.pharmacy')

@section('title', 'Invoice Form')

@section('content')
<div class="invoice-page">
    <h1>{{ ucfirst($type) }} Invoice</h1>
    @if ($errors->any())
        <ul class="errors">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    @endif
    @if (session('success'))<p class="flash">{{ session('success') }}</p>@endif
    <form method="post" action="{{ $invoice->exists ? route('invoices.customer.update', $invoice) : route('invoices.customer.store') }}">
        @csrf
        @if ($invoice->exists) @method('PUT') @endif
        <input type="hidden" name="is_holding_invoice" value="{{ ($type === 'holding' || $invoice->is_holding_invoice) ? 1 : 0 }}">
        <input type="hidden" name="is_packing_invoice" value="{{ ($type === 'packing' || $invoice->is_packing_invoice) ? 1 : 0 }}">
        <input type="hidden" name="is_quotation_invoice" value="{{ ($type === 'quotation' || $invoice->is_quotation_invoice) ? 1 : 0 }}">
        <div class="toolbar">
            <label>Customer
                <select name="pharmacy_customer_id">
                    <option value="">Walk-in</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}" @selected(old('pharmacy_customer_id', $invoice->pharmacy_customer_id) == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Phone <input name="phone_no" value="{{ old('phone_no', $invoice->phone_no) }}"></label>
            <label>Address <input name="address" value="{{ old('address', $invoice->address) }}"></label>
            <label>GST
                <select name="gst_type">
                    <option value="minus" @selected(old('gst_type', $invoice->gst_type ?: 'minus') === 'minus')>MINUS (inclusive)</option>
                    <option value="plus" @selected(old('gst_type', $invoice->gst_type) === 'plus')>PLUS (exclusive)</option>
                </select>
            </label>
            <label>Payment
                <select name="payment_mode">
                    @foreach (['cash','credit','upi','card','cheque'] as $mode)
                        <option value="{{ $mode }}" @selected(old('payment_mode', $invoice->payment_mode ?: 'cash') === $mode)>{{ ucfirst($mode) }}</option>
                    @endforeach
                </select>
            </label>
            <label>Date <input type="date" name="invoice_date" value="{{ old('invoice_date', optional($invoice->invoice_date)->toDateString() ?? now()->toDateString()) }}"></label>
            <label>Responsible
                <select name="responsible_person_id">
                    <option value="">—</option>
                    @foreach ($responsibles as $r)
                        <option value="{{ $r->id }}" @selected(old('responsible_person_id', $invoice->responsible_person_id) == $r->id)>{{ $r->name }}</option>
                    @endforeach
                </select>
            </label>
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
        <table class="data-table">
            <thead><tr><th>Stock</th><th>MRP</th><th>Qty</th><th>Tax%</th><th>Disc%</th></tr></thead>
            <tbody>
            @php $existing = $invoice->lines ?? collect(); @endphp
            @for ($i = 0; $i < max(4, $existing->count()); $i++)
                @php $line = $existing[$i] ?? null; @endphp
                <tr>
                    <td>
                        <select name="lines[{{ $i }}][entry_stock_id]">
                            <option value="">—</option>
                            @foreach ($stocks as $s)
                                <option value="{{ $s->id }}" @selected(($line->entry_stock_id ?? null) == $s->id)>
                                    {{ $s->medicine?->name }} / {{ $s->batch }} ({{ $s->availableQty() }})
                                </option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="number" step="0.01" name="lines[{{ $i }}][mrp]" value="{{ $line->mrp ?? '' }}" style="width:90px"></td>
                    <td><input type="number" step="0.01" name="lines[{{ $i }}][qty]" value="{{ $line->qty ?? '' }}" style="width:70px"></td>
                    <td><input type="number" step="0.01" name="lines[{{ $i }}][tax_percent]" value="{{ $line->tax_percent ?? '5' }}" style="width:70px"></td>
                    <td><input type="number" step="0.01" name="lines[{{ $i }}][discount_percent]" value="{{ $line->discount_percent ?? '0' }}" style="width:70px"></td>
                </tr>
            @endfor
            </tbody>
        </table>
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
