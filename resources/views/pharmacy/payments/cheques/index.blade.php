@extends('layouts.pharmacy')
@section('title','Cheque Entry')
@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="page-header"><h1>Cheque Entry</h1><a class="btn-primary" href="{{ route('payments.cheques.create') }}">Create</a></div>
<div class="panel">
<table class="data-table">
<thead><tr><th>Cheque No</th><th>Customer</th><th>Amount</th><th>Cheque Date</th><th>Deposit</th><th>State</th><th></th></tr></thead>
<tbody>
@foreach($items as $item)
<tr>
<td>{{ $item->cheque_no }}</td>
<td>{{ $item->customer?->name }}</td>
<td class="num">{{ number_format($item->cheque_amount,2) }}</td>
<td>{{ optional($item->cheque_date)->format('d/m/Y') }}</td>
<td>{{ optional($item->deposit_date)->format('d/m/Y') }}</td>
<td><span class="badge badge-{{ $item->state }}">{{ $item->state }}</span></td>
<td>
@if($item->state==='draft')
<form style="display:inline" method="post" action="{{ route('payments.cheques.post',$item) }}">@csrf<button class="btn-sm btn-secondary">Post</button></form>
@endif
@if(in_array($item->state,['posted','paid']))
<form style="display:inline" method="post" action="{{ route('payments.cheques.clear',$item) }}">@csrf<button class="btn-sm btn-primary">Clear</button></form>
@endif
</td>
</tr>
@endforeach
</tbody>
</table>
{{ $items->links() }}
</div>
@endsection
