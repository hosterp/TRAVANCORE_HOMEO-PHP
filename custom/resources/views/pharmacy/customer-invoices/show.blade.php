@extends('layouts.pharmacy')

@section('title', $invoice->invoice_number ?? 'Invoice')

@section('content')
@php $prefix = $routePrefix ?? 'customer-invoices'; @endphp
<div class="list-page invoice-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $invoice->invoice_number ?? 'Draft #'.$invoice->id }}</h1>
            <p class="list-page-subtitle">
                {{ $invoice->customer?->name ?? 'Walk-in' }}
                · {{ strtoupper($invoice->gst_type) }}
                · {{ ucfirst($invoice->payment_mode) }}
                @if ($invoice->sequence_name) · {{ $invoice->sequence_name }} @endif
            </p>
        </div>
        <div class="header-actions">
            <span class="badge badge-{{ str_replace(' ', '-', strtolower($invoice->state ?? 'draft')) }} badge-lg">
                {{ $invoice->state }}
            </span>
            <a class="btn-ghost" href="{{ route($prefix.'.index') }}">Back</a>
        </div>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash flash-error">
            <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="invoice-summary-cards">
        <div class="summary-card">
            <span class="summary-label">Subtotal</span>
            <strong>₹ {{ number_format($invoice->subtotal, 2) }}</strong>
        </div>
        <div class="summary-card">
            <span class="summary-label">CGST / SGST</span>
            <strong>₹ {{ number_format($invoice->cgst, 2) }} / {{ number_format($invoice->sgst, 2) }}</strong>
        </div>
        <div class="summary-card highlight">
            <span class="summary-label">Grand Total</span>
            <strong>₹ {{ number_format($invoice->total, 2) }}</strong>
        </div>
        <div class="summary-card">
            <span class="summary-label">Balance</span>
            <strong>₹ {{ number_format($invoice->balance, 2) }}</strong>
        </div>
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Medicine</th>
                    <th>Batch</th>
                    <th class="num">MRP</th>
                    <th class="num">Qty</th>
                    <th class="num">Tax %</th>
                    <th class="num">Tax Amt</th>
                    <th class="num">Total</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($invoice->lines as $line)
                    <tr>
                        <td class="cell-strong">{{ $line->medicine?->name }}</td>
                        <td>{{ $line->batch }}</td>
                        <td class="num">{{ number_format($line->mrp, 2) }}</td>
                        <td class="num">{{ number_format($line->qty, 2) }}</td>
                        <td class="num">{{ number_format($line->tax_percent, 2) }}</td>
                        <td class="num">{{ number_format($line->tax_amt, 2) }}</td>
                        <td class="num cell-strong">{{ number_format($line->total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-row">No line items.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="invoice-actions-bar">
        @if ($invoice->state !== 'posted')
            <a class="btn-ghost" href="{{ route($prefix.'.edit', $invoice) }}">Edit</a>
            <form method="post" action="{{ route('customer-invoices.verify', $invoice) }}" class="inline-action">
                @csrf
                <div class="password-field password-field-inline">
                    <input type="password" name="password" placeholder="Staff password" required data-password-field="1">
                    <button type="button" class="password-toggle" aria-label="Show password" tabindex="-1"><i class="fa fa-eye"></i></button>
                </div>
                <button class="btn-primary" type="submit">Verify</button>
            </form>
            <form method="post" action="{{ route('customer-invoices.hold', $invoice) }}" class="inline-action">
                @csrf
                <div class="password-field password-field-inline">
                    <input type="password" name="password" placeholder="Password to hold" required data-password-field="1">
                    <button type="button" class="password-toggle" aria-label="Show password" tabindex="-1"><i class="fa fa-eye"></i></button>
                </div>
                <button class="btn-secondary" type="submit">Hold Bill</button>
            </form>
            <form method="post" action="{{ route('customer-invoices.post', $invoice) }}" class="inline-action">
                @csrf
                <button class="btn-primary" type="submit">Post</button>
            </form>
        @endif
        <a class="btn-secondary" href="{{ route('customer-invoices.print', $invoice) }}" target="_blank">Print</a>
    </div>
</div>
@endsection
