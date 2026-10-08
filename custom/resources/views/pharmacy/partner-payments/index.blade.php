@extends('layouts.pharmacy')

@section('title', 'Customer Payments')

@section('content')
<div class="list-page payment-book">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Customer Payments</h1>
            <p class="list-page-subtitle">FIFO allocation against credit bills</p>
        </div>
        <a class="btn-new" href="{{ route('partner-payments.create') }}"><i class="fa fa-plus"></i> New Payment</a>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    <form method="get" class="toolbar">
        <label>State
            <select name="state">
                <option value="">All</option>
                @foreach (['draft','confirmed','cancelled'] as $st)
                    <option value="{{ $st }}" @selected(($filters['state'] ?? '') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </label>
        <label>Customer
            <select name="pharmacy_customer_id">
                <option value="">All customers</option>
                @foreach ($customers as $c)
                    <option value="{{ $c->id }}" @selected(($filters['pharmacy_customer_id'] ?? '') == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="btn-primary">Filter</button>
    </form>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Ref</th><th>Date</th><th>Customer</th><th>Mode</th>
                    <th class="num">Amount</th><th>State</th><th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($payments as $p)
                    <tr>
                        <td class="cell-strong">{{ $p->name ?? '#'.$p->id }}</td>
                        <td>{{ optional($p->date)->format('d M Y') }}</td>
                        <td>{{ $p->customer?->name }}</td>
                        <td>{{ ucfirst($p->payment_mode) }}</td>
                        <td class="num">₹ {{ number_format($p->received_amount, 2) }}</td>
                        <td><span class="badge badge-{{ strtolower($p->state) }}">{{ $p->state }}</span></td>
                        <td class="actions-col"><a class="btn-ghost" href="{{ route('partner-payments.show', $p) }}">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-row">No payments recorded.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($payments, 'hasPages') && $payments->hasPages())
            <div class="list-pagination">{{ $payments->links() }}</div>
        @endif
    </div>
</div>
@endsection
