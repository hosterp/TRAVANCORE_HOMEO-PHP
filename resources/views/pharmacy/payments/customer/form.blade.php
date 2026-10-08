@extends('layouts.pharmacy')
@section('title','Customer Payment')
@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="page-header"><h1>Customer Payment (FIFO)</h1></div>
<div class="panel">
@if(!$payment->exists)
<form method="post" action="{{ route('payments.customer.store') }}">
@csrf
<div class="form-grid">
<label>Customer
<select name="pharmacy_customer_id" required>
<option value="">—</option>
@foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
</select></label>
<label>Date <input type="date" name="date" value="{{ old('date',$payment->date?->format('Y-m-d')) }}" required></label>
<label>Received Amount <input type="number" step="0.01" name="received_amount" required></label>
<label>Mode
<select name="payment_mode">
@foreach(['cash','upi','card','cheque'] as $m)<option value="{{ $m }}">{{ ucfirst($m) }}</option>@endforeach
</select></label>
<label>Responsible
<select name="responsible_person_id"><option value="">—</option>
@foreach($responsibles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
</select></label>
</div>
<button class="btn-primary" type="submit">Allocate Payment</button>
</form>
@else
<p><strong>{{ $payment->name }}</strong> — {{ $payment->customer?->name }} — ₹{{ number_format($payment->received_amount,2) }} ({{ $payment->state }})</p>
<table class="data-table">
<thead><tr><th>Invoice</th><th>Total</th><th>Due</th><th>Allocate</th><th>After</th></tr></thead>
<tbody>
@foreach($payment->lines as $line)
<tr>
<td>{{ $line->invoice_number }}</td>
<td class="num">{{ number_format($line->total,2) }}</td>
<td class="num">{{ number_format($line->balance_due,2) }}</td>
<td class="num">{{ number_format($line->amount_to_pay,2) }}</td>
<td class="num">{{ number_format($line->balance_after,2) }}</td>
</tr>
@endforeach
</tbody>
</table>
@if($payment->state==='draft')
<form method="post" action="{{ route('payments.customer.confirm',$payment) }}">@csrf<button class="btn-primary" type="submit">Confirm</button></form>
@endif
@endif
</div>
@endsection
