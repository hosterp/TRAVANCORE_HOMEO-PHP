@extends('layouts.pharmacy')

@section('title', 'Unpaid Dues')

@section('content')
<div class="list-page payment-book">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Unpaid Dues</h1>
            <p class="list-page-subtitle">Outstanding customer balances</p>
        </div>
        <div class="list-page-header-actions" style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap;">
            @include('pharmacy.partials.tree-export-actions', ['exportKey' => 'unpaid-dues'])
            <a class="btn-ghost" href="{{ route('pharmacy.home') }}"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</a>
        </div>
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th class="num">Balance</th>
                    <th class="num">Total</th>
                    <th>Payment State</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($invoices as $inv)
                    <tr>
                        <td class="cell-strong">{{ $inv->invoice_number }}</td>
                        <td>{{ $inv->customer?->name }}</td>
                        <td>{{ optional($inv->invoice_date)->format('d M Y') }}</td>
                        <td class="num">₹ {{ number_format($inv->balance, 2) }}</td>
                        <td class="num">₹ {{ number_format($inv->total, 2) }}</td>
                        <td><span class="badge badge-{{ strtolower(str_replace(' ', '-', $inv->payment_state ?? 'draft')) }}">{{ $inv->payment_state }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">No unpaid dues.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($invoices, 'links') && $invoices->hasPages())
            <div class="list-pagination">{{ $invoices->links() }}</div>
        @endif
    </div>
</div>
@endsection
