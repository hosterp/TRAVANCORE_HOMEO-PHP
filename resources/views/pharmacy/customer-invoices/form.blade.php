@extends('layouts.pharmacy')

@php
    $formRoutePrefix = $routePrefix ?? 'customer-invoices';
    // A bill can carry two type flags (a packing slip moved to holding keeps
    // both). The module route the user opened always wins over the extra flag.
    $isModuleRoutedForm = in_array($formRoutePrefix, ['holding-invoices', 'packing-slips', 'quotations', 'credit-notes', 'debit-notes', 'b2b-invoices'], true);
    $isHoldingForm = $formRoutePrefix === 'holding-invoices' || (! $isModuleRoutedForm && (bool) ($invoice->is_holding_invoice ?? false));
    $isPackingForm = $formRoutePrefix === 'packing-slips' || (! $isModuleRoutedForm && (bool) ($invoice->is_packing_invoice ?? false));
    $isCreditNoteForm = $formRoutePrefix === 'credit-notes' || (! $isModuleRoutedForm && (bool) ($invoice->is_credit_note ?? false));
    $isDebitNoteForm = $formRoutePrefix === 'debit-notes' || (! $isModuleRoutedForm && (bool) ($invoice->is_debit_note ?? false));
    $isQuotationForm = $formRoutePrefix === 'quotations' || (! $isModuleRoutedForm && (bool) ($invoice->is_quotation_invoice ?? false));
    $isB2bForm = $formRoutePrefix === 'b2b-invoices' || (! $isModuleRoutedForm && (bool) ($invoice->is_b2b_invoice ?? false));
    $isReturnNoteForm = $isCreditNoteForm || $isDebitNoteForm;
@endphp
@section('title', $isQuotationForm ? 'Quotation' : ($isDebitNoteForm ? 'Debit Note' : ($isCreditNoteForm ? 'Credit Note' : ($isPackingForm ? 'Packing Slip' : ($isHoldingForm ? 'Holding Invoice' : ($isB2bForm ? 'B2B Tax Invoice' : 'Invoice Form'))))))

@push('styles')
{{-- Earliest F12 capture (head): block DevTools when the browser allows; do not stop page handlers. --}}
<script>
(function setupEarlyInvoiceF12Capture() {
    function isF12(e) {
        return e.key === 'F12' || e.code === 'F12' || e.keyCode === 123;
    }
    function onF12(e) {
        if (!isF12(e)) {
            return;
        }
        e.preventDefault();
    }
    window.addEventListener('keydown', onF12, true);
    window.addEventListener('keyup', onF12, true);
})();
</script>
<style>
    .pharmacy-main:has(.invoice-form-page) {
        max-width: none !important;
        width: 100% !important;
        padding: 0.75rem 1.1rem 1.5rem !important;
        box-sizing: border-box !important;
        background:
            url("{{ asset('images/supplier-invoice/leaves.svg') }}") right -20px top -10px / 340px no-repeat,
            url("{{ asset('images/supplier-invoice/leaves.svg') }}") left -50px bottom -30px / 300px no-repeat,
            linear-gradient(180deg, #f7fbf8 0%, #f3f6f4 100%) !important;
    }
    .invoice-form-page {
        background:
            url("{{ asset('images/supplier-invoice/leaves.svg') }}") right -20px top -10px / 340px no-repeat,
            url("{{ asset('images/supplier-invoice/leaves.svg') }}") left -50px bottom -30px / 300px no-repeat,
            linear-gradient(180deg, #f7fbf8 0%, #f3f6f4 100%) !important;
    }
    .invoice-form-page {
        max-width: none !important;
        width: 100% !important;
        margin: 0 !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        box-sizing: border-box !important;
        --si-green: #1a8a34;
        --si-green-2: #2d8a39;
        --si-mint: #e8f5e9;
        --si-mint-2: #dcfce7;
        --si-ink: #1e293b;
        --si-muted: #64748b;
        --si-border: #e2e8f0;
        --si-card-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
        font-family: "Segoe UI", "Helvetica Neue", Arial, sans-serif;
        color: var(--si-ink);
    }
    .invoice-form-page .form-panel {
        overflow: visible !important;
        padding: 0 !important;
        border: none !important;
        background: transparent !important;
        box-shadow: none !important;
        box-sizing: border-box !important;
    }
    .invoice-form-page .cci-topbar {
        display: flex !important;
        flex-wrap: wrap;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.85rem 1.25rem;
        margin-bottom: 1rem;
        grid-template-columns: none !important;
    }
    .invoice-form-page .cci-topbar-left {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        gap: 0.75rem 1rem;
        min-width: 0;
        flex: 1 1 18rem;
    }
    .invoice-form-page .cci-topbar-right {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 0.55rem;
        margin-left: auto;
        min-width: 0;
    }
    .invoice-form-page .cci-status {
        justify-content: flex-end !important;
    }
    .invoice-form-page .cci-actions {
        justify-content: flex-end !important;
    }
    .invoice-form-page .cci-title-block {
        text-align: left !important;
        flex: 1 1 auto;
        min-width: 0;
    }
    .invoice-form-page .cci-title {
        margin: 0 !important;
        color: var(--si-ink) !important;
        font-family: "Segoe UI", "Helvetica Neue", Arial, sans-serif !important;
        font-size: 1.7rem !important;
        font-style: normal !important;
        font-weight: 800 !important;
        letter-spacing: -0.025em !important;
        line-height: 1.15 !important;
        text-transform: none !important;
    }
    .invoice-form-page .cci-meta-chips {
        justify-content: flex-start !important;
    }
    .invoice-form-page .cci-status-pill.is-active {
        background: var(--si-mint) !important;
        border-color: #a7f3d0 !important;
        color: var(--si-green-2) !important;
    }
    .invoice-form-page .cci-chip,
    .invoice-form-page .cci-chip-date input[type="date"] {
        border-color: #86efac !important;
        background: #fff !important;
        color: #14532d !important;
    }
    .invoice-form-page .cci-chip.cci-invoice-number-chip {
        min-height: 2.35rem !important;
        padding: 0.35rem 0.9rem !important;
        border-radius: 12px !important;
        border: 2px solid #16a34a !important;
        background: #dcfce7 !important;
        color: #14532d !important;
        font-size: 1.35rem !important;
        font-weight: 800 !important;
        letter-spacing: 0.03em;
        line-height: 1.2;
    }
    .invoice-form-page .cci-back-btn {
        background: #fff !important;
        color: #1e3a5f !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 10px !important;
        padding: 0.4rem 0.85rem !important;
        font-weight: 700 !important;
        align-self: flex-start;
    }
    .invoice-form-page .cci-back-btn:hover {
        background: #f8fafc !important;
        border-color: #94a3b8 !important;
        color: #1e3a5f !important;
    }
    /* .btn-primary sets display:inline-flex, which would defeat the hidden attribute. */
    .invoice-form-page .cci-actions [hidden] {
        display: none !important;
    }
    .invoice-form-page .cci-actions .btn-primary {
        background: linear-gradient(180deg, #2ea043 0%, var(--si-green) 100%) !important;
        border-color: #178a2f !important;
        color: #fff !important;
        border-radius: 10px !important;
        box-shadow: 0 6px 14px rgba(26, 138, 52, 0.28) !important;
    }
    .invoice-form-page .cci-actions .btn-secondary,
    .invoice-form-page .cci-actions .btn-ghost {
        border-radius: 10px !important;
        background: #fff !important;
        border: 1px solid #cbd5e1 !important;
        color: #1e3a5f !important;
    }
    .invoice-form-page .cci-actions .btn-danger {
        border-radius: 10px !important;
        background: #fff !important;
        border: 1px solid #fecaca !important;
        color: #b91c1c !important;
    }
    .invoice-form-page .cci-actions .btn-rebill,
    .invoice-form-page .cci-actions .btn-secondary.btn-rebill {
        background: #facc15 !important;
        border-color: #facc15 !important;
        color: #000 !important;
        text-transform: uppercase;
    }
    .invoice-form-page .cci-actions .btn-rebill:hover,
    .invoice-form-page .cci-actions .btn-secondary.btn-rebill:hover {
        background: #eab308 !important;
        border-color: #eab308 !important;
        color: #000 !important;
    }
    .invoice-form-page .cci-card {
        background: #fff;
        border: 1px solid #e8eee9;
        border-radius: 14px;
        box-shadow: var(--si-card-shadow);
        margin-bottom: 0.9rem;
        overflow: visible;
    }
    .invoice-form-page .cci-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.72rem 1rem;
        background:
            url("{{ asset('images/supplier-invoice/leaves.svg') }}") right -18px center / 120px no-repeat,
            linear-gradient(180deg, #eef9f0 0%, #e5f5e8 100%);
        border-bottom: 1px solid #d7eedb;
        border-radius: 14px 14px 0 0;
    }
    .invoice-form-page .cci-card-title {
        margin: 0;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        font-size: 0.98rem;
        font-weight: 800;
        color: #14532d;
    }
    .invoice-form-page .cci-card-title i { color: var(--si-green-2); }
    .invoice-form-page .cci-card-body {
        padding: 0.95rem 1rem 1.1rem;
    }
    .invoice-form-page .cci-card-body .invoice-header-table {
        margin: 0;
    }
    .invoice-form-page .invoice-header-label {
        background: #f7fbf8 !important;
        color: #0f2744 !important;
        border-color: #d7eedb !important;
    }
    .invoice-form-page .invoice-header-table td {
        border-color: #d7eedb !important;
    }
    .invoice-form-page .cci-credit-banner {
        border-color: #a7f3d0 !important;
        background: var(--si-mint) !important;
    }
    .invoice-form-page .cci-credit-banner-meta strong {
        color: var(--si-green-2) !important;
    }
    .invoice-form-page .cci-lines-toolbar {
        margin-bottom: 0.65rem;
    }
    .invoice-form-page .cci-add-line {
        color: var(--si-green) !important;
        font-weight: 700 !important;
    }
    .invoice-form-page .cci-summary-row {
        gap: 0.9rem;
    }
    .invoice-form-page .cci-summary-table {
        background: #fff;
        border: 1px solid #e8eee9;
        border-radius: 14px;
        box-shadow: var(--si-card-shadow);
        padding: 0.75rem 0.85rem;
        overflow: hidden;
    }
    .invoice-form-page .cci-summary-label {
        color: #0f2744 !important;
        font-weight: 700 !important;
    }
    .invoice-form-page .cci-summary-table input,
    .invoice-form-page .cci-summary-table select {
        border-radius: 10px !important;
        border-color: #d0d7e2 !important;
    }
    .invoice-form-page .cci-summary-table input:focus,
    .invoice-form-page .cci-summary-table select:focus,
    .invoice-form-page .invoice-header-value input:focus,
    .invoice-form-page .invoice-header-value select:focus {
        outline: none !important;
        border-color: #fcd34d !important;
        background: #fef3c7 !important;
        box-shadow: 0 0 0 3px rgba(254, 243, 199, 0.45) !important;
    }
    .invoice-form-page input:focus,
    .invoice-form-page select:focus,
    .invoice-form-page textarea:focus,
    .invoice-form-page .js-master-combobox-search:focus,
    #invoice-supplier-search:focus,
    #invoice-supplier-search:focus-visible {
        background: #fef3c7 !important;
        border-color: #fcd34d !important;
        box-shadow: 0 0 0 3px rgba(254, 243, 199, 0.45) !important;
    }
    .invoice-form-page input:focus-visible,
    .invoice-form-page select:focus-visible,
    .invoice-form-page textarea:focus-visible { outline: none !important; }
    .invoice-form-page .invoice-lines-table .js-line-required,
    .invoice-form-page .invoice-lines-table input.js-line-required,
    .invoice-form-page .invoice-lines-table .invoice-master-combobox:has(select.js-line-required) .js-master-combobox-search {
        background-color: #dcfce7 !important;
        border-color: #86efac !important;
    }
    .invoice-form-page .invoice-lines-table .js-line-required:focus,
    .invoice-form-page .invoice-lines-table input.js-line-required:focus,
    .invoice-form-page .invoice-lines-table .js-line-batch:focus,
    .invoice-form-page .invoice-lines-table .js-line-mfg:focus,
    .invoice-form-page .invoice-lines-table .js-line-exp:focus,
    .invoice-form-page .invoice-lines-table .js-line-disc:focus,
    .invoice-form-page .invoice-lines-table .js-line-tax:focus,
    .invoice-form-page .invoice-lines-table .js-line-hsn:focus,
    .invoice-form-page .invoice-lines-table .js-line-rack:focus,
    .invoice-form-page .invoice-lines-table .invoice-master-combobox:has(select.js-line-required) .js-master-combobox-search:focus,
    .invoice-form-page .invoice-lines-table .invoice-master-combobox:has(select.js-line-rack) .js-master-combobox-search:focus {
        background-color: #fef3c7 !important;
        border-color: #fcd34d !important;
        box-shadow: 0 0 0 3px rgba(254, 243, 199, 0.45) !important;
    }
    .invoice-form-page .invoice-lines-table td:has(input:focus),
    .invoice-form-page .invoice-lines-table td:has(select:focus) {
        background: #ecfdf5;
        box-shadow: inset 0 0 0 2px var(--si-green);
    }
    .invoice-form-page .table-scroll {
        overflow-x: auto !important;
        overflow-y: visible !important;
        width: 100%;
        position: relative;
        z-index: 1;
    }
    /* Invoice grid: fixed viewport about 8 rows with its own scrollbars and sticky header. */
    .invoice-form-page .table-scroll.ci-grid-scroll {
        max-height: 400px !important;
        overflow: auto !important;
        overscroll-behavior: contain;
    }
    .invoice-form-page .ci-grid-scroll .invoice-lines-table thead th {
        position: sticky !important;
        top: 0 !important;
        z-index: 60 !important;
    }
    .invoice-form-page .invoice-lines-table {
        width: 100% !important;
        min-width: 1680px !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        border: 1px solid #94a3b8 !important;
    }
    .invoice-form-page .invoice-lines-table th:nth-child(1),
    .invoice-form-page .invoice-lines-table td:nth-child(1) {
        width: 15% !important;
        min-width: 160px !important;
    }
    .invoice-form-page .invoice-lines-table th:nth-child(2),
    .invoice-form-page .invoice-lines-table td:nth-child(2) {
        width: 9% !important;
        min-width: 100px !important;
    }
    .invoice-form-page .invoice-lines-table th:nth-child(3),
    .invoice-form-page .invoice-lines-table td:nth-child(3) {
        width: 11% !important;
        min-width: 120px !important;
    }
    .invoice-form-page .invoice-lines-table th:nth-child(7),
    .invoice-form-page .invoice-lines-table td:nth-child(7),
    .invoice-form-page .invoice-lines-table th:nth-child(8),
    .invoice-form-page .invoice-lines-table td:nth-child(8) {
        width: 8% !important;
        min-width: 96px !important;
    }
    .invoice-form-page .invoice-lines-table th,
    .invoice-form-page .invoice-lines-table td {
        padding: 0.28rem 0.22rem !important;
        vertical-align: middle !important;
        overflow: hidden;
        border: 1px solid #94a3b8 !important;
    }
    .invoice-form-page .invoice-lines-table td:has(.invoice-master-combobox) {
        overflow: visible !important;
        position: relative;
        z-index: 2;
    }
    .invoice-form-page .invoice-lines-table th {
        white-space: nowrap !important;
        font-size: 0.72rem !important;
        font-weight: 800 !important;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        color: #fff !important;
        background: #2563eb !important;
        border-color: #1d4ed8 !important;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .invoice-form-page .invoice-lines-table input,
    .invoice-form-page .invoice-lines-table select {
        min-width: 0 !important;
        max-width: 100% !important;
        width: 100% !important;
        height: 34px !important;
        font-size: 0.88rem !important;
        padding: 0 0.3rem !important;
        box-sizing: border-box !important;
        border-radius: 6px !important;
    }
    .invoice-form-page .cci-tool-label,
    .invoice-form-page .cci-add-line {
        font-size: 0.9rem !important;
    }
    .invoice-form-page .invoice-header-label {
        font-size: 0.78rem !important;
    }
    .invoice-form-page .invoice-header-value input,
    .invoice-form-page .invoice-header-value select {
        font-size: 0.9rem !important;
        height: 36px !important;
    }
    .invoice-form-page .debit-note-remark-box {
        display: block;
        width: 100%;
        min-height: 68px;
        padding: 0.45rem 0.55rem;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #fff;
        color: #0f172a;
        font: inherit;
        resize: vertical;
        box-sizing: border-box;
    }
    .invoice-form-page .debit-note-remark-box:focus {
        outline: none;
        border-color: #1d4ed8;
        background: #fffbeb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.45);
    }
    .invoice-form-page .cci-summary-label {
        font-size: 0.86rem !important;
    }
    .invoice-form-page .cci-summary-table input,
    .invoice-form-page .cci-summary-table select {
        font-size: 0.9rem !important;
        height: 36px !important;
    }
    .invoice-form-page .cci-lines-actions {
        display: inline-flex !important;
        align-items: center !important;
        gap: 0.5rem !important;
    }
    .invoice-form-page .cci-action-btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        height: 36px !important;
        min-height: 36px !important;
        padding: 0 0.95rem !important;
        border-radius: 8px !important;
        font-size: 0.84rem !important;
        font-weight: 700 !important;
        font-family: inherit !important;
        line-height: 1 !important;
        border: 1px solid transparent !important;
        box-shadow: none !important;
        text-decoration: none !important;
        cursor: pointer !important;
        box-sizing: border-box !important;
        white-space: nowrap !important;
        margin: 0 !important;
        transform: none !important;
    }
    .invoice-form-page .cci-action-btn:hover:not(:disabled) {
        filter: brightness(0.97);
        transform: none !important;
    }
    .invoice-form-page .cci-action-btn:disabled {
        opacity: 0.55;
        cursor: not-allowed !important;
    }
    .invoice-form-page .cci-action-primary {
        background: #2563eb !important;
        color: #fff !important;
        border-color: #1d4ed8 !important;
    }
    .invoice-form-page .cci-action-danger {
        background: #dc2626 !important;
        color: #fff !important;
        border-color: #b91c1c !important;
    }
    .invoice-form-page .cci-action-hold {
        background: #f97316 !important;
        color: #111827 !important;
        border-color: #ea580c !important;
        min-width: 5.5rem !important;
    }
    .invoice-form-page .cci-action-restart {
        background: #2563eb !important;
        color: #fff !important;
        border-color: #1d4ed8 !important;
        min-width: 5.5rem !important;
    }
    .invoice-form-page .cci-work-elapsed {
        font-size: 0.82rem !important;
        font-weight: 700 !important;
        color: #0f172a !important;
        font-variant-numeric: tabular-nums;
        min-width: 3.5rem;
        text-align: center;
    }
    .invoice-form-page .invoice-lines-table input[type="number"] {
        -moz-appearance: textfield;
    }
    .invoice-form-page .invoice-lines-table input[type="number"]::-webkit-outer-spin-button,
    .invoice-form-page .invoice-lines-table input[type="number"]::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .invoice-form-page .invoice-lines-table .actions-col {
        width: 2.2rem !important;
        min-width: 2.2rem !important;
        padding-right: 0.15rem !important;
        text-align: center;
    }
    .invoice-form-page .invoice-lines-table .check-col {
        width: 2rem !important;
        min-width: 2rem !important;
        text-align: center;
        padding-left: 0.2rem !important;
        padding-right: 0.2rem !important;
    }
    .invoice-form-page .invoice-lines-table .check-col input[type="checkbox"] {
        width: 16px !important;
        height: 16px !important;
        min-width: 16px !important;
        margin: 0 auto !important;
        display: inline-block !important;
        cursor: pointer;
    }
    .invoice-form-page .invoice-lines-table .actions-col .btn-sm {
        min-width: 0;
        width: 1.8rem;
        height: 1.8rem;
        padding: 0;
    }
    .invoice-line-toast {
        position: fixed;
        left: 50%;
        bottom: 24px;
        transform: translateX(-50%);
        z-index: 90;
        max-width: 80vw;
        padding: 8px 14px;
        border-radius: 6px;
        background: #0f172a;
        color: #fff;
        font-size: 12px;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.25);
    }
    .invoice-line-toast[hidden] { display: none; }

    .stock-wizard {
        position: fixed;
        inset: 0;
        z-index: 1000;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.25rem;
    }
    .stock-wizard[hidden] { display: none !important; }
    .stock-wizard-backdrop {
        position: absolute;
        inset: 0;
        background: rgba(15, 23, 42, 0.45);
    }
    .stock-wizard-dialog {
        position: relative;
        z-index: 1;
        width: min(1100px, 96vw);
        height: min(80vh, 760px);
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 24px 48px rgba(15, 23, 42, 0.28);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        border: 1px solid #e2e8f0;
    }
    .stock-wizard-loading {
        position: absolute;
        inset: 0;
        z-index: 2;
        display: none;
        align-items: center;
        justify-content: center;
        background: #fff;
        color: #475569;
        font-weight: 700;
        letter-spacing: 0.01em;
    }
    .stock-wizard-dialog.is-loading .stock-wizard-loading { display: flex; }
    .stock-wizard-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.75rem 1rem;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .stock-wizard-header h2 {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 800;
        color: #0f172a;
    }
    .stock-wizard-close {
        width: 34px;
        height: 34px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #fff;
        color: #334155;
        font-size: 1.35rem;
        line-height: 1;
        cursor: pointer;
    }
    .stock-wizard-close:hover { background: #f1f5f9; }
    .qr-scan-wizard {
        position: fixed;
        inset: 0;
        z-index: 1000;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.25rem;
    }
    .qr-scan-wizard[hidden] { display: none !important; }
    .qr-scan-backdrop {
        position: absolute;
        inset: 0;
        background: rgba(15, 23, 42, 0.45);
    }
    .qr-scan-dialog {
        position: relative;
        z-index: 1;
        width: min(520px, 96vw);
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 24px 48px rgba(15, 23, 42, 0.28);
        border: 1px solid #e2e8f0;
        overflow: hidden;
    }
    .qr-scan-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.75rem 1rem;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .qr-scan-header h2 {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 800;
        color: #0f172a;
    }
    .qr-scan-close {
        width: 34px;
        height: 34px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #fff;
        color: #334155;
        font-size: 1.35rem;
        line-height: 1;
        cursor: pointer;
    }
    .qr-scan-close:hover { background: #f1f5f9; }
    .qr-scan-body {
        padding: 1rem 1.1rem 1.15rem;
        display: grid;
        gap: 0.65rem;
    }
    .qr-scan-hint {
        margin: 0;
        font-size: 0.84rem;
        color: #64748b;
        line-height: 1.35;
    }
    .qr-scan-camera-wrap {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        background: #0f172a;
        min-height: 220px;
        position: relative;
    }
    .qr-scan-camera-wrap video {
        width: 100% !important;
        max-height: 280px;
        object-fit: cover;
        display: block;
    }
    #qr-scan-reader {
        width: 100%;
    }
    #qr-scan-reader__dashboard_section_swaplink,
    #qr-scan-reader__dashboard_section_fsr,
    #qr-scan-reader__header_message,
    #qr-scan-reader__scan_region > img {
        display: none !important;
    }
    .qr-scan-camera-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem;
    }
    .qr-scan-label {
        display: grid;
        gap: 0.3rem;
        font-size: 0.78rem;
        font-weight: 700;
        color: #334155;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .qr-scan-input,
    .qr-scan-qty {
        width: 100%;
        height: 38px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 0 0.7rem;
        font-size: 0.95rem;
        box-sizing: border-box;
    }
    .qr-scan-input:focus,
    .qr-scan-qty:focus {
        outline: 2px solid #93c5fd;
        border-color: #2563eb;
    }
    .qr-scan-error {
        margin: 0;
        min-height: 1.1rem;
        font-size: 0.84rem;
        color: #b91c1c;
    }
    .qr-scan-actions {
        display: flex;
        justify-content: flex-end;
        gap: 0.5rem;
        margin-top: 0.2rem;
    }
    .stock-wizard-frame {
        width: 100%;
        flex: 1;
        border: 0;
        background: #fff;
    }
    .product-search-wizard {
        position: fixed;
        inset: 0;
        z-index: 1100;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }
    .product-search-wizard[hidden] { display: none !important; }
    .product-search-backdrop {
        position: absolute;
        inset: 0;
        background: rgba(15, 23, 42, 0.5);
    }
    .product-search-dialog {
        position: relative;
        z-index: 1;
        width: min(1500px, 96vw);
        height: min(80vh, 720px);
        background: #4b5563;
        border: 2px solid #111827;
        box-shadow: 0 24px 48px rgba(15, 23, 42, 0.35);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    .product-search-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.45rem 0.65rem;
        background: #111827;
        color: #fff;
    }
    .product-search-header h2 {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 800;
        letter-spacing: 0.02em;
        text-transform: uppercase;
    }
    .product-search-title-wrap {
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }
    /* Info icon explaining the expiry row shades. */
    .ps-expiry-info {
        position: relative;
        display: inline-flex;
        align-items: center;
        cursor: help;
        outline: none;
    }
    .ps-expiry-info-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 16px;
        height: 16px;
        border: 1px solid #9ca3af;
        border-radius: 50%;
        background: #f3f4f6;
        color: #1f2937;
        font-size: 11px;
        font-style: italic;
        font-weight: 800;
        line-height: 1;
    }
    .ps-expiry-info:hover .ps-expiry-info-icon,
    .ps-expiry-info:focus .ps-expiry-info-icon {
        border-color: #2563eb;
        background: #dbeafe;
        color: #1d4ed8;
    }
    .ps-expiry-legend {
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        z-index: 60;
        min-width: 15rem;
        padding: 0.5rem 0.65rem;
        border: 1px solid #9ca3af;
        border-radius: 4px;
        background: #ffffff;
        box-shadow: 0 8px 18px rgba(15, 23, 42, 0.28);
        color: #1f2937;
        font-size: 0.75rem;
        font-weight: 500;
        letter-spacing: 0;
        text-transform: none;
        cursor: default;
    }
    .ps-expiry-legend[hidden] {
        display: none;
    }
    .ps-expiry-legend-title {
        display: block;
        margin-bottom: 0.3rem;
        font-weight: 800;
        color: #111827;
    }
    .ps-expiry-legend-row {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.08rem 0;
        white-space: nowrap;
    }
    .ps-expiry-swatch {
        display: inline-block;
        width: 22px;
        height: 11px;
        border: 1px solid #cbd5e1;
    }
    /* Swatches read a step darker than the row tint so the legend is legible. */
    .ps-expiry-swatch.ps-expiry-expired { background: #fecaca; }
    .ps-expiry-swatch.ps-expiry-expiring_30 { background: #fecdd3; }
    .ps-expiry-swatch.ps-expiry-expiring_60 { background: #fdd8dc; }
    .ps-expiry-swatch.ps-expiry-expiring_90 { background: #fed7aa; }
    .ps-expiry-swatch.ps-expiry-expiring_120 { background: #bfdbfe; }
    .ps-expiry-swatch.ps-expiry-safe { background: #bbf7d0; }
    .ps-expiry-swatch.ps-expiry-no_expiry { background: #e2e8f0; }
    .ps-expiry-legend-note {
        display: block;
        margin-top: 0.3rem;
        color: #6b7280;
        font-style: italic;
    }
    .product-search-close {
        width: 28px;
        height: 28px;
        border: 0;
        background: #16a34a;
        color: #fff;
        font-size: 1.15rem;
        line-height: 1;
        cursor: pointer;
        font-weight: 700;
    }
    .product-search-close:hover { background: #15803d; }
    .product-search-meta {
        display: flex;
        gap: 2rem;
        padding: 0.35rem 0.75rem;
        background: #374151;
        color: #e5e7eb;
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }
    .product-search-body {
        flex: 1;
        display: grid;
        grid-template-columns: 200px 300px minmax(0, 1fr);
        min-height: 0;
        background: #6b7280;
    }
    .product-search-pane {
        display: flex;
        flex-direction: column;
        min-height: 0;
        background: #fff;
        border-right: 1px solid #9ca3af;
    }
    .product-search-pane:last-child {
        border-right: 0;
        background: #6b7280;
    }
    .product-search-pane-title {
        flex: 0 0 auto;
        padding: 0.45rem 0.65rem;
        background: #1f2937;
        color: #f9fafb;
        font-size: 0.82rem;
        font-weight: 800;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        border-bottom: 1px solid #111827;
    }
    .product-search-pane-list {
        flex: 1;
        overflow: auto;
        background: #fff;
    }
    .product-search-item {
        display: block;
        width: 100%;
        text-align: left;
        border: 0;
        border-bottom: 1px solid #e5e7eb;
        background: #fff;
        padding: 0.55rem 0.65rem;
        font-size: 0.95rem;
        font-weight: 700;
        color: #111827;
        cursor: pointer;
    }
    .product-search-item.is-active {
        background: #dbeafe;
        color: #1e3a8a;
    }
    /* The pane you are arrow-keying through carries the solid blue, so it is obvious
       whether Potency or Company is the active menu. */
    .product-search-pane:focus-within .product-search-item.is-active {
        background: #2563eb;
        color: #fff;
    }
    .product-search-grid-wrap {
        flex: 1;
        overflow: auto;
        min-height: 0;
        background: #6b7280;
    }
    .product-search-table {
        width: 100%;
        border-collapse: collapse;
        background: #9ca3af;
    }
    .product-search-table thead th {
        position: sticky;
        top: 0;
        background: #93c5fd;
        color: #0f172a;
        font-size: 0.82rem;
        font-weight: 800;
        padding: 0.4rem 0.5rem;
        border: 1px solid #60a5fa;
        white-space: nowrap;
    }
    .product-search-table tbody td {
        padding: 0.35rem 0.45rem;
        border: 1px solid #6b7280;
        background: #e5e7eb;
        font-size: 0.85rem;
        text-align: center;
    }
    .product-search-table tbody tr.is-selected td {
        background: #bfdbfe;
    }
    .product-search-table tbody tr {
        cursor: pointer;
    }
    /* Expiry rows keep a light shade, so an expiring batch is visible at a glance. */
    .product-search-table tbody tr.ps-expiry-expired:not(.is-selected) td { background: #fef2f2; }
    .product-search-table tbody tr.ps-expiry-expiring_30:not(.is-selected) td { background: #ffe4e6; }
    .product-search-table tbody tr.ps-expiry-expiring_60:not(.is-selected) td { background: #ffe9ea; }
    .product-search-table tbody tr.ps-expiry-expiring_90:not(.is-selected) td { background: #fff7ed; }
    .product-search-table tbody tr.ps-expiry-expiring_120:not(.is-selected) td { background: #eff6ff; }
    .product-search-table tbody tr.ps-expiry-expiring_150:not(.is-selected) td { background: #ecfeff; }
    .product-search-table tbody tr.ps-expiry-expiring_180:not(.is-selected) td { background: #f5f3ff; }
    .product-search-table tbody tr.ps-expiry-expiring_210:not(.is-selected) td { background: #fdf2f8; }
    .product-search-table tbody tr.ps-expiry-safe:not(.is-selected) td { background: #f0fdf4; }
    .product-search-table tbody tr.ps-expiry-no_expiry:not(.is-selected) td { background: #f8fafc; }
    /* Expired batch: light red row with dark red text; the expiry cell goes bold. */
    .product-search-table tbody tr.row-expired td {
        background: #fde2e2 !important;
        color: #991b1b !important;
    }
    .product-search-table tbody tr.row-expired td[data-col="6"] {
        font-weight: 700;
    }
    /* Still the active row: red stays, only the cell keeps its blue focus ring. */
    .product-search-table tbody tr.row-expired.is-selected td {
        background: #fbcfcf !important;
    }
    .product-search-table tbody tr.row-expired td.ps-cell-focus {
        background: #fbcfcf !important;
        box-shadow: inset 0 0 0 2px #1d4ed8;
    }

    .product-search-table td.ps-cell {
        outline: none;
    }
    .product-search-table td.ps-cell-focus {
        background: #93c5fd !important;
        box-shadow: inset 0 0 0 2px #1d4ed8;
    }
    .product-search-table .ps-qty-input {
        width: 4.5rem;
        padding: 0.2rem 0.3rem;
        border: 1px solid #94a3b8;
        text-align: right;
    }
    .product-search-item:focus {
        outline: 2px solid #1d4ed8;
        outline-offset: -2px;
    }
    .product-search-alert {
        position: absolute;
        left: 50%;
        bottom: 1.1rem;
        z-index: 5;
        max-width: 26rem;
        padding: 0.5rem 0.85rem;
        transform: translateX(-50%);
        border: 1px solid #dc2626;
        border-radius: 6px;
        background: #fef2f2;
        color: #991b1b;
        font-size: 0.82rem;
        font-weight: 700;
        text-align: center;
        box-shadow: 0 8px 18px rgba(15, 23, 42, 0.25);
    }
    .product-search-alert[hidden] { display: none; }
    .product-search-empty {
        padding: 2rem 1rem;
        text-align: center;
        color: #e5e7eb;
        font-size: 0.9rem;
    }
    .invoice-form.is-paid-readonly .cash-credit-invoice input:not([type="hidden"]),
    .invoice-form.is-paid-readonly .cash-credit-invoice select,
    .invoice-form.is-paid-readonly .cash-credit-invoice textarea,
    .invoice-form.is-paid-readonly .cash-credit-invoice button:not(.js-open-cancel-wizard):not(#btn-print-invoice):not(#btn-rebill-invoice):not(#btn-verify-invoice):not(#btn-holding-import-to-invoice):not(.js-open-holding-import-wizard):not(.cci-back-btn),
    .invoice-form.is-paid-readonly .cash-credit-invoice .cci-add-line,
    .invoice-form.is-paid-readonly .cash-credit-invoice .js-open-stock-wizard,
    .invoice-form.is-paid-readonly .cash-credit-invoice .js-open-qr-scan,
    .invoice-form.is-paid-readonly .cash-credit-invoice #delete-selected-line,
    .invoice-form.is-paid-readonly .cash-credit-invoice #add-invoice-line {
        pointer-events: none !important;
        opacity: 0.72;
    }
    .invoice-form.is-paid-readonly .cash-credit-invoice .cci-back-btn,
    .invoice-form.is-paid-readonly .cash-credit-invoice .js-open-cancel-wizard,
    .invoice-form.is-paid-readonly .cash-credit-invoice #btn-print-invoice,
    .invoice-form.is-paid-readonly .cash-credit-invoice #btn-rebill-invoice,
    .invoice-form.is-paid-readonly .cash-credit-invoice #btn-verify-invoice,
    .invoice-form.is-paid-readonly .cash-credit-invoice #btn-holding-import-to-invoice,
    .invoice-form.is-paid-readonly .cash-credit-invoice .js-open-holding-import-wizard,
    .invoice-form.is-paid-readonly .cash-credit-invoice a.btn-primary[href] {
        pointer-events: auto !important;
        opacity: 1;
    }
    /* Holding bills: keep line values fully readable while header actions stay locked. */
    .invoice-form.is-paid-readonly[data-is-holding="1"] .invoice-lines-table input:not([type="hidden"]),
    .invoice-form.is-paid-readonly[data-is-holding="1"] .invoice-lines-table select,
    .invoice-form.is-paid-readonly[data-is-holding="1"] .invoice-lines-table textarea {
        opacity: 1 !important;
    }
    /* Holding bills: expense stays editable so F10 print can include it. */
    .invoice-form.is-paid-readonly[data-is-holding="1"] #invoice-expense-amt,
    .invoice-form.is-paid-readonly[data-is-holding="1"] #invoice-expense-note {
        pointer-events: auto !important;
        opacity: 1 !important;
    }
    /* Bill picker: one dropdown per bill type (hold bills, customer invoices, packing slips). */
    .cci-bill-picker {
        position: relative;
        display: inline-block;
        min-width: 15rem;
        vertical-align: top;
    }
    .cci-bill-picker-trigger {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        width: 100%;
        padding: 0.35rem 0.6rem;
        border: 1px solid #7fd47f;
        border-radius: 2px;
        background: #c6f7c6;
        color: #1f2937;
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        text-align: left;
        cursor: pointer;
    }
    .cci-bill-picker-trigger:hover,
    .cci-bill-picker-trigger:focus-visible {
        background: #b3f2b3;
        outline: none;
        box-shadow: 0 0 0 2px #4b9b4b55;
    }
    .cci-bill-picker.is-open .cci-bill-picker-trigger {
        background: #b3f2b3;
    }
    .cci-bill-picker-caret {
        flex: 0 0 auto;
        width: 0;
        height: 0;
        border-left: 4px solid transparent;
        border-right: 4px solid transparent;
        border-top: 5px solid #374151;
    }
    .cci-bill-picker-panel {
        position: absolute;
        bottom: calc(100% + 2px);
        left: 0;
        z-index: 40;
        display: flex;
        flex-direction: column;
        min-width: 22rem;
        border: 1px solid #9ca3af;
        border-radius: 2px;
        background: #ffffff;
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.22);
    }
    .cci-bill-picker-list {
        margin: 0;
        padding: 0;
        max-height: 16rem;
        overflow-y: auto;
        list-style: none;
    }
    .cci-bill-picker-footer {
        border-top: 1px solid #e5e7eb;
        padding-bottom: 0.15rem;
    }
    .cci-bill-picker-option {
        padding: 0.2rem 0.55rem;
        font-size: 0.82rem;
        color: #1f2937;
        white-space: nowrap;
        cursor: pointer;
    }
    .cci-bill-picker-option:hover {
        background: #e8eef5;
    }
    .cci-bill-picker-option.is-active {
        background: #1f4e79;
        color: #ffffff;
    }
    .cci-bill-picker-panel[hidden],
    .cci-bill-picker-option[hidden],
    .cci-bill-picker-more[hidden],
    .cci-bill-picker-hint[hidden],
    .cci-bill-picker-empty[hidden] {
        display: none;
    }
    .cci-bill-picker-more {
        padding: 0.2rem 0.55rem 0.2rem 1.5rem;
        font-size: 0.82rem;
        color: #374151;
        cursor: pointer;
    }
    .cci-bill-picker-more:hover {
        background: #e8eef5;
    }
    .cci-bill-picker-hint,
    .cci-bill-picker-empty {
        padding: 0.2rem 0.55rem 0.35rem 1.5rem;
        font-size: 0.82rem;
        font-style: italic;
        color: #6b7280;
    }
</style>
@endpush

@section('content')
@php
    $prefix = $routePrefix ?? 'customer-invoices';
    $invoiceState = strtolower((string) ($invoice->state ?? 'draft'));
    $invoiceDateValue = old('invoice_date', optional($invoice->invoice_date)->toDateString() ?? now()->toDateString());
    // A bill can carry two type flags (a packing slip moved to holding keeps
    // both). The module route the user opened always wins over the extra flag.
    $isModuleRoutedForm = in_array($prefix, ['holding-invoices', 'packing-slips', 'quotations', 'credit-notes', 'debit-notes', 'b2b-invoices'], true);
    $isHoldingForm = $prefix === 'holding-invoices' || (! $isModuleRoutedForm && (bool) ($invoice->is_holding_invoice ?? false));
    $isPackingForm = $prefix === 'packing-slips' || (! $isModuleRoutedForm && (bool) ($invoice->is_packing_invoice ?? false));
    $isCreditNoteForm = $prefix === 'credit-notes' || (! $isModuleRoutedForm && (bool) ($invoice->is_credit_note ?? false));
    $isDebitNoteForm = $prefix === 'debit-notes' || (! $isModuleRoutedForm && (bool) ($invoice->is_debit_note ?? false));
    $isQuotationForm = $prefix === 'quotations' || (! $isModuleRoutedForm && (bool) ($invoice->is_quotation_invoice ?? false));
    $isB2bForm = $prefix === 'b2b-invoices' || (! $isModuleRoutedForm && (bool) ($invoice->is_b2b_invoice ?? false));
    // Regular cash/credit CI: hide B2B customers. B2B tax invoice: only B2B customers.
    $restrictCustomerListToB2b = $isB2bForm;
    $excludeB2bFromCustomerList = ! $isB2bForm
        && ! $isCreditNoteForm
        && ! $isDebitNoteForm
        && ! $isQuotationForm
        && ! $isHoldingForm
        && ! $isPackingForm;
    $isReturnNoteForm = $isCreditNoteForm || $isDebitNoteForm;
    // Credit bills use Credit Pay → staff password → print (no Pay/F12 flow).
    $isCreditBill = ! $isReturnNoteForm
        && strtolower((string) ($invoice->payment_mode ?? '')) === 'credit';
    $selectedCustomerId = old('pharmacy_customer_id', $invoice->pharmacy_customer_id);
    $selectedSupplierId = old('pharmacy_supplier_id', $invoice->pharmacy_supplier_id);
    $selectedSourceSupplierInvoiceId = old('source_supplier_invoice_id', $invoice->source_supplier_invoice_id);
    $selectedSourceCustomerInvoiceId = old('source_customer_invoice_id', $invoice->source_customer_invoice_id);
    $creditNoteSuppliers = $suppliers ?? collect();
    $creditNoteSupplierInvoices = $supplierInvoices ?? collect();
    $debitNoteSourceInvoices = $sourceCustomerInvoices ?? collect();
    $packingIsOpen = (bool) ($invoice->packing_is_open ?? ($invoiceState !== 'draft'));
    $quotationIsOpen = (bool) ($invoice->quotation_is_open ?? ($invoiceState !== 'draft'));
    $isPaidInvoice = strtolower((string) ($invoice->payment_state ?? '')) === 'paid'
        || $invoiceState === 'paid';
    // After move-to-holding / open holding: lock form like paid (client NF-CI-14 / H-11 / H-17).
    $isMovedToHolding = $invoiceState === 'moved_to_holding'
        || (($isPackingForm || $isHoldingForm) && $invoiceState === 'moved');
    $isHoldingRoute = $prefix === 'holding-invoices';
    // A holding bill already moved to a customer invoice stays on record, read-only.
    $isMovedHoldingReadonly = $isHoldingForm && $invoiceState === 'moved';
    $isOpenHoldingReadonly = $isHoldingForm
        && ! $isPaidInvoice
        && in_array($invoiceState, ['open', 'holding', 'posted'], true);
    // Customer-invoice record stays locked after move; holding page stays usable for lines + Import.
    $isCustomerMovedReadonly = $isMovedToHolding && ! $isHoldingRoute;
    // Open Search wizard previews are always read-only.
    $isWizardReadonly = request()->boolean('readonly');
    // Cancelled bills show the same form layout, locked read-only with the Cancelled pill.
    $isCancelledInvoice = $invoiceState === 'cancelled';
    $isFormReadonly = $isPaidInvoice || $isCancelledInvoice || $isCustomerMovedReadonly || $isOpenHoldingReadonly || $isWizardReadonly || $isMovedHoldingReadonly;
    $hideMutatingHeaderActions = $isFormReadonly || ($isHoldingRoute && $isMovedToHolding);
    // Import/Print stay on the holding route only; hide them on customer-invoice edit of the same record.
    $canImportHoldingToInvoice = $isHoldingRoute
        && $invoice->exists
        && $invoiceState !== 'cancelled'
        && $invoiceState !== 'moved'
        && (bool) ($invoice->holding_is_open ?? true);
    // Paid invoices still allow print preview (F10 / after-pay Cancel → same existing invoice).
    $canPrintInvoice = $invoice->exists
        && ! $isQuotationForm
        && $invoiceState !== 'cancelled'
        && ($isHoldingRoute || ! $isFormReadonly || $isPaidInvoice);
    // Rebill: only a fully paid customer/B2B sales invoice can reopen as draft.
    $canRebillInvoice = $invoice->exists
        && $isPaidInvoice
        && $invoiceState !== 'cancelled'
        && ! $isReturnNoteForm
        && ! $isHoldingForm
        && ! $isPackingForm
        && ! $isQuotationForm;
    // Use denormalized credit columns for the full catalog (avoids 2 SUM queries × every customer).
    // Live effectiveCreditUsed() only for the selected customer so the banner can exclude this invoice.
    $customersCatalog = ($customers ?? collect())
        ->filter(function ($c) use ($restrictCustomerListToB2b, $excludeB2bFromCustomerList, $invoice) {
            $isB2b = (bool) $c->is_b2b;
            $isSelected = $invoice->exists
                && (int) $c->id === (int) $invoice->pharmacy_customer_id;
            // Keep an already-selected customer visible even if the list filter would hide them.
            if ($isSelected) {
                return true;
            }
            if ($restrictCustomerListToB2b) {
                return $isB2b;
            }
            if ($excludeB2bFromCustomerList) {
                return ! $isB2b;
            }

            return true;
        })
        ->map(function ($c) use ($invoice) {
            $isSelected = $invoice->exists
                && (int) $c->id === (int) $invoice->pharmacy_customer_id;
            if ($isSelected) {
                $optionUsed = $c->effectiveCreditUsed((int) $invoice->id);
                $optionRemaining = max(0, round($c->creditLimitValue() - $optionUsed, 2));
            } else {
                $optionUsed = round((float) ($c->credit_used_amount ?? 0), 2);
                $optionRemaining = round((float) ($c->credit_remaining_amount ?? max(0, $c->creditLimitValue() - $optionUsed)), 2);
            }

            return [
                'id' => $c->id,
                'name' => $c->name,
                'phone' => $c->phone,
                'address' => $c->address ?? '',
                'old_balance' => round((float) ($c->old_balance ?? 0), 2),
                'credit_limit' => round($c->creditLimitValue(), 2),
                'credit_used' => round($optionUsed, 2),
                'credit_remaining' => round($optionRemaining, 2),
                'is_credit_customer' => (bool) $c->is_credit_customer,
                'is_b2b' => (bool) $c->is_b2b,
                'is_b2c' => (bool) $c->is_b2c,
                'discount_category_id' => $c->discount_category_id ? (int) $c->discount_category_id : null,
            ];
        })->values();
    $selectedCustomerName = '';
    $selectedCustomerOldBalance = 0.0;
    if ($selectedCustomerId) {
        $selectedCustomer = $customersCatalog->firstWhere('id', (int) $selectedCustomerId);
        $selectedCustomerName = (string) ($selectedCustomer['name'] ?? '');
        $selectedCustomerOldBalance = (float) ($selectedCustomer['old_balance'] ?? 0);
    }
@endphp
<div class="list-page invoice-page invoice-form-page">
    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash flash-error">
            <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form
        method="post"
        action="{{ $invoice->exists ? route($prefix.'.update', $invoice) : route($prefix.'.store') }}"
        id="invoice-form"
        class="invoice-form{{ $isFormReadonly ? ' is-paid-readonly' : '' }}"
        data-invoice-id="{{ $invoice->exists ? $invoice->id : '' }}"
        data-lines-restock-url="{{ $invoice->exists ? route($prefix.'.lines.restock', $invoice) : '' }}"
        data-saved-stock-allocations="{{ json_encode($savedStockAllocations ?? []) }}"
        data-is-credit-note="{{ $isCreditNoteForm ? '1' : '0' }}"
        data-is-debit-note="{{ $isDebitNoteForm ? '1' : '0' }}"
        data-payment-state="{{ $invoice->payment_state ?? '' }}"
        data-paid-readonly="{{ $isFormReadonly ? '1' : '0' }}"
        data-is-holding="{{ $isHoldingForm ? '1' : '0' }}"
        data-is-packing="{{ $isPackingForm ? '1' : '0' }}"
    >
        @csrf
        @if ($invoice->exists) @method('PUT') @endif
        <input type="hidden" name="nav_after_save" id="cci-nav-after-save" value="">

        <div class="list-panel form-panel cash-credit-invoice">
            <div class="cci-topbar">
                <div class="cci-topbar-left">
                    <a
                        class="btn-ghost cci-back-btn"
                        id="cci-focus-back"
                        href="{{ route($prefix.'.index') }}"
                        title="Back to invoice list"
                    >Back</a>
                    <div class="cci-title-block">
                        <div class="cci-title">
                            @if ($isQuotationForm)
                                QUOTATION
                            @elseif ($isDebitNoteForm)
                                DEBIT NOTE
                            @elseif ($isCreditNoteForm)
                                CREDIT NOTE
                            @elseif ($isPackingForm)
                                PACKING SLIP
                            @elseif ($isHoldingForm)
                                HOLDING INVOICE
                            @elseif ($isB2bForm)
                                B2B TAX INVOICE
                            @else
                                CASH/CREDIT TAX INVOICE
                            @endif
                        </div>
                        <div class="cci-meta-chips">
                            <span class="cci-chip cci-invoice-number-chip" title="Invoice number">{{ $invoice->exists ? $invoice->displayNumber() : 'NEW' }}</span>
                            @unless ($isDebitNoteForm)
                                <label class="cci-chip cci-chip-date">
                                    <input type="date" name="invoice_date" value="{{ $invoiceDateValue }}">
                                </label>
                            @endunless
                        </div>
                    </div>
                </div>
                @php
                    // Holding: no Pay — F12 saves + staff password (NF-H-7). Packing F12 = save then print (NF-P-6).
                    $canPayInvoice = $invoice->exists
                        && ! $hideMutatingHeaderActions
                        && ! $isCreditNoteForm
                        && ! $isQuotationForm
                        && ! $isPackingForm
                        && ! $isHoldingForm
                        && in_array($invoiceState, ['draft', 'holding', 'posted'], true)
                        && ($invoice->payment_state ?? '') !== 'paid';
                    $canVerifyInvoice = $invoice->exists
                        && ! $isPackingForm
                        && ! $isReturnNoteForm
                        && ! $isQuotationForm
                        && $invoiceState !== 'cancelled'
                        && $invoiceState !== 'moved'
                        && $invoiceState !== 'moved_to_holding'
                        && ! $invoice->staff_verified_at
                        && in_array($invoiceState, ['draft', 'holding', 'posted', 'paid', 'open'], true);
                @endphp
                <div class="cci-topbar-right">
                    <div class="cci-status">
                        @if ($isReturnNoteForm)
                            <span class="cci-status-pill {{ $invoiceState === 'draft' && ! $isPaidInvoice ? 'is-active' : '' }}">Draft</span>
                            <span class="cci-status-pill {{ in_array($invoiceState, ['posted', 'open'], true) && ! $isPaidInvoice ? 'is-active' : '' }}">Posted</span>
                            <span class="cci-status-pill {{ $isPaidInvoice ? 'is-active' : '' }}">Paid</span>
                            <span class="cci-status-pill {{ $invoice->staff_verified_at ? 'is-active' : '' }}">Verified</span>
                            <span class="cci-status-pill {{ $invoiceState === 'cancelled' ? 'is-active' : '' }}">Cancelled</span>
                        @elseif ($isPackingForm)
                            <span class="cci-status-pill {{ $invoiceState === 'draft' ? 'is-active' : '' }}">Draft</span>
                            <span class="cci-status-pill {{ ($packingIsOpen || in_array($invoiceState, ['open', 'posted', 'paid'], true)) && ! in_array($invoiceState, ['moved_to_holding', 'cancelled'], true) ? 'is-active' : '' }}">Open</span>
                            @if ($invoiceState === 'moved_to_holding')
                                <span class="cci-status-pill is-active">Import from packing slip</span>
                            @endif
                            <span class="cci-status-pill {{ $invoiceState === 'cancelled' ? 'is-active' : '' }}">Cancelled</span>
                        @elseif ($isQuotationForm)
                            <span class="cci-status-pill {{ $invoiceState === 'draft' ? 'is-active' : '' }}">Draft</span>
                            <span class="cci-status-pill {{ $quotationIsOpen || in_array($invoiceState, ['open', 'posted', 'paid'], true) ? 'is-active' : '' }}">Open</span>
                            @if ($invoiceState === 'cancelled')
                                <span class="cci-status-pill is-active">Cancelled</span>
                            @endif
                        @elseif ($isHoldingForm)
                            <span class="cci-status-pill {{ $invoiceState === 'draft' ? 'is-active' : '' }}">Draft</span>
                            <span class="cci-status-pill {{ in_array($invoiceState, ['holding', 'open'], true) || (($invoice->holding_is_open ?? false) && ! in_array($invoiceState, ['moved', 'moved_to_holding', 'cancelled'], true)) ? 'is-active' : '' }}">Open</span>
                            @if ($invoiceState === 'moved_to_holding')
                                <span class="cci-status-pill is-active">
                                    {{ ! empty($invoice->is_packing_invoice) ? 'Import from packing slip' : 'Imported from Customer Invoice' }}
                                </span>
                            @endif
                            @if ($invoiceState === 'moved')
                                <span class="cci-status-pill is-active">Moved to Customer Invoice</span>
                            @endif
                            <span class="cci-status-pill {{ $invoiceState === 'cancelled' ? 'is-active' : '' }}">Cancelled</span>
                        @else
                            <span class="cci-status-pill {{ $invoiceState === 'draft' ? 'is-active' : '' }}">Draft</span>
                            <span class="cci-status-pill {{ $invoiceState === 'holding' ? 'is-active' : '' }}">Hold</span>
                            <span class="cci-status-pill {{ in_array($invoiceState, ['open', 'posted'], true) && ! $isPaidInvoice ? 'is-active' : '' }}">Open</span>
                            @if ($invoiceState === 'moved_to_holding')
                                <span class="cci-status-pill is-active">
                                    @if ($isCreditNoteForm)
                                        {{ ! empty($invoice->customer?->is_b2b) ? 'Add it as B2B invoice' : 'Add it onto customer invoice' }}
                                    @elseif ($isPackingForm)
                                        Import from packing slip
                                    @elseif ($isHoldingRoute)
                                        Imported from Customer Invoice
                                    @else
                                        Move to Holding Invoice
                                    @endif
                                </span>
                            @endif
                                                        <span class="cci-status-pill {{ $isPaidInvoice ? 'is-active' : '' }}">Paid</span>
                            <span class="cci-status-pill {{ $invoice->staff_verified_at ? 'is-active' : '' }}">Verified</span>

                            <span class="cci-status-pill {{ $invoiceState === 'cancelled' ? 'is-active' : '' }}">Cancelled</span>
                        @endif
                    </div>
                    <div class="cci-actions">
                    {{-- New always asks save-or-discard: the invoice may already be auto-saved after a stock pick. --}}
                    <a
                        class="btn-primary js-cci-nav-link"
                        id="btn-new-invoice"
                        href="{{ route($prefix.'.create') }}"
                        data-cci-nav-always-prompt="1"
                        title="Create a new invoice"
                    >New</a>
                    @if ($canPayInvoice)
                        {{-- Credit vs cash is also toggled live when the customer/payment mode changes. --}}
                        @unless ($isReturnNoteForm)
                            <button type="button" class="btn-primary js-open-paid-wizard" id="btn-credit-pay" title="Confirm staff password to open this credit bill and print it" @if (! $isCreditBill) hidden style="display:none" @endif>Credit Pay</button>
                        @endunless
                        <button type="button" name="open_pay" value="1" class="btn-primary" id="btn-pay-invoice" title="Open payment password (F12), then print after pay" @if ($isCreditBill) hidden disabled style="display:none" @endif>Pay (F12)</button>
                    @endif
                    @if ($invoiceState !== 'cancelled' && ! $hideMutatingHeaderActions)
                        <button class="btn-primary" type="submit" id="btn-save-invoice" @if ($isHoldingForm) title="Save holding bill (F12 opens staff password)" @endif>Save</button>
                    @endif
                    <x-discard-button
                        :invoice="$invoice"
                        :show="$invoiceState !== 'cancelled' && ! $hideMutatingHeaderActions"
                        :show-now="$invoice->isFreshDraft() || (is_array($invoice->rebill_snapshot ?? null) && ! empty($invoice->rebill_snapshot))"
                    />
                    @if ($invoice->exists && $invoiceState !== 'cancelled' && ! $hideMutatingHeaderActions)
                        <button type="button" class="btn-danger js-open-cancel-wizard" id="btn-cancel-invoice">Cancel Invoice</button>
                    @endif
                    @if ($canImportHoldingToInvoice)
                        <button
                            type="button"
                            class="btn-primary js-open-holding-import-wizard"
                            id="btn-holding-import-to-invoice"
                            data-import-url="{{ route('holding-invoices.import-to-invoice', $invoice) }}"
                            title="Confirm staff password, then import this holding bill"
                        >Import to Invoice</button>
                    @endif
                    @if ($isQuotationForm && $invoice->exists && $invoiceState !== 'cancelled' && ! $isFormReadonly)
                        <button
                            type="submit"
                            class="btn-primary"
                            formaction="{{ route('quotations.import-to-invoice', $invoice) }}"
                            formmethod="post"
                            onclick="var m=this.form.querySelector('input[name=_method]'); if(m){m.disabled=true;}"
                        >Import to Invoice</button>
                        <a class="btn-primary" href="{{ route('customer-invoices.index') }}">Back to Cash/Credit</a>
                    @endif
                    @if ($isCreditNoteForm && $invoice->exists && $invoiceState !== 'cancelled' && ! $isMovedToHolding)
                        <button
                            type="button"
                            class="btn-primary js-open-credit-import-wizard"
                            id="btn-credit-import-to-invoice"
                            data-import-url="{{ route('credit-notes.import-to-invoice', $invoice) }}"
                            title="Confirm staff password, then import credit note to customer invoice"
                        >Import to Invoice</button>
                    @endif
                    @if ($isCreditNoteForm && $invoice->exists && ! $isFormReadonly && ($invoice->payment_state ?? '') !== 'paid' && in_array($invoiceState, ['draft', 'posted', 'open'], true))
                        <button type="button" name="open_pay" value="1" class="btn-primary" id="btn-pay-invoice-cn" title="Open payment password (F12), then print after pay">Pay (F12)</button>
                    @endif
                    @if ($invoice->exists && in_array($invoiceState, ['draft', 'holding'], true) && ! $invoice->is_holding_invoice && ! $isQuotationForm && ! $isDebitNoteForm && ! $isFormReadonly)
                        {{-- Same as Pay: open staff password first, then save + park via hold_after_save. --}}
                        <button
                            type="button"
                            class="btn-secondary js-open-hold-wizard"
                            id="btn-hold-invoice"
                            title="Confirm staff password, then move this bill to holding"
                        >
                            {{ $isPackingForm || $isCreditNoteForm ? 'Save As Hold Bill' : 'Save As Holding Invoice' }}
                        </button>
                        <button type="button" class="js-open-hold-wizard" id="btn-hold-invoice-wizard" hidden aria-hidden="true" tabindex="-1"></button>
                    @endif
                    {{-- Credit notes: Pay only (no Post) — same as debit notes. --}}
                    @if ($canPrintInvoice)
                        <a
                            class="btn-secondary"
                            id="btn-print-invoice"
                            href="{{ route('customer-invoices.print', $invoice) }}"
                            data-print-overlay="1"
                            title="Open tax invoice print preview (F10)"
                        >Print Invoice(F10)</a>
                    @endif
                    @if ($canRebillInvoice)
                        <button
                            type="submit"
                            class="btn-secondary btn-rebill"
                            id="btn-rebill-invoice"
                            form="rebill-invoice-form"
                            title="Reopen this paid invoice as a draft so its items can be edited"
                        >Rebill</button>
                    @endif
                    @if ($canVerifyInvoice)
                        <button type="button" class="btn-primary js-open-verify-wizard" id="btn-verify-invoice">Verify</button>
                    @endif
                    </div>
                </div>
            </div>

            @if ($isDebitNoteForm)
                @include('pharmacy.customer-invoices.partials.debit-note-header', [
                    'debitNoteSuppliers' => $suppliers ?? collect(),
                    'debitNoteSourceInvoices' => $supplierInvoices ?? collect(),
                ])
            @else
            <section class="cci-card cci-customer-card">
                <div class="cci-card-head">
                    <h2 class="cci-card-title"><i class="fa fa-user" aria-hidden="true"></i> Customer Information</h2>
                </div>
                <div class="cci-card-body">
            {{-- Credit note: Customer (+ Doctor). Else: Customer / Doctor bill header. --}}
            <table class="invoice-header-table">
                <colgroup>
                    <col class="cci-col-label"><col class="cci-col-value">
                    <col class="cci-col-label"><col class="cci-col-value">
                    <col class="cci-col-label"><col class="cci-col-value">
                    <col class="cci-col-label"><col class="cci-col-value">
                </colgroup>
                <tbody>
                <tr>
                        <td class="invoice-header-label">Customer</td>
                        <td class="invoice-header-value">
                            <div class="invoice-customer-combobox" id="invoice-customer-combobox">
                                <input
                                    type="hidden"
                                    name="pharmacy_customer_id"
                                    id="invoice-customer"
                                    value="{{ $selectedCustomerId ?: '' }}"
                                    @if ($isCreditNoteForm) required @endif
                                >
                                <input
                                    type="text"
                                    id="invoice-customer-search"
                                    class="invoice-customer-search"
                                    value="{{ $selectedCustomerName }}"
                                    placeholder=""
                                    autocomplete="off"
                                    autofocus
                                    aria-autocomplete="list"
                                    aria-controls="invoice-customer-suggestions"
                                    aria-expanded="false"
                                >
                                <ul
                                    id="invoice-customer-suggestions"
                                    class="invoice-customer-suggestions"
                                    role="listbox"
                                    hidden
                                ></ul>
                                <p class="invoice-customer-hint" id="invoice-customer-hint" hidden></p>
                            </div>
                        </td>
                    <td class="invoice-header-label">Phone No</td>
                    <td class="invoice-header-value">
                        <input name="phone_no" id="invoice-phone" value="{{ old('phone_no', $invoice->phone_no) }}">
                    </td>
                    @unless ($isHoldingForm)
                        <td class="invoice-header-label">Payment Mode</td>
                        <td class="invoice-header-value">
                            <select name="payment_mode" id="payment-mode">
                                @foreach (['cash','credit','upi','card','cheque'] as $mode)
                                    <option value="{{ $mode }}" @selected(old('payment_mode', $invoice->payment_mode ?: 'cash') === $mode)>{{ ucfirst($mode) }}</option>
                                @endforeach
                            </select>
                        </td>
                    @else
                        <input type="hidden" name="payment_mode" id="payment-mode" value="{{ old('payment_mode', $invoice->payment_mode ?: 'cash') }}">
                    @endunless
                    <td class="invoice-header-label" id="responsible-label">Responsible <span class="req">*</span></td>
                    <td class="invoice-header-value">
                        @php
                            $selectedResponsibleId = old('responsible_person_id', $invoice->responsible_person_id);
                            $selectedResponsibleName = '';
                            foreach ($responsibles as $r) {
                                if ((string) $selectedResponsibleId === (string) $r->id) {
                                    $selectedResponsibleName = $r->name;
                                    break;
                                }
                            }
                        @endphp
                        <div
                            class="invoice-master-combobox"
                            data-select-only="1"
                            data-options-url="{{ route('masters.options', ['type' => 'responsibles']) }}"
                            @unless ($isPackingForm || $isCreditNoteForm)
                                data-create-url="{{ route('masters.responsibles.quick-store') }}"
                            @endunless
                        >
                            <select
                                name="responsible_person_id"
                                id="invoice-responsible"
                                class="invoice-master-select-sr"
                                tabindex="-1"
                                aria-hidden="true"
                            >
                                <option value="">—</option>
                                @foreach ($responsibles as $r)
                                    <option value="{{ $r->id }}" @selected((string) $selectedResponsibleId === (string) $r->id)>{{ $r->name }}</option>
                                @endforeach
                            </select>
                            <input
                                type="text"
                                id="invoice-responsible-search"
                                class="js-master-combobox-search"
                                value="{{ $selectedResponsibleName }}"
                                placeholder=""
                                autocomplete="off"
                                aria-autocomplete="list"
                                aria-expanded="false"
                            >
                            <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td class="invoice-header-label">GST Type</td>
                    <td class="invoice-header-value">
                        <select name="gst_type">
                            <option value="minus" @selected(old('gst_type', $invoice->gst_type ?: 'minus') === 'minus')>GST MINUS</option>
                            <option value="plus" @selected(old('gst_type', $invoice->gst_type) === 'plus')>GST PLUS</option>
                        </select>
                    </td>
                    <td class="invoice-header-label">Address</td>
                    <td class="invoice-header-value">
                        <input name="address" id="invoice-address" value="{{ old('address', $invoice->address) }}">
                    </td>
                    @unless ($isQuotationForm || $isHoldingForm || $isPackingForm || $isCreditNoteForm)
                        <td class="invoice-header-label">Expiry Medicine</td>
                        <td class="invoice-header-value invoice-header-check">
                            <input type="checkbox" name="expiry_medicine" id="expiry-medicine" value="1" @checked(old('expiry_medicine', $invoice->expiry_medicine)) title="When checked, Search Stock lists expired batches only">
                        </td>
                    @else
                        <input type="hidden" name="expiry_medicine" value="0">
                    @endunless
                    <td class="invoice-header-label">Doctor</td>
                    <td class="invoice-header-value">
                        @php
                            $selectedDoctorId = old('pharmacy_doctor_id', $invoice->pharmacy_doctor_id);
                            $selectedDoctorName = '';
                            foreach ($doctors as $doctor) {
                                if ((string) $selectedDoctorId === (string) $doctor->id) {
                                    $selectedDoctorName = $doctor->name;
                                    break;
                                }
                            }
                        @endphp
                        <div class="invoice-master-combobox" data-options-url="{{ route('masters.options', ['type' => 'doctors']) }}" data-create-url="{{ route('masters.doctors.quick-store') }}" data-edit-url="{{ route('masters.doctors.quick-update', ['doctor' => '__ID__']) }}">
                            <select
                                name="pharmacy_doctor_id"
                                id="invoice-doctor"
                                class="invoice-master-select-sr"
                                tabindex="-1"
                                aria-hidden="true"
                            >
                                <option value="">—</option>
                                @foreach ($doctors as $doctor)
                                    <option value="{{ $doctor->id }}" @selected((string) $selectedDoctorId === (string) $doctor->id)>{{ $doctor->name }}</option>
                                @endforeach
                            </select>
                            <input
                                type="text"
                                id="invoice-doctor-search"
                                class="js-master-combobox-search"
                                value="{{ $selectedDoctorName }}"
                                placeholder=""
                                autocomplete="off"
                                aria-autocomplete="list"
                                aria-expanded="false"
                            >
                            <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
                        </div>
                    </td>
                    @if ($isCreditNoteForm)
                        {{-- Keep source id for existing returns; select UI removed per credit-note form UX. --}}
                        <input type="hidden" name="source_supplier_invoice_id" id="source-supplier-invoice" value="{{ $selectedSourceSupplierInvoiceId ?: '' }}">
                    @endif
                    @if ($isQuotationForm)
                        <td class="invoice-header-label"></td>
                        <td class="invoice-header-value"></td>
                    @endif
                </tr>
                </tbody>
            </table>
                </div>
            </section>
            @endif

            @unless ($isQuotationForm)
                <div id="credit-limit-banner" class="cci-credit-banner" hidden>
                    <div class="cci-credit-banner-meta">
                        <span>Credit Limit: <strong id="credit-banner-limit">0.00</strong></span>
                        <span>Used: <strong id="credit-banner-used">0.00</strong></span>
                        <span>Remaining: <strong id="credit-banner-remaining">0.00</strong></span>
                    </div>
                    <p id="credit-limit-warning" class="cci-credit-warning" hidden>Credit Limit Exceeded.</p>
                </div>
            @endunless

            <section class="cci-card cci-items-card">
                <div class="cci-card-head">
                    <h2 class="cci-card-title"><i class="fa fa-cube" aria-hidden="true"></i> Items</h2>
                </div>
                <div class="cci-card-body">
            <div class="cci-lines-toolbar">
                @unless ($isQuotationForm)
                    <div class="cci-lines-tools">
                        <label class="cci-tool-label cci-tool-check">
                            Product Search
                            <input type="checkbox" name="product_search_enabled" id="product-search-enabled" value="1" @checked(old('product_search_enabled', $invoice->product_search_enabled ?? false))>
                        </label>
                        @include('pharmacy.customer-invoices.partials.expiry-legend', [
                            'infoId' => 'invoice-expiry-info',
                            'legendId' => 'invoice-expiry-legend',
                        ])
                        <span class="cci-tool-sep"></span>
                        <label class="cci-tool-label cci-tool-check">
                            Start
                            <input type="checkbox" id="cci-work-start" name="search_start" value="1">
                        </label>
                        <span class="cci-tool-sep"></span>
                        <button
                            type="button"
                            class="cci-action-btn cci-action-hold"
                            id="cci-work-hold-restart"
                            disabled
                            title="Hold pauses work hours; Restart resumes"
                        >Hold</button>
                        <span class="cci-work-elapsed" id="cci-work-elapsed" title="Work hours (excludes holds)">00:00</span>
                        <span class="cci-tool-sep"></span>
                        <label class="cci-tool-label cci-tool-check">
                            End
                            <input type="checkbox" id="cci-work-end" name="search_end" value="1">
                        </label>
                        <input type="hidden" name="timer_started_at" id="timer-started-at" value="{{ old('timer_started_at', $workTimerState['startedAt'] ?? '') }}">
                        <input type="hidden" name="timer_ended_at" id="timer-ended-at" value="{{ old('timer_ended_at', $workTimerState['endedAt'] ?? '') }}">
                        <input type="hidden" name="timer_break_seconds" id="timer-break-seconds" value="{{ old('timer_break_seconds', $workTimerState['totalBreakSeconds'] ?? 0) }}">
                        <input type="hidden" name="timer_breaks_json" id="timer-breaks-json" value="{{ old('timer_breaks_json', isset($workTimerState['breaks']) ? json_encode($workTimerState['breaks']) : '[]') }}">
                        <input type="hidden" name="timer_status" id="timer-status" value="{{ old('timer_status', $workTimerState['status'] ?? '') }}">
                        <input type="hidden" name="timer_work_ms" id="timer-work-ms" value="{{ old('timer_work_ms', $workTimerState['accumulatedWorkMs'] ?? 0) }}">
                    </div>
                @else
                    <div class="cci-lines-tools"></div>
                @endunless
                <div class="cci-lines-actions">
                    @unless ($isPaidInvoice)
                        <button type="button" class="cci-action-btn cci-action-danger" id="delete-selected-line" title="Delete one invoice line per click — no checkbox needed">Delete Line</button>
                        <button type="button" class="cci-action-btn cci-action-primary js-open-qr-scan" id="btn-scan-qr" title="Scan product QR to add a line">Scan QR</button>
                        <button type="button" class="cci-action-btn cci-action-primary js-open-stock-wizard">
                            {{ $isQuotationForm ? 'Search Stock' : 'Search Stock (F3)' }}
                        </button>
                    @endunless
                </div>
            </div>

            <div class="table-scroll ci-grid-scroll">
                <table class="pro-table invoice-lines-table" id="invoice-lines-table">
                    <thead>
                    <tr>
                        @if ($isDebitNoteForm)
                            <th style="width:15%">Product</th>
                            <th style="width:9%">Potency</th>
                            <th style="width:11%">Company</th>
                            <th style="width:5.5%">Batch</th>
                            <th style="width:8%">Pack</th>
                            <th style="width:8%">Group</th>
                            <th style="width:5%">Manf</th>
                            <th style="width:6%">Exp</th>
                            <th class="num" style="width:4.5%">MRP</th>
                            <th class="num" style="width:4%">Ordered Qty</th>
                            <th class="num" style="width:4%">Received Qty</th>
                            <th class="num" style="width:4%">Free Qty</th>
                            <th class="num" style="width:4%">Disc</th>
                            <th class="num" style="width:5%">Unit Price</th>
                            <th class="num" style="width:4%">Tax</th>
                            <th class="num" style="width:5%">Total</th>
                            <th style="width:7%">Rack</th>
                            <th class="actions-col">Del</th>
                        @else
                            <th style="width:15%">Product</th>
                            <th style="width:9%">Potency</th>
                            <th style="width:11%">Company</th>
                            <th style="width:6%">BATCH</th>
                            <th style="width:5.5%">MFG</th>
                            <th style="width:5.5%">EXP</th>
                            <th style="width:8%">Pack</th>
                            <th style="width:8%">Group</th>
                            <th class="num" style="width:4.5%">Qty</th>
                            <th class="num" style="width:4.5%">Mrp</th>
                            <th class="num" style="width:4%">Dis</th>
                            <th class="num" style="width:5%">Unit TP</th>
                            <th class="num" style="width:5%">Unit P</th>
                            <th class="num" style="width:4%">Tax</th>
                            <th class="num" style="width:5%">Tax Amt</th>
                            <th class="num" style="width:5%">Total</th>
                            <th style="width:5%">Hsn</th>
                            <th style="width:7%">Rack</th>
                            @unless ($isQuotationForm)
                                <th class="check-col" title="Select lines">
                                    <input type="checkbox" id="select-all-lines" title="Select all lines">
                                </th>
                            @endunless
                            <th class="actions-col">{{ $isQuotationForm ? 'DELETE' : 'Del' }}</th>
                        @endif
                    </tr>
                    </thead>
                    <tbody id="invoice-lines-body">
                    @php $existing = $invoice->lines ?? collect(); @endphp
                    @for ($i = 0; $i < max($isQuotationForm ? 1 : 3, $existing->count()); $i++)
                        @php $line = $existing[$i] ?? null; @endphp
                        @if ($isDebitNoteForm)
                            @include('pharmacy.customer-invoices.partials.debit-note-line-row', [
                                'i' => $i,
                                'line' => $line,
                            ])
                        @else
                            @include('pharmacy.customer-invoices.partials.line-row', [
                                'i' => $i,
                                'line' => $line,
                                'hideLineCheck' => $isQuotationForm,
                            ])
                        @endif
                    @endfor
                    </tbody>
                </table>
            </div>
            @unless ($isPaidInvoice)
                <button type="button" class="cci-add-line" id="add-invoice-line">+ Add a line</button>
            @endunless
                </div>
            </section>

            <div class="cci-mid-nav">
                <div>
                    @php
                        // Dropdown rows: "number - name - date", shared by every bill lookup.
                        $billPickerLabel = function (string $number, $bill): string {
                            return $number
                                .($bill->customer?->name ? ' - '.$bill->customer->name : '')
                                .' - '.(optional($bill->invoice_date)->format('Y-m-d') ?: '—');
                        };

                        $holdBillPickerRows = [];
                        foreach (($holdBills ?? []) as $holdBill) {
                            $holdBillNumber = $holdBill->displayNumber();
                            $holdBillPickerRows[] = [
                                'url' => url('/holding-invoices/'.$holdBill->id.'/edit'),
                                'number' => $holdBillNumber,
                                'label' => $billPickerLabel($holdBillNumber, $holdBill),
                            ];
                        }

                        $invoicePickerRows = [];
                        foreach (($lookupInvoices ?? []) as $lookupInvoice) {
                            $lookupInvoiceNumber = $lookupInvoice->invoice_number
                                ?: ($lookupInvoice->sequence_name ?: '#'.$lookupInvoice->id);
                            $invoicePickerRows[] = [
                                'url' => url('/customer-invoices/'.$lookupInvoice->id.'/edit'),
                                'number' => $lookupInvoiceNumber,
                                'label' => $billPickerLabel($lookupInvoiceNumber, $lookupInvoice),
                            ];
                        }

                        $packingSlipPickerRows = [];
                        foreach (($packingSlips ?? []) as $packingSlip) {
                            $packingSlipNumber = $packingSlip->sequence_name
                                ?: ($packingSlip->invoice_number ?: '#'.$packingSlip->id);
                            $packingSlipPickerRows[] = [
                                'url' => url('/packing-slips/'.$packingSlip->id.'/edit'),
                                'number' => $packingSlipNumber,
                                'label' => $billPickerLabel($packingSlipNumber, $packingSlip),
                            ];
                        }
                    @endphp
                    @if ($isPackingForm)
                        @include('pharmacy.customer-invoices.partials.bill-picker', [
                            'pickerId' => 'packing-slip-picker',
                            'caption' => 'Select Packing Slip',
                            'rows' => $packingSlipPickerRows,
                        ])
                        @include('pharmacy.customer-invoices.partials.bill-picker', [
                            'pickerId' => 'packing-customer-invoice-picker',
                            'caption' => 'Select Customer Invoice',
                            'rows' => $invoicePickerRows,
                        ])
                    @elseif ($isCreditNoteForm || $isDebitNoteForm || $isQuotationForm || ! $isHoldingForm)
                        @unless ($isDebitNoteForm)
                            @include('pharmacy.customer-invoices.partials.bill-picker', [
                                'pickerId' => 'hold-bill-picker',
                                'caption' => 'Select Hold Bill',
                                'rows' => $holdBillPickerRows,
                            ])
                            @unless ($isCreditNoteForm)
                                @include('pharmacy.customer-invoices.partials.bill-picker', [
                                    'pickerId' => 'customer-invoice-picker',
                                    'caption' => 'Select Customer Invoice',
                                    'rows' => $invoicePickerRows,
                                ])
                            @endunless
                        @endunless
                    @endif
                </div>
                <div class="cci-prev-next">
                    @php
                        $prevInvoice = null;
                        $nextInvoice = null;
                        $isLatestNavInvoice = false;
                        // New create shell (never saved after create) should always warn on leave.
                        $isNewCreatedNavInvoice = false;
                        if ($invoice->exists) {
                            $navQuery = \App\Models\CustomerInvoice::query();
                            if ($isCreditNoteForm) {
                                $navQuery->where('is_credit_note', true);
                            } elseif ($isDebitNoteForm) {
                                $navQuery->where('is_debit_note', true);
                            } elseif ($isQuotationForm) {
                                $navQuery->where('is_quotation_invoice', true);
                            } elseif ($isPackingForm) {
                                $navQuery->where('is_packing_invoice', true);
                            } elseif ($isHoldingForm) {
                                $navQuery->where('is_holding_invoice', true);
                            } elseif ($isB2bForm) {
                                // B2B Prev/Next walks the A### series only.
                                $navQuery->b2bBills();
                            } else {
                                // Customer invoice Prev/Next must never step into B2B (A###) bills.
                                $navQuery->regularCustomerBills();
                            }
                            $prevInvoice = (clone $navQuery)
                                ->where('id', '<', $invoice->id)
                                ->orderByDesc('id')
                                ->first();
                            $nextInvoice = (clone $navQuery)
                                ->where('id', '>', $invoice->id)
                                ->orderBy('id')
                                ->first();
                            $isLatestNavInvoice = $nextInvoice === null;
                            if ($invoice->created_at && $invoice->updated_at) {
                                $isNewCreatedNavInvoice = ! $invoice->updated_at->gt(
                                    $invoice->created_at->copy()->addSecond()
                                );
                            }
                        }
                    @endphp
                    @if ($invoice->exists)
                        @if ($prevInvoice)
                            <a class="btn-ghost btn-sm js-cci-nav-link" href="{{ route($prefix.'.edit', $prevInvoice) }}">Prev</a>
                        @else
                            <button type="button" class="btn-ghost btn-sm js-cci-nav-empty" data-cci-nav-empty="prev">Prev</button>
                        @endif
                        @if ($nextInvoice)
                            <a class="btn-ghost btn-sm js-cci-nav-link" href="{{ route($prefix.'.edit', $nextInvoice) }}">Next</a>
                        @else
                            <button type="button" class="btn-ghost btn-sm js-cci-nav-empty" data-cci-nav-empty="next">Next</button>
                        @endif
                    @else
                        <button type="button" class="btn-ghost btn-sm js-cci-nav-empty" data-cci-nav-empty="prev">Prev</button>
                        <button type="button" class="btn-ghost btn-sm js-cci-nav-empty" data-cci-nav-empty="next">Next</button>
                    @endif
                    <div class="flash flash-error cci-nav-empty-notice" id="cci-nav-empty-notice" hidden role="status" aria-live="polite">No records found</div>
                </div>
            </div>

            <div class="pay-modal" id="hold-bill-search-modal" hidden aria-hidden="true">
                <div class="pay-modal-backdrop js-close-hold-bill-search"></div>
                <div class="pay-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="hold-bill-search-title" style="width:min(720px,96vw);">
                    <div class="pay-modal-header">
                        <h2 id="hold-bill-search-title">Search: Hold Bill</h2>
                        <button type="button" class="pay-modal-close js-close-hold-bill-search" aria-label="Close">&times;</button>
                    </div>
                    <div class="pay-modal-body">
                        <input
                            type="search"
                            id="hold-bill-search-more-input"
                            class="pay-modal-input cci-hold-bill-modal-search"
                            placeholder="Search by number or customer…"
                            autocomplete="off"
                        >
                        <div class="cci-hold-bill-modal-results" id="hold-bill-search-more-results" role="listbox" aria-label="Hold bills"></div>
                        <p id="hold-bill-search-more-status" class="product-search-empty" aria-live="polite"></p>
                    </div>
                </div>
            </div>

            <div class="cci-summary-row">
                <table class="cci-summary-table">
                    @unless ($isDebitNoteForm)
                        <tr>
                            <td class="cci-summary-label">Discount Category</td>
                            <td>
                                <select name="discount_category_id" id="invoice-discount-category" title="Required for Customer Group Discount (company/group rules)">
                                    <option value="">—</option>
                                    @foreach ($discounts as $d)
                                        <option value="{{ $d->id }}" @selected(old('discount_category_id', $invoice->discount_category_id) == $d->id)>{{ $d->name }}</option>
                                    @endforeach
                                </select>
                                <p class="cci-discount-category-hint" id="discount-category-hint" hidden style="margin:0.25rem 0 0;font-size:0.78rem;color:#b45309;"></p>
                            </td>
                        </tr>
                    @else
                        {{-- Debit notes do not use customer discount groups. --}}
                    @endunless
                    @unless ($isQuotationForm)
                        @unless ($isDebitNoteForm)
                            <tr>
                                <td class="cci-summary-label">Discount Type</td>
                                <td>
                                    <select name="discount_type">
                                        <option value="percentage" @selected(old('discount_type', $invoice->discount_type ?: 'percentage') === 'percentage')>Percentage</option>
                                        <option value="amount" @selected(old('discount_type', $invoice->discount_type) === 'amount')>Amount</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td class="cci-summary-label">Discount Rate (%)</td>
                                <td><input type="number" step="0.01" name="discount_rate" value="{{ old('discount_rate', $invoice->discount_rate ?? 0) }}"></td>
                            </tr>
                        @else
                            <input type="hidden" name="discount_type" value="{{ old('discount_type', $invoice->discount_type ?: 'percentage') }}">
                            <input type="hidden" name="discount_rate" value="{{ old('discount_rate', $invoice->discount_rate ?? 0) }}">
                            <tr>
                                <td class="cci-summary-label">Bill Discount</td>
                                <td class="num">
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        id="bill-discount"
                                        name="expense_amt"
                                        value="{{ number_format((float) old('expense_amt', $invoice->expense_amt ?? $invoice->expense ?? 0), 2, '.', '') }}"
                                    >
                                </td>
                            </tr>
                            <input type="hidden" name="expense" value="{{ old('expense', $invoice->expense ?? 0) }}">
                        @endunless
                        <tr>
                            <td class="cci-summary-label">{{ $isDebitNoteForm ? 'Validated By' : 'Billed By' }}</td>
                            <td><input type="text" value="{{ $invoice->billedByUser?->name ?? auth()->user()?->name }}" readonly></td>
                        </tr>
                        @unless ($isDebitNoteForm)
                            <tr>
                                <td class="cci-summary-label">Verified By</td>
                                <td><input type="text" value="{{ $invoice->verifiedByUser?->name }}" readonly></td>
                            </tr>
                        @endunless
                    @else
                        <input type="hidden" name="discount_type" value="{{ old('discount_type', $invoice->discount_type ?: 'percentage') }}">
                        <input type="hidden" name="discount_rate" value="{{ old('discount_rate', $invoice->discount_rate ?? 0) }}">
                    @endunless
                </table>

                <table class="cci-summary-table">
                    <tr>
                        <td class="cci-summary-label">Subtotal</td>
                        <td class="num"><input type="number" step="0.01" id="summary-subtotal" value="{{ number_format((float) ($invoice->subtotal ?? 0), 2, '.', '') }}" readonly></td>
                    </tr>
                    @unless ($isQuotationForm)
                        <tr>
                            <td class="cci-summary-label">Discount Total</td>
                            <td class="num">
                                <input
                                    type="number"
                                    step="0.01"
                                    name="discount_total"
                                    id="summary-discount-total"
                                    value="{{ number_format((float) old('discount_total', $invoice->discount_total ?? 0), 2, '.', '') }}"
                                    @if ($isDebitNoteForm) readonly @endif
                                >
                            </td>
                        </tr>
                        <tr>
                            <td class="cci-summary-label">Tax</td>
                            <td class="num"><input type="number" step="0.01" id="summary-tax" value="{{ number_format((float) ($invoice->tax_total ?? 0), 2, '.', '') }}" readonly></td>
                        </tr>
                    @else
                        <input type="hidden" name="discount_total" id="summary-discount-total" value="{{ old('discount_total', $invoice->discount_total ?? 0) }}">
                        <input type="hidden" id="summary-tax" value="{{ number_format((float) ($invoice->tax_total ?? 0), 2, '.', '') }}">
                    @endunless
                </table>

                <table class="cci-summary-table">
                    @if ($isDebitNoteForm)
                        <input type="hidden" id="invoice-expense-amt" value="{{ old('expense_amt', $invoice->expense_amt ?? $invoice->expense ?? 0) }}">
                    @elseif (! $isCreditNoteForm)
                        <tr>
                            <td class="cci-summary-label">Expense Note</td>
                            <td><input type="text" name="expense_note" id="invoice-expense-note" value="{{ old('expense_note', $invoice->expense_note ?? '') }}" placeholder="Expense note" autocomplete="off"></td>
                        </tr>
                    @else
                        <input type="hidden" name="expense_note" id="invoice-expense-note" value="{{ old('expense_note', $invoice->expense_note ?? '') }}">
                    @endif
                    @unless ($isQuotationForm)
                        @unless ($isDebitNoteForm || $isCreditNoteForm)
                            <tr>
                                <td class="cci-summary-label">Expense Amt</td>
                                <td class="num"><input type="number" step="0.01" min="0" name="expense_amt" id="invoice-expense-amt" value="{{ old('expense_amt', $invoice->expense_amt ?? $invoice->expense ?? 0) }}" title="Included on F10 print after save"></td>
                            </tr>
                        @else
                            @unless ($isDebitNoteForm)
                                <input type="hidden" name="expense_amt" id="invoice-expense-amt" value="{{ old('expense_amt', $invoice->expense_amt ?? $invoice->expense ?? 0) }}">
                            @endunless
                        @endunless
                        <tr>
                            <td class="cci-summary-label">Total</td>
                            <td class="num"><input type="number" step="0.01" id="summary-total" value="{{ number_format((float) ($invoice->total ?? 0), 2, '.', '') }}" readonly></td>
                        </tr>
                        <tr>
                            <td class="cci-summary-label">Tax Amount</td>
                            <td class="num"><input type="number" step="0.01" id="summary-tax-amount" value="{{ number_format((float) ($invoice->tax_total ?? 0), 2, '.', '') }}" readonly></td>
                        </tr>
                        <tr>
                            <td class="cci-summary-label">Balance</td>
                            <td class="num"><input type="number" step="0.01" id="summary-balance" value="{{ number_format($invoice->outstandingBalance(), 2, '.', '') }}" readonly></td>
                        </tr>
                        @unless ($isDebitNoteForm)
                            <tr>
                                <td class="cci-summary-label">Old Balance</td>
                                <td class="num"><input type="number" step="0.01" id="summary-old-balance" value="{{ number_format($selectedCustomerOldBalance, 2, '.', '') }}" readonly></td>
                            </tr>
                        @else
                            <input type="hidden" id="summary-old-balance" value="{{ number_format($selectedCustomerOldBalance, 2, '.', '') }}">
                        @endunless
                    @else
                        <input type="hidden" name="expense_amt" id="invoice-expense-amt" value="{{ old('expense_amt', $invoice->expense_amt ?? $invoice->expense ?? 0) }}">
                        <input type="hidden" id="summary-total" value="{{ number_format((float) ($invoice->total ?? 0), 2, '.', '') }}">
                        <input type="hidden" id="summary-tax-amount" value="{{ number_format((float) ($invoice->tax_total ?? 0), 2, '.', '') }}">
                        <input type="hidden" id="summary-balance" value="{{ number_format($invoice->outstandingBalance(), 2, '.', '') }}">
                        <input type="hidden" id="summary-old-balance" value="{{ number_format($selectedCustomerOldBalance, 2, '.', '') }}">
                    @endunless
                </table>
            </div>

            @unless ($isQuotationForm || $isCreditNoteForm || $isDebitNoteForm)
                <div class="cci-footer-actions">
                    @if ($invoice->exists)
                        <a
                            class="btn-ghost btn-sm"
                            href="{{ route('customer-invoices.open-search', ['from' => $invoice->id]) }}"
                            target="cci-open-search"
                            rel="noopener"
                        >Open Search</a>
                    @else
                        <button type="button" class="btn-ghost btn-sm" disabled>Open Search</button>
                    @endif
                </div>
            @endunless
        </div>
    </form>

    @if ($invoice->exists && $invoiceState !== 'cancelled' && ! $hideMutatingHeaderActions)
        @php
            $discardMessage = (is_array($invoice->rebill_snapshot ?? null) && ! empty($invoice->rebill_snapshot))
                ? 'Discard this rebill? The bill will be restored to its previous paid state.'
                : ($invoice->saved_at === null
                    ? 'Discard this new invoice? The data you entered will be lost.'
                    : 'Discard changes? Your saved invoice will not be affected.');
        @endphp
        <form
            id="discard-changes-form"
            method="POST"
            action="{{ route('customer-invoices.discard', $invoice) }}"
            style="display:none"
            data-discard-message="{{ $discardMessage }}"
        >@csrf</form>
    @endif

    @if ($canRebillInvoice)
        {{-- Standalone form: submitting the main invoice form would run its line/credit validation. --}}
        <form id="rebill-invoice-form" method="post" action="{{ route($prefix.'.rebill', $invoice) }}" hidden>
            @csrf
        </form>
    @endif

    @if ($invoice->exists && in_array($invoiceState, ['draft', 'holding', 'moved_to_holding'], true) && ! $invoice->is_holding_invoice && ! $isQuotationForm && ! $isDebitNoteForm)
        @include('pharmacy.customer-invoices.partials.staff-password-wizard', [
            'wizardId' => 'hold-password-wizard',
            'title' => $isCreditNoteForm || $isPackingForm ? 'Save As Hold Bill' : 'Save As Holding Invoice',
            'formId' => 'hold-password-form',
            'action' => route('customer-invoices.hold', $invoice),
            'submitLabel' => $isCreditNoteForm || $isPackingForm ? 'Hold Bill' : 'Holding Invoice',
        ])
    @endif
    @if ($canVerifyInvoice ?? false)
        @include('pharmacy.customer-invoices.partials.verify-wizard', [
            'wizardId' => 'verify-password-wizard',
            'formId' => 'verify-password-form',
            'action' => route('customer-invoices.verify', $invoice),
            'returnPrefix' => $prefix,
        ])
    @endif
    @if ($canImportHoldingToInvoice)
        @include('pharmacy.customer-invoices.partials.staff-password-wizard', [
            'wizardId' => 'holding-import-password-wizard',
            'title' => 'Import to Invoice',
            'formId' => 'holding-import-password-form',
            'action' => route('holding-invoices.import-to-invoice', $invoice),
            'submitLabel' => 'Import',
        ])
    @endif
    @if ($isHoldingForm && $invoice->exists && $invoiceState !== 'cancelled' && $invoiceState !== 'moved')
        @include('pharmacy.customer-invoices.partials.staff-password-wizard', [
            'wizardId' => 'holding-f12-password-wizard',
            'title' => 'Confirm Holding Save',
            'formId' => 'holding-f12-password-form',
            'action' => route('holding-invoices.confirm-save', $invoice),
            'submitLabel' => 'Save & Print',
        ])
        <button type="button" class="js-open-holding-f12-wizard" id="btn-holding-f12-wizard" hidden aria-hidden="true" tabindex="-1"></button>
    @endif
    @if ($isPackingForm && $invoice->exists && $invoiceState !== 'cancelled' && $invoiceState !== 'moved')
        @include('pharmacy.customer-invoices.partials.staff-password-wizard', [
            'wizardId' => 'packing-f12-password-wizard',
            'title' => 'Confirm Packing Slip Save',
            'formId' => 'packing-f12-password-form',
            'action' => route('packing-slips.confirm-save', $invoice),
            'submitLabel' => 'Save & Print',
        ])
        <button type="button" class="js-open-packing-f12-wizard" id="btn-packing-f12-wizard" hidden aria-hidden="true" tabindex="-1"></button>
    @endif
    @if ($isCreditNoteForm && $invoice->exists && ! $isMovedToHolding && $invoiceState !== 'cancelled')
        @include('pharmacy.customer-invoices.partials.staff-password-wizard', [
            'wizardId' => 'credit-import-password-wizard',
            'title' => 'Import to Invoice',
            'formId' => 'credit-import-password-form',
            'action' => route('credit-notes.import-to-invoice', $invoice),
            'submitLabel' => 'Import',
        ])
    @endif
    @if ($invoice->exists && $invoiceState !== 'cancelled' && ! $isMovedToHolding)
        @include('pharmacy.customer-invoices.partials.staff-password-wizard', [
            'wizardId' => 'cancel-password-wizard',
            'title' => 'Cancel Invoice',
            'formId' => 'cancel-password-form',
            'action' => route('customer-invoices.cancel', $invoice),
            'submitLabel' => 'Cancel Invoice',
        ])
    @endif
    @if (
        $invoice->exists
        && ! $isHoldingForm
        && ! $isQuotationForm
        && ! $isPackingForm
        && ! $isMovedToHolding
        && in_array($invoiceState, ['draft', 'holding', 'posted', 'open'], true)
        && ($invoice->payment_state ?? '') !== 'paid'
    )
        {{-- Both are rendered: the header buttons switch live with the payment mode. --}}
        @include('pharmacy.customer-invoices.partials.paid-wizard', ['invoice' => $invoice])
        @include('pharmacy.customer-invoices.partials.pay-modal', ['invoice' => $invoice])
    @endif

        @if ($invoice->exists && ! $isQuotationForm)
            @php
                // html=1 + from_pay=1: after-pay overlay. Parent autoPrint once (no iframe autoprint —
                // that opened the preview a second time and needed Cancel twice).
                $printRoute = $isCreditNoteForm ? 'credit-notes.print' : 'customer-invoices.print';
                $printAfterPayPath = session('print_after_pay_id')
                    ? rtrim((string) parse_url(
                        route($printRoute, (int) session('print_after_pay_id')),
                        PHP_URL_PATH
                    ), '/').'?html=1&from_pay=1'
                    : null;
                $currentPrintPath = rtrim((string) parse_url(
                    route($printRoute, $invoice),
                    PHP_URL_PATH
                ), '/').'?html=1';
                $newInvoicePath = parse_url(route($prefix.'.create'), PHP_URL_PATH) ?: '/'.$prefix.'/create';
            @endphp
        <div
            id="pay-print-overlay"
            @if (! $printAfterPayPath) hidden aria-hidden="true" @else aria-hidden="false" @endif
            data-current-print-path="{{ $currentPrintPath }}"
            data-auto-print-path="{{ $printAfterPayPath ?? '' }}"
            data-new-invoice-url="{{ $newInvoicePath }}"
            style="position:fixed;inset:0;z-index:100000;background:#fff;flex-direction:column;{{ $printAfterPayPath ? 'display:flex;' : 'display:none;' }}"
            aria-label="Print invoice"
        >
            <div style="flex:0 0 auto;display:flex;justify-content:flex-end;gap:0.5rem;padding:0.5rem 0.75rem;background:#0f172a;position:relative;z-index:2;">
                <button type="button" id="pay-print-overlay-print" class="btn-primary" style="margin:0;pointer-events:auto;">
                    Print
                </button>
                <button type="button" id="pay-print-overlay-close" class="btn-primary" style="margin:0;pointer-events:auto;">
                    Close
                </button>
            </div>
            <iframe
                id="pay-print-frame"
                title="Print invoice"
                src="{{ $printAfterPayPath ?: 'about:blank' }}"
                style="flex:1 1 auto;width:100%;height:100%;border:0;background:#fff;"
            ></iframe>
        </div>
        <iframe
            id="ci-hidden-print-frame"
            title="Invoice print"
            aria-hidden="true"
            tabindex="-1"
            src="about:blank"
            style="position:fixed;left:-10000px;top:0;width:1px;height:1px;border:0;opacity:0;pointer-events:none;"
        ></iframe>
        <script>
        (function () {
            var overlay = document.getElementById('pay-print-overlay');
            var frame = document.getElementById('pay-print-frame');
            var printPending = false;
            var printTimer = null;
            var closingToNew = false;
            var frameAfterPrintBound = false;
            var frameLoadedPath = false;
            var systemPrintWatch = null;
            var systemPrintBlurred = false;
            var directPrintFrame = document.getElementById('ci-hidden-print-frame');
            var directPrintActive = false;
            var directPrintBusy = false;
            var directPrintLoaded = false;
            var directPrintWatch = null;
            var directPrintBlurred = false;
            var directPrintBlurHandler = null;
            var focusProductOnClose = @json((bool) session('print_after_pay_id'));

            function withHtmlPrintParam(path) {
                if (!path || path === 'about:blank') {
                    return path;
                }
                if (String(path).indexOf('html=1') !== -1) {
                    return path;
                }
                return String(path) + (String(path).indexOf('?') === -1 ? '?' : '&') + 'html=1';
            }

            function bindFrameAfterPrint() {
                if (!frame || !frame.contentWindow || frameAfterPrintBound) {
                    return;
                }
                try {
                    frame.contentWindow.addEventListener('afterprint', function () {
                        // Preview closed → close overlay HTML (stay on current invoice form).
                        closePayPrintOverlay();
                    });
                    frameAfterPrintBound = true;
                } catch (err) {}
            }

            function printPathFromHref(href) {
                if (!href) {
                    return '';
                }
                try {
                    var url = new URL(href, window.location.origin);
                    return withHtmlPrintParam(url.pathname + (url.search || ''));
                } catch (err) {
                    return withHtmlPrintParam(String(href).split('#')[0]);
                }
            }

            function bindFrameAfterPrint() {
                // Printing must not close the preview. When the browser fires
                // afterprint without showing a print window (blocked or instant
                // print) the old auto-close made the preview flash away and jump to
                // a new invoice. Only the explicit Close / New Invoice button leaves
                // the invoice now.
                frameAfterPrintBound = true;
            }

            function triggerFramePrint() {
                if (!frame) {
                    return;
                }
                bindFrameAfterPrint();
                try {
                    if (frame.contentWindow) {
                        frame.contentWindow.focus();
                        frame.contentWindow.print();
                        return;
                    }
                } catch (err) {}
                if (frame.src && frame.src !== 'about:blank') {
                    window.open(frame.src, '_blank');
                }
            }

            function scheduleFramePrint() {
                printPending = true;
                if (printTimer) {
                    window.clearTimeout(printTimer);
                }
                printTimer = window.setTimeout(function () {
                    if (!printPending) {
                        return;
                    }
                    printPending = false;
                    triggerFramePrint();
                }, 350);
            }

            // Chrome sometimes skips the iframe afterprint when the system print
            // preview is cancelled. In auto-print mode, close the overlay once the
            // window regains focus after the preview was open.
            function watchSystemPrintClose() {
                systemPrintBlurred = false;
                if (systemPrintWatch) {
                    window.clearInterval(systemPrintWatch);
                }
                window.addEventListener('blur', function () {
                    systemPrintBlurred = true;
                }, { once: true });
                var started = Date.now();
                systemPrintWatch = window.setInterval(function () {
                    if (!overlay || overlay.hidden || Date.now() - started > 60000) {
                        window.clearInterval(systemPrintWatch);
                        systemPrintWatch = null;
                        return;
                    }
                    if (systemPrintBlurred && document.hasFocus()) {
                        window.clearInterval(systemPrintWatch);
                        systemPrintWatch = null;
                        window.setTimeout(function () {
                            if (overlay && !overlay.hidden) {
                                dismissPayPrintOverlay();
                            }
                        }, 200);
                    }
                }, 400);
            }

            // Fallback for browsers that fire afterprint on the top document only.
            window.addEventListener('afterprint', function () {
                if (directPrintActive) {
                    finishDirectInvoicePrint();
                    return;
                }
                if (overlay && !overlay.hidden) {
                    dismissPayPrintOverlay();
                }
            });

            function closePayPrintOverlay() {
                printPending = false;
                if (printTimer) {
                    window.clearTimeout(printTimer);
                    printTimer = null;
                }
                if (!overlay) {
                    return;
                }
                overlay.hidden = true;
                overlay.setAttribute('aria-hidden', 'true');
                overlay.style.display = 'none';
                if (frame) {
                    // Detach first: the auto-print onload handler would otherwise
                    // re-open the print preview when the iframe is blanked.
                    frame.onload = null;
                    frame.src = 'about:blank';
                }
                frameAfterPrintBound = false;
                frameLoadedPath = false;
                if (focusProductOnClose && typeof window.pharmacyFocusProductField === 'function') {
                    window.setTimeout(window.pharmacyFocusProductField, 0);
                }
            }

            function closePrintOverlayAndOpenNewInvoice() {
                if (closingToNew) {
                    return;
                }
                closingToNew = true;
                var newUrl = overlay
                    ? String(overlay.getAttribute('data-new-invoice-url') || '/customer-invoices/create')
                    : '/customer-invoices/create';
                closePayPrintOverlay();
                window.location.replace(newUrl);
            }

            // Credit notes after Pay: any overlay dismiss (print done, Close, Esc)
            // must open a fresh credit note. Cash/credit Cancel stays on the paid bill.
            function dismissPayPrintOverlay() {
                @if ($isCreditNoteForm)
                closePrintOverlayAndOpenNewInvoice();
                @else
                closePayPrintOverlay();
                @endif
            }

            function syncNumericExpenseNoteToAmt() {
                var amtEl = document.getElementById('invoice-expense-amt');
                var noteEl = document.getElementById('invoice-expense-note');
                if (!amtEl || !noteEl || noteEl.tagName !== 'INPUT') {
                    return;
                }
                var raw = String(noteEl.value || '').trim();
                if (!/^\d+(?:\.\d{1,2})?$/.test(raw)) {
                    return;
                }
                var current = parseFloat(String(amtEl.value || '0').replace(/,/g, ''));
                if (isFinite(current) && current > 0.004) {
                    return;
                }
                amtEl.value = raw;
                noteEl.value = '';
            }

            function liveExpenseQueryString() {
                syncNumericExpenseNoteToAmt();
                var parts = [];
                var amtEl = document.getElementById('invoice-expense-amt');
                var noteEl = document.getElementById('invoice-expense-note');
                var amt = amtEl ? parseFloat(String(amtEl.value || '0').replace(/,/g, '')) : 0;
                if (isFinite(amt) && amt > 0.004) {
                    parts.push('expense_amt=' + encodeURIComponent(amt.toFixed(2)));
                }
                if (noteEl && noteEl.tagName === 'INPUT') {
                    var note = String(noteEl.value || '').trim();
                    if (note !== '') {
                        parts.push('expense_note=' + encodeURIComponent(note));
                    }
                }
                return parts.join('&');
            }

            function appendLiveExpenseToPrintPath(path) {
                path = withHtmlPrintParam(path);
                var q = liveExpenseQueryString();
                if (!q) {
                    return path;
                }
                return path + (String(path).indexOf('?') === -1 ? '?' : '&') + q;
            }

            function persistInvoiceFormForPrint() {
                var invoiceForm = document.getElementById('invoice-form');
                if (!invoiceForm) {
                    return Promise.resolve(false);
                }
                // Holding bills stay mostly readonly, but expense must still persist for print.
                var isHoldingForm = invoiceForm.getAttribute('data-is-holding') === '1';
                if (invoiceForm.getAttribute('data-paid-readonly') === '1' && !isHoldingForm) {
                    return Promise.resolve(false);
                }
                syncNumericExpenseNoteToAmt();
                var fd = new FormData(invoiceForm);
                fd.delete('open_print');
                return fetch(invoiceForm.getAttribute('action'), {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html'
                    }
                }).then(function (response) {
                    if (!response || !response.ok) {
                        return false;
                    }
                    var responsePath = '';
                    try {
                        responsePath = new URL(response.url, window.location.origin).pathname.replace(/\/+$/, '');
                    } catch (err) {}
                    var currentPath = String(window.location.pathname || '').replace(/\/+$/, '');
                    if (responsePath && currentPath && responsePath !== currentPath) {
                        return false;
                    }
                    return response.text().then(function (html) {
                        // Parse the returned edit page; the top flash tells success vs validation error.
                        try {
                            var doc = new DOMParser().parseFromString(html, 'text/html');
                            var flash = doc.querySelector('.invoice-form-page > .flash');
                            return !(flash && flash.classList.contains('flash-error'));
                        } catch (err) {
                            return false;
                        }
                    });
                }).catch(function () {
                    return false;
                });
            }

            function saveInvoiceForDirectPrint() {
                var invoiceForm = document.getElementById('invoice-form');
                if (!invoiceForm) {
                    return Promise.resolve(false);
                }
                var isHoldingForm = invoiceForm.getAttribute('data-is-holding') === '1';
                if (invoiceForm.getAttribute('data-paid-readonly') === '1' && !isHoldingForm) {
                    // Paid / read-only bill: nothing to save, print the saved invoice.
                    return Promise.resolve(true);
                }
                return persistInvoiceFormForPrint();
            }

            function currentInvoicePrintPath() {
                var printBtn = document.getElementById('btn-print-invoice');
                var path = printBtn && printBtn.getAttribute('href')
                    ? printPathFromHref(printBtn.getAttribute('href'))
                    : '';
                if (!path && overlay) {
                    path = overlay.getAttribute('data-current-print-path') || '';
                }
                if (!path) {
                    return '';
                }
                return normalizePrintPath(appendLiveExpenseToPrintPath(path));
            }

            function finishDirectInvoicePrint() {
                if (!directPrintActive) {
                    return;
                }
                directPrintActive = false;
                directPrintBusy = false;
                directPrintLoaded = false;
                if (directPrintWatch) {
                    window.clearInterval(directPrintWatch);
                    directPrintWatch = null;
                }
                if (directPrintBlurHandler) {
                    window.removeEventListener('blur', directPrintBlurHandler);
                    directPrintBlurHandler = null;
                }
                if (directPrintFrame) {
                    directPrintFrame.onload = null;
                    if (String(directPrintFrame.getAttribute('src') || '') !== 'about:blank') {
                        directPrintFrame.src = 'about:blank';
                    }
                }
                window.setTimeout(function () {
                    if (typeof window.pharmacyFocusProductField === 'function') {
                        window.pharmacyFocusProductField();
                    }
                }, 50);
            }

            function watchDirectPrintClose() {
                directPrintBlurred = false;
                if (directPrintWatch) {
                    window.clearInterval(directPrintWatch);
                    directPrintWatch = null;
                }
                if (directPrintBlurHandler) {
                    window.removeEventListener('blur', directPrintBlurHandler);
                }
                directPrintBlurHandler = function () {
                    directPrintBlurred = true;
                };
                window.addEventListener('blur', directPrintBlurHandler, { once: true });
                var started = Date.now();
                directPrintWatch = window.setInterval(function () {
                    if (!directPrintActive || Date.now() - started > 60000) {
                        window.clearInterval(directPrintWatch);
                        directPrintWatch = null;
                        return;
                    }
                    if (directPrintBlurred && document.hasFocus()) {
                        window.clearInterval(directPrintWatch);
                        directPrintWatch = null;
                        window.setTimeout(function () {
                            if (directPrintActive) {
                                finishDirectInvoicePrint();
                            }
                        }, 200);
                    }
                }, 300);
            }

            function openHiddenInvoicePrint(path) {
                if (!directPrintFrame || !path) {
                    directPrintActive = false;
                    directPrintBusy = false;
                    return;
                }
                directPrintActive = true;
                directPrintLoaded = false;
                var separator = path.indexOf('?') === -1 ? '?' : '&';
                directPrintFrame.onload = function () {
                    if (!directPrintActive || directPrintLoaded) {
                        return;
                    }
                    var frameWindow = null;
                    try {
                        frameWindow = directPrintFrame.contentWindow;
                        if (!frameWindow || !directPrintFrame.contentDocument) {
                            return;
                        }
                        var frameHref = String(frameWindow.location.href || '');
                        if (!frameHref || frameHref === 'about:blank') {
                            return;
                        }
                    } catch (err) {
                        return;
                    }
                    directPrintLoaded = true;
                    try {
                        frameWindow.addEventListener('afterprint', finishDirectInvoicePrint);
                    } catch (err) {}
                    watchDirectPrintClose();
                    try {
                        frameWindow.focus();
                        frameWindow.print();
                    } catch (err) {
                        finishDirectInvoicePrint();
                    }
                };
                directPrintFrame.src = path + separator + '_ci_print=' + Date.now();
            }

            function printCurrentInvoiceDirect() {
                if (directPrintBusy) {
                    return;
                }
                var path = currentInvoicePrintPath();
                if (!path) {
                    return;
                }
                directPrintBusy = true;
                saveInvoiceForDirectPrint().then(function (saved) {
                    if (!saved) {
                        directPrintBusy = false;
                        return;
                    }
                    openHiddenInvoicePrint(path);
                }).catch(function () {
                    directPrintBusy = false;
                });
            }

            function normalizePrintPath(path) {
                path = String(path || '');
                try {
                    var url = new URL(path, window.location.origin);
                    return withHtmlPrintParam(url.pathname + (url.search || ''));
                } catch (err) {
                    return withHtmlPrintParam(path);
                }
            }

            function frameShowsPath(path) {
                if (!frame) {
                    return false;
                }
                var raw = frame.getAttribute('src') || '';
                if (!raw || raw === 'about:blank') {
                    return false;
                }
                return normalizePrintPath(raw) === normalizePrintPath(path);
            }

            function frameHasLoadedPath(path) {
                if (!frameShowsPath(path)) {
                    return false;
                }
                try {
                    var doc = frame.contentDocument;
                    return !!doc && doc.readyState === 'complete';
                } catch (err) {
                    return false;
                }
            }

            function openPharmacyPrintOverlay(path, options) {
                options = options || {};
                if (!overlay || !frame || !path) {
                    return false;
                }
                path = options.skipExpenseAppend ? withHtmlPrintParam(path) : appendLiveExpenseToPrintPath(path);
                path = normalizePrintPath(path);
                var autoPrint = options.autoPrint === true;
                closingToNew = false;
                frameAfterPrintBound = false;
                overlay.hidden = false;
                overlay.removeAttribute('hidden');
                overlay.setAttribute('aria-hidden', 'false');
                overlay.style.display = 'flex';
                printPending = autoPrint;
                if (autoPrint) {
                    watchSystemPrintClose();
                }

                frameLoadedPath = frameHasLoadedPath(path);
                frame.onload = function () {
                    frameLoadedPath = true;
                    bindFrameAfterPrint();
                    if (autoPrint && overlay && !overlay.hidden) {
                        scheduleFramePrint();
                    }
                };

                // After-pay / F10: if preview is already loaded, do not blank the iframe
                // (that previously left the print screen empty). Never print before the
                // preview document is ready: that printed the invoice form behind it and
                // the second print re-opened after Cancel.
                if (frameShowsPath(path)) {
                    bindFrameAfterPrint();
                    if (autoPrint && frameLoadedPath) {
                        scheduleFramePrint();
                    }
                    return true;
                }

                frameLoadedPath = false;
                frame.src = path;
                return true;
            }

            // Cancel/Close return to the existing invoice; Print/F10 do not navigate away.
            window.closePharmacyPrintOverlay = closePayPrintOverlay;
            window.closePharmacyPrintOverlayAndOpenNew = closePrintOverlayAndOpenNewInvoice;
            window.openPharmacyPrintOverlay = openPharmacyPrintOverlay;
            window.pharmacyPrintCurrentInvoice = printCurrentInvoiceDirect;
            window.pharmacyAppendLiveExpenseToPrintPath = appendLiveExpenseToPrintPath;
            window.pharmacyPersistInvoiceFormForPrint = persistInvoiceFormForPrint;

            var closeBtn = document.getElementById('pay-print-overlay-close');
            if (closeBtn) {
                closeBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    // Credit notes: Close after Pay starts a new credit note.
                    // Cash/credit: Close returns to the paid bill form.
                    dismissPayPrintOverlay();
                });
            }

            var overlayPrintBtn = document.getElementById('pay-print-overlay-print');
            if (overlayPrintBtn) {
                overlayPrintBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    triggerFramePrint();
                });
            }

            var invoicePrintBtn = document.getElementById('btn-print-invoice');
            if (invoicePrintBtn) {
                invoicePrintBtn.addEventListener('click', function (e) {
                    if (invoicePrintBtn.getAttribute('data-print-overlay') !== '1') {
                        return;
                    }
                    e.preventDefault();
                    printCurrentInvoiceDirect();
                });
            }

            window.addEventListener('message', function (event) {
                var data = event.data || {};
                if (data.type === 'pharmacy-print-done') {
                    closePrintOverlayAndOpenNewInvoice();
                }
                if (data.type === 'pharmacy-print-close') {
                    closePayPrintOverlay();
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && overlay && !overlay.hidden) {
                    dismissPayPrintOverlay();
                }
            });

            // After successful Pay only (server flash / print_paid). Never open print from a
            // client stash left behind by Enter on a failed staff-password attempt.
            var autoPath = overlay ? String(overlay.getAttribute('data-auto-print-path') || '') : '';
            try {
                sessionStorage.removeItem('cci_print_after_pay_id');
            } catch (err) {}
            if (autoPath) {
                // After pay: show paid-invoice print + system preview; closing preview closes overlay.
                openPharmacyPrintOverlay(autoPath, {
                    autoPrint: true,
                    skipExpenseAppend: true
                });
            }
        })();
        </script>
    @endif

    <div class="invoice-line-toast" id="invoice-line-toast" role="status" aria-live="polite" hidden></div>

    <div class="stock-wizard" id="stock-wizard" hidden aria-hidden="true">
        <div class="stock-wizard-backdrop js-close-stock-wizard"></div>
        <div class="stock-wizard-dialog is-loading" id="stock-wizard-dialog" role="dialog" aria-modal="true" aria-labelledby="stock-wizard-title">
            <div class="stock-wizard-loading" id="stock-wizard-loading" role="status">Loading stock…</div>
            <div class="stock-wizard-header">
                <h2 id="stock-wizard-title">Stock Entry</h2>
                <button type="button" class="stock-wizard-close js-close-stock-wizard" aria-label="Close">&times;</button>
            </div>
            <iframe
                id="stock-wizard-frame"
                class="stock-wizard-frame"
                title="Stock Entry"
                src="about:blank"
                data-src="{{ route('stock.entries.index', ['wizard' => 1]) }}"
            ></iframe>
        </div>
    </div>

    <div class="qr-scan-wizard" id="qr-scan-wizard" hidden aria-hidden="true">
        <div class="qr-scan-backdrop js-close-qr-scan"></div>
        <div class="qr-scan-dialog" role="dialog" aria-modal="true" aria-labelledby="qr-scan-title">
            <div class="qr-scan-header">
                <h2 id="qr-scan-title">Scan QR</h2>
                <button type="button" class="qr-scan-close js-close-qr-scan" aria-label="Close">&times;</button>
            </div>
            <div class="qr-scan-body">
                <p class="qr-scan-hint">Point the camera at the product QR, or use a USB scanner / paste into the field below.</p>
                <div class="qr-scan-camera-wrap" id="qr-scan-camera-wrap">
                    <div id="qr-scan-reader"></div>
                </div>
                <div class="qr-scan-camera-actions">
                    <button type="button" class="btn-primary btn-sm" id="qr-scan-start-camera">Start Camera</button>
                    <button type="button" class="btn-ghost btn-sm" id="qr-scan-stop-camera" hidden>Stop Camera</button>
                </div>
                <label class="qr-scan-label">QR / Barcode
                    <input type="text" id="qr-scan-input" class="qr-scan-input" autocomplete="off" spellcheck="false" placeholder="Scan or paste QR…">
                </label>
                <label class="qr-scan-label">Qty
                    <input type="number" id="qr-scan-qty" class="qr-scan-qty" min="0.01" step="0.01" value="1">
                </label>
                <p class="qr-scan-error" id="qr-scan-error" role="alert"></p>
                <div class="qr-scan-actions">
                    <button type="button" class="btn-ghost btn-sm js-close-qr-scan">Cancel</button>
                    <button type="button" class="btn-primary btn-sm" id="qr-scan-add">Add Product</button>
                </div>
            </div>
        </div>
    </div>

    <div class="product-search-wizard" id="product-search-wizard" hidden aria-hidden="true">
        <div class="product-search-backdrop js-close-product-search"></div>
        <div class="product-search-dialog" role="dialog" aria-modal="true" aria-labelledby="product-search-title">
            <div class="product-search-header">
                <div class="product-search-title-wrap">
                    <h2 id="product-search-title">Product Search</h2>
                    @include('pharmacy.customer-invoices.partials.expiry-legend')
                </div>
                <button type="button" class="product-search-close js-close-product-search" aria-label="Close">&times;</button>
            </div>
            <div class="product-search-meta">
                <span>Selected Potency — <strong id="product-search-potency">—</strong></span>
                <span>Selected Item — <strong id="product-search-item">—</strong></span>
            </div>
            <div class="product-search-body">
                <div class="product-search-pane" id="product-search-pane-potency">
                    <div class="product-search-pane-title">Potency</div>
                    <div class="product-search-pane-list" id="product-search-potency-list" role="listbox" aria-label="Potency"></div>
                </div>
                <div class="product-search-pane" id="product-search-pane-brand">
                    <div class="product-search-pane-title">Company / Pack / Stock</div>
                    <div class="product-search-pane-list" id="product-search-brand-list" role="listbox" aria-label="Company Pack Stock"></div>
                </div>
                <div class="product-search-pane">
                    <div class="product-search-pane-title">Stock</div>
                    <div class="product-search-grid-wrap">
                        <table class="product-search-table" id="product-search-table">
                            <thead>
                            <tr>
                                <th>Qty ▾</th>
                                <th>Stock ▾</th>
                                <th>Rack ▾</th>
                                <th>SRate ▾</th>
                                <th>MRP ▾</th>
                                <th>Batch ▾</th>
                                <th>Expiry ▾</th>
                            </tr>
                            </thead>
                            <tbody id="product-search-tbody"></tbody>
                        </table>
                        <p class="product-search-empty" id="product-search-empty" hidden>No stock for this selection.</p>
                    </div>
                </div>
            </div>
            <div class="product-search-alert" id="product-search-alert" role="alert" hidden></div>
        </div>
    </div>
</div>

@php
    $lineRowTemplateHtml = $isDebitNoteForm
        ? view('pharmacy.customer-invoices.partials.debit-note-line-row', [
            'i' => '__I__',
            'line' => null,
            'medicines' => $medicines,
            'potencies' => $potencies,
            'companies' => $companies,
            'packings' => $packings,
            'groups' => $groups,
            'racks' => $racks ?? collect(),
        ])->render()
        : view('pharmacy.customer-invoices.partials.line-row', [
            'i' => '__I__',
            'line' => null,
            'medicines' => $medicines,
            'potencies' => $potencies,
            'companies' => $companies,
            'packings' => $packings,
            'groups' => $groups,
            'racks' => $racks ?? collect(),
            'hideLineCheck' => $isQuotationForm,
        ])->render();
@endphp
<template id="invoice-line-row-tpl">{!! $lineRowTemplateHtml !!}</template>

<div class="pay-modal" id="cci-nav-confirm-modal" hidden aria-hidden="true">
    <div class="pay-modal-backdrop" data-cci-nav-cancel></div>
    <div class="pay-modal-dialog pay-modal-dialog-sm" role="dialog" aria-modal="true" aria-labelledby="cci-nav-confirm-title">
        <div class="pay-modal-header">
            <h2 id="cci-nav-confirm-title">{{ $isNewCreatedNavInvoice ? 'Save this record?' : 'Save changes?' }}</h2>
            <button type="button" class="pay-modal-close" data-cci-nav-cancel aria-label="Close">&times;</button>
        </div>
        <div class="pay-modal-body">
            <p style="margin:0 0 0.85rem;color:#334155;line-height:1.45;">
                @if ($isNewCreatedNavInvoice)
                    Do you want to save this record, or discard this record before leaving?
                @else
                    Do you want to save your changes, or discard your edits before leaving? The saved invoice will remain unchanged.
                @endif
            </p>
            <div class="pay-modal-footer pay-modal-footer-start">
                <button type="button" class="btn-primary" id="cci-nav-confirm-save">{{ $isNewCreatedNavInvoice ? 'Save this record' : 'Save changes' }}</button>
                <button type="button" class="btn-danger" id="cci-nav-confirm-discard">{{ $isNewCreatedNavInvoice ? 'Discard this record' : 'Discard changes' }}</button>
                <button type="button" class="btn-ghost" data-cci-nav-cancel>Cancel</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/pharmacy/invoice-master-combobox.js') }}?v={{ @filemtime(public_path('js/pharmacy/invoice-master-combobox.js')) ?: time() }}"></script>
{{-- Standalone F12: must not depend on the large invoice IIFE (errors there used to kill Pay). --}}
<script>
(function setupInvoiceF12Shortcut() {
    var f12Busy = false;

    function isF12(e) {
        return e.key === 'F12' || e.code === 'F12' || e.keyCode === 123;
    }

    function triggerInvoiceF12() {
        if (f12Busy) {
            return;
        }
        f12Busy = true;
        window.setTimeout(function () { f12Busy = false; }, 400);

        var form = document.getElementById('invoice-form');
        if (!form) {
            return;
        }
        if (form.getAttribute('data-paid-readonly') === '1') {
            // Read-only holding / packing bills: F12 opens the password wizard
            // directly (Save & Print lives in that popup).
            if (form.getAttribute('data-is-holding') === '1') {
                var lockedWizard = document.getElementById('btn-holding-f12-wizard');
                if (lockedWizard) {
                    lockedWizard.click();
                }
            } else if (form.getAttribute('data-is-packing') === '1') {
                var lockedPackingWizard = document.getElementById('btn-packing-f12-wizard');
                if (lockedPackingWizard) {
                    lockedPackingWizard.click();
                }
            }
            return;
        }

        // Holding: F12 = Save then staff password confirm.
        if (form.getAttribute('data-is-holding') === '1') {
            var holdingSave = document.getElementById('btn-save-invoice');
            if (holdingSave && !holdingSave.disabled) {
                var holdingFlag = form.querySelector('input[name="open_holding_f12"]');
                if (!holdingFlag) {
                    holdingFlag = document.createElement('input');
                    holdingFlag.type = 'hidden';
                    holdingFlag.name = 'open_holding_f12';
                    form.appendChild(holdingFlag);
                }
                holdingFlag.value = '1';
                if (typeof window.pharmacyAllowUnload === 'function') {
                    window.pharmacyAllowUnload();
                }
                holdingSave.click();
            }
            return;
        }

        // Packing: F12 = staff password → save → print → new packing slip.
        if (form.getAttribute('data-is-packing') === '1') {
            var packingTrigger = document.getElementById('btn-packing-f12-wizard');
            if (packingTrigger) {
                packingTrigger.click();
            }
            return;
        }

        // Credit mode: F12 opens the Credit Pay popup, never the old Pay flow.
        var f12PaymentSelect = form.querySelector('select[name="payment_mode"]');
        if (f12PaymentSelect && f12PaymentSelect.value === 'credit') {
            var creditPayBtn = document.getElementById('btn-credit-pay');
            if (creditPayBtn && !creditPayBtn.hidden && !creditPayBtn.disabled) {
                if (typeof window.pharmacyAllowUnload === 'function') {
                    window.pharmacyAllowUnload();
                }
                creditPayBtn.click();
                return;
            }
        }

        if (window.pharmacyPayFlow && typeof window.pharmacyPayFlow.handleF12 === 'function') {
            if (window.pharmacyPayFlow.handleF12()) {
                return;
            }
        }

        var payBtn = document.getElementById('btn-pay-invoice')
            || document.getElementById('btn-pay-invoice-cn');
        if (payBtn && !payBtn.disabled) {
            if (typeof window.pharmacyAllowUnload === 'function') {
                window.pharmacyAllowUnload();
            }
            payBtn.click();
        }
    }

    function onF12(e) {
        if (!isF12(e)) {
            return;
        }
        // Capture-phase block so DevTools does not open; Pay / Post / Holding save runs instead.
        e.preventDefault();
        e.stopPropagation();
        if (typeof e.stopImmediatePropagation === 'function') {
            e.stopImmediatePropagation();
        }
        if (e.type === 'keydown') {
            triggerInvoiceF12();
        }
    }

    window.addEventListener('keydown', onF12, true);
    window.addEventListener('keyup', onF12, true);
    document.addEventListener('keydown', onF12, true);
    document.addEventListener('keyup', onF12, true);
})();
</script>
<script>
(function () {
    var form = document.getElementById('invoice-form');
    var groupProductLinks = @json($groupProductLinks ?? []);
    var groupPotencyLinks = @json($groupPotencyLinks ?? []);
    var groupHsns = @json($groupHsns ?? []);
    var groupTaxes = @json($groupTaxes ?? []);
    var customerGroupDiscountLines = @json($customerGroupDiscountLines ?? []);
    if (!form) {
        return;
    }

    var ciScrollLastLineOnLoad = @json(str_contains(strtolower((string) session('status')), 'holding bill imported'));

    var invoiceJustSaved = @json(session()->has('status') && str_contains(strtolower((string) session('status')), 'saved'));
    var navAfterSaveKey = 'cci_nav_after_save';
    var focusAfterStockPickKey = 'cci_focus_after_stock_pick';
    var focusLineAfterStockPick = false;
    try {
        var pendingNav = sessionStorage.getItem(navAfterSaveKey);
        if (pendingNav && invoiceJustSaved) {
            sessionStorage.removeItem(navAfterSaveKey);
            if (typeof window.pharmacyAllowUnload === 'function') {
                window.pharmacyAllowUnload();
            }
            window.location.href = pendingNav;
            return;
        }
        if (pendingNav && !invoiceJustSaved) {
            sessionStorage.removeItem(navAfterSaveKey);
        }
        focusLineAfterStockPick = sessionStorage.getItem(focusAfterStockPickKey) === '1';
        if (focusLineAfterStockPick) {
            sessionStorage.removeItem(focusAfterStockPickKey);
        }
    } catch (err) {}

    var customerField = document.getElementById('invoice-customer');
    var supplierField = document.getElementById('invoice-supplier');
    var supplierSearchField = document.getElementById('invoice-supplier-search');
    var sourceSupplierInvoiceField = document.getElementById('source-supplier-invoice');
    var addressField = document.getElementById('invoice-address');
    var phoneField = document.getElementById('invoice-phone');
    var creditBanner = document.getElementById('credit-limit-banner');
    var creditWarningEl = document.getElementById('credit-limit-warning');
    var creditSnapshotUrlTpl = @json(route('masters.customers.credit-snapshot', ['customer' => '__ID__']));
    var creditExceptInvoiceId = @json($invoice->id ?? null);
    var liveCredit = { limit: 0, used: 0, remaining: 0 };
    var createCustomerUrl = @json(route('masters.customers.quick-store'));
    var customerOptionsUrl = @json(route('masters.customers.options'));
    var isCreditNoteForm = form.getAttribute('data-is-credit-note') === '1';
    var isDebitNoteForm = form.getAttribute('data-is-debit-note') === '1';
    // Credit notes list existing customers only (no quick-create).
    var allowCustomerCreate = !isCreditNoteForm;
    var isB2bForm = @json($isB2bForm);
    var restrictCustomerListToB2b = @json($restrictCustomerListToB2b);
    var excludeB2bFromCustomerList = @json($excludeB2bFromCustomerList);
    var customerCatalog = @json($isDebitNoteForm ? [] : $customersCatalog);
    var customerCatalogFetchedAt = 0;
    var customerCatalogFetchPromise = null;
    var supplierInvoiceOptionsUrl = @json(
        $isDebitNoteForm
            ? route('debit-notes.supplier-invoice-options')
            : route('credit-notes.supplier-invoice-options')
    );
    var supplierInvoiceLinesUrl = @json(
        $isDebitNoteForm
            ? route('debit-notes.supplier-invoice-lines')
            : route('credit-notes.supplier-invoice-lines')
    );
    var sourceSupplierInvoiceSearchField = document.getElementById('source-supplier-invoice-search');
    var currentDebitNoteId = @json($invoice->id ?? null);

    var customerSearchField = document.getElementById('invoice-customer-search');
    // After Search Stock save/reload, keep focus on the invoice line — not Customer.
    var isDebitNoteFormInit = (function () {
        var f = document.getElementById('invoice-form');
        return !!(f && f.getAttribute('data-is-debit-note') === '1');
    })();
    if (focusLineAfterStockPick) {
        if (customerSearchField) {
            customerSearchField.removeAttribute('autofocus');
        }
        if (customerField) {
            customerField.removeAttribute('autofocus');
        }
        if (supplierField) {
            supplierField.removeAttribute('autofocus');
        }
        if (supplierSearchField) {
            supplierSearchField.removeAttribute('autofocus');
        }
        var invNumFieldInit = document.getElementById('source-supplier-invoice-search');
        if (invNumFieldInit) {
            invNumFieldInit.removeAttribute('autofocus');
        }
    } else if (isDebitNoteFormInit && supplierSearchField) {
        supplierSearchField.focus();
        if (typeof supplierSearchField.select === 'function') {
            try { supplierSearchField.select(); } catch (e) {}
        }
    } else if (customerSearchField) {
        customerSearchField.focus();
        customerSearchField.focus();
    } else if (customerField) {
        customerField.focus();
    } else if (supplierField) {
        supplierField.focus();
    }

    // New bills (F12 → pay → print → new invoice) must land on Customer even when the
    // print overlay or an iframe grabbed focus during load, for every bill type.
    var isNewBillForm = @json(! $invoice->exists || (bool) session('fresh_bill'));
    if (@json((bool) session('print_after_pay_id'))) {
        // After successful payment, land on Product (not Customer).
        window.setTimeout(focusFirstProductField, 0);
        window.addEventListener('load', function () {
            focusFirstProductField();
        });
    }
    function focusCustomerForNewBill() {
        if (! isNewBillForm || focusLineAfterStockPick) {
            return;
        }
        var _form = document.getElementById('invoice-form');
        var isDebitNoteForm = _form && _form.getAttribute('data-is-debit-note') === '1';
        var target = isDebitNoteForm
            ? (supplierSearchField || supplierField || customerSearchField || customerField)
            : (customerSearchField || customerField);
        if (! target || target.disabled) {
            return;
        }
        if (document.activeElement === target) {
            return;
        }
        var active = document.activeElement;
        if (active && active !== document.body && active.matches && active.matches('input, textarea, select')) {
            // Never pull the caret away from a field the user already typed in.
            if (String(active.value || '').length > 0) {
                return;
            }
            if (active.closest && active.closest('.invoice-line-row, .pay-modal, .stock-wizard')) {
                return;
            }
        }
        target.focus();
        if (typeof target.select === 'function' && target.type !== 'date') {
            try {
                target.select();
            } catch (err) {}
        }
    }
    // Debit note: supplier field gets yellow highlight on focus.
    if (supplierSearchField) {
        function setSupplierYellow() {
            supplierSearchField.style.setProperty('background-color', '#fef3c7', 'important');
            supplierSearchField.style.setProperty('border-color', '#fcd34d', 'important');
            supplierSearchField.style.setProperty('box-shadow', '0 0 0 3px rgba(254, 243, 199, 0.45)', 'important');
        }
        function clearSupplierYellow() {
            supplierSearchField.style.removeProperty('background-color');
            supplierSearchField.style.removeProperty('border-color');
            supplierSearchField.style.removeProperty('box-shadow');
        }
        supplierSearchField.addEventListener('focus', setSupplierYellow);
        supplierSearchField.addEventListener('blur', clearSupplierYellow);
        if (document.activeElement === supplierSearchField) {
            setSupplierYellow();
        }
    }

    // Debit note: after a supplier is chosen, move focus to the supplier invoice number field.
    if (supplierField) {
        supplierField.addEventListener('change', function () {
            var invSearch = document.getElementById('source-supplier-invoice-search');
            if (invSearch && !invSearch.disabled) {
                window.setTimeout(function () {
                    invSearch.focus();
                    if (typeof invSearch.select === 'function') {
                        try { invSearch.select(); } catch (e) {}
                    }
                }, 50);
            }
        });
    }
    if (supplierSearchField) {
        supplierSearchField.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter') {
                return;
            }
            e.preventDefault();
            e.stopPropagation();
            var invSearch = document.getElementById('source-supplier-invoice-search');
            if (invSearch && !invSearch.disabled) {
                window.setTimeout(function () {
                    invSearch.focus();
                    if (typeof invSearch.select === 'function') {
                        try { invSearch.select(); } catch (e) {}
                    }
                }, 50);
            }
        });
    }

    if (isNewBillForm) {
        focusCustomerForNewBill();
        window.addEventListener('load', function () {
            focusCustomerForNewBill();
            window.setTimeout(focusCustomerForNewBill, 250);
        });
    }

    function fillCreditNoteLineRow(row, line) {
        if (!row || !line) {
            return;
        }
        setSelectValue(row.querySelector('.js-line-medicine'), line.medicine_id, line.medicine || null);
        setSelectValue(row.querySelector('.js-line-potency'), line.potency_id, line.potency || null);
        setSelectValue(row.querySelector('.js-line-company'), line.company_id, line.company || null);
        setSelectValue(row.querySelector('.js-line-packing'), line.packing_id, line.packing || null);
        setSelectValue(row.querySelector('.js-line-group'), line.group_id, line.group || null);
        setSelectValue(row.querySelector('.js-line-rack'), line.rack_id, line.rack || null);
        var batch = row.querySelector('.js-line-batch');
        if (batch) {
            batch.value = line.batch || '';
        }
        var mfg = row.querySelector('.js-line-mfg');
        if (mfg) {
            mfg.value = formatMonthYearValue(line.mfg || '');
        }
        var exp = row.querySelector('.js-line-exp');
        if (exp) {
            exp.value = formatMonthYearValue(line.exp || '');
        }
        var qty = row.querySelector('.js-line-qty');
        if (qty) {
            qty.value = line.qty != null ? line.qty : '';
        }
        var mrp = row.querySelector('.js-line-mrp');
        if (mrp) {
            mrp.value = line.mrp != null ? line.mrp : '';
        }
        var disc = row.querySelector('.js-line-disc');
        if (disc) {
            disc.value = line.discount_percent != null && Number(line.discount_percent) > 0
                ? line.discount_percent
                : '';
        }
        var tax = row.querySelector('.js-line-tax');
        if (tax) {
            tax.value = line.tax_percent != null ? line.tax_percent : '';
        }
        var unitP = row.querySelector('.js-line-unit-p');
        if (unitP) {
            unitP.value = line.unit_p != null ? line.unit_p : (line.mrp != null ? line.mrp : '');
        }
        var hsn = row.querySelector('.js-line-hsn');
        if (hsn) {
            hsn.value = line.hsn || '';
        }
        if (typeof syncLineRequiredFlags === 'function') {
            syncLineRequiredFlags(row);
        }
        if (window.PharmacyInvoiceMasterCombobox) {
            window.PharmacyInvoiceMasterCombobox.bindAll(row);
            window.PharmacyInvoiceMasterCombobox.syncRow(row);
        }
    }

    function clearCreditNoteLines() {
        var tbody = document.getElementById('invoice-lines-body');
        if (!tbody) {
            return;
        }
        tbody.innerHTML = '';
    }

    function creditNoteLineHasValue(row) {
        if (!row) {
            return false;
        }
        var medicine = row.querySelector('.js-line-medicine');
        var qty = row.querySelector('.js-line-qty');
        return !!(medicine && medicine.value) || !!(qty && Number(qty.value || 0) > 0);
    }

    function refreshSupplierInvoices(preserveValue) {
        if (!sourceSupplierInvoiceField || !supplierField) {
            return;
        }
        // Credit note form keeps a hidden source id (no select UI).
        if (sourceSupplierInvoiceField.tagName !== 'SELECT') {
            return;
        }
        var keep = preserveValue != null ? String(preserveValue) : '';
        sourceSupplierInvoiceField.innerHTML = '<option value="">— Select bill to return —</option>';
        if (!supplierField.value) {
            return;
        }
        var url = supplierInvoiceOptionsUrl
            + '?pharmacy_supplier_id=' + encodeURIComponent(supplierField.value);
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                (data.invoices || []).forEach(function (inv) {
                    var opt = document.createElement('option');
                    opt.value = String(inv.id);
                    opt.textContent = inv.label || inv.number;
                    if (keep && keep === String(inv.id)) {
                        opt.selected = true;
                    }
                    sourceSupplierInvoiceField.appendChild(opt);
                });
            })
            .catch(function () { /* ignore */ });
    }

    function updateCreditNoteSourceLabel(number) {
        var label = document.getElementById('credit-note-source-label');
        if (label) {
            label.textContent = number || '—';
        }
    }

    function loadReturnLinesFromSupplierInvoice(options) {
        options = options || {};
        if (!sourceSupplierInvoiceField || !sourceSupplierInvoiceField.value) {
            if (!options.silent) {
                window.alert('Select a source bill to return products from.');
            }
            if (sourceSupplierInvoiceField) {
                sourceSupplierInvoiceField.focus();
            }
            return;
        }

        var hasFilled = false;
        form.querySelectorAll('#invoice-lines-body .invoice-line-row').forEach(function (row) {
            if (creditNoteLineHasValue(row)) {
                hasFilled = true;
            }
        });
        if (hasFilled && options.confirmReplace !== false) {
            if (!window.confirm('Replace current lines with returned products from the selected bill?')) {
                return;
            }
        }

        var url = supplierInvoiceLinesUrl
            + '?supplier_invoice_id=' + encodeURIComponent(sourceSupplierInvoiceField.value);
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (res) {
                if (!res.ok) {
                    throw new Error('Could not load return lines.');
                }
                return res.json();
            })
            .then(function (data) {
                var lines = data.lines || [];
                if (!lines.length) {
                    window.alert('That bill has no product lines to return.');
                    return;
                }
                if (data.invoice) {
                    if (supplierField && data.invoice.pharmacy_supplier_id && !supplierField.value) {
                        supplierField.value = String(data.invoice.pharmacy_supplier_id);
                    }
                    if (addressField && data.invoice.address) {
                        addressField.value = data.invoice.address;
                    }
                    updateCreditNoteSourceLabel(data.invoice.number || '');
                }
                clearCreditNoteLines();
                lines.forEach(function (line) {
                    var row = addLine();
                    fillCreditNoteLineRow(row, line);
                });
                addLine();
                recalcInvoice();
                var firstQty = form.querySelector('#invoice-lines-body .js-line-qty');
                if (firstQty) {
                    focusField(firstQty);
                }
            })
            .catch(function (err) {
                window.alert(err.message || 'Could not load return lines.');
            });
    }

    if (isCreditNoteForm && supplierField) {
        supplierField.addEventListener('change', function () {
            var option = supplierField.options[supplierField.selectedIndex];
            if (addressField) {
                addressField.value = option ? (option.getAttribute('data-address') || '') : '';
            }
            if (phoneField) {
                phoneField.value = option ? (option.getAttribute('data-phone') || '') : '';
            }
            refreshSupplierInvoices('');
            updateCreditNoteSourceLabel('');
        });
    }

    if (isCreditNoteForm && sourceSupplierInvoiceField) {
        sourceSupplierInvoiceField.addEventListener('change', function () {
            if (sourceSupplierInvoiceField.value) {
                loadReturnLinesFromSupplierInvoice({ confirmReplace: true });
            } else {
                updateCreditNoteSourceLabel('');
            }
        });
    }

    function updateDebitNoteSourceLabel(number) {
        var label = document.getElementById('debit-note-source-label');
        if (label) {
            label.textContent = number || '—';
        }
    }

    function debitPreviousInvoiceSearchField() {
        return sourceSupplierInvoiceSearchField || document.getElementById('source-supplier-invoice-search');
    }

    function debitPreviousInvoiceDatalist() {
        return document.getElementById('debit-previous-invoice-options');
    }

    function applyDebitPreviousInvoiceSelection(id, label, number) {
        if (sourceSupplierInvoiceField) {
            sourceSupplierInvoiceField.value = id ? String(id) : '';
        }
        var search = debitPreviousInvoiceSearchField();
        if (search) {
            search.value = label || number || '';
        }
        var previousInvoiceField = document.getElementById('debit-previous-invoice');
        if (previousInvoiceField) {
            previousInvoiceField.value = number || (label ? String(label).split('·')[0].trim() : '');
        }
        updateDebitNoteSourceLabel(number || '');
    }

    function resolveDebitPreviousInvoiceFromSearch() {
        var search = debitPreviousInvoiceSearchField();
        var id = resolveLookupId(search, 'debit-previous-invoice-options', sourceSupplierInvoiceField);
        if (!id || !search) {
            return '';
        }
        var list = debitPreviousInvoiceDatalist();
        if (list) {
            var options = list.querySelectorAll('option');
            for (var i = 0; i < options.length; i += 1) {
                if (String(options[i].getAttribute('data-id') || '') === String(id)) {
                    applyDebitPreviousInvoiceSelection(
                        id,
                        options[i].value || '',
                        options[i].getAttribute('data-number') || ''
                    );
                    break;
                }
            }
        }
        return id;
    }

    function refreshDebitSupplierInvoices(preserveValue) {
        if (!sourceSupplierInvoiceField || !supplierField) {
            return;
        }
        var keep = preserveValue != null ? String(preserveValue) : String(sourceSupplierInvoiceField.value || '');
        var list = debitPreviousInvoiceDatalist();
        var search = debitPreviousInvoiceSearchField();
        if (list) {
            list.innerHTML = '';
        }
        if (!keep) {
            applyDebitPreviousInvoiceSelection('', '', '');
        }
        if (!supplierField.value) {
            return;
        }
        var url = supplierInvoiceOptionsUrl
            + '?pharmacy_supplier_id=' + encodeURIComponent(supplierField.value);
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                var matchedLabel = '';
                var matchedNumber = '';
                (data.invoices || []).forEach(function (inv) {
                    if (!list) {
                        return;
                    }
                    var opt = document.createElement('option');
                    var label = inv.label || inv.number || '';
                    opt.value = label;
                    opt.setAttribute('data-id', String(inv.id));
                    opt.setAttribute('data-number', inv.number || '');
                    list.appendChild(opt);
                    if (keep && keep === String(inv.id)) {
                        matchedLabel = label;
                        matchedNumber = inv.number || '';
                    }
                });
                if (keep && matchedLabel) {
                    applyDebitPreviousInvoiceSelection(keep, matchedLabel, matchedNumber);
                } else if (!keep && search && !search.value) {
                    applyDebitPreviousInvoiceSelection('', '', '');
                }
            })
            .catch(function () { /* ignore */ });
    }

    function loadReturnLinesFromDebitSupplierInvoice(options) {
        options = options || {};
        resolveDebitPreviousInvoiceFromSearch();
        if (!sourceSupplierInvoiceField || !sourceSupplierInvoiceField.value) {
            if (!options.silent) {
                window.alert('Select a supplier invoice to return products from.');
            }
            var focusEl = debitPreviousInvoiceSearchField() || sourceSupplierInvoiceField;
            if (focusEl) {
                focusEl.focus();
            }
            return;
        }

        var hasFilled = false;
        form.querySelectorAll('#invoice-lines-body .invoice-line-row').forEach(function (row) {
            if (creditNoteLineHasValue(row)) {
                hasFilled = true;
            }
        });
        if (hasFilled && options.confirmReplace !== false) {
            if (!window.confirm('Replace current lines with returned products from the selected supplier invoice?')) {
                return;
            }
        }

        var url = supplierInvoiceLinesUrl
            + '?supplier_invoice_id=' + encodeURIComponent(sourceSupplierInvoiceField.value);
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (res) {
                if (!res.ok) {
                    throw new Error('Could not load supplier invoice lines.');
                }
                return res.json();
            })
            .then(function (data) {
                var lines = data.lines || [];
                if (!lines.length) {
                    window.alert('That supplier invoice has no product lines to return.');
                    return;
                }
                if (data.invoice) {
                    if (supplierField && data.invoice.pharmacy_supplier_id && !supplierField.value) {
                        supplierField.value = String(data.invoice.pharmacy_supplier_id);
                    }
                    if (addressField && data.invoice.address) {
                        addressField.value = data.invoice.address;
                    }
                    updateDebitNoteSourceLabel(data.invoice.number || '');
                }
                clearCreditNoteLines();
                lines.forEach(function (line) {
                    var row = addLine();
                    fillCreditNoteLineRow(row, line);
                });
                addLine();
                recalcInvoice();
                var firstQty = form.querySelector('#invoice-lines-body .js-line-qty');
                if (firstQty) {
                    focusField(firstQty);
                }
            })
            .catch(function (err) {
                window.alert(err.message || 'Could not load return lines.');
            });
    }

    if (isDebitNoteForm && supplierField) {
        supplierField.addEventListener('change', function () {
            var option = supplierField.options[supplierField.selectedIndex];
            if (addressField) {
                addressField.value = option ? (option.getAttribute('data-address') || '') : '';
            }
            if (phoneField) {
                phoneField.value = option ? (option.getAttribute('data-phone') || '') : '';
            }
            refreshDebitSupplierInvoices('');
            updateDebitNoteSourceLabel('');
            var previousInvoiceField = document.getElementById('debit-previous-invoice');
            if (previousInvoiceField) {
                previousInvoiceField.value = '';
            }
        });
    }

    if (isDebitNoteForm && sourceSupplierInvoiceField) {
        var debitPrevSearch = debitPreviousInvoiceSearchField();
        function onDebitPreviousInvoicePicked() {
            var id = resolveDebitPreviousInvoiceFromSearch();
            if (id) {
                loadReturnLinesFromDebitSupplierInvoice({ confirmReplace: true });
            } else {
                applyDebitPreviousInvoiceSelection('', '', '');
            }
        }
        sourceSupplierInvoiceField.addEventListener('change', function () {
            if (sourceSupplierInvoiceField.value) {
                loadReturnLinesFromDebitSupplierInvoice({ confirmReplace: true });
            } else {
                applyDebitPreviousInvoiceSelection('', '', '');
            }
        });
        if (debitPrevSearch) {
            debitPrevSearch.addEventListener('change', onDebitPreviousInvoicePicked);
            debitPrevSearch.addEventListener('keydown', function (e) {
                if (e.key !== 'Enter' && e.key !== 'Tab') {
                    return;
                }
                if (e.key === 'Tab' && e.shiftKey) {
                    return;
                }
                e.preventDefault();
                e.stopPropagation();
                onDebitPreviousInvoicePicked();
                var amtField = document.getElementById('debit-invoice-amount');
                if (amtField) {
                    focusField(amtField);
                }
            });
        }
        var debitAmtField = document.getElementById('debit-invoice-amount');
        if (debitAmtField) {
            debitAmtField.addEventListener('keydown', function (e) {
                if (e.key !== 'Enter' && e.key !== 'Tab') {
                    return;
                }
                if (e.key === 'Tab' && e.shiftKey) {
                    return;
                }
                e.preventDefault();
                e.stopPropagation();
                var firstProduct = form.querySelector('.invoice-line-row .js-line-medicine, .invoice-line-row .js-master-combobox-search');
                focusField(firstProduct);
            });
        }
        // Prefer supplier invoice number over supplier search on open.
        setTimeout(function () {
            if (debitPrevSearch) {
                focusField(debitPrevSearch);
            }
        }, 0);
    }

    var loadReturnLinesBtn = document.getElementById('load-return-lines');
    if (loadReturnLinesBtn) {
        loadReturnLinesBtn.addEventListener('click', function () {
            if (isDebitNoteForm) {
                loadReturnLinesFromDebitSupplierInvoice({ confirmReplace: true });
            } else {
                loadReturnLinesFromSupplierInvoice({ confirmReplace: true });
            }
        });
    }

    function normalizeCustomerRec(raw) {
        if (!raw) {
            return null;
        }
        return {
            id: String(raw.id),
            name: String(raw.name || ''),
            phone: raw.phone ? String(raw.phone) : '',
            old_balance: Number(raw.old_balance || 0),
            credit_limit: Number(raw.credit_limit || 0),
            credit_used: Number(raw.credit_used || 0),
            credit_remaining: Number(raw.credit_remaining || 0),
            is_credit_customer: !!raw.is_credit_customer,
            is_b2b: !!raw.is_b2b,
            is_b2c: !!raw.is_b2c,
            discount_category_id: raw.discount_category_id ? String(raw.discount_category_id) : ''
        };
    }

    function setOldBalanceDisplay(amount) {
        var el = document.getElementById('summary-old-balance');
        if (!el) {
            return;
        }
        var value = Number(amount || 0);
        if (!Number.isFinite(value)) {
            value = 0;
        }
        el.value = value.toFixed(2);
    }

    if (!Array.isArray(customerCatalog)) {
        customerCatalog = [];
    }
    customerCatalog = customerCatalog.map(normalizeCustomerRec).filter(Boolean);

    function findCustomerRec(id) {
        if (id == null || id === '') {
            return null;
        }
        var needle = String(id);
        for (var i = 0; i < customerCatalog.length; i += 1) {
            if (customerCatalog[i].id === needle) {
                return customerCatalog[i];
            }
        }
        return null;
    }

    function upsertCustomerRec(raw) {
        var rec = normalizeCustomerRec(raw);
        if (!rec) {
            return null;
        }
        var existing = findCustomerRec(rec.id);
        if (existing) {
            existing.name = rec.name;
            existing.phone = rec.phone;
            existing.old_balance = rec.old_balance;
            existing.credit_limit = rec.credit_limit;
            existing.credit_used = rec.credit_used;
            existing.credit_remaining = rec.credit_remaining;
            existing.is_credit_customer = rec.is_credit_customer;
            existing.is_b2b = rec.is_b2b;
            existing.is_b2c = rec.is_b2c;
            existing.discount_category_id = rec.discount_category_id;
            return existing;
        }
        customerCatalog.push(rec);
        return rec;
    }

    function notifyMastersChanged() {
        try {
            localStorage.setItem('pharmacy-masters-rev', String(Date.now()));
            if (typeof BroadcastChannel !== 'undefined') {
                new BroadcastChannel('pharmacy-masters').postMessage({
                    type: 'masters-changed',
                    at: Date.now()
                });
            }
        } catch (e) {}
    }

    function refreshCustomerCatalog(force) {
        if (isDebitNoteForm || !customerOptionsUrl) {
            return Promise.resolve(customerCatalog);
        }
        var now = Date.now();
        if (!force && customerCatalogFetchedAt && (now - customerCatalogFetchedAt) < 3000) {
            return Promise.resolve(customerCatalog);
        }
        if (customerCatalogFetchPromise) {
            return customerCatalogFetchPromise;
        }
        var catalogUrl = customerOptionsUrl;
        if (creditExceptInvoiceId) {
            catalogUrl += (catalogUrl.indexOf('?') === -1 ? '?' : '&')
                + 'except_invoice=' + encodeURIComponent(creditExceptInvoiceId);
        }
        customerCatalogFetchPromise = fetch(catalogUrl, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(function (res) {
                if (!res.ok) {
                    throw new Error('Could not refresh customers.');
                }
                return res.json();
            })
            .then(function (body) {
                var rows = body && Array.isArray(body.customers) ? body.customers : [];
                customerCatalog = rows.map(normalizeCustomerRec).filter(Boolean);
                customerCatalogFetchedAt = Date.now();
                return customerCatalog;
            })
            .catch(function () {
                return customerCatalog;
            })
            .finally(function () {
                customerCatalogFetchPromise = null;
            });
        return customerCatalogFetchPromise;
    }

    function refreshInvoiceMasterOptions(force) {
        if (window.PharmacyInvoiceMasterCombobox
            && typeof window.PharmacyInvoiceMasterCombobox.refreshAllOptions === 'function') {
            window.PharmacyInvoiceMasterCombobox.refreshAllOptions(force !== false);
        }
    }

    function refreshLiveMasterLists(force) {
        refreshCustomerCatalog(force !== false);
        refreshInvoiceMasterOptions(force !== false);
    }

    function customerRecAsOption(rec) {
        if (!rec) {
            return null;
        }
        return {
            value: rec.id,
            textContent: rec.name,
            getAttribute: function (name) {
                if (name === 'data-phone') {
                    return rec.phone || '';
                }
                if (name === 'data-old-balance') {
                    return Number(rec.old_balance || 0).toFixed(2);
                }
                if (name === 'data-credit-limit') {
                    return Number(rec.credit_limit || 0).toFixed(2);
                }
                if (name === 'data-credit-used') {
                    return Number(rec.credit_used || 0).toFixed(2);
                }
                if (name === 'data-credit-remaining') {
                    return Number(rec.credit_remaining || 0).toFixed(2);
                }
                if (name === 'data-is-credit') {
                    return rec.is_credit_customer ? '1' : '0';
                }
                if (name === 'data-discount-category-id') {
                    return rec.discount_category_id ? String(rec.discount_category_id) : '';
                }
                return null;
            },
            setAttribute: function (name, value) {
                if (name === 'data-phone') {
                    rec.phone = value || '';
                } else if (name === 'data-old-balance') {
                    rec.old_balance = Number(value || 0);
                } else if (name === 'data-credit-limit') {
                    rec.credit_limit = Number(value || 0);
                } else if (name === 'data-credit-used') {
                    rec.credit_used = Number(value || 0);
                } else if (name === 'data-credit-remaining') {
                    rec.credit_remaining = Number(value || 0);
                } else if (name === 'data-is-credit') {
                    rec.is_credit_customer = value === '1' || value === 1 || value === true;
                } else if (name === 'data-discount-category-id') {
                    rec.discount_category_id = value ? String(value) : '';
                }
            }
        };
    }

    function selectedCustomerOption() {
        if (!customerField || !customerField.value) {
            return null;
        }
        if (isDebitNoteForm) {
            return customerField.options[customerField.selectedIndex] || null;
        }
        return customerRecAsOption(findCustomerRec(customerField.value));
    }

    function customerNameMatchesQuery(name, query) {
        name = String(name || '').toLowerCase();
        query = String(query || '').toLowerCase();
        if (query === '') {
            return false;
        }
        if (name.indexOf(query) === 0) {
            return true;
        }
        var parts = name.split(/[\s\-\/\._,]+/);
        for (var i = 0; i < parts.length; i += 1) {
            if (parts[i] && parts[i].indexOf(query) === 0) {
                return true;
            }
        }
        return false;
    }

    function customerCreditRemaining() {
        return Number(liveCredit.remaining || 0);
    }

    function setCreditBannerTexts() {
        var setText = function (id, value) {
            var el = document.getElementById(id);
            if (el) {
                el.textContent = Number(value || 0).toFixed(2);
            }
        };
        // Project draft invoice against facility: Remaining hits 0 when over limit.
        var available = Number(liveCredit.remaining || 0);
        var invoiceTotal = 0;
        if (paymentMode() === 'credit') {
            invoiceTotal = num(document.getElementById('summary-total'));
        }
        var projectedRemaining = Math.max(0, available - invoiceTotal);
        var projectedUsed = Number(liveCredit.used || 0) + invoiceTotal;
        setText('credit-banner-limit', liveCredit.limit);
        setText('credit-banner-used', projectedUsed);
        setText('credit-banner-remaining', projectedRemaining);
    }

    function applyCreditToOption(option, payload) {
        if (!option || !payload) {
            return;
        }
        option.setAttribute('data-credit-limit', Number(payload.credit_limit || 0).toFixed(2));
        option.setAttribute('data-credit-used', Number(payload.credit_used || 0).toFixed(2));
        option.setAttribute('data-credit-remaining', Number(payload.credit_remaining || 0).toFixed(2));
        option.setAttribute('data-is-credit', payload.is_credit_customer ? '1' : '0');
    }

    function syncCreditBannerFromOption() {
        var option = selectedCustomerOption();
        liveCredit.limit = option ? Number(option.getAttribute('data-credit-limit') || 0) : 0;
        liveCredit.used = option ? Number(option.getAttribute('data-credit-used') || 0) : 0;
        liveCredit.remaining = option ? Number(option.getAttribute('data-credit-remaining') || 0) : 0;
        setCreditBannerTexts();
        updateCreditWarning();
    }

    function refreshLiveCredit() {
        var option = selectedCustomerOption();
        var customerIsCredit = !!(option && option.value && option.getAttribute('data-is-credit') === '1');
        var isCredit = paymentMode() === 'credit' || customerIsCredit;
        if (creditBanner) {
            creditBanner.hidden = !isCredit;
        }
        if (!isCredit) {
            if (creditWarningEl) {
                creditWarningEl.hidden = true;
            }
            return;
        }

        if (!option || !option.value) {
            liveCredit = { limit: 0, used: 0, remaining: 0 };
            setCreditBannerTexts();
            updateCreditWarning();
            return;
        }

        // Show cached option values immediately, then refresh from server
        // so limit increases on the Master page appear without a full reload.
        syncCreditBannerFromOption();

        var url = creditSnapshotUrlTpl.replace('__ID__', encodeURIComponent(option.value));
        if (creditExceptInvoiceId) {
            url += (url.indexOf('?') === -1 ? '?' : '&') + 'except_invoice=' + encodeURIComponent(creditExceptInvoiceId);
        }
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (res) {
                if (!res.ok) {
                    throw new Error('Could not refresh credit.');
                }
                return res.json();
            })
            .then(function (payload) {
                liveCredit.limit = Number(payload.credit_limit || 0);
                liveCredit.used = Number(payload.credit_used || 0);
                liveCredit.remaining = Number(payload.credit_remaining || 0);
                applyCreditToOption(option, payload);
                setCreditBannerTexts();
                updateCreditWarning();
            })
            .catch(function () {
                syncCreditBannerFromOption();
            });
    }

    function syncCreditBanner() {
        // Line/qty edits only re-project against the last fetched facility.
        // Do not re-fetch here — that raced when products were added one by one.
        setCreditBannerTexts();
        updateCreditWarning();
    }

    function updateCreditWarning() {
        if (!creditWarningEl) {
            return true;
        }
        var option = selectedCustomerOption();
        var customerIsCredit = !!(option && option.value && option.getAttribute('data-is-credit') === '1');
        if (paymentMode() !== 'credit' && !customerIsCredit) {
            creditWarningEl.hidden = true;
            if (creditBanner) {
                creditBanner.classList.remove('is-over-limit');
            }
            setCreditBannerTexts();
            return true;
        }
        // Customer is optional on cash; for credit, only check limit when a customer is chosen.
        if (!option || !option.value) {
            creditWarningEl.hidden = true;
            if (creditBanner) {
                creditBanner.classList.remove('is-over-limit');
            }
            setCreditBannerTexts();
            return true;
        }
        var remaining = customerCreditRemaining();
        var total = num(document.getElementById('summary-total'));
        var exceeded = total > remaining + 0.0001;
        creditWarningEl.hidden = !exceeded;
        if (exceeded) {
            creditWarningEl.textContent = 'Credit Limit Exceeded. Available credit: ₹'
                + remaining.toFixed(2) + ', Invoice amount: ₹' + total.toFixed(2) + '.';
        }
        if (creditBanner) {
            creditBanner.classList.toggle('is-over-limit', exceeded);
        }
        setCreditBannerTexts();
        return !exceeded;
    }

    function focusables() {
        return Array.prototype.slice.call(form.querySelectorAll(
            'input:not([type="hidden"]):not([disabled]):not([readonly]), select:not([disabled]), textarea:not([disabled]), button:not([disabled])'
        )).filter(function (el) {
            if (
                el.classList.contains('line-select-caret')
                || el.classList.contains('cci-back-btn')
                || el.tabIndex < 0
            ) {
                return false;
            }
            return el.offsetParent !== null || el.type === 'checkbox';
        });
    }

    function lineFieldOrder() {
        if (isDebitNoteForm) {
            return [
                '.js-line-medicine',
                '.js-line-potency',
                '.js-line-company',
                '.js-line-batch',
                '.js-line-packing',
                '.js-line-group',
                '.js-line-mfg',
                '.js-line-exp',
                '.js-line-mrp',
                '.js-line-ordered',
                '.js-line-received',
                '.js-line-free',
                '.js-line-disc',
                '.js-line-tax',
                '.js-line-rack'
            ];
        }
        return [
            '.js-line-medicine',
            '.js-line-potency',
            '.js-line-company',
            '.js-line-batch',
            '.js-line-mfg',
            '.js-line-exp',
            '.js-line-packing',
            '.js-line-group',
            '.js-line-qty',
            '.js-line-mrp',
            '.js-line-disc',
            '.js-line-tax',
            '.js-line-hsn',
            '.js-line-rack'
        ];
    }

    function nextLineField(fromEl) {
        fromEl = masterFieldTarget(fromEl) || fromEl;
        if (!fromEl) {
            return null;
        }
        var row = fromEl.closest('.invoice-line-row');
        if (!row) {
            return null;
        }
        // Enter on Batch jumps straight to Pack (skip MFG/EXP), as originally.
        if (fromEl.matches('.js-line-batch') || fromEl.classList.contains('js-line-batch')) {
            var packField = row.querySelector('.js-line-packing');
            if (packField && !packField.disabled && !packField.readOnly) {
                return packField;
            }
        }
        var order = lineFieldOrder();
        var idx = -1;
        for (var i = 0; i < order.length; i++) {
            if (fromEl.matches(order[i]) || fromEl.classList.contains(order[i].slice(1))) {
                idx = i;
                break;
            }
        }
        if (idx === -1) {
            return null;
        }
        for (var j = idx + 1; j < order.length; j++) {
            var next = row.querySelector(order[j]);
            if (next && !next.disabled && !next.readOnly) {
                return next;
            }
        }
        return null;
    }

    function prevLineField(fromEl) {
        fromEl = masterFieldTarget(fromEl) || fromEl;
        if (!fromEl) {
            return null;
        }
        var row = fromEl.closest('.invoice-line-row');
        if (!row) {
            return null;
        }
        var order = lineFieldOrder();
        var idx = -1;
        for (var i = 0; i < order.length; i++) {
            if (fromEl.matches(order[i]) || fromEl.classList.contains(order[i].slice(1))) {
                idx = i;
                break;
            }
        }
        if (idx <= 0) {
            return null;
        }
        for (var j = idx - 1; j >= 0; j--) {
            var prev = row.querySelector(order[j]);
            if (prev && !prev.disabled && !prev.readOnly) {
                return prev;
            }
        }
        return null;
    }

    function lastFieldInLineRow(row) {
        if (!row) {
            return null;
        }
        var order = lineFieldOrder();
        for (var i = order.length - 1; i >= 0; i--) {
            var el = row.querySelector(order[i]);
            if (el && !el.disabled && !el.readOnly) {
                return el;
            }
        }
        return null;
    }

    var lastFormField = null;

    function rememberFormField(el) {
        if (
            !el
            || !form.contains(el)
            || el.classList.contains('cci-back-btn')
            || el.classList.contains('line-select-caret')
            || el.tabIndex < 0
        ) {
            return;
        }
        if (el.matches('input, select, textarea')) {
            lastFormField = el;
        }
    }

    // Inputs/selects only — never step onto Pay/Save/Delete toolbar buttons.
    function fieldFocusables() {
        return focusables().filter(function (el) {
            return el.matches('input:not([type="button"]):not([type="submit"]), select, textarea');
        });
    }

    function moveFocusBackward(fromEl) {
        var target = fromEl;
        if (!target || !form.contains(target) || target.classList.contains('cci-back-btn')) {
            target = lastFormField;
        }
        if (!target || !form.contains(target)) {
            var fallback = document.getElementById('invoice-customer-search')
                || document.getElementById('invoice-customer')
                || form.querySelector('.js-line-medicine');
            focusField(fallback);
            return true;
        }

        var currentRow = target.closest('.invoice-line-row');
        if (currentRow) {
            if (target.classList.contains('js-line-medicine')) {
                var prevRow = currentRow.previousElementSibling;
                if (prevRow && prevRow.classList.contains('invoice-line-row')) {
                    var prevLast = lastFieldInLineRow(prevRow);
                    if (prevLast) {
                        focusField(prevLast);
                        return true;
                    }
                }
            } else {
                var prevInRow = prevLineField(target);
                if (prevInRow) {
                    focusField(prevInRow);
                    return true;
                }
            }
        }

        var fields = fieldFocusables();
        var index = fields.indexOf(target);
        if (index === -1) {
            for (var i = fields.length - 1; i >= 0; i--) {
                if (target.compareDocumentPosition(fields[i]) & Node.DOCUMENT_POSITION_PRECEDING) {
                    focusField(fields[i]);
                    return true;
                }
            }
            // Not in the list (e.g. readonly) — still jump to nearest prior input.
            for (var j = fields.length - 1; j >= 0; j--) {
                if (target.compareDocumentPosition(fields[j]) & Node.DOCUMENT_POSITION_PRECEDING) {
                    focusField(fields[j]);
                    return true;
                }
            }
            return false;
        }
        if (index > 0) {
            focusField(fields[index - 1]);
            return true;
        }
        return false;
    }

    function isLineRequiredEmpty(el) {
        if (!el || !el.classList.contains('js-line-required')) {
            return false;
        }
        var val = String(el.value || '').trim();
        if (val === '') {
            return true;
        }
        if (el.classList.contains('js-line-mrp') || el.classList.contains('js-line-qty')) {
            return !(parseFloat(val) > 0);
        }
        return false;
    }

    function isRequiredEmpty(el) {
        if (!el) {
            return false;
        }
        el = masterFieldTarget(el) || el;
        if (el.classList.contains('js-line-required')) {
            return isLineRequiredEmpty(el);
        }
        if (!el.required) {
            return false;
        }
        if (el.type === 'checkbox') {
            return !el.checked;
        }
        return String(el.value || '').trim() === '';
    }

    function firstIncompleteRequiredInRow(row) {
        if (!row) {
            return null;
        }
        var fields = row.querySelectorAll('.js-line-required');
        for (var i = 0; i < fields.length; i++) {
            if (isLineRequiredEmpty(fields[i])) {
                return fields[i];
            }
        }
        return null;
    }

    function lineRowHasAnyValue(row) {
        if (!row) {
            return false;
        }
        var markers = [
            '.js-line-medicine',
            '.js-line-potency',
            '.js-line-company',
            '.js-line-packing',
            '.js-line-group',
            '.js-line-batch',
            '.js-line-mfg',
            '.js-line-exp',
            '.js-line-mrp',
            '.js-line-qty',
            '.js-line-rack'
        ];
        for (var i = 0; i < markers.length; i++) {
            var el = row.querySelector(markers[i]);
            if (!el) {
                continue;
            }
            var val = String(el.value || '').trim();
            if (val === '' || val === '0' || val === '0.00') {
                continue;
            }
            return true;
        }
        // Text typed into a master cell without choosing an option is still entered
        // data: keep the row required so a cleared/unsaved master is reported instead
        // of the row being dropped on save.
        var searches = row.querySelectorAll('.js-master-combobox-search');
        for (var s = 0; s < searches.length; s += 1) {
            if (String(searches[s].value || '').trim() !== '') {
                return true;
            }
        }
        return false;
    }

    function syncLineRequiredFlags(row) {
        if (!row) {
            return;
        }
        var active = lineRowHasAnyValue(row);
        row.querySelectorAll('.js-line-required').forEach(function (el) {
            if (active) {
                el.setAttribute('required', 'required');
            } else {
                el.removeAttribute('required');
            }
        });
    }

    function validateRequiredLineFields() {
        var rows = form.querySelectorAll('#invoice-lines-body .invoice-line-row');
        for (var r = 0; r < rows.length; r++) {
            var row = rows[r];
            syncLineRequiredFlags(row);
            if (!lineRowHasAnyValue(row)) {
                continue;
            }
            var missing = firstIncompleteRequiredInRow(row);
            if (missing) {
                focusField(missing);
                reportFieldValidity(missing);
                return false;
            }
        }
        return true;
    }


    // Map combobox search input → its backing select (for value/required/nav class checks).
    // Do NOT map select → search here; that breaks line navigation class checks.
    function masterFieldTarget(el) {
        if (!el) {
            return null;
        }
        if (el.classList && el.classList.contains('js-master-combobox-search')) {
            var fromSearch = el.closest('.invoice-master-combobox');
            return (fromSearch && fromSearch.querySelector('select')) || el;
        }
        return el;
    }

    function visibleMasterSearch(el) {
        if (!el || el.tagName !== 'SELECT' || !el.classList.contains('invoice-master-select-sr')) {
            return null;
        }
        var wrap = el.closest('.invoice-master-combobox');
        return wrap ? wrap.querySelector('.js-master-combobox-search') : null;
    }

    // Place a blinking caret. Never select-all — that hides the caret on multi-Enter.
    function showFieldCaret(el) {
        if (!el || el.tagName === 'SELECT' || el.tagName === 'BUTTON') {
            return;
        }
        if (el.type === 'checkbox' || el.type === 'date' || el.type === 'radio' || el.type === 'file') {
            return;
        }
        try {
            if (typeof el.setSelectionRange === 'function') {
                var len = String(el.value || '').length;
                el.setSelectionRange(len, len);
            }
        } catch (err) {
            // Some browsers reject selection on type=number; focus alone is enough.
        }
    }

    // Native reportValidity on a hidden master <select> steals focus and hides the caret.
    function reportFieldValidity(el) {
        if (!el || paymentPasswordWizardOpen()) {
            return;
        }
        var search = visibleMasterSearch(el);
        var target = search || el;
        if (typeof target.reportValidity !== 'function') {
            return;
        }
        if (search) {
            search.setCustomValidity('Please fill out this field.');
            search.reportValidity();
            search.setCustomValidity('');
            showFieldCaret(search);
            return;
        }
        target.reportValidity();
        showFieldCaret(target);
    }

    function paymentPasswordWizardOpen() {
        var payWizard = document.getElementById('pay-password-wizard');
        if (payWizard && !payWizard.hidden) {
            return true;
        }
        var paidWizard = document.getElementById('paid-password-wizard');
        return !!(paidWizard && !paidWizard.hidden);
    }

    function focusFirstProductField() {
        if (!form) {
            return false;
        }
        var product = form.querySelector('.invoice-line-row .js-line-medicine-search')
            || form.querySelector('.invoice-line-row .js-master-combobox-search')
            || form.querySelector('.invoice-line-row .js-line-medicine');
        if (!product) {
            return false;
        }
        focusField(product);
        return true;
    }

    window.pharmacyFocusProductField = focusFirstProductField;

    function focusField(el) {
        if (!el || paymentPasswordWizardOpen()) {
            return;
        }
        // Prefer the visible combobox search when focusing a hidden master select.
        var masterSearch = visibleMasterSearch(el);
        if (masterSearch) {
            el = masterSearch;
        }
        // Leaving a master combobox: block its blur resolver so it cannot blink focus back.
        var active = document.activeElement;
        if (active && active !== el && active.classList && active.classList.contains('js-master-combobox-search')) {
            var leaving = active.closest('.invoice-master-combobox');
            if (leaving) {
                // Close any open suggestion list immediately so it cannot linger
                // after focus moves to another field (ArrowLeft/Tab navigation).
                var leavingList = leaving._masterSuggestionsList || leaving.querySelector('.invoice-master-suggestions');
                if (leavingList) {
                    leavingList.hidden = true;
                    leavingList.innerHTML = '';
                    leavingList.classList.remove('is-fixed-placement');
                    leavingList.style.top = '';
                    leavingList.style.left = '';
                    leavingList.style.width = '';
                    leavingList.style.maxHeight = '';
                    leavingList.style.right = '';
                    leavingList.style.minWidth = '';
                    if (leavingList.parentNode !== leaving) {
                        leaving.appendChild(leavingList);
                    }
                }
                leaving._masterFiltered = [];
                leaving._masterActiveIndex = -1;
                leaving._masterIgnoreBlur = true;
                leaving._masterAdvanceGen = (leaving._masterAdvanceGen || 0) + 1;
                var leaveGen = leaving._masterAdvanceGen;
                window.setTimeout(function () {
                    if (leaving._masterAdvanceGen === leaveGen) {
                        leaving._masterIgnoreBlur = false;
                    }
                }, 250);
            }
        }
        // Focus immediately (no rAF) so the purple ring does not flash on the previous cell.
        el.focus({ preventScroll: true });
        showFieldCaret(el);
        scrollCiLineIntoView(el);
        rememberFormField(el);
    }

    function ciGridScroller() {
        return form.querySelector('.table-scroll.ci-grid-scroll');
    }

    // Keep a line row / active field visible inside the grid scroll box,
    // accounting for the sticky header so fields never hide behind it.
    function scrollCiLineIntoView(el) {
        var scroller = ciGridScroller();
        if (!scroller || !el || !scroller.contains(el)) {
            return;
        }
        var row = el.closest ? el.closest('.invoice-line-row') : null;
        var verticalEl = row || el;
        var header = scroller.querySelector('thead');
        var headerHeight = header ? Math.ceil(header.getBoundingClientRect().height) : 0;
        var viewport = scroller.getBoundingClientRect();
        var topLimit = viewport.top + scroller.clientTop + headerHeight + 2;
        var bottomLimit = viewport.top + scroller.clientTop + scroller.clientHeight - 2;
        var leftLimit = viewport.left + scroller.clientLeft + 2;
        var rightLimit = viewport.left + scroller.clientLeft + scroller.clientWidth - 2;

        var vRect = verticalEl.getBoundingClientRect();
        if (vRect.top < topLimit) {
            scroller.scrollTop += vRect.top - topLimit;
        } else if (vRect.bottom > bottomLimit) {
            scroller.scrollTop += vRect.bottom - bottomLimit;
        }

        // Row elements span the full table width — only adjust X for a focused field.
        if (row && el !== row) {
            var hRect = el.getBoundingClientRect();
            if (hRect.left < leftLimit) {
                scroller.scrollLeft += hRect.left - leftLimit;
            } else if (hRect.right > rightLimit) {
                scroller.scrollLeft += hRect.right - rightLimit;
            }
        }
    }

    form.addEventListener('focusin', function (e) {
        rememberFormField(e.target);
        // A fresh focus starts with the caret, not a Left-arrow select-all.
        if (e.target && e.target.dataset) {
            delete e.target.dataset.arrowSelectedAll;
        }
        scrollCiLineIntoView(e.target);
    });

    // Typing replaces a Left-arrow select-all, so drop the marker after any edit.
    form.addEventListener('input', function (e) {
        if (e.target && e.target.dataset && e.target.dataset.arrowSelectedAll) {
            delete e.target.dataset.arrowSelectedAll;
        }
    });

    // Number inputs must not change value on Up/Down arrows (native spinner).
    form.addEventListener('keydown', function (e) {
        var t = e.target;
        if (t && t.tagName === 'INPUT' && t.type === 'number'
            && (e.key === 'ArrowUp' || e.key === 'ArrowDown')) {
            e.preventDefault();
            e.stopPropagation();
            return;
        }
    }, true);

    // Debit note: Disc -> Tax skips Unit Price; Rack -> Add a line.
    if (isDebitNoteForm) {
        form.addEventListener('keydown', function (e) {
            if (e.key !== 'Tab' || e.shiftKey) {
                return;
            }
            var target = e.target;
            if (!target || !target.closest('.invoice-line-row')) {
                return;
            }
            var row = target.closest('.invoice-line-row');

            if (target.classList.contains('js-line-disc')) {
                e.preventDefault();
                e.stopPropagation();
                var taxEl = row.querySelector('.js-line-tax');
                if (taxEl && !taxEl.disabled && !taxEl.readOnly) {
                    taxEl.focus();
                    if (typeof selectFieldText === 'function') {
                        selectFieldText(taxEl);
                    }
                }
                return;
            }

            if (target.classList.contains('js-master-combobox-search')) {
                var rackWrap = target.closest('.invoice-master-combobox');
                if (rackWrap && rackWrap.querySelector('.js-line-rack')) {
                    e.preventDefault();
                    e.stopPropagation();
                    var addLineBtn = document.getElementById('add-invoice-line');
                    if (addLineBtn) {
                        addLineBtn.focus();
                    }
                }
            }
        });
    }

    // ArrowLeft at caret-start steps to the previous form field (reverse of Enter).
    form.addEventListener('keydown', function (e) {
        if (e.key !== 'ArrowLeft') {
            return;
        }
        if (paymentPasswordWizardOpen()) {
            return;
        }
        var wizard = document.getElementById('product-search-wizard');
        if (wizard && !wizard.hidden) {
            return;
        }
        var target = e.target;
        if (!target || target.tagName === 'BUTTON' || (target.tagName === 'INPUT' && target.type === 'submit')) {
            return;
        }
        if (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA') {
            // Left arrow selects the whole value so the next keystroke replaces it.
            // A second Left arrow (already selected) collapses to the caret instead.
            var valueLength = String(target.value || '').length;
            var allSelected = target.dataset.arrowSelectedAll === '1'
                || (typeof target.selectionStart === 'number'
                    && target.selectionStart === 0
                    && target.selectionEnd === valueLength);
            if (valueLength > 0 && !target.readOnly && !target.disabled) {
                if (!allSelected) {
                    e.preventDefault();
                    try {
                        target.select();
                    } catch (err) {
                        // Some input types reject selection; leave the caret alone.
                    }
                    target.dataset.arrowSelectedAll = '1';
                    return;
                }
                // Second ArrowLeft (text already selected): drop the marker and
                // move focus to the previous field instead of just collapsing.
                delete target.dataset.arrowSelectedAll;
                e.preventDefault();
                if (moveFocusBackward(target)) {
                    selectFieldText(document.activeElement);
                }
                return;
            }
            if (typeof target.selectionStart === 'number') {
                if (!(target.selectionStart === 0 && target.selectionEnd === 0)) {
                    return;
                }
            }
        }
        e.preventDefault();
        if (moveFocusBackward(target)) {
            selectFieldText(document.activeElement);
        }
    });

    // The field ArrowLeft lands on arrives with its whole value selected, so a
    // single press is enough to overwrite it.
    function selectFieldText(el) {
        if (!el) {
            return;
        }
        var type = String(el.type || '').toLowerCase();
        if (type === 'checkbox' || type === 'radio' || type === 'file' || type === 'hidden') {
            return;
        }
        var len = String(el.value || '').length;
        if (len === 0) {
            return;
        }
        try {
            el.setSelectionRange(0, len);
        } catch (err) {
            // type=number and friends reject setSelectionRange; select() still works.
            try {
                el.select();
            } catch (selectErr) {
                // Restricted inputs keep the caret.
            }
        }
    }

    function resolveLookupId(searchEl, listId, hiddenEl) {
        if (!searchEl) {
            return '';
        }
        var typed = String(searchEl.value || '').trim().toLowerCase();
        if (!typed) {
            return '';
        }
        var list = listId ? document.getElementById(listId) : null;
        if (list) {
            var options = list.querySelectorAll('option');
            var matchedId = '';
            for (var i = 0; i < options.length; i += 1) {
                var label = String(options[i].value || '').trim();
                var number = String(options[i].getAttribute('data-number') || '').trim();
                var labelLower = label.toLowerCase();
                var numberLower = number.toLowerCase();
                // Full label, invoice number only, or "NUMBER - …" prefix from the formatted list.
                if (
                    labelLower === typed
                    || (numberLower && numberLower === typed)
                    || (numberLower && labelLower.indexOf(numberLower + ' - ') === 0 && typed === numberLower)
                    || (labelLower.indexOf(typed + ' - ') === 0)
                ) {
                    matchedId = options[i].getAttribute('data-id') || '';
                    break;
                }
            }
            if (matchedId) {
                if (hiddenEl) {
                    hiddenEl.value = matchedId;
                }
                return matchedId;
            }
        }
        return hiddenEl ? String(hiddenEl.value || '').trim() : '';
    }

    function confirmNavigateToInvoice(href) {
        if (!href) {
            return false;
        }
        if (typeof window.pharmacyConfirmNavigate === 'function') {
            window.pharmacyConfirmNavigate(href);
            return true;
        }
        window.location.href = href;
        return true;
    }

    // Picking a bill from a dropdown always asks save-or-discard before redirecting.
    function confirmNavigateToBill(href) {
        if (!href) {
            return false;
        }
        if (typeof window.pharmacyConfirmNavigate === 'function') {
            window.pharmacyConfirmNavigate(href, true);
            return true;
        }
        window.location.href = href;
        return true;
    }

    form.addEventListener('keydown', function (e) {
        if (paymentPasswordWizardOpen()) {
            return;
        }
        var isForwardTab = e.key === 'Tab' && !e.shiftKey;
        var isEnterNav = e.key === 'Enter';
        var isBackTab = e.key === 'Tab' && e.shiftKey;

        if (isBackTab) {
            var wizardBack = document.getElementById('product-search-wizard');
            if (wizardBack && !wizardBack.hidden) {
                return;
            }
            var backTarget = e.target;
            if (!backTarget || backTarget.tagName === 'BUTTON' || (backTarget.tagName === 'INPUT' && backTarget.type === 'submit')) {
                return;
            }
            if (backTarget.tagName === 'TEXTAREA' && backTarget.id !== 'invoice-address') {
                return;
            }
            e.preventDefault();
            moveFocusBackward(backTarget);
            return;
        }

        if (!isEnterNav && !isForwardTab) {
            return;
        }

        var target = e.target;
        if (!target || target.tagName === 'TEXTAREA') {
            return;
        }
        if (target.tagName === 'BUTTON' || (target.tagName === 'INPUT' && target.type === 'submit')) {
            return;
        }

        e.preventDefault();

        var currentRow = target.closest ? target.closest('.invoice-line-row') : null;

        var lineSelectTarget = masterFieldTarget(target) || target;

        // Product Search on: Enter/Tab on Product opens the Odoo-style product search page.
        if (lineSelectTarget.classList.contains('js-line-medicine') && isProductSearchEnabled()) {
            if (lineSelectTarget.value) {
                openProductSearch(currentRow, lineSelectTarget.value);
                return;
            }
            lineSelectTarget.setAttribute('required', 'required');
            focusField(lineSelectTarget);
            reportFieldValidity(lineSelectTarget);
            return;
        }

        if (lineSelectTarget.classList.contains('js-line-required')) {
            lineSelectTarget.setAttribute('required', 'required');
        }

        if (isRequiredEmpty(target)) {
            focusField(lineSelectTarget);
            reportFieldValidity(lineSelectTarget);
            return;
        }

        // From Doctor (visible search or hidden select), Enter/Tab jumps to first Product.
        if (
            target.id === 'invoice-doctor-search'
            || lineSelectTarget.id === 'invoice-doctor'
            || lineSelectTarget.name === 'pharmacy_doctor_id'
        ) {
            var firstProduct = form.querySelector('.invoice-line-row .js-line-medicine');
            focusField(firstProduct);
            return;
        }

        // Invoice line fields: Enter/Tab always moves to the next field in the row.
        if (currentRow) {
            if (lineSelectTarget.classList.contains('js-line-rack') || (lineSelectTarget.name && lineSelectTarget.name.indexOf('[rack_id]') !== -1)) {
                var rowMissing = lineRowHasAnyValue(currentRow) ? firstIncompleteRequiredInRow(currentRow) : null;
                if (rowMissing) {
                    focusField(rowMissing);
                    reportFieldValidity(rowMissing);
                    return;
                }
                focusNextRowProduct(lineSelectTarget);
                return;
            }

            var nextInRow = nextLineField(lineSelectTarget);
            if (nextInRow) {
                focusField(nextInRow);
                return;
            }
        }

        var fields = focusables();
        var index = fields.indexOf(target);
        if (index === -1) {
            return;
        }

        focusField(fields[index + 1]);
    });

    function advanceFromLineMasterSelect(target) {
        if (!target || !target.closest('.invoice-line-row') || paymentPasswordWizardOpen()) {
            return;
        }
        if (isRequiredEmpty(target)) {
            return;
        }
        // Product Search mode still uses Enter/product wizard on medicine.
        if (target.classList.contains('js-line-medicine') && isProductSearchEnabled()) {
            return;
        }
        if (target.classList.contains('js-line-rack')) {
            var row = target.closest('.invoice-line-row');
            var missing = row && lineRowHasAnyValue(row) ? firstIncompleteRequiredInRow(row) : null;
            if (missing) {
                focusField(missing);
                return;
            }
            focusNextRowProduct(target);
            return;
        }
        var nextInRow = nextLineField(target);
        if (nextInRow) {
            focusField(nextInRow);
        }
    }

    // Selecting a value in a line dropdown moves focus to the next field (no extra Enter).
    form.addEventListener('change', function (e) {
        var target = e.target;
        if (!target || target.tagName !== 'SELECT' || !target.closest('.invoice-line-row')) {
            return;
        }
        // Combobox masters advance via invoice-master-advance (avoids double-skip).
        if (target.classList.contains('invoice-master-select-sr')) {
            return;
        }
        window.setTimeout(function () {
            advanceFromLineMasterSelect(target);
        }, 0);
    });

    form.addEventListener('invoice-master-advance', function (e) {
        var target = e.target;
        if (!target || target.tagName !== 'SELECT') {
            return;
        }
        // Doctor is a header combobox — after pick/Enter, land on Product.
        if (target.id === 'invoice-doctor' || target.name === 'pharmacy_doctor_id') {
            focusField(form.querySelector('.invoice-line-row .js-line-medicine'));
            return;
        }
        advanceFromLineMasterSelect(target);
    });

    function round2(n) {
        return Math.round((n + Number.EPSILON) * 100) / 100;
    }

    function num(el) {
        if (!el) {
            return 0;
        }
        var v = parseFloat(el.value);
        return isNaN(v) ? 0 : v;
    }

    function setVal(el, value) {
        if (!el) {
            return;
        }
        el.value = (Math.round((value + Number.EPSILON) * 100) / 100).toFixed(2);
    }

    function gstType() {
        var select = form.querySelector('select[name="gst_type"]');
        if (select && select.value) {
            return select.value;
        }
        var hidden = form.querySelector('input[name="gst_type"]');
        if (hidden && hidden.value) {
            return hidden.value;
        }
        return isDebitNoteForm ? 'plus' : 'minus';
    }

    function paymentMode() {
        var select = form.querySelector('select[name="payment_mode"]');
        return select && select.value ? select.value : 'cash';
    }

    /** Match App\Services\Pharmacy\GstCalculator::lineTotals */
    function lineTotals(amount, qty, discountPercent, taxPercent, type) {
        var gross = amount * qty;
        var afterDiscount = gross * (1 - (discountPercent / 100));
        var base;
        var tax;
        var total;

        if (type === 'plus') {
            base = round2(afterDiscount);
            tax = round2(base * (taxPercent / 100));
            total = round2(base + tax);
        } else {
            total = round2(afterDiscount);
            base = taxPercent > 0 ? round2(total / (1 + (taxPercent / 100))) : total;
            tax = round2(total - base);
        }

        return { base: base, tax: tax, total: total };
    }

    function calcLineRow(row) {
        if (!row) {
            return { base: 0, tax: 0, total: 0, discountAmount: 0 };
        }

        var receivedEl = row.querySelector('.js-line-received');
        var orderedEl = row.querySelector('.js-line-ordered');
        var qtyEl = row.querySelector('.js-line-qty');
        var qtySyncEl = row.querySelector('.js-line-qty-sync');
        var mrpEl = row.querySelector('.js-line-mrp');
        var discEl = row.querySelector('.js-line-disc');
        var taxEl = row.querySelector('.js-line-tax');
        var unitTpEl = row.querySelector('.js-line-unit-tp');
        var unitPEl = row.querySelector('.js-line-unit-p');
        var taxAmtEl = row.querySelector('.js-line-tax-amt');
        var totalEl = row.querySelector('.js-line-total');

        // Debit notes: supplier-style GST plus (match supplier invoice form).
        if (isDebitNoteForm) {
            var dnQty = num(receivedEl);
            if (dnQty <= 0) {
                // Ord is only a maths fallback — never write it into Received.
                dnQty = num(orderedEl);
            }
            // Received includes free units folded in by applyFreeQtyToReceived;
            // bill only the paid (non-free) portion.
            var dnFreeEl = row.querySelector('.js-line-free');
            var dnFreeQty = num(dnFreeEl);
            if (dnFreeQty > 0) {
                dnQty = Math.max(0, dnQty - dnFreeQty);
            }
            if (receivedEl && qtySyncEl) {
                qtySyncEl.value = receivedEl.value || (dnQty > 0 ? String(dnQty) : '');
            }

            var dnMrp = num(mrpEl);
            var dnDisc = num(discEl);
            var dnTaxPercent = num(taxEl);
            var dnPrice = num(unitPEl);

            if (dnMrp > 0) {
                dnPrice = round2(dnMrp * (1 - (dnDisc / 100)));
                setVal(unitPEl, dnPrice);
            } else if (dnPrice <= 0) {
                dnPrice = 0;
            }

            if (dnQty <= 0) {
                setVal(unitTpEl, 0);
                setVal(taxAmtEl, 0);
                setVal(totalEl, 0);
                return { base: 0, tax: 0, total: 0, discountAmount: 0 };
            }

            var dnGross = round2(dnMrp > 0 ? dnMrp * dnQty : dnPrice * dnQty);
            var dnBase = round2(dnPrice * dnQty);
            var dnTax = round2(dnBase * (dnTaxPercent / 100));
            var dnTotal = round2(dnBase + dnTax);
            var dnDiscountAmount = round2(dnGross - dnBase);

            setVal(unitTpEl, round2(dnBase / dnQty));
            setVal(taxAmtEl, dnTax);
            setVal(totalEl, dnTotal);

            return {
                base: dnBase,
                tax: dnTax,
                total: dnTotal,
                discountAmount: dnDiscountAmount
            };
        }

        // Customer / credit notes: received qty drives the bill qty when present.
        if (receivedEl && qtySyncEl) {
            qtySyncEl.value = receivedEl.value || '';
        }
        if (receivedEl && qtyEl && qtyEl !== receivedEl) {
            qtyEl.value = receivedEl.value || '';
        }

        var qty = num(receivedEl || qtyEl);
        var mrp = num(mrpEl);
        var disc = num(discEl);
        var taxPercent = num(taxEl);

        if (qty <= 0 || mrp <= 0) {
            setVal(unitPEl, mrp > 0 ? mrp : 0);
            setVal(unitTpEl, 0);
            setVal(taxAmtEl, 0);
            setVal(totalEl, 0);
            return { base: 0, tax: 0, total: 0, discountAmount: 0 };
        }

        var calc = lineTotals(mrp, qty, disc, taxPercent, gstType());
        var unitTp = round2(calc.base / qty);
        var discountAmount = round2((mrp * qty) - ((mrp * qty) * (1 - (disc / 100))));

        setVal(unitPEl, mrp);
        setVal(unitTpEl, unitTp);
        setVal(taxAmtEl, calc.tax);
        setVal(totalEl, calc.total);

        return {
            base: calc.base,
            tax: calc.tax,
            total: calc.total,
            discountAmount: discountAmount
        };
    }

    function recalcInvoice() {
        var subtotal = 0;
        var taxTotal = 0;
        var discountTotal = 0;
        var linesTotal = 0;

        form.querySelectorAll('.invoice-line-row').forEach(function (row) {
            var line = calcLineRow(row);
            subtotal += line.base;
            taxTotal += line.tax;
            discountTotal += line.discountAmount;
            linesTotal += line.total;
        });

        subtotal = round2(subtotal);
        taxTotal = round2(taxTotal);
        discountTotal = round2(discountTotal);
        linesTotal = round2(linesTotal);

        var expense = 0;
        var total;
        if (isDebitNoteForm) {
            var billDiscountEl = document.getElementById('bill-discount') || document.getElementById('invoice-expense-amt');
            expense = num(billDiscountEl);
            total = round2(linesTotal - expense);
            var expenseSync = document.getElementById('invoice-expense-amt');
            if (expenseSync && expenseSync !== billDiscountEl) {
                expenseSync.value = expense.toFixed(2);
            }
        } else {
            expense = num(document.getElementById('invoice-expense-amt'));
            total = round2(subtotal + taxTotal + expense);
        }
        // Credit notes reduce sales: show header amounts as negative.
        if (isCreditNoteForm) {
            subtotal = round2(-Math.abs(subtotal));
            taxTotal = round2(-Math.abs(taxTotal));
            total = round2(-Math.abs(total));
        }
        var paymentState = String(form.getAttribute('data-payment-state') || '');
        var balance;
        if (paymentState === 'paid') {
            balance = 0;
        } else if (!isCreditNoteForm && (paymentState === 'partially_paid' || paymentState === 'partial')) {
            // Keep server-rendered remaining balance while editing lines.
            balance = Math.min(num(document.getElementById('summary-balance')) || total, total);
            if (balance <= 0) {
                balance = total;
            }
        } else {
            balance = total;
        }

        setVal(document.getElementById('summary-subtotal'), subtotal);
        setVal(document.getElementById('summary-discount-total'), discountTotal);
        setVal(document.getElementById('summary-tax'), taxTotal);
        setVal(document.getElementById('summary-tax-amount'), taxTotal);
        setVal(document.getElementById('summary-total'), total);
        setVal(document.getElementById('summary-balance'), balance);
        setVal(document.getElementById('debit-invoice-amount'), total);

        var expenseAmt = document.getElementById('invoice-expense-amt');
        if (!isDebitNoteForm && expenseAmt && document.activeElement !== expenseAmt) {
            setVal(expenseAmt, expense);
        }

        syncCreditBanner();
    }

    function applyFreeQtyToReceived(row) {
        if (!isDebitNoteForm || !row) {
            return;
        }
        var freeEl = row.querySelector('.js-line-free');
        var receivedEl = row.querySelector('.js-line-received');
        if (!freeEl || !receivedEl) {
            return;
        }
        var nextFree = Math.max(0, num(freeEl));
        var prevFree = num({ value: row.getAttribute('data-prev-free') || '0' });
        var delta = nextFree - prevFree;
        if (delta !== 0) {
            var nextReceived = Math.max(0, num(receivedEl) + delta);
            receivedEl.value = String(nextReceived);
        }
        row.setAttribute('data-prev-free', String(nextFree));
    }

    function ensureOneEmptyLine(tbody) {
        if (!tbody) {
            return;
        }
        if (tbody.querySelectorAll('.invoice-line-row').length === 0) {
            addLine();
        }
    }

    var pendingRestockLineIds = [];
    var pendingRestockLabels = {};
    var queuedRestockLineIds = {};
    var restockInFlight = false;
    var restockRetryTimer = null;

    function linesRestockUrl() {
        return String(form.getAttribute('data-lines-restock-url') || '');
    }

    function showLineRestoreToast(message) {
        var toast = document.getElementById('invoice-line-toast');
        if (!toast) {
            return;
        }
        toast.textContent = message;
        toast.hidden = false;
        if (showLineRestoreToast.timer) {
            window.clearTimeout(showLineRestoreToast.timer);
        }
        showLineRestoreToast.timer = window.setTimeout(function () {
            toast.hidden = true;
        }, 4000);
    }

    function lineRestoreLabel(row) {
        var medicine = row ? row.querySelector('.js-line-medicine') : null;
        var option = medicine && medicine.selectedIndex >= 0 ? medicine.options[medicine.selectedIndex] : null;
        var text = option && option.text ? option.text.trim() : '';
        if (!text || text === '—') {
            text = String(row ? row.getAttribute('data-entry-stock-id') || '' : '').trim();
        }
        return text || 'item';
    }

    function rowStockReference(row) {
        var stockId = row ? row.querySelector('.js-line-stock-id') : null;
        return stockId && String(stockId.value || '').trim() ? String(stockId.value).trim() : '';
    }

    /**
     * Delete Line removes the row on screen and queues its saved qty back onto the
     * batch in the background. Rows without a saved line id (not yet saved) or
     * without a stock batch (manual / service item) are never deducted from stock,
     * so they are dropped locally with no server call.
     */
    function queueLineStockRestore(row) {
        var lineId = row ? String(row.getAttribute('data-line-id') || '').trim() : '';
        if (!lineId || !rowStockReference(row) || !linesRestockUrl()) {
            return;
        }
        if (queuedRestockLineIds[lineId]) {
            return;
        }
        queuedRestockLineIds[lineId] = true;
        pendingRestockLineIds.push(lineId);
        pendingRestockLabels[lineId] = lineRestoreLabel(row);
        flushLineStockRestore();
    }

    function requeueStockRestore(ids, labels) {
        pendingRestockLineIds = ids.concat(pendingRestockLineIds);
        Object.keys(labels).forEach(function (id) {
            if (!pendingRestockLabels[id]) {
                pendingRestockLabels[id] = labels[id];
            }
        });
    }

    function flushLineStockRestore() {
        if (restockInFlight || restockRetryTimer || !pendingRestockLineIds.length) {
            return;
        }
        var url = linesRestockUrl();
        if (!url) {
            pendingRestockLineIds = [];
            pendingRestockLabels = {};
            return;
        }

        var ids = pendingRestockLineIds;
        var labels = pendingRestockLabels;
        pendingRestockLineIds = [];
        pendingRestockLabels = {};
        restockInFlight = true;

        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ line_ids: ids }),
            credentials: 'same-origin'
        }).then(function (res) {
            restockInFlight = false;
            if (!res.ok && res.status !== 408 && res.status < 500) {
                // Read-only bill / expired session: retrying would loop, so report once.
                showLineRestoreToast('Stock not restored: ' + (labels[ids[0]] || 'item') + '.');
                flushLineStockRestore();
                return;
            }
            if (!res.ok) {
                throw new Error('HTTP ' + res.status);
            }
            flushLineStockRestore();
        }).catch(function () {
            restockInFlight = false;
            requeueStockRestore(ids, labels);
            showLineRestoreToast('Stock restore failed for ' + (labels[ids[0]] || 'item') + ', retrying…');
            if (!restockRetryTimer) {
                restockRetryTimer = window.setTimeout(function () {
                    restockRetryTimer = null;
                    flushLineStockRestore();
                }, 2500);
            }
        });
    }

    function removeLineRow(row) {
        var tbody = document.getElementById('invoice-lines-body');
        if (!tbody || !row) {
            return false;
        }

        // Restock runs in the background; the row leaves the grid immediately.
        queueLineStockRestore(row);

        var rows = tbody.querySelectorAll('.invoice-line-row');

        if (rows.length <= 1) {
            // Clear the only remaining row instead of removing the table
            // Include hidden entry_stock_id so stock can be restored on save.
            row.querySelectorAll('input:not([type="checkbox"]), select').forEach(function (el) {
                if (el.type === 'hidden') {
                    el.value = '';
                    return;
                }
                if (el.tagName === 'SELECT') {
                    el.selectedIndex = 0;
                } else if (el.type === 'number') {
                    el.value = '';
                } else {
                    el.value = '';
                }
            });
            clearLineComboboxSearch(row);
            var check = row.querySelector('.js-line-check');
            if (check) {
                check.checked = false;
            }
            // The row is reused for the next product: drop the saved line link.
            row.setAttribute('data-line-id', '');
            row.setAttribute('data-entry-stock-id', '');
            syncLineRequiredFlags(row);
            recalcInvoice();
            return true;
        }

        if (lastFocusedLineRow === row) {
            lastFocusedLineRow = null;
        }
        row.remove();
        recalcInvoice();
        syncSelectAllCheckbox();
        return true;
    }

    function syncSelectAllCheckbox() {
        var selectAll = document.getElementById('select-all-lines');
        if (!selectAll) {
            return;
        }
        var checks = form.querySelectorAll('.js-line-check');
        var checked = form.querySelectorAll('.js-line-check:checked');
        selectAll.checked = checks.length > 0 && checked.length === checks.length;
        selectAll.indeterminate = checked.length > 0 && checked.length < checks.length;
    }

    function bindRemoveLine(root) {
        root.querySelectorAll('.js-remove-line').forEach(function (btn) {
            btn.onclick = function (e) {
                e.preventDefault();
                e.stopPropagation();
                removeLineRow(btn.closest('.invoice-line-row'));
            };
        });
    }

    var lastFocusedLineRow = null;
    var invoiceLinesBodyForFocus = document.getElementById('invoice-lines-body');
    if (invoiceLinesBodyForFocus) {
        invoiceLinesBodyForFocus.addEventListener('focusin', function (e) {
            var row = e.target && e.target.closest
                ? e.target.closest('.invoice-line-row')
                : null;
            if (row) {
                lastFocusedLineRow = row;
            }
        });
        invoiceLinesBodyForFocus.addEventListener('click', function (e) {
            var row = e.target && e.target.closest
                ? e.target.closest('.invoice-line-row')
                : null;
            if (row) {
                lastFocusedLineRow = row;
            }
        });
    }

    function findLineRowToDelete() {
        var active = document.activeElement;
        var focusedRow = active && active.closest
            ? active.closest('#invoice-lines-body .invoice-line-row')
            : null;
        if (focusedRow) {
            return focusedRow;
        }
        if (lastFocusedLineRow && lastFocusedLineRow.isConnected) {
            return lastFocusedLineRow;
        }

        var rows = Array.prototype.slice.call(
            form.querySelectorAll('#invoice-lines-body .invoice-line-row')
        );
        for (var i = rows.length - 1; i >= 0; i--) {
            if (lineRowHasAnyValue(rows[i])) {
                return rows[i];
            }
        }

        return rows.length ? rows[rows.length - 1] : null;
    }

    function clearLineComboboxSearch(row) {
        if (!row) {
            return;
        }
        row.querySelectorAll('.js-master-combobox-search').forEach(function (input) {
            input.value = '';
        });
    }

    function groupLinksFor(groupId) {
        return groupProductLinks[String(groupId)] || groupProductLinks[groupId] || [];
    }

    function potencyLinksFor(groupId) {
        return groupPotencyLinks[String(groupId)] || groupPotencyLinks[groupId] || [];
    }

    function sameId(left, right) {
        return String(left || '') === String(right || '');
    }

    function linkFieldMatches(linkValue, selectedValue) {
        // Empty link field = wildcard; otherwise both sides must match.
        if (linkValue == null || linkValue === '') {
            return true;
        }
        if (selectedValue == null || selectedValue === '') {
            return false;
        }
        return sameId(linkValue, selectedValue);
    }

    function scoreGroupProductLink(link, medicineId, potencyId, packingId, companyId) {
        if (!sameId(link.medicine_id, medicineId)) {
            return -1;
        }
        if (!linkFieldMatches(link.potency_id, potencyId)) {
            return -1;
        }
        if (!linkFieldMatches(link.packing_id, packingId)) {
            return -1;
        }
        if (!linkFieldMatches(link.company_id, companyId)) {
            return -1;
        }

        var lineHasCombination = !!(potencyId && packingId && companyId);
        // Cross-check only after Potency + Pack + Company are entered on the line.
        if (!lineHasCombination) {
            return -1;
        }

        var score = 1;
        if (link.potency_id) {
            score += 1;
        }
        if (link.packing_id) {
            score += 1;
        }
        if (link.company_id) {
            score += 1;
        }
        return score;
    }

    function findBestGroupProductMatch(medicineId, potencyId, packingId, companyId, preferredGroupId) {
        if (!medicineId) {
            return null;
        }

        var best = null;
        var bestScore = -1;
        var groupIds = Object.keys(groupProductLinks || {});
        for (var g = 0; g < groupIds.length; g += 1) {
            var groupId = groupIds[g];
            var links = groupLinksFor(groupId);
            for (var i = 0; i < links.length; i += 1) {
                var score = scoreGroupProductLink(links[i], medicineId, potencyId, packingId, companyId);
                if (score < 0) {
                    continue;
                }
                // Prefer preferred group on equal score (e.g. medicine's master group).
                if (
                    score > bestScore
                    || (score === bestScore && preferredGroupId && sameId(groupId, preferredGroupId))
                ) {
                    best = {
                        link: links[i],
                        groupId: String(links[i].pharmacy_group_id || groupId),
                        score: score,
                    };
                    bestScore = score;
                }
            }
        }

        return best;
    }

    function findBestPotencyLinkMatch(potencyId, preferredGroupId) {
        if (!potencyId) {
            return null;
        }
        if (preferredGroupId) {
            var preferred = potencyLinksFor(preferredGroupId);
            for (var i = 0; i < preferred.length; i += 1) {
                if (sameId(preferred[i].potency_id, potencyId)) {
                    return {
                        link: preferred[i],
                        groupId: String(preferred[i].pharmacy_group_id || preferredGroupId),
                    };
                }
            }
        }
        var groupIds = Object.keys(groupPotencyLinks || {});
        for (var g = 0; g < groupIds.length; g += 1) {
            var links = potencyLinksFor(groupIds[g]);
            for (var j = 0; j < links.length; j += 1) {
                if (sameId(links[j].potency_id, potencyId)) {
                    return {
                        link: links[j],
                        groupId: String(links[j].pharmacy_group_id || groupIds[g]),
                    };
                }
            }
        }
        return null;
    }

    function findMedicineSeedLink(medicineId, preferredGroupId) {
        if (!medicineId) {
            return null;
        }
        if (preferredGroupId) {
            var preferredLinks = groupLinksFor(preferredGroupId);
            for (var i = 0; i < preferredLinks.length; i += 1) {
                if (sameId(preferredLinks[i].medicine_id, medicineId)) {
                    return {
                        link: preferredLinks[i],
                        groupId: String(preferredLinks[i].pharmacy_group_id || preferredGroupId),
                    };
                }
            }
        }

        var groupIds = Object.keys(groupProductLinks || {});
        for (var g = 0; g < groupIds.length; g += 1) {
            var links = groupLinksFor(groupIds[g]);
            for (var j = 0; j < links.length; j += 1) {
                if (sameId(links[j].medicine_id, medicineId)) {
                    return {
                        link: links[j],
                        groupId: String(links[j].pharmacy_group_id || groupIds[g]),
                    };
                }
            }
        }

        return null;
    }

    function lookupGroupValue(map, groupId) {
        if (groupId == null || groupId === '') {
            return null;
        }
        if (Object.prototype.hasOwnProperty.call(map, String(groupId))) {
            return map[String(groupId)];
        }
        if (Object.prototype.hasOwnProperty.call(map, groupId)) {
            return map[groupId];
        }
        return null;
    }

    function applyResolvedTaxHsn(taxInput, hsnInput, groupId, linkTax, linkHsn, potencyId) {
        var tax = linkTax;
        var hsn = linkHsn;
        var potencyMatch = null;

        // Link-line tax/HSN blank (FTC-177.1) → Potency Link → group header defaults.
        if (
            (tax == null || tax === '' || Number(tax) <= 0)
            || (hsn == null || hsn === '')
        ) {
            potencyMatch = findBestPotencyLinkMatch(potencyId || '', groupId || '');
        }

        if (tax == null || tax === '' || Number(tax) <= 0) {
            if (potencyMatch && potencyMatch.link && potencyMatch.link.tax != null && Number(potencyMatch.link.tax) > 0) {
                tax = potencyMatch.link.tax;
            } else {
                tax = lookupGroupValue(groupTaxes, groupId);
            }
        }
        if (taxInput && tax != null && tax !== '') {
            taxInput.value = tax;
        }

        if (hsn == null || hsn === '') {
            if (potencyMatch && potencyMatch.link && potencyMatch.link.hsn) {
                hsn = potencyMatch.link.hsn;
            } else {
                hsn = lookupGroupValue(groupHsns, groupId);
            }
        }
        if (hsnInput) {
            hsnInput.value = hsn || '';
        }
    }

    function resolveLineGroupTaxAndHsn(row) {
        if (!row) {
            return;
        }
        var taxInput = row.querySelector('.js-line-tax');
        var hsnInput = row.querySelector('.js-line-hsn');
        var medicineSelect = row.querySelector('.js-line-medicine');
        var groupSelect = row.querySelector('.js-line-group');
        var potencySelect = row.querySelector('.js-line-potency');
        var packingSelect = row.querySelector('.js-line-packing');
        var companySelect = row.querySelector('.js-line-company');
        if (!medicineSelect || !groupSelect) {
            return;
        }

        // Prefer an already-chosen Group only as a tie-break — never invent Group from Product alone.
        var preferredGroupId = groupSelect.value || '';

        var potencyId = potencySelect ? potencySelect.value : '';
        var packingId = packingSelect ? packingSelect.value : '';
        var companyId = companySelect ? companySelect.value : '';
        // Same gate for product-wise and potency-wise: wait until Potency + Pack + Company are entered.
        var lineHasCombination = !!(potencyId && packingId && companyId);
        var match = findBestGroupProductMatch(
            medicineSelect.value,
            potencyId,
            packingId,
            companyId,
            preferredGroupId
        );

        // Potency alone is enough to show its Group (Potency Link), before Pack/Company.
        // Prefer the medicine's own group when it also links this potency.
        var medicineOption = medicineSelect.options[medicineSelect.selectedIndex];
        var medicineGroupId = medicineOption
            ? String(medicineOption.getAttribute('data-group-id') || '')
            : '';
        var potencyMatch = findBestPotencyLinkMatch(
            potencyId,
            preferredGroupId || medicineGroupId || groupSelect.value || ''
        );

        // FTC-522 potency-wise: prefer Potency Link when present and product link tax/HSN are blank
        // (same group), or when there is no product link match — only after combination is complete.
        var preferPotency = !!(potencyMatch && potencyMatch.link) && (
            !match
            || !match.link
            || (
                sameId(match.groupId, potencyMatch.groupId)
                && (match.link.tax == null || match.link.tax === '' || Number(match.link.tax) <= 0)
                && (match.link.hsn == null || match.link.hsn === '')
            )
        );

        if (preferPotency) {
            setSelectValue(groupSelect, potencyMatch.groupId);
            applyResolvedTaxHsn(
                taxInput,
                hsnInput,
                potencyMatch.groupId,
                potencyMatch.link.tax,
                potencyMatch.link.hsn,
                potencyId
            );
            applyCustomerGroupDiscountToRow(row);
            return;
        }

        if (match && match.link) {
            // Matching Group Link combination → Group; tax/HSN from link or group header defaults.
            setSelectValue(groupSelect, match.groupId);
            applyResolvedTaxHsn(taxInput, hsnInput, match.groupId, match.link.tax, match.link.hsn, potencyId);
            applyCustomerGroupDiscountToRow(row);
            return;
        }

        // No Group Link / Potency Link: if a unique Customer Group Discount rule encodes
        // this Potency+Pack+Company combination with a Group, auto-fill that Group.
        if (lineHasCombination && !groupSelect.value) {
            var cgdGroupId = findGroupIdFromCustomerGroupDiscount(companyId, potencyId, packingId);
            if (cgdGroupId) {
                setSelectValue(groupSelect, cgdGroupId);
                applyResolvedTaxHsn(taxInput, hsnInput, cgdGroupId, null, null, potencyId);
                applyCustomerGroupDiscountToRow(row);
                return;
            }
        }

        // No combination match → Tax/HSN from group header only when Group was chosen manually.
        if (groupSelect.value) {
            applyResolvedTaxHsn(taxInput, hsnInput, groupSelect.value, null, null, potencyId);
        }

        // FTC-181: Customer Group Discount for matching company/group/potency/packing.
        applyCustomerGroupDiscountToRow(row);
    }

    function applyGroupProductLink(row, options) {
        options = options || {};
        if (!row) {
            return;
        }
        // Do not pre-fill Group / masters from Product alone.
        // Cross-check entered Potency + Pack + Company against Group Link, then fill Group/Tax/HSN.
        resolveLineGroupTaxAndHsn(row);
    }

    function applyMedicineMasterDefaults(row) {
        if (!row) {
            return;
        }
        // Company from previous line only after Product is entered (not on focus/add-line).
        var medicineSelect = row.querySelector('.js-line-medicine');
        if (medicineSelect && String(medicineSelect.value || '').trim() !== '') {
            copyCompanyFromPreviousLine(row);
        }
        // Product alone must not set Group / Tax / HSN — wait for combination match.
        applyGroupProductLink(row, { seedFromMedicine: false });
    }

    function bindMedicineMasterLink(row) {
        if (!row) {
            return;
        }
        var medicineSelect = row.querySelector('.js-line-medicine');
        if (!medicineSelect || medicineSelect.dataset.masterBound === '1') {
            return;
        }
        medicineSelect.dataset.masterBound = '1';
        medicineSelect.addEventListener('change', function () {
            applyMedicineMasterDefaults(row);
            syncLineRequiredFlags(row);
            if (typeof recalcInvoice === 'function') {
                recalcInvoice();
            }
        });
    }

    function bindGroupMasterLink(row) {
        if (!row) {
            return;
        }
        var groupSelect = row.querySelector('.js-line-group');
        if (!groupSelect || groupSelect.dataset.groupLinkBound === '1') {
            return;
        }
        groupSelect.dataset.groupLinkBound = '1';
        groupSelect.addEventListener('change', function () {
            applyGroupProductLink(row, { seedFromMedicine: false });
            syncLineRequiredFlags(row);
            if (typeof recalcInvoice === 'function') {
                recalcInvoice();
            }
        });
    }

    function bindGroupTaxResolvers(row) {
        if (!row) {
            return;
        }
        ['.js-line-potency', '.js-line-packing', '.js-line-company'].forEach(function (selector) {
            var el = row.querySelector(selector);
            if (!el || el.dataset.taxResolveBound === '1') {
                return;
            }
            el.dataset.taxResolveBound = '1';
            el.addEventListener('change', function () {
                resolveLineGroupTaxAndHsn(row);
                if (typeof recalcInvoice === 'function') {
                    recalcInvoice();
                }
            });
        });
    }

    function openLineSelectList(select) {
        if (!select || select.tagName !== 'SELECT' || select.disabled) {
            return;
        }
        select.focus();
        if (typeof select.showPicker === 'function') {
            try {
                select.showPicker();
                return;
            } catch (err) {
                // Fall through to click simulation / native focus.
            }
        }
        // Fallback for browsers without showPicker: dispatch a click on the select.
        select.click();
    }

    function bindLineSelectCarets(row) {
        row.querySelectorAll('.line-select-caret').forEach(function (caret) {
            caret.addEventListener('mousedown', function (e) {
                e.preventDefault();
                e.stopPropagation();
            });
            caret.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var wrap = caret.closest('.line-select-wrap');
                var select = wrap ? wrap.querySelector('select') : null;
                openLineSelectList(select);
            });
        });
    }

    /**
     * Turn 1222 / 12/22 / 2022-12-01 into MM/YYYY (e.g. 12/2022).
     */
    function formatMonthYearValue(value) {
        var raw = String(value || '').trim();
        if (!raw) {
            return '';
        }

        var iso = raw.match(/^(\d{4})-(\d{2})(?:-\d{2})?$/);
        if (iso) {
            return iso[2] + '/' + iso[1];
        }

        var full = raw.match(/^(\d{1,2})\/(\d{4})$/);
        if (full) {
            var fullMonth = parseInt(full[1], 10);
            if (fullMonth >= 1 && fullMonth <= 12) {
                return String(fullMonth).padStart(2, '0') + '/' + full[2];
            }
            return raw;
        }

        var short = raw.match(/^(\d{1,2})\/(\d{2})$/);
        if (short) {
            var shortMonth = parseInt(short[1], 10);
            if (shortMonth >= 1 && shortMonth <= 12) {
                return String(shortMonth).padStart(2, '0') + '/20' + short[2];
            }
            return raw;
        }

        var digits = raw.replace(/\D/g, '');
        if (digits.length === 4) {
            var month = parseInt(digits.slice(0, 2), 10);
            var year = digits.slice(2, 4);
            if (month >= 1 && month <= 12) {
                return String(month).padStart(2, '0') + '/20' + year;
            }
        }

        return raw;
    }

    function applyMonthYearFormat(el) {
        if (!el) {
            return;
        }
        var formatted = formatMonthYearValue(el.value);
        if (formatted !== el.value) {
            el.value = formatted;
        }
    }

    function bindMonthYearFields(row) {
        if (!row) {
            return;
        }
        row.querySelectorAll('.js-month-year').forEach(function (el) {
            if (el.dataset.monthYearBound === '1') {
                return;
            }
            el.dataset.monthYearBound = '1';
            el.addEventListener('blur', function () {
                applyMonthYearFormat(el);
            });
            el.addEventListener('input', function () {
                var digits = String(el.value || '').replace(/\D/g, '');
                // Auto-format as soon as MMYY is typed (e.g. 1222 → 12/2022).
                if (digits.length === 4 && String(el.value || '').indexOf('/') === -1) {
                    applyMonthYearFormat(el);
                }
            });
            el.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || (e.key === 'Tab' && !e.shiftKey)) {
                    applyMonthYearFormat(el);
                }
            });
        });
    }

    function bindLineRow(row) {
        bindRemoveLine(row);
        bindLineSelectCarets(row);
        bindMedicineMasterLink(row);
        bindGroupMasterLink(row);
        bindGroupTaxResolvers(row);
        bindMonthYearFields(row);
        syncLineRequiredFlags(row);
        if (isDebitNoteForm) {
            var freeEl = row.querySelector('.js-line-free');
            row.setAttribute('data-prev-free', String(Math.max(0, num(freeEl))));
        }
        row.querySelectorAll('.js-line-qty, .js-line-received, .js-line-ordered, .js-line-free, .js-line-mrp, .js-line-disc, .js-line-unit-p, .js-line-tax').forEach(function (el) {
            el.addEventListener('input', function (e) {
                if (isDebitNoteForm && e.target && e.target.classList.contains('js-line-free')) {
                    applyFreeQtyToReceived(row);
                }
                recalcInvoice();
            });
            el.addEventListener('change', function (e) {
                if (isDebitNoteForm && e.target && e.target.classList.contains('js-line-free')) {
                    applyFreeQtyToReceived(row);
                }
                recalcInvoice();
            });
        });
        var medicineSelect = row.querySelector('.js-line-medicine');
        if (medicineSelect) {
            var medicineWrap = medicineSelect.closest('.invoice-master-combobox');
            if (medicineWrap) {
                medicineWrap._isMedicineProductSearchEnabled = function () {
                    return isProductSearchEnabled();
                };
                medicineWrap._onMedicineArrowDown = function (e) {
                    if (!isProductSearchEnabled()) {
                        return false;
                    }
                    e.preventDefault();
                    e.stopPropagation();
                    if (medicineSelect.value) {
                        openProductSearch(row, medicineSelect.value);
                    } else {
                        medicineSelect.setAttribute('required', 'required');
                        focusField(medicineSelect);
                        reportFieldValidity(medicineSelect);
                    }
                    return true;
                };
            }
        }
        var check = row.querySelector('.js-line-check');
        if (check) {
            check.addEventListener('change', syncSelectAllCheckbox);
        }
        if (window.PharmacyInvoiceMasterCombobox) {
            window.PharmacyInvoiceMasterCombobox.bindAll(row);
        }
    }

    form.querySelectorAll('.invoice-line-row').forEach(bindLineRow);
    if (window.PharmacyInvoiceMasterCombobox) {
        window.PharmacyInvoiceMasterCombobox.bindAll(form);
    }

    // Debit note: ensure Supplier field is the final initial focus (override any competing focus).
    if (isDebitNoteFormInit && supplierSearchField) {
        function forceSupplierFocus() {
            var invNum = document.getElementById('source-supplier-invoice-search');
            if (document.activeElement === invNum) {
                supplierSearchField.focus();
                if (typeof supplierSearchField.select === 'function') {
                    try { supplierSearchField.select(); } catch (e) {}
                }
            } else if (document.activeElement !== supplierSearchField && document.activeElement !== document.body) {
                // leave as is
            } else {
                supplierSearchField.focus();
                if (typeof supplierSearchField.select === 'function') {
                    try { supplierSearchField.select(); } catch (e) {}
                }
            }
        }
        requestAnimationFrame(function () {
            setTimeout(forceSupplierFocus, 0);
            setTimeout(forceSupplierFocus, 50);
            setTimeout(forceSupplierFocus, 200);
        });
    }

    if (form.getAttribute('data-paid-readonly') === '1') {
        form.querySelectorAll('input:not([type="hidden"]), select, textarea').forEach(function (el) {
            el.setAttribute('readonly', 'readonly');
            if (el.tagName === 'SELECT' || el.type === 'checkbox' || el.type === 'radio' || el.type === 'date') {
                el.setAttribute('disabled', 'disabled');
            }
        });
    }

    // Event delegation so Potency Link / Customer Group Discount autofill still runs if a row bind was missed.
    form.addEventListener('change', function (e) {
        var target = e.target;
        if (!target || !target.classList) {
            return;
        }
        if (target.name === 'discount_category_id') {
            applyCustomerGroupDiscountsToAllLines();
            return;
        }
        if (
            !target.classList.contains('js-line-potency')
            && !target.classList.contains('js-line-packing')
            && !target.classList.contains('js-line-company')
            && !target.classList.contains('js-line-group')
            && !target.classList.contains('js-line-medicine')
        ) {
            return;
        }
        var row = target.closest('.invoice-line-row');
        if (!row) {
            return;
        }
        if (target.classList.contains('js-line-medicine')) {
            applyMedicineMasterDefaults(row);
        } else if (target.classList.contains('js-line-group')) {
            applyGroupProductLink(row, { seedFromMedicine: false });
        } else {
            resolveLineGroupTaxAndHsn(row);
        }
        applyCustomerGroupDiscountToRow(row);
        syncLineRequiredFlags(row);
        if (typeof recalcInvoice === 'function') {
            recalcInvoice();
        }
    });

    // ArrowDown on a focused line select opens the dropdown list.
    form.addEventListener('keydown', function (e) {
        if (e.key !== 'ArrowDown' || paymentPasswordWizardOpen()) {
            return;
        }
        var target = e.target;
        if (!target || target.tagName !== 'SELECT' || !target.closest('.invoice-line-row')) {
            return;
        }
        if (typeof target.showPicker === 'function') {
            e.preventDefault();
            openLineSelectList(target);
        }
    });

    var gstSelect = form.querySelector('select[name="gst_type"]');
    if (gstSelect) {
        gstSelect.addEventListener('change', recalcInvoice);
    }
    var paymentSelect = form.querySelector('select[name="payment_mode"]');
    var responsibleSelect = document.getElementById('invoice-responsible');
    var responsibleLabel = document.getElementById('responsible-label');

    function syncResponsibleRequired() {
        var credit = paymentMode() === 'credit';
        if (responsibleSelect) {
            if (credit) {
                responsibleSelect.setAttribute('required', 'required');
            } else {
                responsibleSelect.removeAttribute('required');
            }
        }
        if (responsibleLabel) {
            responsibleLabel.textContent = credit ? 'Responsible *' : 'Responsible';
        }
    }

    function validateResponsibleForCredit() {
        if (paymentMode() !== 'credit') {
            return true;
        }
        if (responsibleSelect && String(responsibleSelect.value || '').trim() !== '') {
            return true;
        }
        var responsibleSearch = document.getElementById('invoice-responsible-search');
        var focusEl = responsibleSearch || responsibleSelect;
        if (responsibleSelect) {
            responsibleSelect.setAttribute('required', 'required');
        }
        if (focusEl) {
            focusField(focusEl);
        }
        window.alert('Responsible person is required for Credit payment mode.');
        return false;
    }

    // Pay / F12 (separate script) must reuse the same credit responsible gate.
    window.pharmacyValidateResponsibleForCredit = validateResponsibleForCredit;

    function syncCreditPayButtons() {
        var creditBtn = document.getElementById('btn-credit-pay');
        var payBtn = document.getElementById('btn-pay-invoice');
        if (!creditBtn || !payBtn) {
            return;
        }
        var isCredit = paymentMode() === 'credit';
        creditBtn.hidden = !isCredit;
        creditBtn.style.display = isCredit ? '' : 'none';
        payBtn.hidden = isCredit;
        payBtn.style.display = isCredit ? 'none' : '';
        payBtn.disabled = isCredit;
    }

    if (paymentSelect) {
        paymentSelect.addEventListener('change', function () {
            syncCreditPayButtons();
            syncResponsibleRequired();
            recalcInvoice();
            syncCreditBanner();
        });
    }
    syncResponsibleRequired();
    syncCreditPayButtons();

    var customerSuggestions = document.getElementById('invoice-customer-suggestions');
    var customerHint = document.getElementById('invoice-customer-hint');
    var customerResolveBusy = false;
    var customerResolvePromise = null;
    var customerIgnoreBlur = false;
    var customerPointerFocus = false;
    var customerActiveIndex = -1;
    var customerFiltered = [];

    function customerOptionName(opt) {
        return opt ? String(opt.textContent || '') : '';
    }

    function customerDisplayText(value) {
        // Display only: saved names keep their exact trailing spaces.
        return String(value || '').trim();
    }

    function customerOptionMeta(opt) {
        return opt && typeof opt.getAttribute === 'function'
            ? String(opt.getAttribute('data-phone') || '').trim()
            : '';
    }

    function customerNameEquals(a, b) {
        return String(a || '').toLowerCase() === String(b || '').toLowerCase();
    }

    function findExactCustomerOption(rawValue) {
        var value = String(rawValue || '');
        if (!/\S/.test(value)) {
            return null;
        }
        var lower = value.toLowerCase();
        var exact = null;
        listCustomerOptions().some(function (opt) {
            if (!opt || opt.__create || !opt.value) {
                return false;
            }
            if (customerOptionName(opt).toLowerCase() === lower) {
                exact = opt;
                return true;
            }
            return false;
        });
        return exact;
    }

    function setCustomerHint(message, isError) {
        if (!customerHint) {
            return;
        }
        if (!message) {
            customerHint.hidden = true;
            customerHint.textContent = '';
            customerHint.classList.remove('is-error');
            return;
        }
        customerHint.textContent = message;
        customerHint.hidden = false;
        customerHint.classList.toggle('is-error', !!isError);
    }

    function syncPaymentModeForCustomer(isCreditCustomer) {
        var select = form.querySelector('select[name="payment_mode"]') || paymentSelect;
        if (!select) {
            return;
        }
        var next = isCreditCustomer ? 'credit' : 'cash';
        if (String(select.value || '') === next) {
            syncResponsibleRequired();
            return;
        }
        select.value = next;
        if (typeof select.dispatchEvent === 'function') {
            select.dispatchEvent(new Event('change', { bubbles: true }));
        } else {
            syncResponsibleRequired();
            if (typeof syncCreditPayButtons === 'function') {
                syncCreditPayButtons();
            }
            if (typeof recalcInvoice === 'function') {
                recalcInvoice();
            }
        }
    }

    function applyCustomerRecord(rec) {
        if (!customerField) {
            return;
        }
        if (!rec || !rec.id) {
            customerField.value = '';
            if (customerSearchField) {
                customerSearchField.value = '';
            }
            setOldBalanceDisplay(0);
            syncPaymentModeForCustomer(false);
            refreshLiveCredit();
            syncDiscountCategoryFromCustomer(null);
            applyCustomerGroupDiscountsToAllLines();
            return;
        }

        var stored = upsertCustomerRec(rec);
        customerField.value = stored.id;
        if (customerSearchField) {
            customerSearchField.value = stored.name || '';
        }

        var phoneInput = form.querySelector('input[name="phone_no"]');
        if (phoneInput && stored.phone && !String(phoneInput.value || '').trim()) {
            phoneInput.value = stored.phone;
        }
        setOldBalanceDisplay(stored.old_balance);
        syncPaymentModeForCustomer(!!stored.is_credit_customer);
        refreshLiveCredit();
        syncDiscountCategoryFromCustomer(stored);
        applyCustomerGroupDiscountsToAllLines();
        if (typeof customerField.dispatchEvent === 'function') {
            customerField.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    function syncDiscountCategoryFromCustomer(rec) {
        var categorySelect = form.querySelector('select[name="discount_category_id"]');
        if (!categorySelect) {
            return;
        }
        var categoryId = rec && rec.discount_category_id ? String(rec.discount_category_id) : '';
        // Always mirror the customer's price category (including clear when none).
        // Otherwise product-wise Customer Group Discount cannot resolve on line add.
        if (String(categorySelect.value || '') !== categoryId) {
            categorySelect.value = categoryId;
            if (typeof categorySelect.dispatchEvent === 'function') {
                categorySelect.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }
        if (categoryId) {
            setDiscountCategoryHint('');
        }
    }

    function currentDiscountCategoryId() {
        var categorySelect = form.querySelector('select[name="discount_category_id"]');
        if (categorySelect && categorySelect.value) {
            return String(categorySelect.value);
        }
        var customerId = customerField ? customerField.value : '';
        var rec = customerId ? findCustomerRec(customerId) : null;
        return rec && rec.discount_category_id ? String(rec.discount_category_id) : '';
    }

    function customerGroupDiscountRulesFor(categoryId) {
        if (!categoryId) {
            return [];
        }
        return customerGroupDiscountLines[String(categoryId)]
            || customerGroupDiscountLines[categoryId]
            || [];
    }

    function cgdFieldMatches(linkValue, selectedValue) {
        if (linkValue == null || linkValue === '') {
            return true;
        }
        if (selectedValue == null || selectedValue === '') {
            return false;
        }
        return String(linkValue) === String(selectedValue);
    }

    function scoreCustomerGroupDiscountRule(rule, companyId, groupId, potencyId, packingId) {
        if (!cgdFieldMatches(rule.company_id, companyId)) {
            return -1;
        }
        if (!cgdFieldMatches(rule.group_id, groupId)) {
            return -1;
        }
        if (!cgdFieldMatches(rule.potency_id, potencyId)) {
            return -1;
        }
        if (!cgdFieldMatches(rule.packing_id, packingId)) {
            return -1;
        }

        var score = 0;
        if (rule.company_id) {
            score += 1;
        }
        if (rule.group_id) {
            score += 1;
        }
        if (rule.potency_id) {
            score += 1;
        }
        if (rule.packing_id) {
            score += 1;
        }
        return score;
    }

    function setDiscountCategoryHint(message) {
        var hint = document.getElementById('discount-category-hint');
        if (!hint) {
            return;
        }
        if (!message) {
            hint.hidden = true;
            hint.textContent = '';
            return;
        }
        hint.hidden = false;
        hint.textContent = message;
    }

    function ensureDiscountCategoryValue(categoryId) {
        if (!categoryId) {
            return;
        }
        var categorySelect = form.querySelector('select[name="discount_category_id"]');
        if (!categorySelect) {
            return;
        }
        if (String(categorySelect.value || '') === String(categoryId)) {
            return;
        }
        // Only set if the option exists on the select.
        var hasOption = Array.prototype.some.call(categorySelect.options || [], function (opt) {
            return String(opt.value) === String(categoryId);
        });
        if (!hasOption) {
            return;
        }
        categorySelect.value = String(categoryId);
        setDiscountCategoryHint('');
    }

    /**
     * Resolve which price category to use for group discount.
     * Prefer explicit category / customer category; otherwise infer from configured rules
     * so company-only discounts (e.g. SBL → 5%) still apply on walk-in bills.
     */
    function inferDiscountCategoryId(companyId, groupId, potencyId, packingId) {
        var explicit = currentDiscountCategoryId();
        if (explicit) {
            return explicit;
        }

        var categories = Object.keys(customerGroupDiscountLines || {});
        if (categories.length === 0) {
            return '';
        }
        // Single configured Customer Group Discount price category → use it.
        if (categories.length === 1) {
            return String(categories[0]);
        }

        if (!companyId && !groupId && !potencyId && !packingId) {
            return '';
        }

        var matched = [];
        for (var c = 0; c < categories.length; c += 1) {
            var rules = customerGroupDiscountLines[categories[c]] || [];
            for (var i = 0; i < rules.length; i += 1) {
                if (scoreCustomerGroupDiscountRule(rules[i], companyId, groupId, potencyId, packingId) >= 0) {
                    matched.push(String(categories[c]));
                    break;
                }
            }
        }
        if (matched.length === 1) {
            return matched[0];
        }
        return '';
    }

    function bestCustomerGroupDiscountPercent(rules, companyId, groupId, potencyId, packingId) {
        var best = null;
        var bestScore = -1;
        for (var i = 0; i < rules.length; i += 1) {
            var score = scoreCustomerGroupDiscountRule(
                rules[i],
                companyId,
                groupId,
                potencyId,
                packingId
            );
            if (score < 0) {
                continue;
            }
            if (score > bestScore) {
                best = rules[i];
                bestScore = score;
            }
        }
        return best ? best.discount_percent : null;
    }

    function allCustomerGroupDiscountRules() {
        var all = [];
        var categories = Object.keys(customerGroupDiscountLines || {});
        for (var c = 0; c < categories.length; c += 1) {
            var rules = customerGroupDiscountLines[categories[c]] || [];
            for (var i = 0; i < rules.length; i += 1) {
                all.push(rules[i]);
            }
        }
        return all;
    }

    function resolveCustomerGroupDiscountPercent(companyId, groupId, potencyId, packingId) {
        var categoryId = inferDiscountCategoryId(companyId, groupId, potencyId, packingId);
        ensureDiscountCategoryValue(categoryId);
        var percent = bestCustomerGroupDiscountPercent(
            customerGroupDiscountRulesFor(categoryId),
            companyId,
            groupId,
            potencyId,
            packingId
        );
        // Walk-in / blank category: still match company-only rules across every price category.
        if (percent == null || percent === '') {
            percent = bestCustomerGroupDiscountPercent(
                allCustomerGroupDiscountRules(),
                companyId,
                groupId,
                potencyId,
                packingId
            );
        }
        return percent;
    }

    function companyHasGroupDiscountRule(companyId) {
        if (!companyId) {
            return false;
        }
        var needle = String(companyId);
        var categories = Object.keys(customerGroupDiscountLines || {});
        for (var c = 0; c < categories.length; c += 1) {
            var rules = customerGroupDiscountLines[categories[c]] || [];
            for (var i = 0; i < rules.length; i += 1) {
                if (rules[i].company_id != null && String(rules[i].company_id) === needle) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * When Group Link has no row, take Group from a unique CGD rule that already
     * encodes company + potency + packing (group on the rule is the value to fill).
     */
    function findGroupIdFromCustomerGroupDiscount(companyId, potencyId, packingId) {
        if (!companyId || !potencyId || !packingId) {
            return '';
        }
        var categoryId = inferDiscountCategoryId(companyId, '', potencyId, packingId);
        var rules = categoryId
            ? customerGroupDiscountRulesFor(categoryId)
            : allCustomerGroupDiscountRules();
        var matched = [];
        for (var i = 0; i < rules.length; i += 1) {
            var rule = rules[i];
            if (rule.group_id == null || rule.group_id === '') {
                continue;
            }
            if (!cgdFieldMatches(rule.company_id, companyId)) {
                continue;
            }
            if (!cgdFieldMatches(rule.potency_id, potencyId)) {
                continue;
            }
            if (!cgdFieldMatches(rule.packing_id, packingId)) {
                continue;
            }
            matched.push(String(rule.group_id));
        }
        matched = matched.filter(function (id, index, arr) {
            return arr.indexOf(id) === index;
        });
        return matched.length === 1 ? matched[0] : '';
    }

    function applyCustomerGroupDiscountToRow(row) {
        if (!row) {
            return;
        }
        var discInput = row.querySelector('.js-line-disc');
        if (!discInput) {
            return;
        }
        var companySelect = row.querySelector('.js-line-company');
        var groupSelect = row.querySelector('.js-line-group');
        var potencySelect = row.querySelector('.js-line-potency');
        var packingSelect = row.querySelector('.js-line-packing');
        var companyId = companySelect ? companySelect.value : '';
        var groupId = groupSelect ? groupSelect.value : '';
        var potencyId = potencySelect ? potencySelect.value : '';
        var packingId = packingSelect ? packingSelect.value : '';
        var percent = resolveCustomerGroupDiscountPercent(
            companyId,
            groupId,
            potencyId,
            packingId
        );
        if (percent == null || percent === '') {
            // Ambiguous / missing category after inference — guide the user.
            if (companyId && companyHasGroupDiscountRule(companyId) && !currentDiscountCategoryId()) {
                setDiscountCategoryHint('Select Discount Category (or a customer with that price category) to apply group discount.');
            }
            return;
        }
        setDiscountCategoryHint('');
        var next = String(percent);
        if (String(discInput.value || '') !== next) {
            discInput.value = next;
            if (typeof calcLineRow === 'function') {
                calcLineRow(row);
            }
        }
    }

    function applyCustomerGroupDiscountsToAllLines() {
        form.querySelectorAll('#invoice-lines-body .invoice-line-row').forEach(function (row) {
            applyCustomerGroupDiscountToRow(row);
        });
        if (typeof recalcInvoice === 'function') {
            recalcInvoice();
        }
    }

    function csrfToken() {
        var tokenInput = form.querySelector('input[name="_token"]');
        if (tokenInput && tokenInput.value) {
            return tokenInput.value;
        }
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function parseCustomerJsonResponse(res) {
        return res.text().then(function (raw) {
            var body = null;
            try {
                body = raw ? JSON.parse(raw) : null;
            } catch (err) {
                throw new Error(res.ok ? 'Unexpected response from server.' : ('Could not save customer (HTTP ' + res.status + ').'));
            }
            if (!res.ok) {
                var msg = 'Could not save customer.';
                if (body && body.errors) {
                    var first = Object.values(body.errors)[0];
                    if (first && first[0]) {
                        msg = first[0];
                    }
                } else if (body && body.message) {
                    msg = body.message;
                }
                throw new Error(msg);
            }
            if (!body || !body.id) {
                throw new Error('Customer saved but response was incomplete.');
            }
            return {
                id: body.id,
                name: body.name,
                phone: body.phone || '',
                old_balance: Number(body.old_balance || 0),
                credit_limit: Number(body.credit_limit || 0),
                credit_used: Number(body.credit_used || 0),
                credit_remaining: Number(body.credit_remaining || 0),
                is_credit_customer: !!body.is_credit_customer,
                is_b2b: !!body.is_b2b,
                is_b2c: !!body.is_b2c
            };
        });
    }

    function createCustomerRecord(name) {
        name = String(name || '');
        if (!/\S/.test(name)) {
            return Promise.reject(new Error('Name is required.'));
        }
        var payload = { name: name, phone: '' };
        if (isB2bForm) {
            payload.is_b2b = true;
            payload.is_b2c = false;
        } else if (excludeB2bFromCustomerList) {
            payload.is_b2b = false;
            payload.is_b2c = true;
        }
        return fetch(createCustomerUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken()
            },
            body: JSON.stringify(payload)
        }).then(parseCustomerJsonResponse);
    }

    function customerAllowedInList(rec) {
        if (!rec) {
            return false;
        }
        // Keep the currently selected customer even if filters would hide them.
        if (customerField && String(customerField.value || '') === String(rec.id || '')) {
            return true;
        }
        if (restrictCustomerListToB2b) {
            return !!rec.is_b2b;
        }
        if (excludeB2bFromCustomerList) {
            return !rec.is_b2b;
        }
        return true;
    }

    function listCustomerOptions() {
        return customerCatalog
            .filter(customerAllowedInList)
            .map(customerRecAsOption)
            .filter(Boolean);
    }

    function filterCustomerOptions(query) {
        query = String(query || '');
        // Empty query: browse customer names (CI / B2B / CN / Quotation list-out).
        if (query === '') {
            return listCustomerOptions().slice(0, 50);
        }
        var q = query.toLowerCase();
        var exact = [];
        var starts = [];
        var wordStarts = [];
        listCustomerOptions().forEach(function (opt) {
            var name = customerOptionName(opt);
            if (!name) {
                return;
            }
            var lower = name.toLowerCase();
            if (lower === q) {
                exact.push(opt);
            } else if (lower.indexOf(q) === 0) {
                starts.push(opt);
            } else if (customerNameMatchesQuery(name, query)) {
                wordStarts.push(opt);
            }
        });
        return exact.concat(starts, wordStarts).slice(0, 50);
    }

    function clearCustomerSuggestionPlacement() {
        if (!customerSuggestions) {
            return;
        }
        customerSuggestions.classList.remove('is-fixed-placement');
        customerSuggestions.style.top = '';
        customerSuggestions.style.left = '';
        customerSuggestions.style.width = '';
        customerSuggestions.style.maxHeight = '';
        customerSuggestions.style.right = '';
        customerSuggestions.style.minWidth = '';
    }

    function placeCustomerSuggestions() {
        if (!customerSuggestions || !customerSearchField || customerSuggestions.hidden) {
            return;
        }
        var rect = customerSearchField.getBoundingClientRect();
        var viewportPad = 8;
        var gap = 2;
        var spaceBelow = Math.max(0, window.innerHeight - rect.bottom - viewportPad);
        var spaceAbove = Math.max(0, rect.top - viewportPad);
        // Prefer below the input; only flip up when there is clearly more room above.
        var openUp = spaceBelow < 120 && spaceAbove > spaceBelow;
        // Never pull the panel up into the input — shrink height to the available space instead.
        var maxPanel = 320;
        var preferred = openUp
            ? Math.min(maxPanel, Math.max(96, spaceAbove))
            : Math.min(maxPanel, Math.max(96, spaceBelow || maxPanel));
        var top = openUp
            ? Math.max(viewportPad, rect.top - preferred - gap)
            : rect.bottom + gap;
        var width = Math.max(rect.width, 220);
        var left = Math.min(
            Math.max(viewportPad, rect.left),
            Math.max(viewportPad, window.innerWidth - width - viewportPad)
        );
        var host = customerSearchField.closest('.invoice-customer-combobox');
        // Portal to <body> so neighboring header cells cannot paint through the list.
        if (customerSuggestions.parentNode !== document.body) {
            document.body.appendChild(customerSuggestions);
        }
        customerSuggestions.classList.add('is-fixed-placement');
        customerSuggestions.style.top = Math.round(top) + 'px';
        customerSuggestions.style.left = Math.round(left) + 'px';
        customerSuggestions.style.width = Math.round(width) + 'px';
        customerSuggestions.style.minWidth = Math.round(width) + 'px';
        customerSuggestions.style.maxHeight = Math.round(preferred) + 'px';
        customerSuggestions.style.right = 'auto';
        customerSuggestions._customerHost = host;
    }

    function hideCustomerSuggestions() {
        if (!customerSuggestions) {
            return;
        }
        clearCustomerSuggestionPlacement();
        customerSuggestions.hidden = true;
        customerSuggestions.innerHTML = '';
        var host = customerSuggestions._customerHost
            || (customerSearchField ? customerSearchField.closest('.invoice-customer-combobox') : null);
        if (host && customerSuggestions.parentNode !== host) {
            host.appendChild(customerSuggestions);
        }
        customerActiveIndex = -1;
        customerFiltered = [];
        if (customerSearchField) {
            customerSearchField.setAttribute('aria-expanded', 'false');
        }
    }

    function renderCustomerSuggestions(query) {
        if (!customerSuggestions || !customerSearchField) {
            return;
        }
        var rawTyped = String(query || '');
        var hasTyped = /\S/.test(rawTyped);
        // Match against the exact typed text; trailing spaces are significant.
        customerFiltered = filterCustomerOptions(rawTyped);
        customerSuggestions.innerHTML = '';
        if (!customerFiltered.length) {
            var empty = document.createElement('li');
            empty.setAttribute('role', 'option');
            if (hasTyped && allowCustomerCreate) {
                empty.className = 'invoice-customer-suggestion is-create';
                empty.textContent = 'New customer "' + rawTyped + '"';
                empty.dataset.create = '1';
                customerFiltered = [{ __create: true, name: rawTyped }];
            } else {
                empty.className = 'invoice-customer-suggestion';
                empty.textContent = rawTyped !== '' ? 'No customer found' : 'No customers in list';
                empty.dataset.create = '0';
                customerFiltered = [];
            }
            customerSuggestions.appendChild(empty);
        } else {
            customerFiltered.forEach(function (opt, index) {
                var li = document.createElement('li');
                li.className = 'invoice-customer-suggestion';
                li.setAttribute('role', 'option');
                li.dataset.index = String(index);
                var displayName = customerDisplayText(customerOptionName(opt));
                var meta = customerOptionMeta(opt);
                li.textContent = meta ? (displayName + ' — ' + meta) : displayName;
                customerSuggestions.appendChild(li);
            });
            var exactOpt = hasTyped ? findExactCustomerOption(rawTyped) : null;
            if (hasTyped && allowCustomerCreate && !exactOpt) {
                var createLi = document.createElement('li');
                createLi.className = 'invoice-customer-suggestion is-create';
                createLi.setAttribute('role', 'option');
                createLi.textContent = 'New customer "' + rawTyped + '"';
                createLi.dataset.create = '1';
                customerSuggestions.appendChild(createLi);
                customerFiltered.push({ __create: true, name: rawTyped });
            }
        }
        // Prefer the first result by default so typing + Enter picks it.
        // For a trailing-space query, only an exact match (or the create row)
        // may be pre-selected; longer names still need an explicit arrow pick.
        customerActiveIndex = -1;
        if (customerFiltered.length) {
            var firstItem = customerFiltered[0];
            var firstIsCreate = !!(firstItem && firstItem.__create);
            var firstIsExact = !firstIsCreate
                && customerNameEquals(customerOptionName(firstItem), rawTyped);
            var trailingSpaceQuery = /\s$/.test(rawTyped);
            if (firstIsCreate || firstIsExact || !trailingSpaceQuery) {
                customerActiveIndex = 0;
            }
        }
        updateCustomerActiveSuggestion();
        customerSuggestions.hidden = false;
        customerSearchField.setAttribute('aria-expanded', 'true');
        placeCustomerSuggestions();
        // Re-clicking Customer often hits the newly opened list and jumps focus away —
        // block pointer events briefly after open (same as master combobox).
        armCustomerSuggestionClickGuard();
    }

    function armCustomerSuggestionClickGuard() {
        if (!customerSuggestions) {
            return;
        }
        var token = (customerSuggestions._suggestionGuardToken || 0) + 1;
        customerSuggestions._suggestionGuardToken = token;
        customerSuggestions.style.pointerEvents = 'none';
        window.setTimeout(function () {
            if (customerSuggestions._suggestionGuardToken === token) {
                customerSuggestions.style.pointerEvents = '';
            }
        }, 320);
    }

    function updateCustomerActiveSuggestion() {
        if (!customerSuggestions) {
            return;
        }
        var items = customerSuggestions.querySelectorAll('.invoice-customer-suggestion');
        items.forEach(function (el, index) {
            el.classList.toggle('is-active', index === customerActiveIndex);
        });
    }

    function selectCustomerOption(opt) {
        if (!opt || !opt.value) {
            applyCustomerRecord(null);
            hideCustomerSuggestions();
            setCustomerHint('');
            return;
        }
        var catalogRec = findCustomerRec(opt.value);
        applyCustomerRecord({
            id: opt.value,
            name: customerOptionName(opt),
            phone: opt.getAttribute('data-phone') || '',
            old_balance: Number(opt.getAttribute('data-old-balance') || 0),
            credit_limit: Number(opt.getAttribute('data-credit-limit') || 0),
            credit_used: Number(opt.getAttribute('data-credit-used') || 0),
            credit_remaining: Number(opt.getAttribute('data-credit-remaining') || 0),
            is_credit_customer: opt.getAttribute('data-is-credit') === '1',
            discount_category_id: catalogRec && catalogRec.discount_category_id
                ? catalogRec.discount_category_id
                : (opt.getAttribute('data-discount-category-id') || '')
        });
        hideCustomerSuggestions();
        setCustomerHint('');
    }

    function resolveCustomerInput(options) {
        options = options || {};
        if (!customerSearchField || !customerField || isDebitNoteForm) {
            return Promise.resolve();
        }
        if (customerResolveBusy) {
            return customerResolvePromise || Promise.resolve();
        }
        customerResolveBusy = true;

        var finish = function () {
            customerResolveBusy = false;
            customerResolvePromise = null;
            return Promise.resolve();
        };

        var rawTypedValue = String(customerSearchField.value || '');
        if (rawTypedValue === '') {
            // Keep an already-selected customer when focus left for lines / Search Stock.
            // Only clear when the search box was emptied with no selected id.
            var existingSelected = customerField.value ? findCustomerRec(customerField.value) : null;
            if (existingSelected) {
                customerSearchField.value = existingSelected.name || '';
                hideCustomerSuggestions();
                setCustomerHint('');
                return finish();
            }
            applyCustomerRecord(null);
            hideCustomerSuggestions();
            setCustomerHint('');
            return finish();
        }
        if (!/\S/.test(rawTypedValue)) {
            // All-space names are invalid; never trim them into another customer.
            hideCustomerSuggestions();
            setCustomerHint('Name is required.', true);
            return finish();
        }

        var current = selectedCustomerOption();
        if (current && customerNameEquals(customerOptionName(current), rawTypedValue)) {
            hideCustomerSuggestions();
            setCustomerHint('');
            return finish();
        }

        if (options.fromSuggestionIndex != null && customerFiltered[options.fromSuggestionIndex]) {
            var picked = customerFiltered[options.fromSuggestionIndex];
            if (picked && picked.__create) {
                rawTypedValue = picked.name || rawTypedValue;
                options.forceCreate = true;
            } else if (picked && picked.value) {
                selectCustomerOption(picked);
                return finish();
            }
        }

        if (!options.forceCreate) {
            // Only an exact match (with the exact trailing-space count) reuses a customer.
            var exact = findExactCustomerOption(rawTypedValue);
            if (exact) {
                selectCustomerOption(exact);
                return finish();
            }
        }

        if (options.allowCreate === false) {
            hideCustomerSuggestions();
            setCustomerHint('');
            return finish();
        }

        if (!allowCustomerCreate) {
            hideCustomerSuggestions();
            setCustomerHint('Select an existing customer.');
            return finish();
        }

        setCustomerHint('Creating customer…');
        customerResolvePromise = createCustomerRecord(rawTypedValue)
            .then(function (rec) {
                notifyMastersChanged();
                applyCustomerRecord(rec);
                hideCustomerSuggestions();
                setCustomerHint('Created "' + customerDisplayText(rec.name || rawTypedValue) + '"');
                window.setTimeout(function () { setCustomerHint(''); }, 1800);
            })
            .catch(function (err) {
                setCustomerHint(err && err.message ? err.message : 'Could not create customer.', true);
            })
            .finally(function () {
                customerResolveBusy = false;
                customerResolvePromise = null;
            });
        return customerResolvePromise;
    }

    // Enter on Customer hands the operator to Phone No for the rest of the header.
    function focusCustomerPhoneField() {
        var phoneInput = document.getElementById('invoice-phone')
            || form.querySelector('input[name="phone_no"]');
        if (!phoneInput || phoneInput.disabled) {
            return;
        }
        phoneInput.focus();
        if (typeof phoneInput.select === 'function') {
            try {
                phoneInput.select();
            } catch (err) {}
        }
    }

    if (customerSearchField && customerField && !isDebitNoteForm) {
        customerSearchField.addEventListener('input', function () {
            setCustomerHint('');
            var rawInput = String(customerSearchField.value || '');
            if (rawInput === '') {
                // Backspacing the name away drops the old customer and its dropdown, so a
                // later Enter cannot re-apply the customer the operator just cleared.
                applyCustomerRecord(null);
                hideCustomerSuggestions();
                return;
            }
            renderCustomerSuggestions(rawInput);
            if (!/\S/.test(rawInput)) {
                // All-space names are invalid; keep the typed spaces without creating.
                setCustomerHint('Name is required.', true);
            }
        });

        // Mouse re-clicks: keep caret in Customer; don't let blur-resolve fight the click.
        customerSearchField.addEventListener('mousedown', function () {
            customerIgnoreBlur = true;
            customerPointerFocus = true;
            window.setTimeout(function () {
                customerIgnoreBlur = false;
                customerPointerFocus = false;
            }, 220);
        });

        customerSearchField.addEventListener('focus', function () {
            // Focus alone keeps the customer list closed: it opens on the first typed
            // character (or ArrowDown), never merely because the field was focused.
            hideCustomerSuggestions();
            setCustomerHint('');
            // Refetch so Master → Customers creates appear without a full page reload.
            refreshCustomerCatalog(false);
            // Keyboard/Tab focus: select all. Mouse click: keep caret where the user clicked.
            if (!customerPointerFocus) {
                try {
                    customerSearchField.select();
                } catch (err) {}
            }
        });

        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') {
                refreshLiveMasterLists(true);
            }
        });
        window.addEventListener('focus', function () {
            refreshLiveMasterLists(true);
        });
        window.addEventListener('storage', function (ev) {
            if (ev && ev.key === 'pharmacy-masters-rev') {
                refreshLiveMasterLists(true);
            }
        });
        try {
            if (typeof BroadcastChannel !== 'undefined') {
                var mastersChannel = new BroadcastChannel('pharmacy-masters');
                mastersChannel.onmessage = function (ev) {
                    if (ev && ev.data && (ev.data.type === 'masters-changed' || ev.data.type === 'customers-changed')) {
                        refreshLiveMasterLists(true);
                    }
                };
            }
        } catch (e) {}

        customerSearchField.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                var arrowDownWasHidden = !customerSuggestions || customerSuggestions.hidden;
                if (arrowDownWasHidden) {
                    renderCustomerSuggestions(customerSearchField.value);
                }
                if (customerFiltered.length) {
                    if (arrowDownWasHidden && customerActiveIndex >= 0) {
                        // Keep the auto-highlighted first result when opening by keyboard.
                    } else {
                        customerActiveIndex = customerActiveIndex < 0
                            ? 0
                            : (customerActiveIndex + 1) % customerFiltered.length;
                    }
                    updateCustomerActiveSuggestion();
                }
                return;
            }
            if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (customerFiltered.length) {
                    customerActiveIndex = customerActiveIndex <= 0
                        ? customerFiltered.length - 1
                        : customerActiveIndex - 1;
                    updateCustomerActiveSuggestion();
                }
                return;
            }
            if (e.key === 'Escape') {
                hideCustomerSuggestions();
                return;
            }
            if (e.key === 'Enter' || (e.key === 'Tab' && !e.shiftKey)) {
                e.preventDefault();
                // The highlighted result (first preference by default, or the
                // arrowed row) is committed by Enter/Tab.
                var listOpen = customerSuggestions && !customerSuggestions.hidden;
                var idx = listOpen ? customerActiveIndex : -1;
                var item = idx >= 0 ? customerFiltered[idx] : null;
                var rawValue = String(customerSearchField.value || '');
                var exactItem = findExactCustomerOption(rawValue);
                if (item && item.__create) {
                    resolveCustomerInput({ forceCreate: true, fromSuggestionIndex: idx });
                } else if (item && item.value) {
                    selectCustomerOption(item);
                } else if (exactItem) {
                    selectCustomerOption(exactItem);
                } else {
                    resolveCustomerInput({ preferMatch: true });
                }
                // A customer is picked (not just typed): continue with Phone No.
                if (e.key === 'Enter' && customerField && customerField.value) {
                    focusCustomerPhoneField();
                }
            }
        });

        customerSearchField.addEventListener('blur', function () {
            window.setTimeout(function () {
                if (customerIgnoreBlur) {
                    customerIgnoreBlur = false;
                    return;
                }
                // Search Stock / invoice-line focus must not wipe the selected customer name.
                if (stockWizard && !stockWizard.hidden) {
                    return;
                }
                var active = document.activeElement;
                if (
                    active
                    && active !== customerSearchField
                    && customerField
                    && customerField.value
                    && form.contains(active)
                ) {
                    var kept = findCustomerRec(customerField.value);
                    var searchText = String(customerSearchField.value || '');
                    if (kept && searchText === '') {
                        customerSearchField.value = kept.name || '';
                        hideCustomerSuggestions();
                        return;
                    }
                    if (kept && String(kept.name || '') === searchText) {
                        hideCustomerSuggestions();
                        return;
                    }
                }
                // Typing without picking: exact match (trailing-space sensitive) or create exact text.
                resolveCustomerInput({ preferMatch: true });
            }, 150);
        });

        if (customerSuggestions) {
            customerSuggestions.addEventListener('mousedown', function (e) {
                var li = e.target.closest('.invoice-customer-suggestion');
                if (!li) {
                    return;
                }
                e.preventDefault();
                customerIgnoreBlur = true;
                if (li.dataset.create === '1') {
                    resolveCustomerInput({ forceCreate: true });
                    return;
                }
                var index = Number(li.dataset.index);
                if (!isNaN(index) && customerFiltered[index]) {
                    selectCustomerOption(customerFiltered[index]);
                }
            });
        }

        window.addEventListener('resize', placeCustomerSuggestions);
        window.addEventListener('scroll', placeCustomerSuggestions, true);
    }

    // Edit / rebill pages load with the customer already chosen. Seed the credit
    // banner now, otherwise the Save guard compares against the unloaded 0.00
    // and pops a false "Credit Limit Exceeded" even when the bill fits.
    // Also mirror Discount Category + product-wise group discounts for that customer.
    if (customerField && customerField.value && !isDebitNoteForm) {
        syncCreditBannerFromOption();
        refreshLiveCredit();
        var loadedCustomer = findCustomerRec(customerField.value);
        if (loadedCustomer) {
            syncDiscountCategoryFromCustomer(loadedCustomer);
        }
    }

    // Walk-in bills (no customer): still seed the sole CGD price category and apply
    // company-only rules (e.g. SBL → 5%) to any lines already on the form.
    if (!isDebitNoteForm) {
        var soleCategories = Object.keys(customerGroupDiscountLines || {});
        if (soleCategories.length === 1 && !currentDiscountCategoryId()) {
            ensureDiscountCategoryValue(soleCategories[0]);
        }
        applyCustomerGroupDiscountsToAllLines();
    }

    if (customerField && isDebitNoteForm) {
        customerField.addEventListener('change', function () {
            var opt = selectedCustomerOption();
            var phoneInput = form.querySelector('input[name="phone_no"]');
            if (opt && phoneInput && opt.getAttribute('data-phone') && !String(phoneInput.value || '').trim()) {
                phoneInput.value = opt.getAttribute('data-phone');
            }
            setOldBalanceDisplay(opt ? opt.getAttribute('data-old-balance') : 0);
            syncPaymentModeForCustomer(!!(opt && opt.getAttribute('data-is-credit') === '1'));
            refreshLiveCredit();
        });
    }

    // When returning from Master → Customer (limit increased), refresh credit figures.
    window.addEventListener('focus', function () {
        if (paymentMode() === 'credit') {
            refreshLiveCredit();
        }
    });

    form.addEventListener('submit', function (e) {
        if (!isDebitNoteForm && customerSearchField && customerField) {
            var rawCustomerText = String(customerSearchField.value || '');
            var selectedCustomer = selectedCustomerOption();
            var customerUnchanged = (rawCustomerText === '' && !customerField.value)
                || (selectedCustomer && customerNameEquals(customerOptionName(selectedCustomer), rawCustomerText));
            if (!customerUnchanged) {
                e.preventDefault();
                e.stopPropagation();
                var submitter = e.submitter || null;
                if (form.dataset.customerSubmitPending === '1') {
                    return;
                }
                form.dataset.customerSubmitPending = '1';
                // Commit typed customer text first so Save creates/uses the exact name.
                resolveCustomerInput({ preferMatch: true }).then(function () {
                    form.dataset.customerSubmitPending = '';
                    var settledSearch = String(customerSearchField.value || '');
                    var settledSelected = selectedCustomerOption();
                    var settled = (settledSearch === '' && !customerField.value)
                        || (settledSelected && customerNameEquals(customerOptionName(settledSelected), settledSearch));
                    if (!settled) {
                        return;
                    }
                    if (typeof form.requestSubmit === 'function') {
                        if (submitter && form.contains(submitter)) {
                            form.requestSubmit(submitter);
                        } else {
                            form.requestSubmit();
                        }
                    } else {
                        form.submit();
                    }
                });
                return;
            }
        }
        if (!validateRequiredLineFields() || !validateResponsibleForCredit()) {
            e.preventDefault();
            e.stopPropagation();
            return;
        }
        if (paymentMode() !== 'credit') {
            return;
        }
        if (!updateCreditWarning()) {
            e.preventDefault();
            e.stopPropagation();
            window.alert(creditWarningEl ? creditWarningEl.textContent : 'Credit Limit Exceeded.');
            if (paymentSelect) {
                paymentSelect.focus();
            }
        }
    });

    form.querySelectorAll('.invoice-line-row').forEach(syncLineRequiredFlags);
    form.addEventListener('input', function (e) {
        var row = e.target && e.target.closest ? e.target.closest('.invoice-line-row') : null;
        if (row) {
            syncLineRequiredFlags(row);
        }
    });
    form.addEventListener('change', function (e) {
        var row = e.target && e.target.closest ? e.target.closest('.invoice-line-row') : null;
        if (row) {
            syncLineRequiredFlags(row);
        }
    });

    function previousInvoiceLineRow(row) {
        var prev = row ? row.previousElementSibling : null;
        while (prev && !prev.classList.contains('invoice-line-row')) {
            prev = prev.previousElementSibling;
        }

        return prev;
    }

    /**
     * Carry Company from the previous invoice line onto an empty company cell.
     * Called only after Product is entered on this row.
     */
    function copyCompanyFromPreviousLine(row) {
        if (!row) {
            return;
        }
        var companySelect = row.querySelector('.js-line-company');
        if (!companySelect || String(companySelect.value || '').trim() !== '') {
            return;
        }
        var prev = previousInvoiceLineRow(row);
        if (!prev) {
            return;
        }
        var prevCompany = prev.querySelector('.js-line-company');
        var prevValue = prevCompany ? String(prevCompany.value || '').trim() : '';
        if (!prevValue) {
            return;
        }
        var label = null;
        if (prevCompany.selectedIndex >= 0 && prevCompany.options[prevCompany.selectedIndex]) {
            label = prevCompany.options[prevCompany.selectedIndex].textContent;
        }
        setSelectValue(companySelect, prevValue, label);
        companySelect.dispatchEvent(new Event('change', { bubbles: true }));
        syncLineRequiredFlags(row);
    }

    function addLine() {
        var tbody = document.getElementById('invoice-lines-body');
        var tpl = document.getElementById('invoice-line-row-tpl');
        if (!tbody || !tpl) {
            return null;
        }
        var idx = tbody.querySelectorAll('tr').length;
        var html = tpl.innerHTML.replace(/__I__/g, String(idx));
        tbody.insertAdjacentHTML('beforeend', html);
        var row = tbody.lastElementChild;
        bindLineRow(row);
        syncLineRequiredFlags(row);
        scrollCiLineIntoView(row);
        return row;
    }

    function focusNextRowProduct(fromField) {
        if (paymentPasswordWizardOpen()) {
            return;
        }
        var row = fromField.closest('.invoice-line-row');
        if (!row) {
            return;
        }

        var nextRow = row.nextElementSibling;
        while (nextRow && !nextRow.classList.contains('invoice-line-row')) {
            nextRow = nextRow.nextElementSibling;
        }

        if (!nextRow) {
            nextRow = addLine();
        }

        if (!nextRow) {
            return;
        }

        focusField(nextRow.querySelector('.js-line-medicine'));
    }

    function firstEmptyLineRow() {
        var rows = form.querySelectorAll('#invoice-lines-body .invoice-line-row');
        for (var i = 0; i < rows.length; i++) {
            if (!lineRowHasAnyValue(rows[i])) {
                return rows[i];
            }
        }
        return null;
    }

    // Prefer an existing blank row; only append when every line already has values.
    function addLineAndFocusProduct() {
        if (paymentPasswordWizardOpen()) {
            return false;
        }
        var row = firstEmptyLineRow() || addLine();
        if (!row) {
            return false;
        }
        focusField(row.querySelector('.js-line-medicine'));
        return true;
    }

    var addLineBtn = document.getElementById('add-invoice-line');
    if (addLineBtn) {
        addLineBtn.addEventListener('click', function () {
            addLineAndFocusProduct();
        });
    }

    // After Search Stock save/reload: land on the next empty Product cell (not Customer).
    if (focusLineAfterStockPick) {
        window.setTimeout(function () {
            addLineAndFocusProduct();
        }, 0);
        window.setTimeout(function () {
            var active = document.activeElement;
            var onProduct = active && active.closest
                && active.closest('.invoice-line-row')
                && (
                    active.classList.contains('js-line-medicine')
                    || active.classList.contains('js-master-combobox-search')
                );
            if (!onProduct) {
                addLineAndFocusProduct();
            }
        }, 200);
    }

    var selectAllLines = document.getElementById('select-all-lines');
    if (selectAllLines) {
        selectAllLines.addEventListener('change', function () {
            form.querySelectorAll('.js-line-check').forEach(function (check) {
                check.checked = selectAllLines.checked;
            });
        });
    }

    var deleteSelectedBtn = document.getElementById('delete-selected-line');
    if (deleteSelectedBtn) {
        deleteSelectedBtn.addEventListener('click', function () {
            var tbody = document.getElementById('invoice-lines-body');
            if (!tbody) {
                return;
            }

            // One line per click — no checkbox selection required.
            var row = findLineRowToDelete();
            if (!row) {
                return;
            }

            // The row goes at once; a line that came from stock returns its qty
            // to the batch in the background (see queueLineStockRestore).
            removeLineRow(row);
            ensureOneEmptyLine(tbody);
            syncSelectAllCheckbox();
            lastFocusedLineRow = null;
        });
    }

    var invoiceLinesBody = document.getElementById('invoice-lines-body');
    if (invoiceLinesBody) {
        invoiceLinesBody.addEventListener('click', function (e) {
            var btn = e.target && e.target.closest ? e.target.closest('.js-remove-line') : null;
            if (!btn || !invoiceLinesBody.contains(btn)) {
                return;
            }
            e.preventDefault();
            e.stopPropagation();
            removeLineRow(btn.closest('.invoice-line-row'));
        });
    }

    var holdSelect = document.getElementById('select-hold-bill');
    if (holdSelect) {
        holdSelect.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || (e.key === 'Tab' && !e.shiftKey)) {
                e.preventDefault();
                e.stopPropagation();
                openHoldBillFromSelect();
            }
        });
    }
    // Bill picker: each dropdown (hold bills, customer invoices) shows number - name - date
    // rows. Typing over the button filters the list, arrows move the highlight, and
    // Enter/Tab opens the chosen bill through the usual save/discard prompt.
    (function bindBillPickers() {
        var pickers = document.querySelectorAll('.cci-bill-picker');

        Array.prototype.forEach.call(pickers, function (picker) {
            var trigger = picker.querySelector('.cci-bill-picker-trigger');
            var captionEl = picker.querySelector('.cci-bill-picker-caption');
            var panel = picker.querySelector('.cci-bill-picker-panel');
            var list = picker.querySelector('.cci-bill-picker-list');
            var moreRow = picker.querySelector('.cci-bill-picker-more');
            var hintRow = picker.querySelector('.cci-bill-picker-hint');
            var emptyRow = picker.querySelector('.cci-bill-picker-empty');
            var config = picker.querySelector('.cci-bill-picker-config');
            var hiddenId = picker.querySelector('input[type="hidden"]');
            if (!trigger || !panel || !list || !config) {
                return;
            }

            var options = Array.prototype.slice.call(list.querySelectorAll('.cci-bill-picker-option'));
            var chunk = Number(config.getAttribute('data-chunk')) || 8;
            var caption = config.getAttribute('data-caption') || 'Select Bill';
            var typed = '';
            var limit = chunk;
            var activeIndex = -1;
            var visible = [];

            function matches(option) {
                if (!typed) {
                    return true;
                }
                var label = String(option.getAttribute('data-label') || option.textContent || '').toLowerCase();
                var number = String(option.getAttribute('data-number') || '').toLowerCase();
                return label.indexOf(typed) !== -1 || (number !== '' && number.indexOf(typed) !== -1);
            }

            function setActive(index) {
                activeIndex = index;
                visible.forEach(function (option, i) {
                    option.classList.toggle('is-active', i === index);
                });
                var active = visible[index];
                if (active && typeof active.scrollIntoView === 'function') {
                    active.scrollIntoView({ block: 'nearest' });
                }
            }

            function applyFilter() {
                visible = [];
                options.forEach(function (option) {
                    if (matches(option)) {
                        visible.push(option);
                    }
                });
                options.forEach(function (option) {
                    option.hidden = true;
                });
                visible.slice(0, limit).forEach(function (option) {
                    option.hidden = false;
                });
                if (moreRow) {
                    moreRow.hidden = visible.length <= limit;
                }
                if (hintRow) {
                    hintRow.hidden = typed !== '';
                }
                if (emptyRow) {
                    emptyRow.hidden = visible.length !== 0;
                }
                if (activeIndex >= visible.length) {
                    activeIndex = visible.length ? 0 : -1;
                }
                setActive(visible.length ? Math.max(activeIndex, 0) : -1);
                if (captionEl) {
                    captionEl.textContent = typed || caption;
                    captionEl.classList.toggle('is-typed', typed !== '');
                }
            }

            function openPicker() {
                panel.hidden = false;
                picker.classList.add('is-open');
                picker.setAttribute('aria-expanded', 'true');
                trigger.setAttribute('aria-expanded', 'true');
                typed = '';
                limit = chunk;
                activeIndex = 0;
                applyFilter();
            }

            function closePicker() {
                panel.hidden = true;
                picker.classList.remove('is-open');
                picker.setAttribute('aria-expanded', 'false');
                trigger.setAttribute('aria-expanded', 'false');
                typed = '';
                options.forEach(function (option) {
                    option.classList.remove('is-active');
                });
                if (captionEl) {
                    captionEl.textContent = caption;
                    captionEl.classList.remove('is-typed');
                }
            }

            function choose(option) {
                if (!option) {
                    return;
                }
                var href = String(option.getAttribute('data-url') || '').trim();
                if (!href) {
                    return;
                }
                if (hiddenId) {
                    hiddenId.value = String(option.getAttribute('data-number') || '');
                }
                closePicker();
                // Already on this bill - no prompt and no reload.
                if (href.split('?')[0] === window.location.pathname) {
                    return;
                }
                confirmNavigateToBill(href);
            }

            trigger.addEventListener('click', function (e) {
                e.preventDefault();
                if (panel.hidden) {
                    openPicker();
                } else {
                    closePicker();
                }
            });

            trigger.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    closePicker();
                    return;
                }
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (panel.hidden) {
                        openPicker();
                        return;
                    }
                    if (!visible.length) {
                        return;
                    }
                    var step = e.key === 'ArrowDown' ? 1 : -1;
                    var next = activeIndex + step;
                    if (next < 0) {
                        next = 0;
                    }
                    if (next > visible.length - 1) {
                        next = visible.length - 1;
                    }
                    setActive(next);
                    return;
                }
                if (e.key === 'Backspace') {
                    if (!panel.hidden && typed !== '') {
                        e.preventDefault();
                        typed = typed.slice(0, -1);
                        limit = chunk;
                        applyFilter();
                    }
                    return;
                }
                if (e.key === 'Enter' || (e.key === 'Tab' && !e.shiftKey)) {
                    if (!panel.hidden && visible.length) {
                        e.preventDefault();
                        e.stopPropagation();
                        choose(visible[Math.max(activeIndex, 0)]);
                    }
                    return;
                }
                if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
                    if (!/[a-zA-Z0-9\/\-\. ]/.test(e.key)) {
                        return;
                    }
                    e.preventDefault();
                    e.stopPropagation();
                    if (panel.hidden) {
                        openPicker();
                    }
                    typed = (typed + e.key).toLowerCase();
                    limit = chunk;
                    applyFilter();
                }
            });

            if (moreRow) {
                moreRow.addEventListener('click', function () {
                    limit += chunk;
                    applyFilter();
                });
            }

            list.addEventListener('mousemove', function (e) {
                var option = e.target.closest ? e.target.closest('.cci-bill-picker-option') : null;
                if (!option || option.hidden) {
                    return;
                }
                var index = visible.indexOf(option);
                if (index !== -1 && index !== activeIndex) {
                    setActive(index);
                }
            });

            list.addEventListener('click', function (e) {
                var option = e.target.closest ? e.target.closest('.cci-bill-picker-option') : null;
                if (!option || option.hidden) {
                    return;
                }
                choose(option);
            });

            document.addEventListener('click', function (e) {
                if (!panel.hidden && !picker.contains(e.target)) {
                    closePicker();
                }
            });

            picker.addEventListener('focusout', function (e) {
                if (!panel.hidden && e.relatedTarget && !picker.contains(e.relatedTarget)) {
                    closePicker();
                }
            });
        });
    })();

    var expenseAmt = document.getElementById('invoice-expense-amt');
    var billDiscount = document.getElementById('bill-discount');
    var expenseNote = document.getElementById('invoice-expense-note');
    if (expenseAmt) {
        expenseAmt.addEventListener('input', recalcInvoice);
        expenseAmt.addEventListener('change', recalcInvoice);
    }
    if (billDiscount) {
        billDiscount.addEventListener('input', recalcInvoice);
        billDiscount.addEventListener('change', recalcInvoice);
    }
    // Numeric text in Expense Note → copy into Expense Amt so F10 print includes it.
    if (expenseNote && expenseAmt && expenseNote.tagName === 'INPUT') {
        expenseNote.addEventListener('change', function () {
            var raw = String(expenseNote.value || '').trim();
            if (!/^\d+(?:\.\d{1,2})?$/.test(raw)) {
                return;
            }
            if (num(expenseAmt) > 0) {
                return;
            }
            expenseAmt.value = raw;
            expenseNote.value = '';
            recalcInvoice();
        });
    }

    recalcInvoice();

    var stockWizard = document.getElementById('stock-wizard');
    var stockFrame = document.getElementById('stock-wizard-frame');
    var stockWizardOpenedAt = 0;
    var productSearchWizard = document.getElementById('product-search-wizard');
    var productSearchUrl = @json(route('product-search.show'));
    var productSearchState = {
        row: null,
        medicineId: null,
        potencies: [],
        stocks: [],
        selectedPotencyId: null,
        selectedBrandKey: null,
        selectedStockId: null,
        activePane: 'potency',
        stockCol: 0
    };
    var PRODUCT_SEARCH_STOCK_COLS = 7;

    function isProductSearchEnabled() {
        var box = document.getElementById('product-search-enabled')
            || form.querySelector('input[name="product_search_enabled"]');
        return !!(box && box.checked);
    }

    // Product Search is a client-side toggle only: turning it on must not save the
    // invoice. The checkbox is persisted whenever the user saves the bill normally.

    // Expiry shade legend: hover or focus shows it, a click pins it open. Bound on
    // both the invoice toolbar icon and the one in the product search header.
    (function bindExpiryLegends() {
        var infos = document.querySelectorAll('.ps-expiry-info');

        Array.prototype.forEach.call(infos, function (info) {
            var legend = info.querySelector('.ps-expiry-legend');
            if (!legend) {
                return;
            }
            var pinned = false;

            function showLegend() {
                legend.hidden = false;
            }

            function hideLegend() {
                if (!pinned) {
                    legend.hidden = true;
                }
            }

            info.addEventListener('mouseenter', showLegend);
            info.addEventListener('mouseleave', hideLegend);
            info.addEventListener('focus', showLegend);
            info.addEventListener('blur', function () {
                pinned = false;
                hideLegend();
            });
            info.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                pinned = !pinned;
                legend.hidden = !pinned;
            });
            document.addEventListener('click', function (e) {
                if (!info.contains(e.target)) {
                    pinned = false;
                    legend.hidden = true;
                }
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !legend.hidden) {
                    pinned = false;
                    legend.hidden = true;
                }
            });
        });
    })();

    function closeProductSearch() {
        if (!productSearchWizard) {
            return;
        }
        hideProductSearchAlert();
        productSearchWizard.hidden = true;
        productSearchWizard.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        productSearchState.row = null;
        productSearchState.medicineId = null;
        productSearchState.potencies = [];
        productSearchState.stocks = [];
        productSearchState.selectedPotencyId = null;
        productSearchState.selectedBrandKey = null;
        productSearchState.selectedStockId = null;
        productSearchState.activePane = 'potency';
        productSearchState.stockCol = 0;
    }

    function setProductSearchMeta(potencyLabel, itemLabel) {
        var potencyEl = document.getElementById('product-search-potency');
        var itemEl = document.getElementById('product-search-item');
        if (potencyEl) {
            potencyEl.textContent = potencyLabel || '—';
        }
        if (itemEl) {
            itemEl.textContent = itemLabel || '—';
        }
    }

    function selectedProductSearchPotency() {
        var id = productSearchState.selectedPotencyId;
        for (var i = 0; i < productSearchState.potencies.length; i += 1) {
            if (String(productSearchState.potencies[i].id) === String(id)) {
                return productSearchState.potencies[i];
            }
        }
        return null;
    }

    function brandKeyForStock(stock) {
        return String(stock.company_id || 0) + ':' + String(stock.packing_id || 0);
    }

    // Qty already committed to other invoice lines, so the next pick (and the potency /
    // brand totals) show the reduced balance instead of the original stock.
    // Credit notes ADD stock (sales return), so their lines must not reserve stock.
    function reservedQtyForStock(entryStockId) {
        var invoiceForm = document.getElementById('invoice-form');
        if (invoiceForm && invoiceForm.getAttribute('data-is-credit-note') === '1') {
            return 0;
        }
        if (!entryStockId) {
            return 0;
        }
        var reserved = 0;
        form.querySelectorAll('.invoice-line-row').forEach(function (lineRow) {
            // The row being edited is replaced by this pick, so its qty is not reserved.
            if (productSearchState.row && lineRow === productSearchState.row) {
                return;
            }
            var hiddenStock = lineRow.querySelector('.js-line-stock-id');
            var lineStockId = String(
                (hiddenStock && hiddenStock.value) || lineRow.getAttribute('data-entry-stock-id') || ''
            ).trim();
            if (!lineStockId || lineStockId !== String(entryStockId)) {
                return;
            }
            var qtyInput = lineRow.querySelector('.js-line-qty');
            var qty = Number(qtyInput ? qtyInput.value : 0);
            if (isFinite(qty) && qty > 0) {
                reserved += qty;
            }
        });
        return reserved;
    }

    function stockLeftForPick(stock) {
        return Math.max(0, Number(stock.stock || 0) - reservedQtyForStock(stock.entry_stock_id));
    }

    function stocksForSelectedPotency() {
        if (!productSearchState.selectedPotencyId) {
            return [];
        }
        return productSearchState.stocks.filter(function (stock) {
            return String(stock.potency_id || '') === String(productSearchState.selectedPotencyId);
        }).map(function (stock) {
            var row = {};
            for (var key in stock) {
                if (Object.prototype.hasOwnProperty.call(stock, key)) {
                    row[key] = stock[key];
                }
            }
            row.pick_stock = stockLeftForPick(stock);
            return row;
        });
    }

    function brandRowsForSelectedPotency() {
        var grouped = {};
        stocksForSelectedPotency().forEach(function (stock) {
            var key = brandKeyForStock(stock);
            if (!grouped[key]) {
                grouped[key] = {
                    key: key,
                    company_id: stock.company_id || null,
                    packing_id: stock.packing_id || null,
                    company_name: stock.company_name || '',
                    packing_name: stock.packing_name || '',
                    available_stock: 0
                };
            }
            grouped[key].available_stock += Number(stock.pick_stock || 0);
        });
        return Object.keys(grouped).map(function (key) {
            var row = grouped[key];
            var stockQty = Math.round(row.available_stock || 0);
            row.label = [row.company_name || '-', row.packing_name || '-', String(stockQty)].join('/');
            return row;
        }).filter(function (row) {
            return Number(row.available_stock || 0) > 0;
        }).sort(function (a, b) {
            return String(a.label).localeCompare(String(b.label));
        });
    }

    function selectedProductSearchBrand(brands) {
        var list = brands || brandRowsForSelectedPotency();
        for (var i = 0; i < list.length; i += 1) {
            if (list[i].key === productSearchState.selectedBrandKey) {
                return list[i];
            }
        }
        return null;
    }

    function filteredProductSearchStocks() {
        var potencyStocks = stocksForSelectedPotency();
        if (!productSearchState.selectedBrandKey) {
            return [];
        }
        return potencyStocks.filter(function (stock) {
            return brandKeyForStock(stock) === productSearchState.selectedBrandKey
                && Number(stock.pick_stock || 0) > 0;
        });
    }

    function renderListEmpty(container, message) {
        var empty = document.createElement('div');
        empty.className = 'product-search-empty';
        empty.style.color = '#64748b';
        empty.textContent = message;
        container.appendChild(empty);
    }

    function selectProductSearchPotency(potencyId, options) {
        options = options || {};
        var potency = null;
        for (var i = 0; i < productSearchState.potencies.length; i += 1) {
            if (String(productSearchState.potencies[i].id) === String(potencyId)) {
                potency = productSearchState.potencies[i];
                break;
            }
        }
        if (!potency) {
            return;
        }
        productSearchState.selectedPotencyId = potency.id;
        productSearchState.selectedBrandKey = null;
        productSearchState.selectedStockId = null;
        productSearchState.stockCol = 0;
        setProductSearchMeta(potency.label, '—');
        var brands = brandRowsForSelectedPotency();
        if (brands.length) {
            productSearchState.selectedBrandKey = brands[0].key;
            setProductSearchMeta(potency.label, brands[0].label);
        }
        renderProductSearchPotencies();
        renderProductSearchBrands();
        renderProductSearchRows();
        if (options.focusPane) {
            focusProductSearchPane(options.focusPane);
        }
    }

    function selectProductSearchBrand(brandKey, options) {
        options = options || {};
        var brands = brandRowsForSelectedPotency();
        var brand = null;
        for (var i = 0; i < brands.length; i += 1) {
            if (brands[i].key === brandKey) {
                brand = brands[i];
                break;
            }
        }
        if (!brand) {
            return;
        }
        productSearchState.selectedBrandKey = brand.key;
        productSearchState.selectedStockId = null;
        productSearchState.stockCol = 0;
        var potency = selectedProductSearchPotency();
        setProductSearchMeta(potency ? potency.label : '—', brand.label);
        renderProductSearchBrands();
        renderProductSearchRows();
        if (options.focusPane) {
            focusProductSearchPane(options.focusPane);
        }
    }

    function renderProductSearchPotencies() {
        var list = document.getElementById('product-search-potency-list');
        if (!list) {
            return;
        }
        list.innerHTML = '';
        if (!productSearchState.potencies.length) {
            renderListEmpty(list, 'No potency stock found.');
            return;
        }
        productSearchState.potencies.forEach(function (potency) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'product-search-item' + (String(potency.id) === String(productSearchState.selectedPotencyId) ? ' is-active' : '');
            btn.textContent = potency.label;
            btn.setAttribute('role', 'option');
            btn.dataset.potencyId = String(potency.id);
            btn.tabIndex = -1;
            btn.addEventListener('click', function () {
                productSearchState.activePane = 'potency';
                selectProductSearchPotency(potency.id, { focusPane: 'potency' });
            });
            list.appendChild(btn);
        });
    }

    function renderProductSearchBrands() {
        var list = document.getElementById('product-search-brand-list');
        if (!list) {
            return;
        }
        list.innerHTML = '';
        if (!productSearchState.selectedPotencyId) {
            renderListEmpty(list, 'Select a potency.');
            return;
        }
        var brands = brandRowsForSelectedPotency();
        if (!brands.length) {
            renderListEmpty(list, 'No company / pack stock.');
            return;
        }
        brands.forEach(function (brand) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'product-search-item' + (brand.key === productSearchState.selectedBrandKey ? ' is-active' : '');
            btn.textContent = brand.label;
            btn.setAttribute('role', 'option');
            btn.dataset.brandKey = brand.key;
            btn.tabIndex = -1;
            btn.addEventListener('click', function () {
                productSearchState.activePane = 'brand';
                selectProductSearchBrand(brand.key, { focusPane: 'brand' });
            });
            list.appendChild(btn);
        });
    }

    // Expiry arrives as DD/MM/YYYY, which new Date() cannot parse reliably, so split it.
    function isExpiredBatch(expiryText) {
        var parts = String(expiryText || '').trim().split('/');
        if (parts.length !== 3) {
            return false;
        }
        var day = parseInt(parts[0], 10);
        var month = parseInt(parts[1], 10);
        var year = parseInt(parts[2], 10);
        if (!day || !month || !year) {
            return false;
        }
        var expiryDate = new Date(year, month - 1, day);
        var today = new Date();
        today.setHours(0, 0, 0, 0);
        return expiryDate.getTime() < today.getTime();
    }

    function renderProductSearchRows() {
        var tbody = document.getElementById('product-search-tbody');
        var emptyEl = document.getElementById('product-search-empty');
        var table = document.getElementById('product-search-table');
        if (!tbody) {
            return;
        }
        tbody.innerHTML = '';
        var rows = filteredProductSearchStocks();
        if (emptyEl) {
            emptyEl.hidden = rows.length > 0;
            emptyEl.textContent = productSearchState.selectedBrandKey
                ? 'No stock for this selection.'
                : 'Select company / pack to view stock.';
        }
        if (table) {
            table.hidden = rows.length === 0;
        }
        if (rows.length && !productSearchState.selectedStockId) {
            productSearchState.selectedStockId = rows[0].entry_stock_id;
        }
        rows.forEach(function (stock) {
            var tr = document.createElement('tr');
            tr.dataset.entryStockId = String(stock.entry_stock_id || '');
            if (String(productSearchState.selectedStockId || '') === String(stock.entry_stock_id || '')) {
                tr.classList.add('is-selected');
            }
            // Expiring batches carry their bucket so the row gets its light shade.
            var expiryState = String(stock.expiry_state || '');
            if (expiryState) {
                tr.dataset.expiryState = expiryState;
                tr.classList.add('ps-expiry-' + expiryState);
            }
            // Expired batches get their own red row; picking and qty entry still work.
            if (isExpiredBatch(stock.expiry)) {
                tr.classList.add('row-expired');
                tr.title = 'Expired batch';
            }
            var pickStock = Number(stock.pick_stock || 0);

            var cellValues = [
                null,
                Number(stock.pick_stock || 0).toFixed(2),
                stock.rack_name || '—',
                Number(stock.srate || 0).toFixed(2),
                Number(stock.mrp || 0).toFixed(2),
                stock.batch || '—',
                stock.expiry || '—'
            ];
            cellValues.forEach(function (text, colIdx) {
                var td = document.createElement('td');
                td.className = 'ps-cell';
                td.dataset.col = String(colIdx);
                td.tabIndex = -1;
                if (colIdx === 0) {
                    var qtyInput = document.createElement('input');
                    qtyInput.type = 'number';
                    qtyInput.min = '0.01';
                    qtyInput.step = '0.01';
                    qtyInput.className = 'ps-qty-input';
                    qtyInput.value = '1';
                    qtyInput.max = pickStock > 0 ? String(pickStock) : '';
                    qtyInput.addEventListener('click', function (ev) {
                        ev.stopPropagation();
                        productSearchState.activePane = 'stock';
                        productSearchState.stockCol = 0;
                        productSearchState.selectedStockId = stock.entry_stock_id;
                        highlightProductSearchStockCell(tr, 0);
                    });
                    qtyInput.addEventListener('focus', function () {
                        productSearchState.activePane = 'stock';
                        productSearchState.stockCol = 0;
                        productSearchState.selectedStockId = stock.entry_stock_id;
                        highlightProductSearchStockCell(tr, 0);
                    });
                    td.appendChild(qtyInput);
                } else if (colIdx === 1) {
                    // Sellable stock for this batch: never pre-subtract the Qty box, so a
                    // batch of 1 reads 1.00 instead of a misleading 0.00.
                    var availableStock = Number(stock.pick_stock || 0);
                    td.textContent = availableStock.toFixed(2);
                } else {
                    td.textContent = text;
                }
                td.addEventListener('click', function (ev) {
                    ev.stopPropagation();
                    productSearchState.activePane = 'stock';
                    productSearchState.selectedStockId = stock.entry_stock_id;
                    productSearchState.stockCol = colIdx;
                    focusProductSearchStockCell(tr, colIdx);
                });
                tr.appendChild(td);
            });

            tr.addEventListener('dblclick', function () {
                var qtyInput = tr.querySelector('.ps-qty-input');
                pickProductSearchStock(stock, qtyInput ? qtyInput.value : 1);
            });
            tbody.appendChild(tr);
        });
    }

    function productSearchStockRows() {
        var tbody = document.getElementById('product-search-tbody');
        if (!tbody) {
            return [];
        }
        return Array.prototype.slice.call(tbody.querySelectorAll('tr[data-entry-stock-id]'));
    }

    function highlightProductSearchStockCell(tr, colIdx) {
        var tbody = document.getElementById('product-search-tbody');
        if (tbody) {
            tbody.querySelectorAll('td.ps-cell-focus').forEach(function (cell) {
                cell.classList.remove('ps-cell-focus');
            });
            tbody.querySelectorAll('tr.is-selected').forEach(function (row) {
                row.classList.remove('is-selected');
            });
        }
        if (!tr) {
            return;
        }
        tr.classList.add('is-selected');
        var cell = tr.querySelector('td.ps-cell[data-col="' + colIdx + '"]');
        if (cell) {
            cell.classList.add('ps-cell-focus');
        }
    }

    function focusProductSearchStockCell(tr, colIdx) {
        if (!tr) {
            return;
        }
        productSearchState.activePane = 'stock';
        productSearchState.stockCol = colIdx;
        productSearchState.selectedStockId = tr.getAttribute('data-entry-stock-id');
        highlightProductSearchStockCell(tr, colIdx);
        var cell = tr.querySelector('td.ps-cell[data-col="' + colIdx + '"]');
        if (!cell) {
            return;
        }
        if (colIdx === 0) {
            var qtyInput = cell.querySelector('.ps-qty-input');
            if (qtyInput) {
                qtyInput.focus();
                qtyInput.select();
                return;
            }
        }
        cell.focus();
    }

    function focusProductSearchPane(pane) {
        productSearchState.activePane = pane;
        if (pane === 'potency') {
            var potencyBtn = document.querySelector('#product-search-potency-list .product-search-item.is-active')
                || document.querySelector('#product-search-potency-list .product-search-item');
            if (potencyBtn) {
                potencyBtn.focus();
            }
            return;
        }
        if (pane === 'brand') {
            var brandBtn = document.querySelector('#product-search-brand-list .product-search-item.is-active')
                || document.querySelector('#product-search-brand-list .product-search-item');
            if (brandBtn) {
                brandBtn.focus();
            }
            return;
        }
        var rows = productSearchStockRows();
        if (!rows.length) {
            return;
        }
        var active = null;
        for (var i = 0; i < rows.length; i += 1) {
            if (String(rows[i].getAttribute('data-entry-stock-id')) === String(productSearchState.selectedStockId || '')) {
                active = rows[i];
                break;
            }
        }
        focusProductSearchStockCell(active || rows[0], productSearchState.stockCol || 0);
    }

    function moveProductSearchList(pane, delta) {
        if (pane === 'potency') {
            var potencies = productSearchState.potencies;
            if (!potencies.length) {
                return;
            }
            var pIndex = 0;
            for (var i = 0; i < potencies.length; i += 1) {
                if (String(potencies[i].id) === String(productSearchState.selectedPotencyId)) {
                    pIndex = i;
                    break;
                }
            }
            var nextP = Math.max(0, Math.min(potencies.length - 1, pIndex + delta));
            selectProductSearchPotency(potencies[nextP].id, { focusPane: 'potency' });
            return;
        }
        if (pane === 'brand') {
            var brands = brandRowsForSelectedPotency();
            if (!brands.length) {
                return;
            }
            var bIndex = 0;
            for (var j = 0; j < brands.length; j += 1) {
                if (brands[j].key === productSearchState.selectedBrandKey) {
                    bIndex = j;
                    break;
                }
            }
            var nextB = Math.max(0, Math.min(brands.length - 1, bIndex + delta));
            selectProductSearchBrand(brands[nextB].key, { focusPane: 'brand' });
            return;
        }
        var rows = productSearchStockRows();
        if (!rows.length) {
            return;
        }
        var rIndex = 0;
        for (var k = 0; k < rows.length; k += 1) {
            if (String(rows[k].getAttribute('data-entry-stock-id')) === String(productSearchState.selectedStockId || '')) {
                rIndex = k;
                break;
            }
        }
        var nextR = Math.max(0, Math.min(rows.length - 1, rIndex + delta));
        focusProductSearchStockCell(rows[nextR], productSearchState.stockCol || 0);
    }

    function moveProductSearchColumn(delta) {
        if (productSearchState.activePane === 'potency') {
            if (delta > 0) {
                focusProductSearchPane('brand');
            }
            return;
        }
        if (productSearchState.activePane === 'brand') {
            if (delta > 0) {
                focusProductSearchPane('stock');
            } else {
                focusProductSearchPane('potency');
            }
            return;
        }
        var col = productSearchState.stockCol || 0;
        var nextCol = col + delta;
        if (nextCol < 0) {
            focusProductSearchPane('brand');
            return;
        }
        if (nextCol >= PRODUCT_SEARCH_STOCK_COLS) {
            return;
        }
        var rows = productSearchStockRows();
        var active = null;
        for (var i = 0; i < rows.length; i += 1) {
            if (String(rows[i].getAttribute('data-entry-stock-id')) === String(productSearchState.selectedStockId || '')) {
                active = rows[i];
                break;
            }
        }
        if (!active && rows.length) {
            active = rows[0];
        }
        focusProductSearchStockCell(active, nextCol);
    }

    function confirmProductSearchActiveStock() {
        var rows = productSearchStockRows();
        var active = null;
        for (var i = 0; i < rows.length; i += 1) {
            if (String(rows[i].getAttribute('data-entry-stock-id')) === String(productSearchState.selectedStockId || '')) {
                active = rows[i];
                break;
            }
        }
        if (!active && rows.length) {
            active = rows[0];
        }
        if (!active) {
            return;
        }
        var qtyInput = active.querySelector('.ps-qty-input');
        var stockId = active.getAttribute('data-entry-stock-id');
        var stock = null;
        for (var s = 0; s < productSearchState.stocks.length; s += 1) {
            if (String(productSearchState.stocks[s].entry_stock_id) === String(stockId)) {
                stock = productSearchState.stocks[s];
                break;
            }
        }
        pickProductSearchStock(stock, qtyInput ? qtyInput.value : 1);
    }

    function advanceProductSearchEnter() {
        if (productSearchState.activePane === 'potency') {
            focusProductSearchPane('brand');
            return;
        }
        if (productSearchState.activePane === 'brand') {
            focusProductSearchPane('stock');
            return;
        }
        // Stock pane: Enter on Qty confirms (Odoo); other columns advance, last column confirms.
        var col = productSearchState.stockCol || 0;
        if (col === 0 || col >= PRODUCT_SEARCH_STOCK_COLS - 1) {
            confirmProductSearchActiveStock();
            return;
        }
        moveProductSearchColumn(1);
    }

    function handleProductSearchKeydown(e) {
        if (!productSearchWizard || productSearchWizard.hidden) {
            return false;
        }
        var key = e.key;
        if (key === 'ArrowDown' || key === 'ArrowUp') {
            e.preventDefault();
            e.stopPropagation();
            moveProductSearchList(productSearchState.activePane, key === 'ArrowDown' ? 1 : -1);
            return true;
        }
        if (key === 'ArrowRight' || key === 'ArrowLeft') {
            e.preventDefault();
            e.stopPropagation();
            moveProductSearchColumn(key === 'ArrowRight' ? 1 : -1);
            return true;
        }
        if ((key === 'Enter' && !e.shiftKey) || (key === 'Tab' && !e.shiftKey)) {
            e.preventDefault();
            e.stopPropagation();
            advanceProductSearchEnter();
            return true;
        }
        return false;
    }

    var productSearchAlertTimer = null;

    function showProductSearchAlert(message) {
        var alertEl = document.getElementById('product-search-alert');
        if (!alertEl) {
            return;
        }
        alertEl.textContent = message;
        alertEl.hidden = false;
        if (productSearchAlertTimer) {
            window.clearTimeout(productSearchAlertTimer);
        }
        productSearchAlertTimer = window.setTimeout(function () {
            alertEl.hidden = true;
        }, 4000);
    }

    function hideProductSearchAlert() {
        var alertEl = document.getElementById('product-search-alert');
        if (alertEl) {
            alertEl.hidden = true;
        }
        if (productSearchAlertTimer) {
            window.clearTimeout(productSearchAlertTimer);
            productSearchAlertTimer = null;
        }
    }

    function pickProductSearchStock(stock, qtyValue) {
        if (!stock || !stock.entry_stock_id) {
            return;
        }
        var available = stockLeftForPick(stock);
        // Out-of-stock batches are listed for reference only.
        if (available <= 0) {
            return;
        }
        var wantedQty = Number(qtyValue || 0) > 0 ? Number(qtyValue) : 1;
        if (wantedQty > available) {
            showProductSearchAlert(
                'Qty cannot be more than available stock (' + available.toFixed(2) + ').'
            );
            return;
        }
        hideProductSearchAlert();
        var pick = Object.assign({}, stock, {
            qty: wantedQty
        });
        var targetRow = productSearchState.row;
        if (targetRow && !fieldValue(targetRow, '.js-line-stock-id')) {
            var med = targetRow.querySelector('.js-line-medicine');
            if (med) {
                med.value = '';
            }
            var qtyEl = targetRow.querySelector('.js-line-qty');
            if (qtyEl) {
                qtyEl.value = '';
            }
        }
        window.__activeInvoiceRow = productSearchState.row;
        closeProductSearch();
        // Save like Search Stock (F3) so entry stock qty is reduced immediately.
        applyStockPicksToInvoice([pick], { close: true });
        window.__activeInvoiceRow = null;
    }

    function openProductSearch(row, medicineId) {
        if (!productSearchWizard || !medicineId) {
            return;
        }
        productSearchState.row = row || null;
        productSearchState.medicineId = medicineId;
        productSearchState.potencies = [];
        productSearchState.stocks = [];
        productSearchState.selectedPotencyId = null;
        productSearchState.selectedBrandKey = null;
        productSearchState.selectedStockId = null;
        productSearchState.activePane = 'potency';
        productSearchState.stockCol = 0;

        var titleEl = document.getElementById('product-search-title');
        var medicineSelect = row ? row.querySelector('.js-line-medicine') : null;
        var medicineName = '';
        if (medicineSelect && medicineSelect.selectedIndex >= 0) {
            medicineName = medicineSelect.options[medicineSelect.selectedIndex].textContent || '';
        }
        if (titleEl) {
            titleEl.textContent = medicineName || 'Product Search';
        }
        setProductSearchMeta('—', '—');
        renderProductSearchPotencies();
        renderProductSearchBrands();
        renderProductSearchRows();

        productSearchWizard.hidden = false;
        productSearchWizard.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';

        var url = productSearchUrl + (productSearchUrl.indexOf('?') >= 0 ? '&' : '?') + 'medicine_id=' + encodeURIComponent(medicineId);
        fetch(url, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        }).then(function (res) {
            if (!res.ok) {
                throw new Error('Product search failed');
            }
            return res.json();
        }).then(function (data) {
            if (String(productSearchState.medicineId) !== String(medicineId)) {
                return;
            }
            if (titleEl && data.medicine && data.medicine.name) {
                titleEl.textContent = data.medicine.name;
            }
            productSearchState.potencies = Array.isArray(data.potencies) ? data.potencies : [];
            productSearchState.stocks = Array.isArray(data.stocks) ? data.stocks : [];
            if (productSearchState.potencies.length) {
                productSearchState.selectedPotencyId = productSearchState.potencies[0].id;
                setProductSearchMeta(productSearchState.potencies[0].label, '—');
                var brands = brandRowsForSelectedPotency();
                if (brands.length) {
                    productSearchState.selectedBrandKey = brands[0].key;
                    setProductSearchMeta(productSearchState.potencies[0].label, brands[0].label);
                }
            }
            renderProductSearchPotencies();
            renderProductSearchBrands();
            renderProductSearchRows();
            // Keyboard flow: Potency → Down/Up + Enter → Company → Enter → Qty.
            focusProductSearchPane('potency');
        }).catch(function () {
            setProductSearchMeta('—', '—');
            var emptyEl = document.getElementById('product-search-empty');
            if (emptyEl) {
                emptyEl.hidden = false;
                emptyEl.textContent = 'Unable to load product search.';
            }
        });
    }

    function stockWizardSrc() {
        var base = stockFrame ? (stockFrame.getAttribute('data-src') || '') : '';
        if (!base) {
            return 'about:blank';
        }
        var expiryBox = document.getElementById('expiry-medicine')
            || form.querySelector('input[name="expiry_medicine"]');
        var expiryOn = !!(expiryBox && expiryBox.checked);
        var params = [
            '_ts=' + Date.now(),
            'expiry_medicine=' + (expiryOn ? '1' : '0')
        ];
        return base + (base.indexOf('?') >= 0 ? '&' : '?') + params.join('&');
    }

    function resetStockWizardQtyFields() {
        if (!stockFrame || !stockFrame.contentWindow) {
            return;
        }
        try {
            stockFrame.contentWindow.postMessage(
                { type: 'pharmacy-stock-reset-qty' },
                window.location.origin
            );
        } catch (err) {
            // Cross-origin or unloaded frame — ignore.
        }
    }

    function focusStockWizardSearch() {
        if (!stockFrame) {
            return;
        }
        try {
            var doc = stockFrame.contentDocument || (stockFrame.contentWindow && stockFrame.contentWindow.document);
            var search = doc ? doc.getElementById('stock-entry-q') : null;
            if (search) {
                search.focus();
                if (typeof search.select === 'function' && search.value) {
                    search.select();
                }
                return;
            }
        } catch (err) {
            // Frame not ready yet.
        }
        try {
            stockFrame.contentWindow.postMessage(
                { type: 'pharmacy-stock-focus-search' },
                window.location.origin
            );
        } catch (err2) {
            // Ignore.
        }
    }

    /**
     * Qty per entry stock currently on screen (saved + unsaved lines).
     */
    function currentStockAllocations() {
        var allocations = {};
        var tbody = document.getElementById('invoice-lines-body');
        if (!tbody) {
            return allocations;
        }
        tbody.querySelectorAll('tr.invoice-line-row').forEach(function (row) {
            var stockEl = row.querySelector('.js-line-stock-id');
            var qtyEl = row.querySelector('.js-line-qty');
            var stockId = stockEl ? String(stockEl.value || '').trim() : '';
            var qty = qtyEl ? Number(qtyEl.value || 0) : 0;
            if (!stockId || !(qty > 0)) {
                return;
            }
            allocations[stockId] = (allocations[stockId] || 0) + qty;
        });
        return allocations;
    }

    /**
     * Unsaved qty per entry stock. Saved lines are already deducted from the DB stock,
     * so only the difference between the screen and the saved snapshot is pending.
     */
    function pendingStockAllocations() {
        var saved = {};
        try {
            saved = JSON.parse(form.getAttribute('data-saved-stock-allocations') || '{}') || {};
        } catch (err) {
            saved = {};
        }
        var current = currentStockAllocations();
        var pending = {};
        Object.keys(current).forEach(function (stockId) {
            var delta = current[stockId] - Number(saved[stockId] || 0);
            if (delta > 0.00001) {
                pending[stockId] = delta;
            }
        });
        return pending;
    }

    /**
     * Search Stock reads entry stock from the database. Until the invoice is saved the
     * picked qty is only on screen, so tell the wizard to subtract those pending qtys.
     */
    function syncStockWizardPending() {
        if (!stockFrame || !stockFrame.contentWindow) {
            return;
        }
        try {
            stockFrame.contentWindow.postMessage(
                { type: 'pharmacy-stock-pending', pending: pendingStockAllocations() },
                window.location.origin
            );
        } catch (err) {
            // Frame not ready yet — the load retry sends it again.
        }
    }

    function closeOpenInvoiceLookups() {
        // Customer suggestions are portaled to <body> with fixed placement — they stay
        // visible over Search Stock unless closed here before the wizard opens.
        if (typeof hideCustomerSuggestions === 'function') {
            hideCustomerSuggestions();
        }
        if (window.PharmacyInvoiceMasterCombobox
            && typeof window.PharmacyInvoiceMasterCombobox.closeAllOpenSuggestions === 'function') {
            window.PharmacyInvoiceMasterCombobox.closeAllOpenSuggestions();
        }
        var holdBillOptions = document.getElementById('hold-bill-options');
        if (holdBillOptions && !holdBillOptions.hidden) {
            holdBillOptions.hidden = true;
            holdBillOptions.innerHTML = '';
        }
    }

    function openStockWizard() {
        if (!stockWizard || !stockFrame) {
            return;
        }
        // Opening the wizard blurs the customer field — do not clear the selected customer.
        customerIgnoreBlur = true;
        closeOpenInvoiceLookups();
        stockWizardOpenedAt = Date.now();
        var stockWizardDialog = document.getElementById('stock-wizard-dialog');
        if (stockWizardDialog) {
            // Keep the empty white frame hidden while the stock page loads.
            stockWizardDialog.classList.add('is-loading');
        }
        // Always reload so STOCK reflects deductions from the last save.
        stockFrame.onload = function () {
            if (stockWizardDialog) {
                stockWizardDialog.classList.remove('is-loading');
            }
            focusStockWizardSearch();
            syncStockWizardPending();
            // Retry once after paint — autofocus inside iframe is unreliable.
            setTimeout(function () {
                focusStockWizardSearch();
                syncStockWizardPending();
            }, 50);
        };
        stockFrame.setAttribute('src', stockWizardSrc());
        stockWizard.hidden = false;
        stockWizard.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function closeStockWizard() {
        if (!stockWizard) {
            return;
        }
        resetStockWizardQtyFields();
        stockWizard.hidden = true;
        stockWizard.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    function setSelectValue(select, value, label) {
        if (!select) {
            return;
        }
        var next = value == null ? '' : String(value);
        if (!next) {
            select.value = '';
            if (window.PharmacyInvoiceMasterCombobox) {
                window.PharmacyInvoiceMasterCombobox.syncSearchFromSelect(
                    select.closest('.invoice-master-combobox')
                );
            }
            return;
        }
        var hasOption = Array.prototype.some.call(select.options || [], function (opt) {
            return String(opt.value) === next;
        });
        if (!hasOption) {
            var opt = document.createElement('option');
            opt.value = next;
            opt.textContent = label || ('#' + next);
            select.appendChild(opt);
        }
        select.value = next;
        if (window.PharmacyInvoiceMasterCombobox) {
            window.PharmacyInvoiceMasterCombobox.syncSearchFromSelect(
                select.closest('.invoice-master-combobox')
            );
        }
    }

    function lineLooksEmpty(row) {
        if (!row) {
            return true;
        }
        var stockId = row.querySelector('.js-line-stock-id');
        var medicine = row.querySelector('.js-line-medicine');
        var qty = row.querySelector('.js-line-qty');
        return !(
            (stockId && stockId.value) ||
            (medicine && medicine.value) ||
            (qty && Number(qty.value || 0) > 0)
        );
    }

    function fieldValue(row, selector) {
        var el = row ? row.querySelector(selector) : null;
        return el ? String(el.value || '').trim() : '';
    }

    function sameProductConfiguration(row, stock) {
        if (!row || !stock) {
            return false;
        }
        if (lineLooksEmpty(row)) {
            return false;
        }

        // Same stock batch row → always the same configuration.
        var lineStockId = fieldValue(row, '.js-line-stock-id');
        if (lineStockId && stock.entry_stock_id && lineStockId === String(stock.entry_stock_id)) {
            return true;
        }

        // Otherwise match product masters + batch + rack (+ MRP when both set).
        if (fieldValue(row, '.js-line-medicine') !== String(stock.medicine_id || '')) {
            return false;
        }
        if (fieldValue(row, '.js-line-potency') !== String(stock.potency_id || '')) {
            return false;
        }
        if (fieldValue(row, '.js-line-company') !== String(stock.company_id || '')) {
            return false;
        }
        if (fieldValue(row, '.js-line-packing') !== String(stock.packing_id || '')) {
            return false;
        }
        if (fieldValue(row, '.js-line-group') !== String(stock.group_id || '')) {
            return false;
        }
        if (fieldValue(row, '.js-line-batch').toLowerCase() !== String(stock.batch || '').trim().toLowerCase()) {
            return false;
        }
        if (fieldValue(row, '.js-line-rack') !== String(stock.rack_id || '')) {
            return false;
        }
        var lineMrp = fieldValue(row, '.js-line-mrp');
        var stockMrp = String(stock.mrp || '').trim();
        if (lineMrp !== '' && stockMrp !== '' && Number(lineMrp) !== Number(stockMrp)) {
            return false;
        }
        return true;
    }

    function findMatchingStockLine(stock) {
        var tbody = document.getElementById('invoice-lines-body');
        if (!tbody || !stock) {
            return null;
        }
        var rows = tbody.querySelectorAll('tr.invoice-line-row');
        for (var i = 0; i < rows.length; i += 1) {
            if (sameProductConfiguration(rows[i], stock)) {
                return rows[i];
            }
        }
        return null;
    }

    function applyStockPickToInvoiceRow(stock) {
        if (!stock || !stock.entry_stock_id) {
            return null;
        }

        var tbody = document.getElementById('invoice-lines-body');
        if (!tbody) {
            return null;
        }

        var pickQty = Number(stock.qty || 0);
        if (!(pickQty > 0)) {
            pickQty = 1;
        }

        // If the user explicitly opened product search from a freshly added empty
        // line, populate that active line instead of merging into an older one.
        var activeRow = (typeof productSearchState !== 'undefined') ? productSearchState.row : null;
        if (!activeRow && typeof window.__activeInvoiceRow !== 'undefined') {
            activeRow = window.__activeInvoiceRow;
        }
        var existingMatch = findMatchingStockLine(stock);
        var row = null;
        var merged = false;
        if (activeRow && lineLooksEmpty(activeRow) && existingMatch && existingMatch !== activeRow) {
            // Same product already exists: merge qty into existing line,
            // drop the duplicate empty line, focus product field.
            row = existingMatch;
            merged = true;
            if (activeRow.parentNode) {
                activeRow.parentNode.removeChild(activeRow);
            }
            var prodField = row.querySelector('.js-line-medicine');
            if (prodField) {
                try { prodField.focus(); } catch (e) {}
            }
            scrollCiLineIntoView(row);
        } else if (activeRow && lineLooksEmpty(activeRow)) {
            row = activeRow;
        } else {
            row = existingMatch;
            merged = !!row;
            if (!row) {
                var rows = tbody.querySelectorAll('tr.invoice-line-row');
                for (var i = 0; i < rows.length; i += 1) {
                    if (lineLooksEmpty(rows[i])) {
                        row = rows[i];
                        break;
                    }
                }
            }
            if (!row) {
                row = addLine();
            }
        }
        if (!row) {
            return null;
        }

        if (merged) {
            var existingQtyEl = row.querySelector('.js-line-qty');
            var currentQty = existingQtyEl ? Number(existingQtyEl.value || 0) : 0;
            if (existingQtyEl) {
                existingQtyEl.value = String(currentQty + pickQty);
            }
            // Keep stock link on the matched batch when present.
            var mergeStockId = row.querySelector('.js-line-stock-id');
            if (mergeStockId && !mergeStockId.value && stock.entry_stock_id) {
                mergeStockId.value = stock.entry_stock_id;
            }
            syncLineRequiredFlags(row);
            calcLineRow(row);
            return row;
        }

        var stockIdEl = row.querySelector('.js-line-stock-id');
        if (stockIdEl) {
            stockIdEl.value = stock.entry_stock_id || '';
        }
        setSelectValue(row.querySelector('.js-line-medicine'), stock.medicine_id, stock.medicine_name);
        setSelectValue(row.querySelector('.js-line-potency'), stock.potency_id, stock.potency_name);
        setSelectValue(row.querySelector('.js-line-company'), stock.company_id, stock.company_name);
        setSelectValue(row.querySelector('.js-line-packing'), stock.packing_id, stock.packing_name);
        // Keep batch group if present; otherwise leave blank until Group Link combination matches.
        setSelectValue(row.querySelector('.js-line-group'), stock.group_id || '', stock.group_name || null);
        setSelectValue(row.querySelector('.js-line-rack'), stock.rack_id, stock.rack_name);

        var batchEl = row.querySelector('.js-line-batch');
        if (batchEl) {
            batchEl.value = stock.batch || '';
        }
        var mfgEl = row.querySelector('.js-line-mfg');
        if (mfgEl) {
            mfgEl.value = formatMonthYearValue(stock.mfg || '');
        }
        var expEl = row.querySelector('.js-line-exp');
        if (expEl) {
            expEl.value = formatMonthYearValue(stock.exp || '');
        }
        var qtyEl = row.querySelector('.js-line-qty');
        if (qtyEl) {
            qtyEl.value = String(pickQty);
        }
        var mrpEl = row.querySelector('.js-line-mrp');
        if (mrpEl) {
            mrpEl.value = stock.mrp || '';
        }
        var hsnEl = row.querySelector('.js-line-hsn');
        if (hsnEl) {
            hsnEl.value = stock.hsn || '';
        }
        var taxEl = row.querySelector('.js-line-tax');
        if (taxEl && stock.tax_percent != null && stock.tax_percent !== '') {
            taxEl.value = stock.tax_percent;
        }
        var unitP = row.querySelector('.js-line-unit-p');
        if (unitP && stock.mrp) {
            unitP.value = stock.mrp;
        }

        // Configured Group / Group Link → fill Group + Tax/HSN when stock left them blank.
        resolveLineGroupTaxAndHsn(row);
        applyCustomerGroupDiscountToRow(row);
        syncLineRequiredFlags(row);
        calcLineRow(row);
        return row;
    }

    function applyStockPicksToInvoice(stocks, options) {
        options = options || {};
        if (!Array.isArray(stocks) || !stocks.length) {
            return;
        }

        var lastRow = null;
        stocks.forEach(function (stock) {
            var row = applyStockPickToInvoiceRow(stock);
            if (row) {
                lastRow = row;
            }
        });
        recalcInvoice();
        if (typeof window.pharmacyRevealDiscardChanges === 'function') {
            window.pharmacyRevealDiscardChanges();
        }

        if (options.close !== false) {
            closeStockWizard();
            // Focus moves to a new line — keep customer name intact.
            customerIgnoreBlur = true;
            if (customerField && customerField.value && customerSearchField) {
                var keptCustomer = findCustomerRec(customerField.value);
                if (keptCustomer && String(customerSearchField.value || '') === '') {
                    customerSearchField.value = keptCustomer.name || '';
                }
            }
        }

        // Picking stock only fills in the line on screen. The invoice is persisted when
        // the user presses Save, so a stock pick never auto-saves or reloads the page.
        if (lastRow) {
            scrollCiLineIntoView(lastRow);
        }
        addLineAndFocusProduct();
    }

    function applyStockPickToInvoice(stock) {
        applyStockPicksToInvoice(stock ? [stock] : [], { close: true });
    }

    window.addEventListener('message', function (event) {
        if (event.origin !== window.location.origin) {
            return;
        }
        var data = event.data || {};
        if (data.type === 'pharmacy-stock-close') {
            closeStockWizard();
            return;
        }
        if (data.type === 'pharmacy-stock-pick-batch' && Array.isArray(data.stocks)) {
            applyStockPicksToInvoice(data.stocks, { close: data.close !== false });
            return;
        }
        if (data.type !== 'pharmacy-stock-pick' || !data.stock) {
            return;
        }
        applyStockPickToInvoice(data.stock);
    });

    document.querySelectorAll('.js-open-stock-wizard').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            openStockWizard();
        });
    });

    document.querySelectorAll('.js-close-stock-wizard').forEach(function (el) {
        el.addEventListener('click', function (e) {
            // The Search Stock button sits under the full-width backdrop, so a double
            // click (or an impatient second click while the frame is still loading)
            // used to open and instantly re-close the wizard — it just blinked.
            if (el.classList.contains('stock-wizard-backdrop')
                && (e.detail > 1 || Date.now() - stockWizardOpenedAt < 500)) {
                return;
            }
            closeStockWizard();
        });
    });

    var qrScanWizard = document.getElementById('qr-scan-wizard');
    var qrScanInput = document.getElementById('qr-scan-input');
    var qrScanQty = document.getElementById('qr-scan-qty');
    var qrScanError = document.getElementById('qr-scan-error');
    var qrScanAddBtn = document.getElementById('qr-scan-add');
    var qrScanStartCameraBtn = document.getElementById('qr-scan-start-camera');
    var qrScanStopCameraBtn = document.getElementById('qr-scan-stop-camera');
    var qrScanUrl = @json(route('product-search.scan-qr'));
    var qrScanBusy = false;
    var qrScanner = null;
    var qrScannerRunning = false;
    var qrScannerLibPromise = null;
    var qrScannerLastDecoded = '';
    var qrScannerLastAt = 0;

    function setQrScanError(message) {
        if (qrScanError) {
            qrScanError.textContent = message || '';
        }
    }

    function setQrCameraButtons(running) {
        qrScannerRunning = !!running;
        if (qrScanStartCameraBtn) {
            qrScanStartCameraBtn.hidden = qrScannerRunning;
            qrScanStartCameraBtn.disabled = false;
        }
        if (qrScanStopCameraBtn) {
            qrScanStopCameraBtn.hidden = !qrScannerRunning;
            qrScanStopCameraBtn.disabled = false;
        }
    }

    function loadQrScannerLibrary() {
        if (window.Html5Qrcode) {
            return Promise.resolve(window.Html5Qrcode);
        }
        if (qrScannerLibPromise) {
            return qrScannerLibPromise;
        }
        qrScannerLibPromise = new Promise(function (resolve, reject) {
            var existing = document.querySelector('script[data-html5-qrcode="1"]');
            if (existing) {
                existing.addEventListener('load', function () {
                    if (window.Html5Qrcode) {
                        resolve(window.Html5Qrcode);
                    } else {
                        reject(new Error('QR scanner library missing'));
                    }
                });
                existing.addEventListener('error', function () {
                    reject(new Error('Could not load QR scanner library'));
                });
                return;
            }
            var script = document.createElement('script');
            script.src = 'https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js';
            script.async = true;
            script.setAttribute('data-html5-qrcode', '1');
            script.onload = function () {
                if (window.Html5Qrcode) {
                    resolve(window.Html5Qrcode);
                } else {
                    reject(new Error('QR scanner library missing'));
                }
            };
            script.onerror = function () {
                reject(new Error('Could not load QR scanner library'));
            };
            document.head.appendChild(script);
        });
        return qrScannerLibPromise;
    }

    function stopQrCamera() {
        var stopper = Promise.resolve();
        if (qrScanner && qrScannerRunning) {
            stopper = qrScanner.stop().catch(function () { /* ignore */ });
        }
        return stopper.finally(function () {
            if (qrScanner) {
                try {
                    qrScanner.clear();
                } catch (err) { /* ignore */ }
            }
            qrScanner = null;
            setQrCameraButtons(false);
        });
    }

    function onQrCameraDecoded(decodedText) {
        var text = String(decodedText || '').trim();
        if (!text) {
            return;
        }
        var now = Date.now();
        if (text === qrScannerLastDecoded && (now - qrScannerLastAt) < 1800) {
            return;
        }
        qrScannerLastDecoded = text;
        qrScannerLastAt = now;
        if (qrScanInput) {
            qrScanInput.value = text;
        }
        setQrScanError('QR captured. Adding product…');
        stopQrCamera().finally(function () {
            submitQrScan();
        });
    }

    function startQrCamera() {
        if (qrScannerRunning) {
            return;
        }
        if (!window.isSecureContext && window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
            setQrScanError('Camera scan needs HTTPS (or localhost). Use a USB scanner or paste the QR text.');
            return;
        }
        if (qrScanStartCameraBtn) {
            qrScanStartCameraBtn.disabled = true;
        }
        setQrScanError('Starting camera…');
        loadQrScannerLibrary()
            .then(function (Html5Qrcode) {
                return stopQrCamera().then(function () {
                    qrScanner = new Html5Qrcode('qr-scan-reader');
                    var config = {
                        fps: 10,
                        qrbox: function (viewfinderWidth, viewfinderHeight) {
                            var edge = Math.floor(Math.min(viewfinderWidth, viewfinderHeight) * 0.72);
                            return { width: edge, height: edge };
                        },
                        aspectRatio: 1.333
                    };
                    return Html5Qrcode.getCameras().then(function (cameras) {
                        var cameraId = null;
                        if (cameras && cameras.length) {
                            var back = cameras.find(function (cam) {
                                return /back|rear|environment/i.test(String(cam.label || ''));
                            });
                            cameraId = (back || cameras[cameras.length - 1]).id;
                        }
                        var startTarget = cameraId || { facingMode: 'environment' };
                        return qrScanner.start(startTarget, config, onQrCameraDecoded, function () { /* ignore frame misses */ });
                    });
                });
            })
            .then(function () {
                setQrCameraButtons(true);
                setQrScanError('Camera ready — hold the product QR in the frame.');
            })
            .catch(function (err) {
                setQrCameraButtons(false);
                var message = (err && err.message) ? String(err.message) : 'Could not start camera.';
                if (/NotAllowedError|Permission|denied/i.test(message)) {
                    message = 'Camera permission denied. Allow camera access, or paste/scan with a USB scanner.';
                } else if (/NotFoundError|Requested device not found/i.test(message)) {
                    message = 'No camera found. Use a USB scanner or paste the QR text.';
                }
                setQrScanError(message);
                if (qrScanStartCameraBtn) {
                    qrScanStartCameraBtn.disabled = false;
                }
            });
    }

    function openQrScanWizard() {
        if (!qrScanWizard) {
            return;
        }
        setQrScanError('');
        qrScannerLastDecoded = '';
        qrScannerLastAt = 0;
        if (qrScanInput) {
            qrScanInput.value = '';
        }
        if (qrScanQty) {
            qrScanQty.value = '1';
        }
        qrScanWizard.hidden = false;
        qrScanWizard.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        setQrCameraButtons(false);
        startQrCamera();
        setTimeout(function () {
            if (qrScanInput) {
                qrScanInput.focus();
            }
        }, 0);
    }

    function closeQrScanWizard() {
        if (!qrScanWizard) {
            return;
        }
        stopQrCamera().finally(function () {
            qrScanWizard.hidden = true;
            qrScanWizard.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            setQrScanError('');
            qrScanBusy = false;
            if (qrScanAddBtn) {
                qrScanAddBtn.disabled = false;
            }
        });
    }

    function submitQrScan() {
        if (qrScanBusy || !qrScanInput) {
            return;
        }
        var qrData = String(qrScanInput.value || '').trim();
        if (!qrData) {
            setQrScanError('Scan with the camera, USB scanner, or paste a QR code first.');
            qrScanInput.focus();
            return;
        }
        var qty = qrScanQty ? Number(qrScanQty.value || 0) : 1;
        if (!(qty > 0)) {
            setQrScanError('Enter a qty greater than zero.');
            if (qrScanQty) {
                qrScanQty.focus();
            }
            return;
        }

        qrScanBusy = true;
        setQrScanError('Looking up product…');
        if (qrScanAddBtn) {
            qrScanAddBtn.disabled = true;
        }

        fetch(qrScanUrl, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken()
            },
            body: JSON.stringify({ qr_data: qrData, qty: qty })
        })
            .then(function (res) {
                return res.json().then(function (data) {
                    return { ok: res.ok, status: res.status, data: data || {} };
                });
            })
            .then(function (result) {
                if (!result.ok || result.data.status !== 'success' || !result.data.stock) {
                    var message = result.data.message
                        || (result.data.errors && result.data.errors.qr_data && result.data.errors.qr_data[0])
                        || 'Could not resolve this QR code.';
                    setQrScanError(message);
                    qrScanBusy = false;
                    if (qrScanAddBtn) {
                        qrScanAddBtn.disabled = false;
                    }
                    if (qrScanInput) {
                        qrScanInput.focus();
                        qrScanInput.select();
                    }
                    startQrCamera();
                    return;
                }

                closeQrScanWizard();
                if (qrScanAddBtn) {
                    qrScanAddBtn.disabled = false;
                }
                applyStockPicksToInvoice([result.data.stock], { close: true });
            })
            .catch(function () {
                setQrScanError('Could not reach the server. Try again.');
                qrScanBusy = false;
                if (qrScanAddBtn) {
                    qrScanAddBtn.disabled = false;
                }
            });
    }

    document.querySelectorAll('.js-open-qr-scan').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            openQrScanWizard();
        });
    });

    document.querySelectorAll('.js-close-qr-scan').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            closeQrScanWizard();
        });
    });

    if (qrScanStartCameraBtn) {
        qrScanStartCameraBtn.addEventListener('click', function (e) {
            e.preventDefault();
            startQrCamera();
        });
    }
    if (qrScanStopCameraBtn) {
        qrScanStopCameraBtn.addEventListener('click', function (e) {
            e.preventDefault();
            stopQrCamera().finally(function () {
                setQrScanError('Camera stopped. You can still paste a QR or use a USB scanner.');
            });
        });
    }

    if (qrScanAddBtn) {
        qrScanAddBtn.addEventListener('click', function (e) {
            e.preventDefault();
            submitQrScan();
        });
    }

    if (qrScanInput) {
        qrScanInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                submitQrScan();
            } else if (e.key === 'Escape') {
                e.preventDefault();
                closeQrScanWizard();
            }
        });
    }

    if (qrScanQty) {
        qrScanQty.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                submitQrScan();
            } else if (e.key === 'Escape') {
                e.preventDefault();
                closeQrScanWizard();
            }
        });
    }

    document.querySelectorAll('.js-close-product-search').forEach(function (el) {
        el.addEventListener('click', closeProductSearch);
    });

    function bindPasswordWizard(openSelector, wizardId) {
        var wizard = document.getElementById(wizardId);
        if (!wizard) {
            return;
        }
        var passwordInput = document.getElementById(wizardId + '-password');
        var staffNameInput = document.getElementById(wizardId + '-staff-name');

        function openWizard() {
            wizard.hidden = false;
            wizard.setAttribute('aria-hidden', 'false');
            document.body.classList.add('pay-modal-open');
            if (passwordInput) {
                passwordInput.value = '';
            }
            if (staffNameInput) {
                staffNameInput.focus();
                staffNameInput.select();
            } else if (passwordInput) {
                passwordInput.focus();
            }
        }

        function closeWizard() {
            wizard.hidden = true;
            wizard.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('pay-modal-open');
        }

        document.querySelectorAll(openSelector).forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                openWizard();
            });
        });
        document.querySelectorAll('.js-close-' + wizardId).forEach(function (el) {
            el.addEventListener('click', closeWizard);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && wizard && !wizard.hidden) {
                closeWizard();
            }
        });
    }

    bindPasswordWizard('.js-open-hold-wizard', 'hold-password-wizard');
    bindPasswordWizard('.js-open-cancel-wizard', 'cancel-password-wizard');
    bindPasswordWizard('.js-open-verify-wizard', 'verify-password-wizard');
    bindPasswordWizard('.js-open-holding-import-wizard', 'holding-import-password-wizard');
    bindPasswordWizard('.js-open-credit-import-wizard', 'credit-import-password-wizard');
    bindPasswordWizard('.js-open-holding-f12-wizard', 'holding-f12-password-wizard');
    bindPasswordWizard('.js-open-packing-f12-wizard', 'packing-f12-password-wizard');

    // Credit Import wizard → save current form lines first (import_after_save), then import.
    // Without this, only the password posts and unsaved products never reach the customer invoice.
    (function setupCreditImportAfterSaveSubmit() {
        var importForm = document.getElementById('credit-import-password-form');
        var invoiceForm = document.getElementById('invoice-form');
        if (!importForm || !invoiceForm) {
            return;
        }

        function ensureHiddenOnInvoiceForm(name, value) {
            var el = invoiceForm.querySelector('input[name="' + name + '"]');
            if (!el) {
                el = document.createElement('input');
                el.type = 'hidden';
                el.name = name;
                invoiceForm.appendChild(el);
            }
            el.value = value == null ? '' : String(value);
            return el;
        }

        importForm.addEventListener('submit', function (e) {
            // Already-imported / read-only credit notes: POST password only to the import route.
            if (invoiceForm.getAttribute('data-paid-readonly') === '1') {
                return;
            }

            e.preventDefault();
            e.stopPropagation();

            var passwordInput = document.getElementById('credit-import-password-wizard-password');
            var password = passwordInput ? String(passwordInput.value || '').trim() : '';
            if (!password) {
                if (passwordInput) {
                    passwordInput.focus();
                    if (typeof passwordInput.reportValidity === 'function') {
                        passwordInput.setCustomValidity('Staff password is required.');
                        passwordInput.reportValidity();
                        passwordInput.setCustomValidity('');
                    }
                }
                return;
            }

            var customerInput = invoiceForm.querySelector('#invoice-customer, [name="pharmacy_customer_id"]');
            if (customerInput && !String(customerInput.value || '').trim()) {
                var customerSearch = document.getElementById('invoice-customer-search');
                if (customerSearch && typeof customerSearch.reportValidity === 'function') {
                    customerSearch.setCustomValidity('Customer is required for credit notes.');
                    customerSearch.reportValidity();
                    customerSearch.setCustomValidity('');
                    customerSearch.focus();
                }
                return;
            }

            ensureHiddenOnInvoiceForm('import_after_save', '1');
            ensureHiddenOnInvoiceForm('password', password);
            ensureHiddenOnInvoiceForm('staff_password', password);
            if (typeof window.pharmacyAllowUnload === 'function') {
                window.pharmacyAllowUnload();
            }
            if (typeof invoiceForm.requestSubmit === 'function') {
                invoiceForm.requestSubmit();
            } else {
                invoiceForm.submit();
            }
        });
    })();

    // Holding Import wizard → save current form lines first (import_after_save), then import.
    (function setupHoldingImportAfterSaveSubmit() {
        var importForm = document.getElementById('holding-import-password-form');
        var invoiceForm = document.getElementById('invoice-form');
        if (!importForm || !invoiceForm) {
            return;
        }

        function ensureHiddenOnInvoiceForm(name, value) {
            var el = invoiceForm.querySelector('input[name="' + name + '"]');
            if (!el) {
                el = document.createElement('input');
                el.type = 'hidden';
                el.name = name;
                invoiceForm.appendChild(el);
            }
            el.value = value == null ? '' : String(value);
            return el;
        }

        importForm.addEventListener('submit', function (e) {
            // Already-imported / read-only holding bills: POST password only to the import route.
            if (invoiceForm.getAttribute('data-paid-readonly') === '1') {
                return;
            }

            e.preventDefault();
            e.stopPropagation();

            var passwordInput = document.getElementById('holding-import-password-wizard-password');
            var password = passwordInput ? String(passwordInput.value || '').trim() : '';
            if (!password) {
                if (passwordInput) {
                    passwordInput.focus();
                    if (typeof passwordInput.reportValidity === 'function') {
                        passwordInput.setCustomValidity('Staff password is required.');
                        passwordInput.reportValidity();
                        passwordInput.setCustomValidity('');
                    }
                }
                return;
            }

            ensureHiddenOnInvoiceForm('import_after_save', '1');
            ensureHiddenOnInvoiceForm('password', password);
            ensureHiddenOnInvoiceForm('staff_password', password);
            if (typeof window.pharmacyAllowUnload === 'function') {
                window.pharmacyAllowUnload();
            }
            if (typeof invoiceForm.requestSubmit === 'function') {
                invoiceForm.requestSubmit();
            } else {
                invoiceForm.submit();
            }
        });
    })();

    // Hold wizard → save invoice with hold_after_save (same pattern as Pay / pay_after_save).
    (function setupHoldAfterSaveSubmit() {
        var holdForm = document.getElementById('hold-password-form');
        var invoiceForm = document.getElementById('invoice-form');
        if (!holdForm || !invoiceForm) {
            return;
        }

        function ensureHiddenOnInvoiceForm(name, value) {
            var el = invoiceForm.querySelector('input[name="' + name + '"]');
            if (!el) {
                el = document.createElement('input');
                el.type = 'hidden';
                el.name = name;
                invoiceForm.appendChild(el);
            }
            el.value = value == null ? '' : String(value);
            return el;
        }

        holdForm.addEventListener('submit', function (e) {
            e.preventDefault();
            e.stopPropagation();

            var passwordInput = document.getElementById('hold-password-wizard-password');
            var password = passwordInput ? String(passwordInput.value || '').trim() : '';
            if (!password) {
                if (passwordInput) {
                    passwordInput.focus();
                    if (typeof passwordInput.reportValidity === 'function') {
                        passwordInput.setCustomValidity('Staff password is required.');
                        passwordInput.reportValidity();
                        passwordInput.setCustomValidity('');
                    }
                }
                return;
            }

            if (typeof window.pharmacyValidateResponsibleForCredit === 'function'
                && ! window.pharmacyValidateResponsibleForCredit()) {
                return;
            }

            ensureHiddenOnInvoiceForm('hold_after_save', '1');
            // Same secret under both names — Pay uses staff_password; hold endpoints accept password.
            ensureHiddenOnInvoiceForm('password', password);
            ensureHiddenOnInvoiceForm('staff_password', password);
            if (typeof window.pharmacyAllowUnload === 'function') {
                window.pharmacyAllowUnload();
            }
            if (typeof invoiceForm.requestSubmit === 'function') {
                invoiceForm.requestSubmit();
            } else {
                invoiceForm.submit();
            }
        });
    })();

    // Holding F12 wizard: save the bill with the password, then print + next invoice.
    (function setupHoldingConfirmSave() {
        var confirmForm = document.getElementById('holding-f12-password-form');
        var invoiceForm = document.getElementById('invoice-form');
        if (!confirmForm || !invoiceForm) {
            return;
        }

        function ensureHidden(name, value) {
            var el = invoiceForm.querySelector('input[name="' + name + '"]');
            if (!el) {
                el = document.createElement('input');
                el.type = 'hidden';
                el.name = name;
                invoiceForm.appendChild(el);
            }
            el.value = value == null ? '' : String(value);
        }

        confirmForm.addEventListener('submit', function (e) {
            // Locked (already-open) holding bills cannot resubmit lines: let the
            // wizard's own confirm-save POST verify the password and print.
            if (invoiceForm.getAttribute('data-paid-readonly') === '1') {
                return;
            }

            e.preventDefault();
            e.stopPropagation();

            var passwordInput = document.getElementById('holding-f12-password-wizard-password');
            var password = passwordInput ? String(passwordInput.value || '').trim() : '';
            if (!password) {
                if (passwordInput) {
                    passwordInput.focus();
                    if (typeof passwordInput.reportValidity === 'function') {
                        passwordInput.setCustomValidity('Staff password is required.');
                        passwordInput.reportValidity();
                        passwordInput.setCustomValidity('');
                    }
                }
                return;
            }

            ensureHidden('confirm_holding_after_save', '1');
            ensureHidden('password', password);
            ensureHidden('staff_password', password);
            if (typeof window.pharmacyAllowUnload === 'function') {
                window.pharmacyAllowUnload();
            }
            if (typeof invoiceForm.requestSubmit === 'function') {
                invoiceForm.requestSubmit();
            } else {
                invoiceForm.submit();
            }
        });
    })();

    // Packing F12 wizard: save the slip with the password, then print + next slip.
    (function setupPackingConfirmSave() {
        var confirmForm = document.getElementById('packing-f12-password-form');
        var invoiceForm = document.getElementById('invoice-form');
        if (!confirmForm || !invoiceForm) {
            return;
        }

        function ensureHidden(name, value) {
            var el = invoiceForm.querySelector('input[name="' + name + '"]');
            if (!el) {
                el = document.createElement('input');
                el.type = 'hidden';
                el.name = name;
                invoiceForm.appendChild(el);
            }
            el.value = value == null ? '' : String(value);
        }

        confirmForm.addEventListener('submit', function (e) {
            // Locked packing slips keep their saved lines: use the wizard's own POST.
            if (invoiceForm.getAttribute('data-paid-readonly') === '1') {
                return;
            }

            e.preventDefault();
            e.stopPropagation();

            var passwordInput = document.getElementById('packing-f12-password-wizard-password');
            var password = passwordInput ? String(passwordInput.value || '').trim() : '';
            if (!password) {
                if (passwordInput) {
                    passwordInput.focus();
                    if (typeof passwordInput.reportValidity === 'function') {
                        passwordInput.setCustomValidity('Staff password is required.');
                        passwordInput.reportValidity();
                        passwordInput.setCustomValidity('');
                    }
                }
                return;
            }

            ensureHidden('confirm_packing_after_save', '1');
            ensureHidden('password', password);
            ensureHidden('staff_password', password);
            if (typeof window.pharmacyAllowUnload === 'function') {
                window.pharmacyAllowUnload();
            }
            if (typeof invoiceForm.requestSubmit === 'function') {
                invoiceForm.requestSubmit();
            } else {
                invoiceForm.submit();
            }
        });
    })();

    // Re-open hold wizard after a failed hold_after_save / legacy open_hold redirect.
    if (@json((bool) session('open_hold', false))) {
        var holdWizardTrigger = document.getElementById('btn-hold-invoice')
            || document.getElementById('btn-hold-invoice-wizard')
            || document.querySelector('.js-open-hold-wizard');
        if (holdWizardTrigger) {
            window.setTimeout(function () {
                holdWizardTrigger.click();
            }, 30);
        }
    }
    if (@json((bool) session('open_holding_f12', false))) {
        var holdingF12Trigger = document.querySelector('.js-open-holding-f12-wizard');
        if (holdingF12Trigger) {
            window.setTimeout(function () {
                holdingF12Trigger.click();
            }, 30);
        }
    }
    if (@json((bool) session('open_packing_f12', false))) {
        var packingF12Trigger = document.querySelector('.js-open-packing-f12-wizard');
        if (packingF12Trigger) {
            window.setTimeout(function () {
                packingF12Trigger.click();
            }, 30);
        }
    }
    if (@json((bool) session('open_print', false))) {
        var printBtnAfterSave = document.getElementById('btn-print-invoice');
        if (printBtnAfterSave && typeof window.openPharmacyPrintOverlay === 'function') {
            window.setTimeout(function () {
                var path = '';
                try {
                    path = new URL(printBtnAfterSave.href, window.location.origin).pathname;
                } catch (err) {
                    path = printBtnAfterSave.getAttribute('href') || '';
                }
                if (path) {
                    // Form already has saved Expense Amt; show print preview of this invoice.
                    window.openPharmacyPrintOverlay(path, { autoPrint: false });
                }
            }, 60);
        }
    }

    (function initWorkHourTimer() {
        var startEl = document.getElementById('cci-work-start');
        var endEl = document.getElementById('cci-work-end');
        var holdBtn = document.getElementById('cci-work-hold-restart');
        var elapsedEl = document.getElementById('cci-work-elapsed');
        var startedField = document.getElementById('timer-started-at');
        var endedField = document.getElementById('timer-ended-at');
        var breakSecondsField = document.getElementById('timer-break-seconds');
        var breaksJsonField = document.getElementById('timer-breaks-json');
        var statusField = document.getElementById('timer-status');
        var workMsField = document.getElementById('timer-work-ms');
        if (!startEl || !endEl || !holdBtn) {
            return;
        }

        var invoiceId = @json($invoice->id ?? 'new');
        var serverTimerState = @json($workTimerState ?? null);
        var storageKey = 'cci-work-timer-' + invoiceId;
        var endedFlagKey = storageKey + '-ended';
        var tickTimer = null;
        var state = {
            status: 'idle',
            startedAt: null,
            endedAt: null,
            holdStartedAt: null,
            totalBreakSeconds: 0,
            breaks: [],
            segmentStartedAt: null,
            accumulatedWorkMs: 0
        };

        function nowIso() {
            return new Date().toISOString();
        }

        function parseIso(value) {
            if (!value) {
                return null;
            }
            var d = new Date(value);
            return isNaN(d.getTime()) ? null : d;
        }

        function formatElapsed(totalSeconds) {
            var sec = Math.max(0, Math.floor(totalSeconds));
            var h = Math.floor(sec / 3600);
            var m = Math.floor((sec % 3600) / 60);
            var s = sec % 60;
            if (h > 0) {
                return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
            }
            return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        }

        function workMsNow() {
            var ms = state.accumulatedWorkMs || 0;
            if (state.status === 'running' && state.segmentStartedAt) {
                var seg = parseIso(state.segmentStartedAt);
                if (seg) {
                    ms += Math.max(0, Date.now() - seg.getTime());
                }
            }
            return ms;
        }

        function persist() {
            try {
                localStorage.setItem(storageKey, JSON.stringify(state));
                if (state.status === 'ended') {
                    localStorage.setItem(endedFlagKey, '1');
                } else {
                    localStorage.removeItem(endedFlagKey);
                }
            } catch (e) {}
            if (startedField) {
                startedField.value = state.startedAt || '';
            }
            if (endedField) {
                endedField.value = state.endedAt || '';
            }
            if (breakSecondsField) {
                breakSecondsField.value = String(Math.max(0, Math.floor(state.totalBreakSeconds || 0)));
            }
            if (breaksJsonField) {
                breaksJsonField.value = JSON.stringify(state.breaks || []);
            }
            if (statusField) {
                statusField.value = state.status || '';
            }
            if (workMsField) {
                workMsField.value = String(Math.max(0, Math.floor(workMsNow())));
            }
            syncExternalForms();
        }

        function syncExternalForms() {
            var pairs = [
                ['pay-timer-started-at', state.startedAt || ''],
                ['pay-timer-ended-at', state.endedAt || ''],
                ['pay-timer-break-seconds', String(Math.max(0, Math.floor(state.totalBreakSeconds || 0)))],
                ['pay-timer-breaks-json', JSON.stringify(state.breaks || [])]
            ];
            pairs.forEach(function (pair) {
                var el = document.getElementById(pair[0]);
                if (el) {
                    el.value = pair[1];
                }
            });
        }

        function ensureTimerFieldsOnForm(form) {
            if (!form) {
                return;
            }
            [
                ['timer_started_at', state.startedAt || ''],
                ['timer_ended_at', state.endedAt || ''],
                ['timer_break_seconds', String(Math.max(0, Math.floor(state.totalBreakSeconds || 0)))],
                ['timer_breaks_json', JSON.stringify(state.breaks || [])],
                ['timer_status', state.status || ''],
                ['timer_work_ms', String(Math.max(0, Math.floor(workMsNow())))]
            ].forEach(function (pair) {
                var input = form.querySelector('input[name="' + pair[0] + '"]');
                if (!input) {
                    input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = pair[0];
                    form.appendChild(input);
                }
                input.value = pair[1];
            });
        }

        function render() {
            startEl.checked = state.status !== 'idle';
            endEl.checked = state.status === 'ended';
            startEl.disabled = state.status === 'ended';
            endEl.disabled = state.status === 'idle' || state.status === 'ended';

            if (state.status === 'running') {
                holdBtn.disabled = false;
                holdBtn.textContent = 'Hold';
                holdBtn.classList.remove('cci-action-restart');
                holdBtn.classList.add('cci-action-hold');
            } else if (state.status === 'held') {
                holdBtn.disabled = false;
                holdBtn.textContent = 'Restart';
                holdBtn.classList.remove('cci-action-hold');
                holdBtn.classList.add('cci-action-restart');
            } else {
                holdBtn.disabled = true;
                holdBtn.textContent = 'Hold';
                holdBtn.classList.remove('cci-action-restart');
                holdBtn.classList.add('cci-action-hold');
            }

            if (elapsedEl) {
                elapsedEl.textContent = formatElapsed(workMsNow() / 1000);
            }
            persist();
        }

        function startTick() {
            if (tickTimer) {
                clearInterval(tickTimer);
            }
            tickTimer = setInterval(function () {
                if (elapsedEl) {
                    elapsedEl.textContent = formatElapsed(workMsNow() / 1000);
                }
            }, 1000);
        }

        function stopTick() {
            if (tickTimer) {
                clearInterval(tickTimer);
                tickTimer = null;
            }
        }

        function beginRunning() {
            var iso = nowIso();
            if (!state.startedAt) {
                state.startedAt = iso;
            }
            state.status = 'running';
            state.segmentStartedAt = iso;
            state.endedAt = null;
            startTick();
            render();
        }

        function holdTimer() {
            if (state.status !== 'running') {
                return;
            }
            var now = Date.now();
            var seg = parseIso(state.segmentStartedAt);
            if (seg) {
                state.accumulatedWorkMs += Math.max(0, now - seg.getTime());
            }
            state.segmentStartedAt = null;
            state.holdStartedAt = nowIso();
            state.status = 'held';
            stopTick();
            render();
        }

        function restartTimer() {
            if (state.status !== 'held') {
                return;
            }
            var holdStart = parseIso(state.holdStartedAt);
            var holdEndIso = nowIso();
            var holdEnd = parseIso(holdEndIso);
            var duration = 0;
            if (holdStart && holdEnd) {
                duration = Math.max(0, Math.floor((holdEnd.getTime() - holdStart.getTime()) / 1000));
            }
            state.totalBreakSeconds = Math.max(0, (state.totalBreakSeconds || 0) + duration);
            state.breaks.push({
                started_at: state.holdStartedAt,
                ended_at: holdEndIso,
                duration_seconds: duration,
                note: 'Hold'
            });
            state.holdStartedAt = null;
            beginRunning();
        }

        function endTimer() {
            if (state.status === 'idle' || state.status === 'ended') {
                return;
            }
            if (state.status === 'held') {
                var holdStart = parseIso(state.holdStartedAt);
                var holdEndIso = nowIso();
                var holdEnd = parseIso(holdEndIso);
                var duration = 0;
                if (holdStart && holdEnd) {
                    duration = Math.max(0, Math.floor((holdEnd.getTime() - holdStart.getTime()) / 1000));
                }
                state.totalBreakSeconds = Math.max(0, (state.totalBreakSeconds || 0) + duration);
                state.breaks.push({
                    started_at: state.holdStartedAt,
                    ended_at: holdEndIso,
                    duration_seconds: duration,
                    note: 'Hold'
                });
                state.holdStartedAt = null;
            } else if (state.status === 'running') {
                var now = Date.now();
                var seg = parseIso(state.segmentStartedAt);
                if (seg) {
                    state.accumulatedWorkMs += Math.max(0, now - seg.getTime());
                }
                state.segmentStartedAt = null;
            }
            state.endedAt = nowIso();
            state.status = 'ended';
            // Freeze displayed work ms before stopping the segment clock.
            state.accumulatedWorkMs = workMsNow();
            state.segmentStartedAt = null;
            stopTick();
            // Keep ended state so Save/reload in edit mode does not auto-restart.
            render();
        }

        function applySavedTimerState(saved) {
            if (!saved || typeof saved !== 'object') {
                return false;
            }
            state = Object.assign(state, saved);
            if (state.status === 'ended' || state.endedAt) {
                state.status = 'ended';
                if (!state.accumulatedWorkMs && state.startedAt && state.endedAt) {
                    var start = parseIso(state.startedAt);
                    var end = parseIso(state.endedAt);
                    if (start && end) {
                        state.accumulatedWorkMs = Math.max(
                            0,
                            end.getTime() - start.getTime() - ((state.totalBreakSeconds || 0) * 1000)
                        );
                    }
                }
                state.segmentStartedAt = null;
                state.holdStartedAt = null;
            }
            return true;
        }

        function loadState() {
            if (applySavedTimerState(serverTimerState)) {
                return;
            }
            try {
                if (localStorage.getItem(endedFlagKey) === '1') {
                    var endedRaw = localStorage.getItem(storageKey);
                    if (endedRaw) {
                        applySavedTimerState(JSON.parse(endedRaw));
                        state.status = 'ended';
                        return;
                    }
                    state.status = 'ended';
                    return;
                }
                var raw = localStorage.getItem(storageKey);
                if (!raw) {
                    // Create→edit: migrate timer from the temporary "new" key.
                    if (invoiceId !== 'new') {
                        var legacy = localStorage.getItem('cci-work-timer-new');
                        if (legacy) {
                            applySavedTimerState(JSON.parse(legacy));
                            try {
                                localStorage.setItem(storageKey, legacy);
                                localStorage.removeItem('cci-work-timer-new');
                                if (localStorage.getItem('cci-work-timer-new-ended') === '1') {
                                    localStorage.setItem(endedFlagKey, '1');
                                    localStorage.removeItem('cci-work-timer-new-ended');
                                    state.status = 'ended';
                                }
                            } catch (e2) {}
                        }
                    }
                    return;
                }
                applySavedTimerState(JSON.parse(raw));
            } catch (e) {}
        }

        loadState();
        if (state.status === 'ended' || (endedField && endedField.value)) {
            // Invoice work already ended — keep End checked; do not restart on Save reload.
            if (endedField && endedField.value && state.status !== 'ended') {
                state.status = 'ended';
                state.endedAt = endedField.value;
            }
            stopTick();
            render();
        } else if (state.status === 'running' || state.status === 'held') {
            if (state.status === 'running') {
                startTick();
            }
            render();
        } else {
            beginRunning();
        }

        startEl.addEventListener('change', function () {
            if (state.status === 'ended') {
                startEl.checked = true;
                return;
            }
            if (startEl.checked) {
                if (state.status === 'idle') {
                    beginRunning();
                }
            } else {
                startEl.checked = true;
            }
        });

        endEl.addEventListener('change', function () {
            if (endEl.checked) {
                endTimer();
            } else if (state.status === 'ended') {
                endEl.checked = true;
            }
        });

        holdBtn.addEventListener('click', function () {
            if (state.status === 'running') {
                holdTimer();
            } else if (state.status === 'held') {
                restartTimer();
            }
        });

        var invoiceForm = document.getElementById('invoice-form');
        if (invoiceForm) {
            invoiceForm.addEventListener('submit', function () {
                // Always snapshot (including ended) so edit Save keeps End across redirect.
                persist();
                ensureTimerFieldsOnForm(invoiceForm);
            });
        }

        var payForm = document.getElementById('pay-modal-form');
        if (payForm) {
            payForm.addEventListener('submit', function () {
                if (state.status !== 'ended' && (state.status === 'running' || state.status === 'held')) {
                    endTimer();
                } else {
                    persist();
                }
                ensureTimerFieldsOnForm(payForm);
            });
        }

        ['hold-password-form', 'cancel-password-form'].forEach(function (formId) {
            var form = document.getElementById(formId);
            if (!form) {
                return;
            }
            form.addEventListener('submit', function () {
                persist();
                ensureTimerFieldsOnForm(form);
            });
        });

        window.cciWorkHourTimer = {
            getState: function () { return state; },
            end: endTimer,
            persist: persist
        };
    })();

    document.addEventListener('keydown', function (e) {
        if (productSearchWizard && !productSearchWizard.hidden) {
            if (e.key === 'Escape') {
                e.preventDefault();
                closeProductSearch();
                return;
            }
            if (handleProductSearchKeydown(e)) {
                return;
            }
        }
        if (e.key === 'Escape' && stockWizard && !stockWizard.hidden) {
            closeStockWizard();
            return;
        }
        if (e.key === 'F3') {
            e.preventDefault();
            if (form.getAttribute('data-paid-readonly') === '1') {
                return;
            }
            if (stockWizard && !stockWizard.hidden) {
                return;
            }
            openStockWizard();
            return;
        }
        if (e.key === 'F10') {
            e.preventDefault();
            if (document.body.classList.contains('pay-modal-open')) {
                return;
            }
            var printBtn = document.getElementById('btn-print-invoice');
            if (printBtn && typeof window.pharmacyPrintCurrentInvoice === 'function') {
                window.pharmacyPrintCurrentInvoice();
                return;
            }
            var path = '';
            if (printBtn) {
                try {
                    path = new URL(printBtn.href, window.location.origin).pathname;
                } catch (err) {
                    path = printBtn.getAttribute('href') || '';
                }
            }
            if (path && typeof window.openPharmacyPrintOverlay === 'function') {
                // Open synchronously to preserve the user gesture (avoids popup blocking).
                window.openPharmacyPrintOverlay(path, { autoPrint: false });
                if (typeof window.pharmacyPersistInvoiceFormForPrint === 'function') {
                    window.pharmacyPersistInvoiceFormForPrint();
                }
                return;
            }
            if (printBtn && printBtn.href) {
                window.open(printBtn.href, '_blank');
            }
            return;
        }
        // F12 is handled by setupInvoiceF12Shortcut (standalone; survives errors in this IIFE).
    }, true);

})();
</script>
{{-- Standalone so Prev/Next confirm still works if the main invoice script errors. --}}
<script>
(function setupPrevNextSavePrompt() {
    var form = document.getElementById('invoice-form');
    var navModal = document.getElementById('cci-nav-confirm-modal');
    var saveBtn = document.getElementById('cci-nav-confirm-save');
    var discardBtn = document.getElementById('cci-nav-confirm-discard');
    var invoiceSaveBtn = document.getElementById('btn-save-invoice');
    var navAfterSaveInput = document.getElementById('cci-nav-after-save');
    var navLinks = document.querySelectorAll('a.js-cci-nav-link');
    var emptyNavButtons = document.querySelectorAll('.js-cci-nav-empty');
    var emptyNotice = document.getElementById('cci-nav-empty-notice');
    var emptyNoticeTimer = null;
    var isLatestInvoiceRecord = @json((bool) ($isLatestNavInvoice ?? false));
    var isFormReadonlyNav = @json((bool) ($isFormReadonly ?? false));
    var isNewCreatedNavInvoice = @json((bool) ($isNewCreatedNavInvoice ?? false));
    var discardUrl = @json(
        $invoice->exists
            ? route('customer-invoices.discard', $invoice)
            : null
    );
    var discardBusy = false;
    var pendingHref = '';
    // Already-saved clean records skip the warning until the user edits something.
    // Newly created shells always warn. Dirty edits always warn.
    var formDirtyForNav = !!isNewCreatedNavInvoice;

    function showNoRecordsNotice() {
        if (!emptyNotice) {
            window.alert('No records found');
            return;
        }
        emptyNotice.hidden = false;
        emptyNotice.textContent = 'No records found';
        if (emptyNoticeTimer) {
            window.clearTimeout(emptyNoticeTimer);
        }
        emptyNoticeTimer = window.setTimeout(function () {
            emptyNotice.hidden = true;
        }, 2500);
    }

    emptyNavButtons.forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            showNoRecordsNotice();
        });
    });

    if (!form || !navModal) {
        return;
    }

    function markNavFormDirty() {
        formDirtyForNav = true;
        if (typeof window.pharmacyMarkFormDirty === 'function') {
            window.pharmacyMarkFormDirty();
        }
    }

    form.addEventListener('input', markNavFormDirty, true);
    form.addEventListener('change', markNavFormDirty, true);

    function csrfToken() {
        var tokenInput = form.querySelector('input[name="_token"]');
        if (tokenInput && tokenInput.value) {
            return tokenInput.value;
        }
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function pathOnly(href) {
        if (!href) {
            return '';
        }
        try {
            var url = new URL(href, window.location.origin);
            return url.pathname + (url.search || '');
        } catch (err) {
            return String(href);
        }
    }

    function setNavAfterSave(href) {
        if (navAfterSaveInput) {
            navAfterSaveInput.value = pathOnly(href);
        }
    }

    function clearNavAfterSave() {
        if (navAfterSaveInput) {
            navAfterSaveInput.value = '';
        }
    }

    function allowUnloadAndGo(href) {
        if (!href) {
            return;
        }
        clearNavAfterSave();
        if (typeof window.pharmacyAllowUnload === 'function') {
            window.pharmacyAllowUnload();
        }
        window.location.assign(href);
    }

    function shouldPromptBeforeLeave(forcePrompt) {
        if (isFormReadonlyNav) {
            return false;
        }
        // New: always ask save-or-discard, even when the bill was auto-saved after a stock pick.
        if (forcePrompt) {
            return true;
        }
        // New create → warn. Saved + unchanged → skip. Saved + edits → warn.
        return formDirtyForNav;
    }

    function openNavModal(href, forcePrompt) {
        pendingHref = href || '';
        if (!pendingHref) {
            return;
        }
        if (!shouldPromptBeforeLeave(!!forcePrompt)) {
            allowUnloadAndGo(pendingHref);
            return;
        }
        clearNavAfterSave();
        if (typeof window.pharmacyRevokeUnload === 'function') {
            window.pharmacyRevokeUnload();
        }
        navModal.hidden = false;
        navModal.removeAttribute('hidden');
        navModal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('pay-modal-open');
        if (saveBtn) {
            saveBtn.focus();
        }
    }

    // Packing slip / customer invoice lookups reuse the same save/discard prompt.
    window.pharmacyConfirmNavigate = openNavModal;

    function closeNavModal() {
        pendingHref = '';
        navModal.hidden = true;
        navModal.setAttribute('hidden', 'hidden');
        navModal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('pay-modal-open');
    }

    function discardThenGo(href) {
        if (!href) {
            return;
        }
        // Existing saved drafts keep their persisted invoice; only throw away a new shell.
        if (!isNewCreatedNavInvoice || !discardUrl || discardBusy) {
            allowUnloadAndGo(href);
            return;
        }
        discardBusy = true;
        if (discardBtn) {
            discardBtn.disabled = true;
        }
        fetch(discardUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken()
            },
            body: JSON.stringify({ redirect_to: pathOnly(href) })
        })
            .catch(function () {
                return null;
            })
            .finally(function () {
                discardBusy = false;
                if (discardBtn) {
                    discardBtn.disabled = false;
                }
                allowUnloadAndGo(href);
            });
    }

    function saveThenGo(href) {
        if (!href) {
            return;
        }
        setNavAfterSave(href);
        if (typeof window.pharmacyAllowUnload === 'function') {
            window.pharmacyAllowUnload();
        }
        if (invoiceSaveBtn && !invoiceSaveBtn.disabled) {
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit(invoiceSaveBtn);
            } else {
                invoiceSaveBtn.click();
            }
            keepNavTargetUntilSubmit();
            return;
        }
        allowUnloadAndGo(href);
    }

    // The customer-name resolve submits the form again after its async lookup.
    // Keep nav_after_save until that real submit starts; clear it only when
    // client validation blocks the save so a later Save stays on this invoice.
    function keepNavTargetUntilSubmit() {
        var startedAt = Date.now();
        window.setTimeout(function () {
            if (form.dataset.busy === '1') {
                return;
            }
            if (form.dataset.customerSubmitPending !== '1') {
                clearNavAfterSave();
                return;
            }
            var timer = window.setInterval(function () {
                if (form.dataset.busy === '1') {
                    window.clearInterval(timer);
                    return;
                }
                if (form.dataset.customerSubmitPending === '1' && Date.now() - startedAt < 15000) {
                    return;
                }
                window.clearInterval(timer);
                clearNavAfterSave();
            }, 100);
        }, 0);
    }

    navLinks.forEach(function (link) {
        link.addEventListener('click', function (e) {
            var href = link.getAttribute('href');
            if (!href || link.getAttribute('aria-disabled') === 'true') {
                return;
            }
            e.preventDefault();
            e.stopImmediatePropagation();
            var forcePrompt = link.getAttribute('data-cci-nav-always-prompt') === '1';
            if (!shouldPromptBeforeLeave(forcePrompt)) {
                allowUnloadAndGo(href);
                return;
            }
            openNavModal(href, forcePrompt);
        }, true);
    });

    navModal.querySelectorAll('[data-cci-nav-cancel]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            clearNavAfterSave();
            closeNavModal();
        });
    });

    if (discardBtn) {
        discardBtn.addEventListener('click', function (e) {
            e.preventDefault();
            var href = pendingHref;
            closeNavModal();
            discardThenGo(href);
        });
    }

    if (saveBtn) {
        saveBtn.addEventListener('click', function (e) {
            e.preventDefault();
            var href = pendingHref;
            if (!href) {
                closeNavModal();
                return;
            }
            closeNavModal();
            saveThenGo(href);
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') {
            return;
        }
        if (navModal.hidden) {
            return;
        }
        e.preventDefault();
        clearNavAfterSave();
        closeNavModal();
    });

    // Discard Changes stays hidden until this edit session actually changes
    // the document: typing, selecting, adding a row or removing a row.
    (function () {
        var form = document.getElementById('invoice-form');
        var discardForm = document.getElementById('discard-changes-form');
        var discardButton = document.getElementById('btn-discard-changes');
        if (!form || !discardForm || !discardButton) {
            return;
        }
        var revealed = false;
        function revealDiscard() {
            if (revealed) {
                return;
            }
            revealed = true;
            discardButton.style.display = 'inline-block';
        }
        // Stock / product picks fill lines programmatically and fire no input events,
        // so the pick handler calls this to reveal Discard for the changed invoice.
        window.pharmacyRevealDiscardChanges = revealDiscard;
        form.addEventListener('input', revealDiscard, true);
        form.addEventListener('change', revealDiscard, true);
        form.addEventListener('click', function (e) {
            var target = e.target;
            if (!target || !target.closest) {
                return;
            }
            if (target.closest('#add-invoice-line, .cci-add-line, .js-add-line, .js-remove-line')) {
                revealDiscard();
            }
        }, true);

        discardForm.addEventListener('submit', function (e) {
            var message = discardForm.getAttribute('data-discard-message')
                || 'Discard changes? Your saved invoice will not be affected.';
            if (!window.confirm(message)) {
                e.preventDefault();
            }
        });
    })();

    // After a holding bill is imported into an invoice, show its last line.
    if (ciScrollLastLineOnLoad) {
        window.setTimeout(function () {
            var rows = form.querySelectorAll('#invoice-lines-body .invoice-line-row');
            if (rows.length) {
                scrollCiLineIntoView(rows[rows.length - 1]);
            }
        }, 0);
    }
})();
</script>
@endpush

@include('pharmacy.partials.highlight-invoice-line')

@if (! $invoice->exists || session('fresh_bill'))
{{-- Standalone: a new bill (incl. F12 → pay → print → new invoice) must open on Customer,
     even if another script errors or the tab only gets focus after the print dialog closes. --}}
@push('scripts')
<script>
(function setupNewBillCustomerFocus() {
    var search = document.getElementById('invoice-customer-search');
    if (!search) {
        return;
    }

    var done = false;
    var retryTimers = [0, 150, 400, 800, 1500];

    function stopAutoFocus() {
        done = true;
    }

    function nothingElseFocused() {
        var active = document.activeElement;
        return !active || active === document.body || active === document.documentElement || active === search;
    }

    function focusCustomer() {
        if (done || document.activeElement === search) {
            return;
        }
        if (!nothingElseFocused()) {
            // Operator (or another widget) already moved on: never steal the caret.
            done = true;
            return;
        }
        try {
            search.focus();
        } catch (err) {
            return;
        }
        if (document.hasFocus() && document.activeElement === search) {
            done = true;
        }
    }

    // Any real interaction wins over this focus helper.
    document.addEventListener('mousedown', stopAutoFocus, true);
    document.addEventListener('touchstart', stopAutoFocus, true);
    document.addEventListener('keydown', stopAutoFocus, true);

    focusCustomer();
    window.addEventListener('load', focusCustomer);
    window.addEventListener('pageshow', focusCustomer);
    // The new bill can open in a background tab while the print tab keeps focus.
    window.addEventListener('focus', focusCustomer);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            focusCustomer();
        }
    });
    retryTimers.forEach(function (ms) {
        window.setTimeout(focusCustomer, ms);
    });
})();
</script>
@endpush
@endif
