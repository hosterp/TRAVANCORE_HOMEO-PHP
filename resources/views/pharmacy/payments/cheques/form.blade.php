@extends('layouts.pharmacy')
@section('title','Create Cheque')
@section('content')
<div class="page-header"><h1>Cheque Entry</h1></div>
<div class="panel">
<form method="post" action="{{ route('payments.cheques.store') }}">
@csrf
<div class="form-grid">
<label>Customer
<select name="pharmacy_customer_id" required>
@foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
</select></label>
<label>Cheque No <input name="cheque_no" required></label>
<label>Amount <input type="number" step="0.01" name="cheque_amount" required></label>
<label>Cheque Date <input type="date" name="cheque_date" value="{{ old('cheque_date',$cheque->cheque_date?->format('Y-m-d')) }}"></label>
<label>Deposit Date <input type="date" name="deposit_date" value="{{ now()->toDateString() }}"></label>
<label>Bank
<select name="bank_detail_id"><option value="">—</option>
@foreach($banks as $b)<option value="{{ $b->id }}">{{ $b->bank_name }}</option>@endforeach
</select></label>
<label>Branch <input name="branch"></label>
<label>IFSC <input name="ifsc"></label>
</div>
<button class="btn-primary" type="submit">Save</button>
</form>
</div>
@endsection
