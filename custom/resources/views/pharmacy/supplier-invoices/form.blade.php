@extends('layouts.pharmacy')

@section('title', 'Supplier Invoice Form')

@section('content')
<div class="list-page invoice-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $invoice->exists ? 'Edit' : 'New' }} Supplier Invoice</h1>
            <p class="list-page-subtitle">Purchase entry · stock on pay</p>
        </div>
        <a class="btn-ghost" href="{{ route('supplier-invoices.index') }}">Back</a>
    </div>

    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="post" action="{{ $invoice->exists ? route('supplier-invoices.update', $invoice) : route('supplier-invoices.store') }}">
        @csrf
        @if ($invoice->exists) @method('PUT') @endif

        <div class="toolbar">
            <label>Supplier
                <select name="supplier_id">
                    <option value="">—</option>
                    @foreach ($suppliers as $s)
                        <option value="{{ $s->id }}" @selected(old('supplier_id', $invoice->supplier_id) == $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Invoice No <input name="supplier_invoice_no" value="{{ old('supplier_invoice_no', $invoice->supplier_invoice_no) }}"></label>
            <label>Date <input type="date" name="invoice_date" value="{{ old('invoice_date', optional($invoice->invoice_date)->toDateString() ?? now()->toDateString()) }}"></label>
            <label>Delivery <input type="date" name="delivery_date" value="{{ old('delivery_date', optional($invoice->delivery_date)->toDateString()) }}"></label>
            <label>Bill Discount <input type="number" step="0.01" name="bill_discount" value="{{ old('bill_discount', $invoice->bill_discount ?? 0) }}"></label>
        </div>

        <div class="list-panel">
            <div class="table-scroll">
                <table class="pro-table invoice-lines-table">
                    <thead>
                    <tr>
                        <th>Medicine</th><th>Group</th><th>Rack</th><th>Batch</th>
                        <th class="num">MRP</th><th class="num">Qty</th><th class="num">U Price</th>
                        <th class="num">Tax%</th><th class="num">Disc%</th>
                    </tr>
                    </thead>
                    <tbody>
                    @php $existing = $invoice->lines ?? collect(); @endphp
                    @for ($i = 0; $i < max(3, $existing->count()); $i++)
                        @php $line = $existing[$i] ?? null; @endphp
                        <tr>
                            <td>
                                <select name="lines[{{ $i }}][medicine_id]">
                                    <option value="">—</option>
                                    @foreach ($medicines as $m)
                                        <option value="{{ $m->id }}" @selected(($line->medicine_id ?? null) == $m->id)>{{ $m->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <select name="lines[{{ $i }}][group_id]">
                                    <option value="">—</option>
                                    @foreach ($groups as $g)
                                        <option value="{{ $g->id }}" @selected(($line->group_id ?? null) == $g->id)>{{ $g->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <select name="lines[{{ $i }}][rack_id]">
                                    <option value="">—</option>
                                    @foreach ($racks as $r)
                                        <option value="{{ $r->id }}" @selected(($line->rack_id ?? null) == $r->id)>{{ $r->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td><input name="lines[{{ $i }}][batch]" value="{{ $line->batch ?? '' }}"></td>
                            <td><input type="number" step="0.01" name="lines[{{ $i }}][mrp]" value="{{ $line->mrp ?? '' }}"></td>
                            <td><input type="number" step="0.01" name="lines[{{ $i }}][qty]" value="{{ $line->qty ?? '' }}"></td>
                            <td><input type="number" step="0.01" name="lines[{{ $i }}][u_price]" value="{{ $line->u_price ?? '' }}"></td>
                            <td><input type="number" step="0.01" name="lines[{{ $i }}][tax_percent]" value="{{ $line->tax_percent ?? '12' }}"></td>
                            <td><input type="number" step="0.01" name="lines[{{ $i }}][discount_percent]" value="{{ $line->discount_percent ?? '0' }}"></td>
                        </tr>
                    @endfor
                    </tbody>
                </table>
            </div>
            <div class="form-actions" style="padding:1rem">
                <button class="btn-primary" type="submit">Save Invoice</button>
            </div>
        </div>
    </form>
</div>
@endsection
