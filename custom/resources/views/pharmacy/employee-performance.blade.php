@extends('layouts.pharmacy')

@section('title', 'Employee Performance')

@section('content')
<div class="list-page payment-book">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Employee Performance</h1>
            <p class="list-page-subtitle">Today’s posted invoices</p>
        </div>
        <a class="btn-ghost" href="{{ route('pharmacy.home') }}">Dashboard</a>
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Customer</th>
                    <th class="num">Total</th>
                    <th>Mode</th>
                    <th>Payment State</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($invoices as $inv)
                    <tr>
                        <td class="cell-strong">{{ $inv->invoice_number }}</td>
                        <td>{{ $inv->customer?->name }}</td>
                        <td class="num">₹ {{ number_format($inv->total, 2) }}</td>
                        <td>{{ ucfirst($inv->payment_mode) }}</td>
                        <td><span class="badge badge-{{ strtolower(str_replace(' ', '-', $inv->payment_state ?? 'draft')) }}">{{ $inv->payment_state }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-row">No posted invoices today.</td></tr>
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
