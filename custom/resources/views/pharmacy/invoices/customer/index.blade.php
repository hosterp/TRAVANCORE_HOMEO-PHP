@extends('layouts.pharmacy')
@section('title', ucfirst($type).' Invoices')
@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="page-header">
<h1>{{ ucfirst($type) }} Invoices</h1>
<a class="btn-primary" href="{{ route('invoices.customer.create', ['type' => $type === 'customer' ? null : $type]) }}">Create</a>
</div>
<div class="panel">
<table class="data-table">
<thead><tr><th>Number</th><th>Customer</th><th>Date</th><th>Mode</th><th>Total</th><th>Balance</th><th>State</th><th></th></tr></thead>
<tbody>
@foreach($items as $item)
<tr>
<td>{{ $item->invoice_number ?: '#'.$item->id }}</td>
<td>{{ $item->customer?->name }}</td>
<td>{{ optional($item->invoice_date)->format('d-m-Y') }}</td>
<td>{{ $item->payment_mode }}</td>
<td class="num">{{ number_format($item->total,2) }}</td>
<td class="num">{{ number_format($item->balance,2) }}</td>
<td><span class="badge badge-{{ $item->state }}">{{ $item->state }}</span></td>
<td><a class="btn-sm btn-secondary" href="{{ route('invoices.customer.edit',$item) }}">Open</a></td>
</tr>
@endforeach
</tbody>
</table>
{{ $items->links() }}
</div>
@endsection
