@extends('layouts.pharmacy')

@section('title', 'Supplier Bill Details')

@section('content')
@php
    $invoiceNo = $invoice->supplier_invoice_no ?: $invoice->displayNumber();
    $lineCompanies = $invoice->lines
        ->map(fn ($line) => $line->displayCompanyName())
        ->filter()
        ->unique()
        ->values();
    $companyLabel = $lineCompanies->isNotEmpty() ? $lineCompanies->implode(', ') : '';
    $companies = $companies ?? collect();
    $selectedCompanyId = (string) old('pharmacy_company_id', $invoice->lines->first()?->company_id);
    $totalBox = $invoice->lines->sum(fn ($line) => (float) ($line->received_qty ?: $line->qty ?: 0));
    $totalBoxValue = rtrim(rtrim(number_format($totalBox, 2, '.', ''), '0'), '.') ?: '0';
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
                    <label class="odoo-field-label" for="bd-company-search">Company</label>
                    @if ($canEditHeader)
                        <div class="invoice-master-combobox" data-list-all-on-focus="1" data-options-url="{{ route('masters.options', ['type' => 'companies']) }}" data-create-url="{{ route('masters.companies.quick-store') }}" data-edit-url="{{ route('masters.companies.quick-update', ['company' => '__ID__']) }}" style="width:100%">
                            <select name="company_id" id="bd-company" class="invoice-master-select-sr" tabindex="-1" aria-hidden="true">
                                <option value="">—</option>
                                @foreach ($companies as $company)
                                    <option value="{{ $company->id }}" @selected((string) old('company_id', $invoice->company_id) === (string) $company->id)>{{ $company->name }}</option>
                                @endforeach
                            </select>
                            <input
                                type="text"
                                id="bd-company-search"
                                class="js-master-combobox-search odoo-field-input"
                                value="{{ old('company_name', $invoice->company?->name ?? '') }}"
                                autocomplete="off"
                                aria-autocomplete="list"
                                aria-expanded="false"
                            >
                            <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
                        </div>
                    @else
                        <span class="odoo-field-value">{{ $invoice->company?->name ?: ($companyLabel !== '' ? $companyLabel : '—') }}</span>
                    @endif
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
                    <label class="odoo-field-label" for="bd-supplier-search">Supplier</label>
                    @if ($canEditHeader)
                        <div class="invoice-master-combobox" data-list-all-on-focus="1" data-create-url="{{ route('masters.suppliers.quick-store') }}" style="width:100%">
                            <select name="pharmacy_supplier_id" id="bd-supplier" class="invoice-master-select-sr" required tabindex="-1" aria-hidden="true">
                                <option value="">—</option>
                                @foreach ($suppliers as $supplier)
                                    <option
                                        value="{{ $supplier->id }}"
                                        data-address="{{ $supplier->address ?? '' }}"
                                        @selected((string) old('pharmacy_supplier_id', $invoice->pharmacy_supplier_id) === (string) $supplier->id)
                                    >{{ $supplier->name }}</option>
                                @endforeach
                            </select>
                            <input
                                type="text"
                                id="bd-supplier-search"
                                class="js-master-combobox-search odoo-field-input"
                                value="{{ old('supplier_name', $invoice->supplier?->name ?? '') }}"
                                autocomplete="off"
                                aria-autocomplete="list"
                                aria-expanded="false"
                            >
                            <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
                        </div>
                    @else
                        <span class="odoo-field-value">{{ $invoice->supplier?->name ?: '—' }}</span>
                    @endif
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="bd-total-box">Total Box</label>
                    @if ($canEditHeader)
                        <input
                            id="bd-total-box"
                            type="number"
                            name="total_box"
                            class="odoo-field-input"
                            value="{{ old('total_box', $invoice->total_box) }}"
                            min="0"
                            step="1"
                        >
                    @else
                        <span class="odoo-field-value">{{ $invoice->total_box ?? (rtrim(rtrim(number_format($totalBox, 2, '.', ''), '0'), '.') ?: '0') }}</span>
                    @endif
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

        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/pharmacy/invoice-master-combobox.js') }}?v={{ @filemtime(public_path('js/pharmacy/invoice-master-combobox.js')) ?: time() }}"></script>
<script>
(function () {
    if (window.PharmacyInvoiceMasterCombobox) {
        // Keep the suggestions list inside the combobox wrap so the SVG-field
        // layout on the bill-details form positions the dropdown correctly.
        window.PharmacyInvoiceMasterCombobox.bindAll(document, true);
    }
})();
</script>
@endpush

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
    .si-bill-details-form-page .si-bill-details-combobox {
        position: relative;
        width: 100%;
        min-width: 0;
    }
    /* Company typeahead reads like the other underlined header fields. */
    .si-bill-details-form-page .si-bill-details-combobox .js-master-combobox-search {
        width: 100%;
        min-width: 0;
        border: 0;
        border-bottom: 1px solid #cbd5e1;
        border-radius: 0;
        background: transparent;
        padding: 0.15rem 0;
        font: inherit;
        font-size: 0.95rem;
        color: #0f172a;
    }
    .si-bill-details-form-page .si-bill-details-combobox .js-master-combobox-search:focus {
        outline: none;
        border-bottom-color: #714b67;
        background: transparent;
        box-shadow: none;
    }
    .si-bill-details-form-page .si-bill-details-combobox .js-master-combobox-search::placeholder {
        color: #94a3b8;
        font-size: 0.9rem;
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

@push('scripts')
<script src="{{ asset('js/pharmacy/invoice-master-combobox.js') }}?v={{ @filemtime(public_path('js/pharmacy/invoice-master-combobox.js')) ?: time() }}"></script>
<script>
(function () {
    function bind() {
        var form = document.getElementById('si-bill-details-form');
        if (form && window.PharmacyInvoiceMasterCombobox) {
            window.PharmacyInvoiceMasterCombobox.bindAll(form);
            return true;
        }
        return false;
    }
    if (!bind()) {
        window.addEventListener('load', bind);
        setTimeout(bind, 100);
        setTimeout(bind, 500);
    }
})();
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('si-bill-details-form');
    if (form && window.PharmacyInvoiceMasterCombobox) {
        window.PharmacyInvoiceMasterCombobox.bindAll(form);
    }
});
</script>
@endpush
