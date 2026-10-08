@extends('layouts.pharmacy')
@section('title','Supplier Invoice')
@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-error"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
<div class="page-header"><h1>Supplier Invoice</h1></div>
<div class="panel">
<form method="post" action="{{ $invoice->exists ? route('supplier-invoices.update',$invoice) : route('supplier-invoices.store') }}">
@csrf
@if($invoice->exists) @method('PUT') @endif
<div class="form-grid">
<label>Supplier
<select name="pharmacy_supplier_id" required>
<option value="">—</option>
@foreach($suppliers as $s)
<option value="{{ $s->id }}" @selected(old('pharmacy_supplier_id',$invoice->pharmacy_supplier_id)==$s->id)>{{ $s->name }}</option>
@endforeach
</select></label>
<label>Supplier Invoice No <input name="supplier_invoice_no" value="{{ old('supplier_invoice_no',$invoice->supplier_invoice_no) }}"></label>
<label>Invoice Date <input type="date" name="invoice_date" value="{{ old('invoice_date', optional($invoice->invoice_date)->format('Y-m-d')) }}"></label>
<label>Delivery Date <input type="date" name="delivery_date" value="{{ old('delivery_date', optional($invoice->delivery_date)->format('Y-m-d')) }}"></label>
<label>Bill Discount <input type="number" step="0.01" name="bill_discount" value="{{ old('bill_discount',$invoice->bill_discount) }}"></label>
</div>
<table class="data-table" style="margin-top:1rem" id="si-lines">
<thead><tr><th>Medicine</th><th>Potency</th><th>Pack</th><th>Group</th><th>Rack</th><th>Batch</th><th>MRP</th><th>Qty</th><th>U.Price</th><th>Tax%</th><th>Dis%</th></tr></thead>
<tbody>
@php $lines = old('lines', $invoice->lines->toArray() ?: [[]]); @endphp
@foreach($lines as $i => $line)
<tr>
<td><select name="lines[{{ $i }}][medicine_id]"><option value="">—</option>@foreach($medicines as $m)<option value="{{ $m->id }}" @selected(($line['medicine_id']??null)==$m->id)>{{ $m->name }}</option>@endforeach</select></td>
<td><select name="lines[{{ $i }}][potency_id]"><option value="">—</option>@foreach($potencies as $p)<option value="{{ $p->id }}" @selected(($line['potency_id']??null)==$p->id)>{{ $p->name }}</option>@endforeach</select></td>
<td><select name="lines[{{ $i }}][packing_id]"><option value="">—</option>@foreach($packings as $p)<option value="{{ $p->id }}" @selected(($line['packing_id']??null)==$p->id)>{{ $p->name }}</option>@endforeach</select></td>
<td><select name="lines[{{ $i }}][group_id]"><option value="">—</option>@foreach($groups as $g)<option value="{{ $g->id }}" @selected(($line['group_id']??null)==$g->id)>{{ $g->name }}</option>@endforeach</select></td>
<td><select name="lines[{{ $i }}][rack_id]"><option value="">—</option>@foreach($racks as $r)<option value="{{ $r->id }}" @selected(($line['rack_id']??null)==$r->id)>{{ $r->name }}</option>@endforeach</select></td>
<td><input name="lines[{{ $i }}][batch]" value="{{ $line['batch']??'' }}"></td>
<td><input name="lines[{{ $i }}][mrp]" value="{{ $line['mrp']??0 }}"></td>
<td><input name="lines[{{ $i }}][qty]" value="{{ $line['qty']??0 }}"></td>
<td><input name="lines[{{ $i }}][u_price]" value="{{ $line['u_price']??0 }}"></td>
<td><input name="lines[{{ $i }}][tax_percent]" value="{{ $line['tax_percent']??12 }}"></td>
<td><input name="lines[{{ $i }}][discount_percent]" value="{{ $line['discount_percent']??0 }}"></td>
</tr>
@endforeach
@for($pad=count($lines); $pad<7; $pad++)
<tr class="empty-pad"><td colspan="11" style="height:2rem;background:#f8fafc"></td></tr>
@endfor
</tbody>
</table>
<div class="invoice-footer">
<div>Subtotal<br><strong>{{ number_format($invoice->subtotal,2) }}</strong></div>
<div>Tax<br><strong>{{ number_format($invoice->tax,2) }}</strong></div>
<div class="total-box">Total (rounded)<br>₹ {{ number_format($invoice->total,2) }}</div>
</div>
<div class="form-actions">
<button class="btn-primary" type="submit">Save</button>
</div>
</form>
@if($invoice->exists)
<form method="post" action="{{ route('supplier-invoices.group-discount',$invoice) }}" class="panel" style="margin-top:1rem">
@csrf
<div class="form-grid">
<label>Group Discount
<select name="group_id">@foreach($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</select>
</label>
<label>Discount % <input type="number" step="0.01" name="discount_percent" value="10"></label>
</div>
<button class="btn-secondary" type="submit">Apply Discount</button>
</form>
<form method="post" action="{{ route('supplier-invoices.pay',$invoice) }}" style="margin-top:.5rem">@csrf<button class="btn-primary" type="submit">Pay (create stock)</button></form>
@foreach($invoice->lines as $line)
<a class="btn-sm btn-secondary" href="{{ route('supplier-invoices.qr',[$invoice,$line->id]) }}">Download QR #{{ $line->id }}</a>
@endforeach
@endif
</div>
@endsection
