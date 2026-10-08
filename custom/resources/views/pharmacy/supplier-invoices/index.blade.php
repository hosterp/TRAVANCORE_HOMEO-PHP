@extends('layouts.pharmacy')

@section('title', 'Supplier Invoices')

@section('content')
<div class="list-page invoice-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Supplier Invoices</h1>
            <p class="list-page-subtitle">Purchases · stock-in on pay</p>
        </div>
        <a class="btn-new" href="{{ route('supplier-invoices.create') }}"><i class="fa fa-plus"></i> New Invoice</a>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Invoice No</th>
                    <th>Supplier</th>
                    <th>Date</th>
                    <th class="num">Total</th>
                    <th>State</th>
                    <th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($invoices as $inv)
                    <tr>
                        <td class="cell-strong">{{ $inv->supplier_invoice_no ?? '#'.$inv->id }}</td>
                        <td>{{ $inv->supplier?->name }}</td>
                        <td>{{ optional($inv->invoice_date)->format('d M Y') }}</td>
                        <td class="num">₹ {{ number_format($inv->total, 2) }}</td>
                        <td><span class="badge badge-{{ strtolower($inv->state ?? 'draft') }}">{{ $inv->state }}</span></td>
                        <td class="actions-col"><a class="btn-ghost" href="{{ route('supplier-invoices.show', $inv) }}">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">No supplier invoices yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($invoices, 'hasPages') && $invoices->hasPages())
            <div class="list-pagination">{{ $invoices->links() }}</div>
        @endif
    </div>
</div>
@endsection
