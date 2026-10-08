@extends('layouts.pharmacy')

@section('title', $payment->name)

@section('content')
<div class="list-page payment-book">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $payment->name }}</h1>
            <p class="list-page-subtitle">
                {{ $payment->customer?->name }}
                · {{ ucfirst($payment->payment_mode) }}
                · {{ optional($payment->date)->format('d M Y') }}
            </p>
        </div>
        <div class="header-actions">
            <span class="badge badge-{{ strtolower($payment->state) }} badge-lg">{{ $payment->state }}</span>
            <a class="btn-ghost" href="{{ route('partner-payments.index') }}">Back</a>
            @if ($payment->isDraft())
                <a class="btn-ghost" href="{{ route('partner-payments.edit', $payment) }}">Edit</a>
                <form method="post" action="{{ route('partner-payments.allocate', $payment) }}" style="display:inline">@csrf<button class="btn-secondary" type="submit">Allocate FIFO</button></form>
                <form method="post" action="{{ route('partner-payments.confirm', $payment) }}" style="display:inline">@csrf<button class="btn-primary" type="submit">Confirm</button></form>
            @endif
        </div>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    <div class="invoice-summary-cards">
        <div class="summary-card highlight">
            <span class="summary-label">Received</span>
            <strong>₹ {{ number_format($payment->received_amount, 2) }}</strong>
        </div>
        <div class="summary-card">
            <span class="summary-label">Customer</span>
            <strong style="font-size:1rem">{{ $payment->customer?->name ?? '—' }}</strong>
        </div>
        <div class="summary-card">
            <span class="summary-label">Mode</span>
            <strong style="font-size:1rem">{{ ucfirst($payment->payment_mode) }}</strong>
        </div>
        <div class="summary-card">
            <span class="summary-label">Lines</span>
            <strong>{{ $payment->lines->count() }}</strong>
        </div>
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Invoice</th>
                    <th class="num">Total</th>
                    <th class="num">Balance Due</th>
                    <th class="num">Amount to Pay</th>
                    <th class="num">Balance After</th>
                    <th>Selected</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($payment->lines as $line)
                    <tr>
                        <td class="cell-strong">{{ $line->invoice_number }}</td>
                        <td class="num">₹ {{ number_format($line->total, 2) }}</td>
                        <td class="num">₹ {{ number_format($line->balance_due, 2) }}</td>
                        <td class="num">₹ {{ number_format($line->amount_to_pay, 2) }}</td>
                        <td class="num">₹ {{ number_format($line->balance_after, 2) }}</td>
                        <td><span class="badge badge-{{ $line->selected ? 'true' : 'false' }}">{{ $line->selected ? 'Yes' : 'No' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">No unpaid credit invoices for this customer.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
