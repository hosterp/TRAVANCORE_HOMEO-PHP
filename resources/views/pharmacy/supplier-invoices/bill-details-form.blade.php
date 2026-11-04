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
    $companyLabel = $companies->isNotEmpty() ? $companies->implode(', ') : '—';
    $totalBox = $invoice->lines->sum(fn ($line) => (float) ($line->received_qty ?: $line->qty ?: 0));
    $state = strtolower((string) ($invoice->state ?? 'draft'));
    $badgeLabel = match ($state) {
        'paid' => 'Paid',
        'posted' => 'Open',
        'cancelled' => 'Cancelled',
        default => 'Draft',
    };
@endphp
<div class="odoo-form-page si-bill-details-form-page">
    <div class="odoo-control-panel">
        <div class="odoo-cp-left">
            <span class="odoo-status-badge odoo-status-{{ $state }}">{{ $badgeLabel }}</span>
            <nav class="odoo-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('supplier-invoices.bill-details') }}">Supplier Bill Details</a>
                <span class="odoo-bc-sep">/</span>
                <span class="odoo-bc-current">{{ $invoiceNo }}</span>
            </nav>
        </div>
        <div class="odoo-cp-right">
            @if (($total ?? 0) > 0)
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
            @if ($state !== 'cancelled')
                <a class="btn-primary btn-sm" href="{{ route('supplier-invoices.edit', $invoice) }}">Open Invoice</a>
            @endif
        </div>
    </div>

    <div class="odoo-form-sheet-wrap">
        <div class="odoo-form-sheet si-bill-details-sheet">
            <div class="odoo-form-group-grid odoo-form-group-grid-2 si-bill-details-grid">
                <div class="odoo-form-group odoo-inline-field">
                    <span class="odoo-field-label">Invoice Date</span>
                    <span class="odoo-field-value">{{ optional($invoice->invoice_date)->format('d/m/Y') ?: '—' }}</span>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <span class="odoo-field-label">Company</span>
                    <span class="odoo-field-value">{{ $companyLabel }}</span>
                </div>

                <div class="odoo-form-group odoo-inline-field">
                    <span class="odoo-field-label">Invoice No</span>
                    <span class="odoo-field-value">{{ $invoiceNo }}</span>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <span class="odoo-field-label">Delivery Date</span>
                    <span class="odoo-field-value">{{ optional($invoice->delivery_date)->format('d/m/Y') ?: '—' }}</span>
                </div>

                <div class="odoo-form-group odoo-inline-field">
                    <span class="odoo-field-label">Supplier</span>
                    <span class="odoo-field-value">{{ $invoice->supplier?->name ?: '—' }}</span>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <span class="odoo-field-label">Total Box</span>
                    <span class="odoo-field-value">{{ rtrim(rtrim(number_format($totalBox, 2, '.', ''), '0'), '.') }}</span>
                </div>

                <div class="odoo-form-group odoo-inline-field si-bill-details-remarks">
                    <span class="odoo-field-label">Remarks</span>
                    <span class="odoo-field-value">{{ $invoice->remarks ?: '—' }}</span>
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
                                <th>Packing</th>
                                <th>Company</th>
                                <th>Batch</th>
                                <th class="num">Qty</th>
                                <th class="num">Mrp</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse ($invoice->lines as $line)
                                <tr>
                                    <td class="cell-strong">{{ $line->displayMedicineName() ?: '—' }}</td>
                                    <td>{{ $line->displayPotencyName() ?: '—' }}</td>
                                    <td>{{ $line->displayPackingName() ?: '—' }}</td>
                                    <td>{{ $line->displayCompanyName() ?: '—' }}</td>
                                    <td>{{ $line->batch ?: '—' }}</td>
                                    <td class="num">{{ number_format((float) ($line->received_qty ?: $line->qty ?: 0), 2) }}</td>
                                    <td class="num">{{ number_format((float) ($line->mrp ?? 0), 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="empty-row">No product lines on this bill.</td>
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
        </div>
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
        font-size: 0.78rem;
        font-weight: 800;
        text-transform: none;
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
