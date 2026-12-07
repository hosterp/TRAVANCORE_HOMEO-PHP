@extends('layouts.pharmacy')

@section('title', 'Supplier Invoice')

@section('content')
@php $invoiceState = strtolower((string) ($invoice->state ?? 'draft')); @endphp
<div class="list-page invoice-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $invoice->displayNumber() }}</h1>
            <p class="list-page-subtitle">
                {{ $invoice->supplier?->name }}
                · {{ optional($invoice->invoice_date)->format('d M Y') }}
                @if ($invoice->supplier_invoice_no)
                    · Inv {{ $invoice->supplier_invoice_no }}
                @endif
            </p>
        </div>
        <div class="header-actions">
            <span class="badge badge-{{ $invoiceState }} badge-lg">{{ $invoice->state }}</span>
            <a class="btn-primary" href="{{ route('supplier-invoices.create') }}" id="btn-new-invoice">New</a>
            <a class="btn-ghost" href="{{ route('supplier-invoices.index') }}">Back</a>
            <a class="btn-secondary" href="{{ route('supplier-invoices.print', $invoice) }}" target="_blank">Print Invoice (F10)</a>
            @if ($invoiceState !== 'cancelled')
                <a class="btn-primary" href="{{ route('supplier-invoices.edit', $invoice) }}">Edit</a>
            @endif
            @if ($invoiceState === 'draft')
                <form method="post" action="{{ route('supplier-invoices.post', $invoice) }}" style="display:inline">@csrf<button class="btn-secondary" type="submit">Post</button></form>
            @endif
            @if (in_array($invoiceState, ['draft', 'posted'], true))
                <button type="button" class="btn-primary js-open-pay-modal">Pay</button>
                <form method="post" action="{{ route('supplier-invoices.cancel', $invoice) }}" style="display:inline">@csrf<button class="btn-danger" type="submit">Cancel Invoice</button></form>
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
            <span class="summary-label">Discount Total</span>
            <strong>₹ {{ number_format($invoice->discount_total ?? 0, 2) }}</strong>
        </div>
        <div class="summary-card">
            <span class="summary-label">Tax</span>
            <strong>₹ {{ number_format($invoice->tax, 2) }}</strong>
        </div>
        <div class="summary-card highlight">
            <span class="summary-label">Total</span>
            <strong>₹ {{ number_format($invoice->total, 2) }}</strong>
            <input type="hidden" id="summary-total" value="{{ number_format((float) ($invoice->total ?? 0), 2, '.', '') }}">
        </div>
        <div class="summary-card">
            <span class="summary-label">Balance</span>
            <strong>₹ {{ number_format($invoice->balance ?? $invoice->total, 2) }}</strong>
            <input type="hidden" id="summary-balance" value="{{ number_format((float) ($invoice->balance ?? $invoice->total ?? 0), 2, '.', '') }}">
        </div>
    </div>

    @if ($invoiceState === 'draft')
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

    @if (filled($invoice->remarks))
        <div class="list-panel" style="margin-bottom: 1rem; padding: 0.85rem 1rem;">
            <div class="summary-label" style="margin-bottom: 0.35rem;">Remarks</div>
            <div>{{ $invoice->remarks }}</div>
        </div>
    @endif

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Product</th>
                    <th>Potency</th>
                    <th>Company</th>
                    <th>Batch</th>
                    <th>Pack</th>
                    <th>Group</th>
                    <th class="num">Ordered</th>
                    <th class="num">Received</th>
                    <th class="num">Free</th>
                    <th class="num">U Price</th>
                    <th class="num">Dis%</th>
                    <th class="num">Tax</th>
                    <th class="num">Total</th>
                    <th>Rack</th>
                    <th class="actions-col">QR</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($invoice->lines as $line)
                    <tr data-line-id="{{ $line->id }}" data-line-uid="{{ $line->line_uid }}" data-entry-stock-id="{{ $line->entry_stock_id ?? '' }}">
                        <td class="cell-strong">{{ $line->displayMedicineName() }}</td>
                        <td>{{ $line->displayPotencyName() }}</td>
                        <td>{{ $line->displayCompanyName() }}</td>
                        <td>{{ $line->batch }}</td>
                        <td>{{ $line->displayPackingName() }}</td>
                        <td>{{ $line->displayGroupName() }}</td>
                        <td class="num">{{ number_format($line->ordered_qty ?? 0, 2) }}</td>
                        <td class="num">{{ number_format($line->received_qty ?? $line->qty, 2) }}</td>
                        <td class="num">{{ number_format($line->free_qty ?? 0, 2) }}</td>
                        <td class="num">{{ number_format($line->u_price, 2) }}</td>
                        <td class="num">{{ number_format($line->discount_percent, 2) }}</td>
                        <td class="num">{{ number_format($line->tax_amt, 2) }}</td>
                        <td class="num cell-strong">{{ number_format($line->grand_total, 2) }}</td>
                        <td>{{ $line->displayRackName() }}</td>
                        <td class="actions-col">
                            <a class="btn-primary btn-sm" href="{{ route('supplier-invoices.qr', [$invoice, $line->id]) }}" target="_blank" rel="noopener" title="Generate QR for this product">QR</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="15" class="empty-row">No line items.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if (in_array($invoiceState, ['draft', 'posted'], true))
        @include('pharmacy.supplier-invoices.partials.pay-modal', ['invoice' => $invoice])
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('keydown', function (e) {
    if (e.key === 'F10') {
        e.preventDefault();
        window.open(@json(route('supplier-invoices.print', $invoice)), '_blank');
    }
});
</script>
@endpush

@include('pharmacy.partials.highlight-invoice-line')
