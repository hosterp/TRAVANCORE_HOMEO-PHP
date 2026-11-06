@extends('layouts.pharmacy')

@section('title', 'Supplier Bill Details')

@section('content')
@php
    $invoiceNo = $invoice->supplier_invoice_no ?: $invoice->displayNumber();
    $companies = $invoice->lines
        ->map(fn ($line) => $line->displayCompanyName())
        ->filter()
        ->unique()
        ->values();
    $companyLabel = $companies->isNotEmpty() ? $companies->implode(', ') : '';
    $totalBox = $invoice->lines->sum(fn ($line) => (float) ($line->received_qty ?: $line->qty ?: 0));
    $state = strtolower((string) ($invoice->state ?? 'draft'));
    $badgeLabel = match ($state) {
        'paid' => 'Paid',
        'posted' => 'Open',
        'cancelled' => 'Cancelled',
        default => 'Draft',
    };
    $canEditHeader = $state === 'draft';
    $isNew = (bool) ($isNew ?? false);
    $suppliers = $suppliers ?? collect();
@endphp
<div class="odoo-form-page si-bill-details-form-page">
    <div class="odoo-control-panel">
        <div class="odoo-cp-left">
            <span class="odoo-status-badge odoo-status-{{ $state }}">{{ $badgeLabel }}</span>
            <nav class="odoo-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('supplier-invoices.bill-details') }}">Supplier Bill Details</a>
                <span class="odoo-bc-sep">/</span>
                <span class="odoo-bc-current">{{ $isNew ? 'New' : $invoiceNo }}</span>
            </nav>
        </div>
        <div class="odoo-cp-right">
            @if (($total ?? 0) > 0 && ! $isNew)
                <span class="odoo-pager-count">{{ $position }} / {{ $total }}</span>
                <div class="odoo-pager">
                    @if ($prevId)
                        <a class="odoo-pager-btn" href="{{ route('supplier-invoices.bill-details.show', $prevId) }}" title="Previous">‹</a>
                    @else
                        <span class="odoo-pager-btn is-disabled">‹</span>
                    @endif
                    @if ($nextId)
                        <a class="odoo-pager-btn" href="{{ route('supplier-invoices.bill-details.show', $nextId) }}" title="Next">›</a>
                    @else
                        <span class="odoo-pager-btn is-disabled">›</span>
                    @endif
                </div>
            @endif
            <a class="btn-ghost btn-sm" href="{{ route('supplier-invoices.bill-details') }}">Back</a>
            @if ($canEditHeader)
                <button type="submit" class="btn-primary btn-sm" form="si-bill-details-form">Save</button>
            @endif
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success" style="max-width:1100px;margin:0 auto 0.75rem">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" style="max-width:1100px;margin:0 auto 0.75rem">
            <ul style="margin:0;padding-left:1.1rem">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="odoo-form-sheet-wrap">
        <form
            method="post"
            action="{{ route('supplier-invoices.bill-details.update', $invoice) }}"
            id="si-bill-details-form"
            class="odoo-form-sheet si-bill-details-sheet"
        >
            @csrf
            @method('PUT')

            <div class="odoo-form-group-grid odoo-form-group-grid-2 si-bill-details-grid">
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="bd-invoice-date">Invoice Date</label>
                    @if ($canEditHeader)
                        <input
                            id="bd-invoice-date"
                            type="date"
                            name="invoice_date"
                            class="odoo-field-input"
                            value="{{ old('invoice_date', optional($invoice->invoice_date)->toDateString()) }}"
                        >
                    @else
                        <span class="odoo-field-value">{{ optional($invoice->invoice_date)->format('d/m/Y') ?: '—' }}</span>
                    @endif
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <span class="odoo-field-label">Company</span>
                    <span class="odoo-field-value">{{ $companyLabel !== '' ? $companyLabel : '—' }}</span>
                </div>

                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="bd-invoice-no">Invoice No</label>
                    @if ($canEditHeader)
                        <input
                            id="bd-invoice-no"
                            type="text"
                            name="supplier_invoice_no"
                            class="odoo-field-input {{ $errors->has('supplier_invoice_no') ? 'is-required-error' : '' }}"
                            value="{{ old('supplier_invoice_no', $invoice->supplier_invoice_no) }}"
                            required
                            autocomplete="off"
                        >
                    @else
                        <span class="odoo-field-value">{{ $invoiceNo }}</span>
                    @endif
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="bd-delivery-date">Delivery Date</label>
                    @if ($canEditHeader)
                        <input
                            id="bd-delivery-date"
                            type="date"
                            name="delivery_date"
                            class="odoo-field-input"
                            value="{{ old('delivery_date', optional($invoice->delivery_date)->toDateString()) }}"
                        >
                    @else
                        <span class="odoo-field-value">{{ optional($invoice->delivery_date)->format('d/m/Y') ?: '—' }}</span>
                    @endif
                </div>

                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="bd-supplier">Supplier</label>
                    @if ($canEditHeader)
                        <select id="bd-supplier" name="pharmacy_supplier_id" class="odoo-field-input" required>
                            <option value="">—</option>
                            @foreach ($suppliers as $supplier)
                                <option
                                    value="{{ $supplier->id }}"
                                    @selected((string) old('pharmacy_supplier_id', $invoice->pharmacy_supplier_id) === (string) $supplier->id)
                                >{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    @else
                        <span class="odoo-field-value">{{ $invoice->supplier?->name ?: '—' }}</span>
                    @endif
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <span class="odoo-field-label">Total Box</span>
                    <span class="odoo-field-value">{{ rtrim(rtrim(number_format($totalBox, 2, '.', ''), '0'), '.') ?: '0' }}</span>
                </div>

                <div class="odoo-form-group odoo-inline-field si-bill-details-remarks">
                    <label class="odoo-field-label" for="bd-remarks">Remarks</label>
                    @if ($canEditHeader)
                        <textarea id="bd-remarks" name="remarks" class="odoo-field-input" rows="2">{{ old('remarks', $invoice->remarks) }}</textarea>
                    @else
                        <span class="odoo-field-value">{{ $invoice->remarks ?: '—' }}</span>
                    @endif
                </div>
            </div>

            <div class="odoo-notebook si-bill-details-notebook">
                <div class="odoo-notebook-headers" role="tablist">
                    <button type="button" class="odoo-notebook-tab is-active" role="tab" aria-selected="true">Invoice Lines</button>
                </div>
                <div class="odoo-notebook-content is-active">
                    <div class="table-scroll">
                        <table class="pro-table si-bill-details-lines">
                            <thead>
                            <tr>
                                <th>Product</th>
                                <th>Potency</th>
                                <th>Company</th>
                                <th>Packing</th>
                                <th>Group</th>
                                <th>HSN</th>
                                <th>Batch</th>
                                <th>MFD</th>
                                <th>EXP</th>
                                <th class="num">MRP</th>
                                <th class="num">Ordered Qty</th>
                                <th class="num">Received Qty</th>
                                <th class="num">Free Qty</th>
                                <th class="num">Disc%</th>
                                <th class="num">Unit Price</th>
                                <th class="num">Tax%</th>
                                <th class="num">Tax Amt</th>
                                <th class="num">Total</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse ($invoice->lines as $line)
                                <tr>
                                    <td class="cell-strong">{{ $line->displayMedicineName() ?: '—' }}</td>
                                    <td>{{ $line->displayPotencyName() ?: '—' }}</td>
                                    <td>{{ $line->displayCompanyName() ?: '—' }}</td>
                                    <td>{{ $line->displayPackingName() ?: '—' }}</td>
                                    <td>{{ $line->displayGroupName() ?: '—' }}</td>
                                    <td>{{ $line->hsn ?: '—' }}</td>
                                    <td>{{ $line->batch ?: '—' }}</td>
                                    <td>{{ $line->mfd ?: '—' }}</td>
                                    <td>{{ $line->exp ? (is_object($line->exp) ? $line->exp->format('d/m/Y') : $line->exp) : '—' }}</td>
                                    <td class="num">{{ number_format((float) ($line->mrp ?? 0), 2) }}</td>
                                    <td class="num">{{ number_format((float) ($line->ordered_qty ?? 0), 2) }}</td>
                                    <td class="num">{{ number_format((float) ($line->received_qty ?: $line->qty ?: 0), 2) }}</td>
                                    <td class="num">{{ number_format((float) ($line->free_qty ?? 0), 2) }}</td>
                                    <td class="num">{{ number_format((float) ($line->discount_percent ?? 0), 2) }}</td>
                                    <td class="num">{{ number_format((float) ($line->u_price ?? 0), 2) }}</td>
                                    <td class="num">{{ number_format((float) ($line->tax_percent ?? 0), 2) }}</td>
                                    <td class="num">{{ number_format((float) ($line->tax_amt ?? 0), 2) }}</td>
                                    <td class="num">{{ number_format((float) ($line->grand_total ?? 0), 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="18" class="empty-row">No product lines on this bill.</td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($state !== 'cancelled')
                        <a class="cci-add-line" href="{{ route('supplier-invoices.edit', $invoice) }}">Add a line</a>
                    @endif
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('styles')
<style>
    .si-bill-details-form-page {
        max-width: 1100px;
        margin: 0 auto;
    }
    .si-bill-details-sheet {
        min-height: 22rem;
    }
    .si-bill-details-grid {
        max-width: none;
        gap: 1rem 2.5rem;
        align-items: start;
    }
    .si-bill-details-grid .odoo-inline-field {
        grid-template-columns: 120px 1fr;
        align-items: start;
    }
    .si-bill-details-grid .odoo-field-value {
        color: #0f172a;
        font-size: 0.95rem;
        font-weight: 500;
        word-break: break-word;
    }
    .si-bill-details-grid .odoo-field-input {
        width: 100%;
        border: 0;
        border-bottom: 1px solid #cbd5e1;
        border-radius: 0;
        background: transparent;
        padding: 0.15rem 0;
        font: inherit;
        color: #0f172a;
    }
    .si-bill-details-grid .odoo-field-input:focus {
        outline: none;
        border-bottom-color: #714b67;
    }
    .si-bill-details-grid .odoo-field-input.is-required-error {
        border-bottom-color: #dc2626;
    }
    .si-bill-details-remarks {
        grid-column: 1;
    }
    .si-bill-details-notebook {
        margin-top: 1.5rem;
    }
    .si-bill-details-notebook .odoo-notebook-headers {
        display: flex;
        gap: 0.25rem;
        border-bottom: 1px solid #dee2e6;
        margin-bottom: 0.75rem;
    }
    .si-bill-details-notebook .odoo-notebook-tab {
        appearance: none;
        border: 0;
        background: transparent;
        padding: 0.45rem 0.85rem;
        font: inherit;
        font-weight: 700;
        color: #714b67;
        border-bottom: 2px solid #714b67;
        cursor: default;
    }
    .si-bill-details-lines thead th {
        background: #38bdf8;
        color: #fff;
        border-bottom-color: #0ea5e9;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: none;
        white-space: nowrap;
    }
    .si-bill-details-form-page .cci-add-line {
        display: inline-flex;
        margin-top: 0.55rem;
        text-decoration: none;
    }
    .odoo-status-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.2rem 0.55rem;
        border-radius: 4px;
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.02em;
        background: #714b67;
        color: #fff;
    }
    .odoo-status-paid { background: #16a34a; }
    .odoo-status-posted { background: #2563eb; }
    .odoo-status-cancelled { background: #dc2626; }
    .odoo-status-draft { background: #714b67; }
</style>
@endpush
