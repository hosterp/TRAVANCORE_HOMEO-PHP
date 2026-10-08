@extends('layouts.pharmacy')

@section('title', 'Invoice Form')

@section('content')
@php $prefix = $routePrefix ?? 'customer-invoices'; @endphp
<div class="list-page invoice-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $invoice->exists ? 'Edit Invoice' : 'New Invoice' }}</h1>
            <p class="list-page-subtitle">Customer billing · GST MINUS / PLUS</p>
        </div>
        <a class="btn-ghost" href="{{ route($prefix.'.index') }}">Back to list</a>
    </div>

    @if ($errors->any())
        <div class="flash flash-error">
            <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="post" action="{{ $invoice->exists ? route($prefix.'.update', $invoice) : route($prefix.'.store') }}" class="invoice-form">
        @csrf
        @if ($invoice->exists) @method('PUT') @endif

        <div class="list-panel form-panel">
            <h3 class="panel-title">Header</h3>
            <div class="form-grid pro-form-grid">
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
                <label>GST Type
                    <select name="gst_type">
                        <option value="minus" @selected(old('gst_type', $invoice->gst_type) === 'minus')>GST MINUS (inclusive)</option>
                        <option value="plus" @selected(old('gst_type', $invoice->gst_type) === 'plus')>GST PLUS (exclusive)</option>
                    </select>
                </label>
                <label>Payment
                    <select name="payment_mode">
                        @foreach (['cash','credit','upi','card','cheque'] as $mode)
                            <option value="{{ $mode }}" @selected(old('payment_mode', $invoice->payment_mode) === $mode)>{{ ucfirst($mode) }}</option>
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
                <label>Discount Category
                    <select name="discount_category_id">
                        <option value="">—</option>
                        @foreach ($discounts as $d)
                            <option value="{{ $d->id }}" @selected(old('discount_category_id', $invoice->discount_category_id) == $d->id)>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Expense <input type="number" step="0.01" name="expense" value="{{ old('expense', $invoice->expense ?? 0) }}"></label>
            </div>
        </div>

        <div class="list-panel form-panel">
            <h3 class="panel-title">Line items</h3>
            <div class="table-scroll">
                <table class="pro-table invoice-lines-table">
                    <thead>
                    <tr>
                        <th>Stock</th><th>Medicine</th><th>MRP</th><th>Qty</th><th>Tax%</th><th>Disc%</th><th>Batch</th>
                    </tr>
                    </thead>
                    <tbody>
                    @php $existing = $invoice->lines ?? collect(); @endphp
                    @for ($i = 0; $i < max(3, $existing->count()); $i++)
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
                            <td>
                                <select name="lines[{{ $i }}][medicine_id]">
                                    <option value="">—</option>
                                    @foreach ($medicines as $m)
                                        <option value="{{ $m->id }}" @selected(($line->medicine_id ?? null) == $m->id)>{{ $m->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td><input type="number" step="0.01" name="lines[{{ $i }}][mrp]" value="{{ $line->mrp ?? '' }}"></td>
                            <td><input type="number" step="0.01" name="lines[{{ $i }}][qty]" value="{{ $line->qty ?? '' }}"></td>
                            <td><input type="number" step="0.01" name="lines[{{ $i }}][tax_percent]" value="{{ $line->tax_percent ?? '5' }}"></td>
                            <td><input type="number" step="0.01" name="lines[{{ $i }}][discount_percent]" value="{{ $line->discount_percent ?? '0' }}"></td>
                            <td><input name="lines[{{ $i }}][batch]" value="{{ $line->batch ?? '' }}"></td>
                        </tr>
                    @endfor
                    </tbody>
                </table>
            </div>
        </div>

        <div class="form-actions-bar">
            <button class="btn-primary" type="submit">Save Invoice</button>
        </div>
    </form>
</div>
@endsection
