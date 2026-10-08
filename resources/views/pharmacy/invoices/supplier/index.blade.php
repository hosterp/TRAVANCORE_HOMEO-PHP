@extends('layouts.pharmacy')
@section('title','Supplier Invoices')
@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="page-header"><h1>Supplier Invoices</h1><a class="btn-primary" href="{{ route('supplier-invoices.create') }}">Create</a></div>
<div class="panel">
<table class="data-table">
<thead><tr><th>Supplier Inv#</th><th>Supplier</th><th>Date</th><th>Total</th><th>State</th><th></th></tr></thead>
<tbody>
@foreach($items as $item)
<tr>
<td>{{ $item->supplier_invoice_no }}</td>
<td>{{ $item->supplier?->name }}</td>
<td>{{ optional($item->invoice_date)->format('d-m-Y') }}</td>
<td class="num">{{ number_format($item->total,2) }}</td>
<td><span class="badge badge-{{ $item->state }}">{{ $item->state }}</span></td>
<td><a class="btn-sm btn-secondary" href="{{ route('supplier-invoices.edit',$item) }}">Open</a></td>
</tr>
@endforeach
</tbody>
</table>
{{ $items->links() }}
</div>
@endsection
