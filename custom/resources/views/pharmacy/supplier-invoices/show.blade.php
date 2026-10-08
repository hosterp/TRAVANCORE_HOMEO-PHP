@extends('layouts.pharmacy')

@section('title', 'Supplier Invoice')

@section('content')
<div class="list-page invoice-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $invoice->supplier_invoice_no ?? 'Draft #'.$invoice->id }}</h1>
            <p class="list-page-subtitle">
                {{ $invoice->supplier?->name }}
                · {{ optional($invoice->invoice_date)->format('d M Y') }}
            </p>
        </div>
        <div class="header-actions">
            <span class="badge badge-{{ strtolower($invoice->state ?? 'draft') }} badge-lg">{{ $invoice->state }}</span>
            <a class="btn-ghost" href="{{ route('supplier-invoices.index') }}">Back</a>
            @if ($invoice->state === 'draft')
                <a class="btn-ghost" href="{{ route('supplier-invoices.edit', $invoice) }}">Edit</a>
                <form method="post" action="{{ route('supplier-invoices.post', $invoice) }}" style="display:inline">@csrf<button class="btn-primary" type="submit">Post</button></form>
            @endif
            @if (in_array($invoice->state, ['draft', 'posted'], true))
                <form method="post" action="{{ route('supplier-invoices.pay', $invoice) }}" style="display:inline">@csrf<button class="btn-primary" type="submit">Mark Paid</button></form>
            @endif
        </div>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="invoice-summary-cards">
        <div class="summary-card">
            <span class="summary-label">Subtotal</span>
            <strong>₹ {{ number_format($invoice->subtotal, 2) }}</strong>
        </div>
        <div class="summary-card">
            <span class="summary-label">Tax</span>
            <strong>₹ {{ number_format($invoice->tax, 2) }}</strong>
        </div>
        <div class="summary-card highlight">
            <span class="summary-label">Grand Total</span>
            <strong>₹ {{ number_format($invoice->total, 2) }}</strong>
        </div>
        <div class="summary-card">
            <span class="summary-label">Lines</span>
            <strong>{{ $invoice->lines->count() }}</strong>
        </div>
    </div>

    @if ($invoice->state === 'draft')
        <form method="post" action="{{ route('supplier-invoices.group-discount', $invoice) }}" class="toolbar">
            @csrf
            <label>Group
                <select name="group_id" required>
                    @foreach ($groups as $g)
                        <option value="{{ $g->id }}">{{ $g->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Discount % <input type="number" step="0.01" name="discount_percent" value="5" required></label>
            <button type="submit" class="btn-secondary">Apply Group Discount</button>
        </form>
    @endif

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Medicine</th><th>Batch</th>
                    <th class="num">Qty</th><th class="num">U Price</th><th class="num">Disc%</th>
                    <th class="num">Tax</th><th class="num">Grand</th><th class="actions-col">QR</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($invoice->lines as $line)
                    <tr>
                        <td class="cell-strong">{{ $line->medicine?->name }}</td>
                        <td>{{ $line->batch }}</td>
                        <td class="num">{{ number_format($line->qty, 2) }}</td>
                        <td class="num">{{ number_format($line->u_price, 2) }}</td>
                        <td class="num">{{ number_format($line->discount_percent, 2) }}</td>
                        <td class="num">{{ number_format($line->tax_amt, 2) }}</td>
                        <td class="num cell-strong">{{ number_format($line->grand_total, 2) }}</td>
                        <td class="actions-col"><a class="btn-ghost" href="{{ route('supplier-invoices.qr', [$invoice, $line->id]) }}">Download</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-row">No line items.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
