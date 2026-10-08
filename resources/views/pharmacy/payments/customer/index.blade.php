@extends('layouts.pharmacy')
@section('title','Customer Payments')
@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="page-header"><h1>Customer Payments</h1><a class="btn-primary" href="{{ route('payments.customer.create') }}">Create</a></div>
<div class="panel">
<table class="data-table">
<thead><tr><th>Name</th><th>Customer</th><th>Date</th><th>Amount</th><th>Mode</th><th>State</th><th></th></tr></thead>
<tbody>
@foreach($items as $item)
<tr>
<td>{{ $item->name }}</td>
<td>{{ $item->customer?->name }}</td>
<td>{{ optional($item->date)->format('d-m-Y') }}</td>
<td class="num">{{ number_format($item->received_amount,2) }}</td>
<td>{{ $item->payment_mode }}</td>
<td><span class="badge badge-{{ $item->state }}">{{ $item->state }}</span></td>
<td><a class="btn-sm btn-secondary" href="{{ route('payments.customer.edit',$item) }}">Open</a></td>
</tr>
@endforeach
</tbody>
</table>
{{ $items->links() }}
</div>
@endsection
