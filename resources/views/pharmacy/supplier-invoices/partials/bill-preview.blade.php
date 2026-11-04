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
<div class="si-bill-preview odoo-form-sheet">
    <div class="si-bill-preview-badge-row">
        <span class="odoo-status-badge odoo-status-{{ $state }}">{{ $badgeLabel }}</span>
        <strong>{{ $invoiceNo }}</strong>
    </div>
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

        <div class="odoo-form-group odoo-inline-field">
            <span class="odoo-field-label">Remarks</span>
            <span class="odoo-field-value">{{ $invoice->remarks ?: '—' }}</span>
        </div>
    </div>
</div>
