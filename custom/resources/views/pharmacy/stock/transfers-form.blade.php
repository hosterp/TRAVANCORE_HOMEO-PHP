@extends('layouts.pharmacy')
@section('title','Create Stock Transfer')
@section('content')
<div class="page-header"><h1>Create Stock Transfer</h1></div>
<div class="panel">
<form method="post" action="{{ route('stock.transfers.store') }}">
@csrf
<div class="form-grid">
<label>Date <input type="date" name="date" value="{{ old('date',$transfer->date?->format('Y-m-d')) }}"></label>
<label>Source Rack
<select name="from_rack_id" required>
<option value="">—</option>
@foreach($racks as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
</select></label>
<label>Destination Rack
<select name="to_rack_id" required>
<option value="">—</option>
@foreach($racks as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
</select></label>
<label>Note <input type="text" name="note"></label>
</div>
<table class="data-table" style="margin-top:1rem">
<thead><tr><th>Select stock</th><th>Transfer Qty</th></tr></thead>
<tbody>
@foreach($stocks as $i => $stock)
<tr>
<td>
<label><input type="checkbox" name="lines[{{ $i }}][entry_stock_id]" value="{{ $stock->id }}">
{{ $stock->medicine?->name }} / {{ $stock->batch }} / {{ $stock->rack?->name }} (avail {{ $stock->availableQty() }})
</label>
</td>
<td><input type="number" step="0.01" name="lines[{{ $i }}][transfer_qty]" value="1"></td>
</tr>
@endforeach
</tbody>
</table>
<div class="form-actions">
<button class="btn-secondary" type="submit">Save Draft</button>
<button class="btn-primary" name="confirm" value="1" type="submit">Confirm Transfer</button>
</div>
</form>
</div>
@endsection
