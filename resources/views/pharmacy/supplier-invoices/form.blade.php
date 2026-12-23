@extends(request()->boolean('wizard') ? 'layouts.pharmacy-wizard' : 'layouts.pharmacy')

@section('title', 'Supplier Invoice Form')

@push('styles')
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
        max-width: none !important;
        width: 100% !important;
        margin: 0 !important;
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
    }
    .si-page-head {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.85rem 1.25rem;
        margin-bottom: 1rem;
    }
    .si-page-title-wrap {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        min-width: 0;
    }
    .si-page-title {
        margin: 0;
        font-size: 1.55rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: var(--si-ink);
        line-height: 1.15;
    }
    .si-page-subtitle {
        margin: 0.2rem 0 0;
        font-size: 0.88rem;
        color: var(--si-muted);
    }
    .si-page-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem;
        margin-top: 0.55rem;
        align-items: center;
    }
    .si-chip {
        display: inline-flex;
        align-items: center;
        min-height: 1.55rem;
        padding: 0.15rem 0.55rem;
        border-radius: 999px;
        background: #fff;
        border: 1px solid var(--si-border);
        font-size: 0.72rem;
        font-weight: 700;
        color: #334155;
    }
    /* System invoice series badge (e.g. 0002/2026-27) under the page title. */
    .si-chip.si-invoice-number-chip {
        min-height: 2.35rem;
        padding: 0.35rem 0.9rem;
        border-radius: 12px;
        border: 2px solid #16a34a;
        background: #dcfce7;
        color: #14532d;
        font-size: 1.35rem;
        font-weight: 800;
        letter-spacing: 0.03em;
        line-height: 1.2;
    }
    .cci-status { display: inline-flex; gap: 0.3rem; flex-wrap: wrap; }
    .cci-status-pill {
        display: inline-flex;
        align-items: center;
        min-height: 1.55rem;
        padding: 0.12rem 0.55rem;
        border-radius: 999px;
        border: 1px solid var(--si-border);
        background: #fff;
        color: #94a3b8;
        font-size: 0.7rem;
        font-weight: 700;
    }
    .cci-status-pill.is-active {
        background: var(--si-mint);
        border-color: #a7f3d0;
        color: var(--si-green-2);
    }
    .si-head-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        align-items: center;
        justify-content: flex-end;
    }
    .invoice-form-page .si-btn {
        min-height: 38px;
        padding: 0.4rem 0.95rem;
        border-radius: 10px;
        font-size: 0.84rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        border: 1px solid transparent;
        cursor: pointer;
        text-decoration: none;
        white-space: nowrap;
        line-height: 1;
    }
    .invoice-form-page .si-btn-outline {
        background: #fff;
        border-color: #cbd5e1;
        color: #1e3a5f;
    }
    .invoice-form-page .si-btn-outline:hover { border-color: #94a3b8; background: #f8fafc; }
    .invoice-form-page .si-btn-primary {
        background: linear-gradient(180deg, #2ea043 0%, var(--si-green) 100%);
        color: #fff !important;
        border-color: #178a2f;
        box-shadow: 0 6px 14px rgba(26, 138, 52, 0.28);
    }
    .invoice-form-page .si-btn-primary:hover { filter: brightness(1.05); }
    .invoice-form-page .si-btn-danger {
        background: #fff;
        border-color: #fecaca;
        color: #b91c1c;
    }
    .invoice-form-page .si-btn-ghost {
        background: transparent;
        border-color: transparent;
        color: #475569;
    }
    .si-odoo-header.si-cards-row,
    .si-cards-row {
        display: grid !important;
        grid-template-columns: minmax(14rem, 0.95fr) minmax(28rem, 2.35fr) !important;
        gap: 0.9rem;
        margin-bottom: 0.9rem;
        align-items: stretch;
        width: 100%;
    }
    .si-card {
        background: #fff;
        border: 1px solid #e8eee9;
        border-radius: 14px;
        box-shadow: var(--si-card-shadow);
        padding: 0;
        min-width: 0;
        overflow: visible;
        display: flex;
        flex-direction: column;
        height: 100%;
    }
    .si-card-body {
        padding: 0.95rem 1rem 1.1rem;
        flex: 1 1 auto;
        min-width: 0;
    }
    .si-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin: 0;
        padding: 0.72rem 1rem;
        background:
            url("{{ asset('images/supplier-invoice/leaves.svg') }}") right -18px center / 120px no-repeat,
            linear-gradient(180deg, #eef9f0 0%, #e5f5e8 100%);
        border-bottom: 1px solid #d7eedb;
        border-radius: 14px 14px 0 0;
    }
    .si-card-title {
        margin: 0;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        font-size: 0.98rem;
        font-weight: 800;
        color: #14532d;
    }
    .si-card-title i { color: var(--si-green-2); }
    .si-add-new {
        min-height: 30px;
        padding: 0.25rem 0.65rem;
        border-radius: 8px;
        border: 1px solid #86efac;
        background: #fff;
        color: var(--si-green-2);
        font-size: 0.75rem;
        font-weight: 700;
        cursor: pointer;
    }
    .si-odoo-col {
        display: flex !important;
        flex-direction: column;
        min-width: 0;
        height: 100%;
    }
    .si-odoo-side-actions {
        display: flex !important;
        flex-direction: column;
        gap: 0.45rem;
        padding: 0 1rem 1rem;
        align-items: stretch;
    }
    .si-odoo-side-actions .si-btn,
    .si-odoo-side-actions .btn-primary {
        min-height: 36px;
        justify-content: center;
        white-space: nowrap;
    }
    .si-details-card .si-card-body {
        padding-bottom: 0.65rem;
    }
    @media (min-width: 1100px) {
        .si-card.si-odoo-col.si-details-card {
            display: grid !important;
            grid-template-columns: 1fr auto;
            grid-template-rows: auto 1fr;
        }
        .si-details-card > .si-card-head {
            grid-column: 1 / -1;
        }
        .si-details-card > .si-card-body {
            grid-column: 1;
        }
        .si-details-card > .si-odoo-side-actions {
            grid-column: 2;
            grid-row: 2;
            justify-content: flex-start;
            padding: 0.2rem 1rem 1rem 0.35rem;
            min-width: 10.5rem;
        }
    }
    .si-field {
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
        margin-bottom: 0.7rem;
        min-width: 0;
    }
    .si-field:last-child { margin-bottom: 0; }
    .si-field label,
    .si-odoo-field label {
        font-size: 0.78rem;
        font-weight: 700;
        color: #0f2744;
        margin: 0;
        letter-spacing: 0;
        text-transform: none;
    }
    .si-field label .req,
    .si-odoo-field label .req { color: #dc2626; }
    .si-details-card .si-field-grid,
    .si-field-grid {
        display: grid !important;
        grid-template-columns: repeat(6, minmax(0, 1fr)) !important;
        gap: 0.55rem 0.65rem;
        align-items: start;
        width: 100%;
    }
    .si-details-card .si-field-grid .si-field label,
    .si-details-card .si-field-grid .si-odoo-field label {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .si-details-card .si-field-grid input,
    .si-details-card .si-field-grid select,
    .si-details-card .si-field-grid .invoice-customer-search {
        min-height: 36px;
        font-size: 0.82rem;
    }
    .si-field-grid > .si-field,
    .si-field-grid > .si-odoo-field {
        margin-bottom: 0;
    }
    .si-input-icon {
        position: relative;
    }
    .si-input-icon > i {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 0.85rem;
        pointer-events: none;
        z-index: 2;
    }
    .si-input-icon > i.si-icon-left { left: 0.7rem; }
    .si-input-icon > i.si-icon-right { right: 0.7rem; }
    .si-input-icon.si-input-icon-area > i.si-icon-left {
        top: 0.85rem;
        transform: none;
    }
    .si-input-icon .js-master-combobox-search,
    .si-input-icon .invoice-customer-search,
    .si-input-icon input,
    .si-input-icon textarea,
    .si-input-icon select {
        padding-left: 2rem !important;
    }
    .si-input-icon.has-right-icon .js-master-combobox-search,
    .si-input-icon.has-right-icon input {
        padding-right: 2rem !important;
    }
    .si-input-icon-area textarea {
        padding-left: 2rem !important;
    }
    .si-odoo-field {
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
        min-width: 0;
        overflow: visible;
    }
    .si-odoo-field:has(#po-number-combobox) {
        position: relative;
        z-index: 40;
    }
    #po-number-combobox {
        position: relative;
        width: 100%;
        min-width: 0;
    }
    #po-number-combobox .invoice-customer-search {
        width: 100%;
        min-height: 38px;
        border: 1px solid #d0d7e2;
        border-radius: 10px;
        padding: 0.35rem 0.7rem;
        font-size: 0.88rem;
        background: #fff;
        color: var(--si-ink);
        box-sizing: border-box;
    }
    .invoice-form-page .si-field input,
    .invoice-form-page .si-field select,
    .invoice-form-page .si-field textarea,
    .invoice-form-page .si-odoo-field input,
    .invoice-form-page .si-odoo-field select,
    .invoice-form-page .si-odoo-field textarea,
    .invoice-form-page .si-odoo-field .invoice-master-combobox .js-master-combobox-search {
        width: 100%;
        min-height: 38px;
        border: 1px solid #d0d7e2;
        border-radius: 10px;
        padding: 0.35rem 0.7rem;
        font-size: 0.88rem;
        background: #fff;
        color: var(--si-ink);
        box-sizing: border-box;
    }
    .invoice-form-page .si-id-field,
    .invoice-form-page #supplier-invoice-no,
    .si-details-card .si-field-grid input#supplier-invoice-no.si-id-field {
        background: #dcfce7 !important;
        border: 2px solid #16a34a !important;
        min-height: 54px !important;
        padding: 0.55rem 0.85rem !important;
        font-size: 1.55rem !important;
        font-weight: 800 !important;
        letter-spacing: 0.04em;
        color: #14532d !important;
        line-height: 1.15 !important;
    }
    .invoice-form-page #supplier-invoice-no::placeholder {
        font-size: 1.05rem !important;
        font-weight: 700 !important;
        color: #4ade80 !important;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        opacity: 1;
    }
    .si-details-card .si-field-grid > .si-odoo-field:has(#supplier-invoice-no),
    .si-details-card .si-field-grid > .si-field:has(#supplier-invoice-no) {
        grid-column: span 2;
        min-width: 12rem;
    }
    .invoice-form-page textarea#invoice-address {
        min-height: 6.5rem;
        resize: vertical;
    }
    .invoice-form-page input:focus,
    .invoice-form-page select:focus,
    .invoice-form-page textarea:focus,
    .invoice-form-page .js-master-combobox-search:focus {
        outline: none !important;
        border-color: var(--si-green) !important;
        background: #fef3c7 !important;
        box-shadow: 0 0 0 3px rgba(254, 243, 199, 0.45) !important;
        position: relative;
        z-index: 2;
    }
    .invoice-form-page #invoice-supplier:focus,
    /* Must out-rank the mint .si-id-field rule above, or Invoice No never highlights. */
    .invoice-form-page .si-id-field:focus,
    .invoice-form-page #supplier-invoice-no:focus,
    .si-details-card .si-field-grid input#supplier-invoice-no.si-id-field:focus {
        background: #fef3c7 !important;
        border-color: #fcd34d !important;
        color: #78350f !important;
        box-shadow: 0 0 0 3px rgba(254, 243, 199, 0.45) !important;
    }
    .invoice-form-page input:focus-visible,
    .invoice-form-page select:focus-visible,
    .invoice-form-page textarea:focus-visible { outline: none !important; }
    .invoice-form-page .invoice-lines-table td:has(input:focus),
    .invoice-form-page .invoice-lines-table td:has(select:focus) {
        background: #ecfdf5;
        box-shadow: inset 0 0 0 2px var(--si-green);
    }
    .invoice-form-page .si-odoo-field .invoice-master-combobox:has(select[required]) .js-master-combobox-search,
    .invoice-form-page #invoice-supplier-search {
        background-color: var(--si-mint-2) !important;
        border-color: #86efac;
    }
    .invoice-form-page #invoice-supplier-search:focus,
    .invoice-form-page #invoice-supplier-search:focus-visible {
        background-color: #fef3c7 !important;
        border-color: #fcd34d !important;
        box-shadow: 0 0 0 3px rgba(254, 243, 199, 0.45) !important;
    }
    /* Supplier field has no icon, so drop the icon padding. */
    .invoice-form-page .si-supplier-card .si-input-icon.has-right-icon .js-master-combobox-search {
        padding-left: 0.75rem !important;
        padding-right: 0.75rem !important;
    }
    .si-items-card { margin-bottom: 0.9rem; }
    .si-items-tools {
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem;
        align-items: center;
        justify-content: flex-end;
    }
    .si-product-search {
        min-width: 11rem;
        min-height: 36px;
        border: 1px solid #d0d7e2;
        border-radius: 10px;
        padding: 0.3rem 0.7rem 0.3rem 2rem;
        font-size: 0.84rem;
        background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='M20 20l-3-3'/%3E%3C/svg%3E") 0.65rem center no-repeat;
    }
    .invoice-form-page .table-scroll {
        overflow-x: auto;
        overflow-y: visible;
        width: 100%;
        border: 1px solid #dbe4f0;
        border-radius: 12px;
        position: relative;
        z-index: 1;
        background: #fff;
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
        min-width: 1120px;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        margin: 0 !important;
        border: none !important;
    }
    .invoice-form-page .invoice-lines-table td:has(.invoice-master-combobox) {
        overflow: visible !important;
        position: relative;
        z-index: 2;
    }
    .invoice-form-page .invoice-lines-table .js-line-required,
    .invoice-form-page .invoice-lines-table input.js-line-required,
    .invoice-form-page .invoice-lines-table .invoice-master-combobox:has(select.js-line-required) .js-master-combobox-search {
        background-color: #dcfce7 !important;
        border-color: #86efac !important;
    }
    .invoice-form-page .invoice-lines-table .js-line-required:focus,
    .invoice-form-page .invoice-lines-table input.js-line-required:focus,
    .invoice-form-page .invoice-lines-table .js-line-batch:focus,
    .invoice-form-page .invoice-lines-table .js-line-mfd:focus,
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
    .invoice-form-page .invoice-lines-table th,
    .invoice-form-page .invoice-lines-table td {
        padding: 0.28rem 0.22rem !important;
        vertical-align: middle !important;
        overflow: hidden;
        border: 1px solid #e2e8f0 !important;
    }
    .invoice-form-page .invoice-lines-table th {
        white-space: nowrap !important;
        font-size: 0.68rem !important;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        color: #fff !important;
        background: #2563eb !important;
        border-color: #1d4ed8 !important;
        font-weight: 800;
    }
    .invoice-form-page .invoice-lines-table tbody tr:nth-child(even) td { background: #f8fbff; }
    .invoice-form-page .invoice-lines-table input,
    .invoice-form-page .invoice-lines-table select {
        min-width: 0 !important;
        max-width: 100% !important;
        width: 100% !important;
        height: 32px !important;
        font-size: 0.78rem !important;
        padding: 0 0.3rem !important;
        box-sizing: border-box !important;
        border-radius: 6px !important;
        border: 1px solid #dbe3ee;
        background: #fff;
    }
    .invoice-form-page .invoice-lines-table input:focus,
    .invoice-form-page .invoice-lines-table select:focus {
        background: #fef3c7 !important;
        border-color: #fcd34d !important;
        box-shadow: 0 0 0 3px rgba(254, 243, 199, 0.45) !important;
    }
    .invoice-form-page .invoice-lines-table input[type="number"] {
        -moz-appearance: textfield;
        text-align: right;
    }
    .invoice-form-page .invoice-lines-table input[type="number"]::-webkit-outer-spin-button,
    .invoice-form-page .invoice-lines-table input[type="number"]::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .invoice-form-page .invoice-lines-table input[readonly] { background: #f8fafc; }
    .invoice-form-page .invoice-lines-table .actions-col {
        width: 2.2rem !important;
        text-align: center;
    }
    .invoice-form-page .invoice-lines-table .qr-col {
        width: 3.4rem !important;
        min-width: 3.4rem !important;
        text-align: center;
        vertical-align: middle;
        overflow: visible !important;
        position: relative;
        z-index: 3;
    }
    .invoice-form-page .invoice-lines-table .actions-col .btn-sm {
        min-width: 0;
        width: 1.75rem;
        height: 1.75rem;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .invoice-form-page .invoice-lines-table .si-qr-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 2.4rem;
        height: 1.75rem;
        padding: 0 0.35rem;
        border-radius: 6px;
        background: var(--si-green);
        color: #fff !important;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-decoration: none !important;
        line-height: 1;
    }
    .invoice-form-page .invoice-lines-table .si-qr-link:hover {
        background: #157a2c;
        color: #fff !important;
    }
    .cci-add-line {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        margin-top: 0.65rem;
        border: none;
        background: transparent;
        color: var(--si-green-2);
        font-weight: 800;
        font-size: 0.88rem;
        cursor: pointer;
        padding: 0.2rem 0;
    }
    .cci-add-line:hover { text-decoration: underline; }
    .si-footer-row {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.9rem;
        margin-top: 0.15rem;
        align-items: stretch;
    }
    .si-footer-row > .si-card {
        height: 100%;
        display: flex !important;
        flex-direction: column;
        min-width: 0;
    }
    .si-footer-card-body {
        padding: 0.9rem 1rem 1rem !important;
        display: flex;
        flex-direction: column;
        flex: 1 1 auto;
        gap: 0.55rem;
        box-sizing: border-box;
        min-height: 0;
    }
    .si-footer-row .si-grand-card {
        padding: 0;
        box-sizing: border-box;
        flex: 1 1 auto;
    }
    .si-remarks-card {
        grid-column: 1 / -1;
    }
    .si-remarks-card .si-footer-card-body {
        gap: 0.45rem;
    }
    .si-remarks-card .si-remarks-field {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        grid-template-rows: auto auto;
        gap: 0.45rem 0.75rem;
        align-items: end;
        min-height: 0;
    }
    .si-remarks-card .si-remarks-field textarea {
        grid-column: 1 / -1;
        grid-row: 1;
        width: 100%;
        min-height: 5.5rem;
        max-height: 8.5rem;
        resize: vertical;
    }
    .si-remarks-card .si-remarks-count {
        grid-column: 2;
        grid-row: 2;
        margin: 0;
        justify-self: end;
    }
    .si-footer-left .cci-summary-table,
    .si-bill-options .cci-summary-table { width: 100%; }
    .si-footer-left .cci-summary-table td,
    .si-bill-options .cci-summary-table td,
    .si-grand-rows td {
        padding: 0.45rem 0;
    }
    .si-footer-left .cci-summary-table tr + tr td,
    .si-bill-options .cci-summary-table tr + tr td {
        border-top: 1px solid #eef2f7;
    }
    .si-footer-left .cci-summary-table input,
    .si-bill-options .cci-summary-table input,
    .si-bill-options .cci-summary-table select {
        max-width: none;
        width: 100%;
        min-height: 36px;
        border: 1px solid #d0d7e2;
        border-radius: 10px;
        padding: 0.3rem 0.6rem;
    }
    .si-footer-actions {
        display: flex;
        gap: 0.45rem;
        margin-top: auto;
        padding-top: 0.55rem;
        flex-wrap: wrap;
    }
    .si-toggle-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.45rem 0;
        border-top: 1px solid #eef2f7;
        margin-top: 0;
    }
    .si-toggle-label {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-size: 0.84rem;
        font-weight: 600;
        color: #334155;
    }
    .si-switch { position: relative; width: 42px; height: 24px; flex: 0 0 auto; }
    .si-switch input { opacity: 0; width: 0; height: 0; position: absolute; }
    .si-switch span {
        position: absolute;
        inset: 0;
        background: #cbd5e1;
        border-radius: 999px;
        cursor: pointer;
        transition: 0.15s ease;
    }
    .si-switch span::after {
        content: "";
        position: absolute;
        width: 18px;
        height: 18px;
        left: 3px;
        top: 3px;
        background: #fff;
        border-radius: 50%;
        transition: 0.15s ease;
        box-shadow: 0 1px 3px rgba(0,0,0,.2);
    }
    .si-switch input:checked + span { background: var(--si-green); }
    .si-switch input:checked + span::after { transform: translateX(18px); }
    .si-remarks-field {
        margin-top: 0;
        display: flex;
        flex-direction: column;
        gap: 0.45rem;
        height: 100%;
    }
    .si-remarks-field label {
        font-size: 0.98rem;
        font-weight: 800;
        color: var(--si-ink);
        text-transform: none;
        letter-spacing: 0;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }
    .si-remarks-field label i { color: var(--si-green-2); }
    .si-remarks-field textarea {
        width: 100%;
        min-height: 7.5rem;
        border: 1px solid #d0d7e2;
        border-radius: 12px;
        padding: 0.65rem 0.75rem;
        font-size: 0.9rem;
        background: #fff;
        resize: vertical;
        flex: 1;
    }
    .si-remarks-count {
        align-self: flex-end;
        font-size: 0.75rem;
        color: var(--si-muted);
    }
    .si-grand-card {
        position: relative;
        overflow: hidden;
        background: #fff;
        border: 1px solid #eef2f7;
        min-height: 0;
    }
    .si-grand-card .si-footer-card-body {
        background: linear-gradient(180deg, #ffffff 0%, #f7fff9 70%, #e8f8ec 100%);
    }
    .si-grand-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-top: 0.15rem;
        padding-top: 0.65rem;
        border-top: 1px solid #d7eedb;
    }
    .si-grand-copy { position: relative; z-index: 1; display: flex; flex-direction: column; gap: 0.25rem; }
    .si-grand-label {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.95rem;
        font-weight: 700;
        color: #334155;
    }
    .si-grand-label i { color: var(--si-green-2); }
    .si-grand-value {
        font-size: 1.65rem;
        font-weight: 800;
        color: var(--si-ink);
        letter-spacing: -0.03em;
        line-height: 1.1;
        display: inline-flex;
        align-items: baseline;
        gap: 0.15rem;
    }
    .si-grand-value input {
        border: none !important;
        background: transparent !important;
        box-shadow: none !important;
        font: inherit;
        color: inherit;
        width: 8.5rem;
        padding: 0 !important;
        min-height: 0 !important;
    }
    .si-grand-art {
        width: 5.5rem;
        height: 4.75rem;
        object-fit: contain;
        flex: 0 0 auto;
        position: relative;
        z-index: 1;
    }
    .si-grand-rows {
        position: relative;
        z-index: 1;
        width: 100%;
        border-collapse: collapse;
    }
    .si-grand-rows tr + tr td {
        border-top: 1px solid #e2e8f0;
    }
    .si-grand-rows td {
        padding: 0.4rem 0;
        vertical-align: middle;
    }
    .si-grand-rows .cci-summary-label {
        font-size: 0.82rem;
        font-weight: 700;
        color: #334155;
        padding-right: 0.75rem;
        white-space: nowrap;
    }
    .si-grand-rows input {
        width: 100%;
        min-width: 6.5rem;
        min-height: 34px;
        border: 1px solid #d0d7e2;
        border-radius: 8px;
        background: #f8fafc;
        text-align: right;
        padding: 0.25rem 0.55rem;
        font-size: 0.88rem;
        font-weight: 600;
        color: #0f2744;
    }
    .si-summary-hidden {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip: rect(0 0 0 0);
    }
    .group-discount-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 0.65rem;
        align-items: end;
        margin-bottom: 0.75rem;
        padding: 0.65rem 0.85rem;
        background: #fff;
        border: 1px solid var(--si-border);
        border-radius: 12px;
        box-shadow: var(--si-card-shadow);
    }
    .group-discount-bar label {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
        font-size: 0.72rem;
        font-weight: 700;
        color: #475569;
    }
    .group-discount-bar select,
    .group-discount-bar input {
        min-height: 34px;
        min-width: 140px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 0.25rem 0.5rem;
        font-size: 0.85rem;
        background: #fff;
    }
    .text-muted { color: #94a3b8; font-size: 0.75rem; }
    .si-items-card > .si-card-head + .cci-lines-tools,
    .si-items-card > .table-scroll,
    .si-items-card > .cci-add-line,
    .si-items-card > .si-items-tools {
        margin-left: 1rem;
        margin-right: 1rem;
    }
    .si-items-card > .si-card-head {
        margin-bottom: 0.75rem;
    }
    .si-items-card > .table-scroll {
        width: calc(100% - 2rem);
    }
    .si-items-card > .cci-add-line {
        margin-bottom: 0.85rem;
    }
    .si-items-card > .si-card-head .si-items-tools {
        margin: 0;
    }
    @media (max-width: 1280px) {
        .si-odoo-header.si-cards-row,
        .si-cards-row {
            grid-template-columns: minmax(13rem, 0.9fr) minmax(24rem, 2.1fr) !important;
        }
        .si-details-card .si-field-grid,
        .si-field-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
        }
    }
    @media (max-width: 980px) {
        .si-odoo-header.si-cards-row,
        .si-cards-row {
            grid-template-columns: 1fr !important;
            display: grid !important;
        }
        .si-footer-row { grid-template-columns: 1fr; }
        .si-remarks-card { grid-column: auto; }
        .si-details-card .si-field-grid,
        .si-field-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }
    }
    @media (max-width: 900px) {
        .si-footer-row { grid-template-columns: 1fr; }
        .si-details-card .si-field-grid,
        .si-field-grid { grid-template-columns: 1fr !important; }
        .si-page-head { flex-direction: column; }
        .si-head-actions { justify-content: flex-start; }
    }

    /* Notification popups for Save / Discard / Back / Cancel */
    .si-notification {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        min-width: 260px;
        max-width: 360px;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.9rem 1rem;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.15);
        animation: siNotificationIn 0.3s ease-out;
        font-size: 0.9rem;
        color: #1e293b;
    }
    .si-notification-success { border-left: 4px solid #22c55e; }
    .si-notification-warning { border-left: 4px solid #f6e05e; }
    .si-notification-info { border-left: 4px solid #3182ce; }
    .si-notification-icon { font-size: 1.15rem; line-height: 1.2; }
    .si-notification-success .si-notification-icon { color: #22c55e; }
    .si-notification-warning .si-notification-icon { color: #b45309; }
    .si-notification-info .si-notification-icon { color: #3182ce; }
    .si-notification-content { display: flex; flex-direction: column; gap: 0.15rem; }
    .si-notification-content strong { color: #0f172a; }
    .si-notification-content span { color: #475569; }
    @keyframes siNotificationIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }

    /* Warning popup shown when the Back button is clicked */
    .si-warning-backdrop {
        position: fixed;
        inset: 0;
        z-index: 9998;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        background: rgba(15, 23, 42, 0.45);
    }
    .si-warning-backdrop[hidden] { display: none; }
    .si-warning-dialog {
        display: grid;
        grid-template-columns: auto 1fr;
        gap: 0.35rem 0.85rem;
        width: min(26rem, 100%);
        background: #fff;
        border-top: 4px solid #f6ad55;
        border-radius: 10px;
        padding: 1.1rem 1.15rem;
        box-shadow: 0 18px 40px rgba(15, 23, 42, 0.25);
        animation: siNotificationIn 0.2s ease-out;
    }
    .si-warning-icon {
        grid-row: 1;
        font-size: 1.35rem;
        line-height: 1.2;
        color: #b45309;
    }
    .si-warning-body strong { display: block; color: #0f172a; font-size: 1rem; }
    .si-warning-body p { margin: 0.3rem 0 0; color: #475569; font-size: 0.9rem; }
    .si-warning-actions {
        grid-column: 1 / -1;
        display: flex;
        justify-content: flex-end;
        gap: 0.5rem;
        margin-top: 0.85rem;
    }

    /* Paid invoices open in read-only mode */
    .si-readonly-note {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        margin-bottom: 0.75rem;
        padding: 0.7rem 0.9rem;
        border: 1px solid #fde68a;
        border-left: 4px solid #f59e0b;
        border-radius: 8px;
        background: #fffbeb;
        color: #78350f;
        font-size: 0.9rem;
    }
    .si-readonly-note i { color: #b45309; }
    .invoice-form-page.is-readonly .invoice-form input,
    .invoice-form-page.is-readonly .invoice-form select,
    .invoice-form-page.is-readonly .invoice-form textarea {
        background: #f1f5f9;
        color: #475569;
        cursor: not-allowed;
    }
    .invoice-form-page.is-readonly .invoice-form .cci-add-line,
    .invoice-form-page.is-readonly .invoice-form .js-remove-line {
        display: none;
    }
</style>
@endpush

@section('content')
@php
    $invoiceState = strtolower((string) ($invoice->state ?? 'draft'));
    // Open Search wizard previews are always read-only.
    $isWizardReadonly = request()->boolean('readonly');
    $isReadOnly = $invoiceState === 'paid' || $isWizardReadonly;
    // Opened from Open Search inside the wizard overlay: no page-navigation actions.
    $isWizard = request()->boolean('wizard');
    $invoiceDateValue = old('invoice_date', optional($invoice->invoice_date)->toDateString() ?? now()->toDateString());
    $deliveryDateValue = old('delivery_date', optional($invoice->delivery_date)->toDateString() ?? now()->toDateString());
    $selectedSupplierId = old('pharmacy_supplier_id', $invoice->pharmacy_supplier_id);
    $selectedSupplier = $suppliers->firstWhere('id', (int) $selectedSupplierId);
    $addressValue = old('address', $invoice->address ?: ($selectedSupplier->address ?? ''));
@endphp
<div class="list-page invoice-page invoice-form-page {{ $isReadOnly ? 'is-readonly' : '' }}">
    @if ($isReadOnly)
        <div class="si-readonly-note">
            <i class="fa fa-lock" aria-hidden="true"></i>
            <span>{{ $isWizardReadonly && $invoiceState !== 'paid' ? 'This invoice is shown for reference only.' : 'This invoice is paid and can no longer be edited.' }}</span>
        </div>
    @endif
    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash flash-error">
            <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="post" action="{{ $invoice->exists ? route('supplier-invoices.update', $invoice) : route('supplier-invoices.store') }}" id="invoice-form" class="invoice-form" data-is-new="{{ ($isNewInvoice ?? false) ? '1' : '0' }}" data-is-unsaved="{{ $invoice->exists && $invoice->saved_at === null ? '1' : '0' }}" data-readonly="{{ $isReadOnly ? '1' : '0' }}">
        @csrf
        @if ($invoice->exists) @method('PUT') @endif
        @if ($isWizard)
            <input type="hidden" name="wizard" value="1">
        @endif
        {{-- Set by the New button prompt so the save continues to the next bill. --}}
        <input type="hidden" name="nav_after_save" id="si-nav-after-save" value="">

        <div class="list-panel form-panel cash-credit-invoice">
            <div class="si-page-head">
                <div class="si-page-title-wrap">
                    <div>
                        <h1 class="si-page-title">Supplier Invoice</h1>
                        <p class="si-page-subtitle">Create and manage supplier invoices easily</p>
                        <div class="si-page-meta">
                            <div class="cci-status">
                                <span class="cci-status-pill {{ $invoiceState === 'draft' ? 'is-active' : '' }}">Draft</span>
                                <span class="cci-status-pill {{ in_array($invoiceState, ['posted', 'paid'], true) ? 'is-active' : '' }}">Paid</span>
                                <span class="cci-status-pill {{ $invoiceState === 'cancelled' ? 'is-active' : '' }}">Cancelled</span>
                            </div>
                            <span class="si-chip cci-chip si-invoice-number-chip" title="Invoice number">{{ $invoice->exists ? $invoice->displayNumber() : 'NEW' }}</span>
                        </div>
                    </div>
                </div>
                <div class="si-head-actions cci-actions">
                    @if (! $isWizard)
                        <a class="si-btn si-btn-primary" href="{{ route('supplier-invoices.create') }}" id="btn-new-invoice">
                            <i class="fa fa-plus" aria-hidden="true"></i> New
                        </a>
                        @if ($invoice->exists && in_array($invoiceState, ['draft', 'posted'], true))
                            <button type="button" name="open_pay" value="1" class="si-btn si-btn-primary" id="btn-pay-invoice" title="Open payment password, then print after pay">Pay</button>
                            <button form="cancel-form" class="si-btn si-btn-danger" type="submit">Cancel Invoice</button>
                        @endif
                    @endif
                    @if ($invoice->exists)
                        <a class="si-btn si-btn-outline" id="btn-print-invoice" href="{{ route('supplier-invoices.print', $invoice) }}" data-print-overlay="1">Print Invoice (F10)</a>
                    @endif
                    <a class="si-btn si-btn-ghost" href="{{ route('supplier-invoices.index') }}">Back</a>
                    @if ($invoice->exists && $invoiceState === 'draft' && (($invoice->saved_at === null) || ($isNewInvoice ?? false)))
                        <button id="btn-discard-invoice" form="discard-form" class="si-btn si-btn-ghost" type="submit" style="display:none">Discard</button>
                    @endif
                    @if ($invoice->exists && $invoiceState === 'draft' && !($isNewInvoice ?? false))
                        <button id="btn-discard-changes" type="button" class="si-btn si-btn-ghost" style="display:none">Discard changes</button>
                    @endif
                    @if (! $isReadOnly)
                        <button class="si-btn si-btn-primary" type="submit" id="btn-save-invoice" @if ($invoice->exists) style="display:none" @endif>
                            <i class="fa fa-check" aria-hidden="true"></i> Save &amp; Continue (F12)
                            <i class="fa fa-arrow-right" aria-hidden="true"></i>
                        </button>
                    @endif
                </div>
            </div>

            <div class="si-odoo-header si-cards-row">
                <section class="si-card si-odoo-col si-supplier-card">
                    <div class="si-card-head">
                        <h2 class="si-card-title"><i class="fa fa-user" aria-hidden="true"></i> Supplier Information</h2>
                    </div>
                    <div class="si-card-body">
                        <div class="si-odoo-field si-field">
                            <label for="invoice-supplier-search">Supplier *</label>
                            <div class="si-input-icon has-right-icon">
                                <div class="invoice-master-combobox" data-create-url="{{ route('masters.suppliers.quick-store') }}">
                                    <select name="pharmacy_supplier_id" id="invoice-supplier" class="js-invoice-supplier invoice-master-select-sr" required tabindex="-1" aria-hidden="true">
                                        <option value="">—</option>
                                        @foreach ($suppliers as $s)
                                            <option
                                                value="{{ $s->id }}"
                                                data-address="{{ $s->address }}"
                                                @selected($selectedSupplierId == $s->id)
                                            >{{ $s->name }}</option>
                                        @endforeach
                                    </select>
                                    <input
                                        type="text"
                                        id="invoice-supplier-search"
                                        class="js-master-combobox-search"
                                        value="{{ $selectedSupplier?->name ?? '' }}"
                                        placeholder="Search Supplier..."
                                        autocomplete="off"
                                        @if (! session('open_pay') && ! $errors->has('staff_password')) autofocus @endif
                                        aria-autocomplete="list"
                                        aria-expanded="false"
                                    >
                                    <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
                                </div>
                            </div>
                        </div>
                        <div class="si-odoo-field si-field si-odoo-address">
                            <label for="invoice-address">Address</label>
                            <div class="si-input-icon si-input-icon-area">
                                <i class="fa fa-map-marker si-icon-left" aria-hidden="true"></i>
                                <textarea id="invoice-address" name="address" rows="4" placeholder="Supplier address will appear here...">{{ $addressValue }}</textarea>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="si-card si-odoo-col si-details-card">
                    <div class="si-card-head">
                        <h2 class="si-card-title"><i class="fa fa-file-text-o" aria-hidden="true"></i> Invoice Details</h2>
                    </div>
                    <div class="si-card-body">
                        <div class="si-field-grid">
                            <div class="si-odoo-field si-field">
                                <label for="supplier-invoice-no">Invoice No *</label>
                                <input id="supplier-invoice-no" class="si-id-field" name="supplier_invoice_no" value="{{ old('supplier_invoice_no', $invoice->supplier_invoice_no) }}" placeholder="Supplier bill no" required>
                            </div>
                            <div class="si-odoo-field si-field">
                                <label for="invoice-date">Invoice Date</label>
                                <span class="si-summary-hidden">Inv Date</span>
                                <input id="invoice-date" type="date" name="invoice_date" value="{{ $invoiceDateValue }}">
                            </div>
                            <div class="si-odoo-field si-field">
                                <label for="delivery-date">Due / Delivery Date</label>
                                <input id="delivery-date" type="date" name="delivery_date" value="{{ $deliveryDateValue }}">
                            </div>
                            <div class="si-odoo-field si-field">
                                <label for="po-number">Reference / PO</label>
                                <span class="si-summary-hidden">PO Number</span>
                                @php
                                    $selectedPo = old('po_number', $invoice->po_number);
                                    $purchaseOrders = $purchaseOrders ?? collect();
                                @endphp
                                <div class="invoice-customer-combobox" id="po-number-combobox">
                                    <input
                                        type="text"
                                        id="po-number"
                                        name="po_number"
                                        class="invoice-customer-search"
                                        value="{{ $selectedPo }}"
                                        placeholder="Click to list or type PO number…"
                                        autocomplete="off"
                                        aria-autocomplete="list"
                                        aria-controls="po-number-suggestions"
                                        aria-expanded="false"
                                        title="Pick a purchase order from the list or type a reference"
                                    >
                                    <ul
                                        id="po-number-suggestions"
                                        class="invoice-customer-suggestions"
                                        role="listbox"
                                        hidden
                                    ></ul>
                                </div>
                            </div>
                            <div class="si-odoo-field si-field">
                                <label for="invoice-amount">Inv Amount</label>
                                <input id="invoice-amount" type="number" step="0.01" name="invoice_amount" value="{{ number_format((float) old('invoice_amount', $invoice->invoice_amount ?? $invoice->total ?? 0), 2, '.', '') }}" readonly>
                            </div>
                            <div class="si-odoo-field si-field">
                                <label for="invoice-quantity-total">Total Qty *</label>
                                <input id="invoice-quantity-total" type="number" step="0.01" name="invoice_quantity_total" value="0.00" readonly>
                            </div>
                            <div class="si-odoo-field si-field">
                                <label for="previous-invoice">Previous Inv</label>
                                @php
                                    $selectedPrevious = old('previous_invoice', $invoice->previous_invoice);
                                    $previousInvoices = $previousInvoices ?? collect();
                                @endphp
                                <select id="previous-invoice" name="previous_invoice" title="Earlier bills for this supplier (with lines). Use Open Search to find other suppliers’ bills.">
                                    @php
                                        $hasSupplierForPrevious = (int) old('pharmacy_supplier_id', $invoice->pharmacy_supplier_id ?: 0) > 0;
                                        $previousInvoiceOptions = $previousInvoices ?? collect();
                                    @endphp
                                    @if (! $hasSupplierForPrevious)
                                        <option value="">— Select a supplier first —</option>
                                    @elseif ($previousInvoiceOptions->isEmpty())
                                        <option value="">— No earlier bills for this supplier —</option>
                                    @else
                                        <option value="">— Select previous bill —</option>
                                        @foreach ($previousInvoiceOptions as $prev)
                                            <option
                                                value="{{ $prev->displayNumber() }}"
                                                data-id="{{ $prev->id }}"
                                                @selected($selectedPrevious == $prev->displayNumber() || (string) $selectedPrevious === (string) $prev->id)
                                            >{{ $prev->displayNumber() }} · {{ optional($prev->invoice_date)->format('d/m/Y') ?: '—' }} · ₹{{ number_format((float) $prev->total, 2) }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="si-odoo-side-actions">
                        <button type="button" class="si-btn si-btn-primary" id="load-invoice-line">Load Invoice Line</button>
                        @if ($invoice->exists && $invoiceState === 'draft')
                            <button type="button" class="si-btn si-btn-primary" id="toggle-group-discount">Group Discount</button>
                        @endif
                    </div>
                </section>
            </div>

            @if ($invoice->exists && $invoiceState === 'draft')
                <div id="group-discount-panel" class="group-discount-bar" style="display:none">
                    <label>Group
                        <select name="group_id" form="group-discount-form" required>
                            @foreach ($groups as $g)
                                <option value="{{ $g->id }}">{{ $g->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Discount %
                        <input type="number" step="0.01" name="discount_percent" form="group-discount-form" value="5" required>
                    </label>
                    <button type="submit" form="group-discount-form" class="si-btn si-btn-outline">Apply Group Discount</button>
                </div>
            @endif

            <section class="si-card si-items-card">
                <div class="si-card-head">
                    <h2 class="si-card-title"><i class="fa fa-cube" aria-hidden="true"></i> Items</h2>
                    <div class="si-items-tools cci-lines-toolbar"></div>
                </div>
                <div class="cci-lines-tools" hidden><strong>Invoice Lines</strong></div>

                <div class="table-scroll ci-grid-scroll">
                    <table class="pro-table invoice-lines-table" id="invoice-lines-table">
                        <thead>
                        <tr>
                            <th style="width:15%">Product *</th>
                            <th style="width:9%">Potency *</th>
                            <th style="width:11%">Company *</th>
                            <th style="width:5.5%">Batch</th>
                            <th style="width:8%">Pack *</th>
                            <th style="width:8%">Group *</th>
                            <th style="width:5%">HSN</th>
                            <th style="width:5%">Mfd</th>
                            <th style="width:6%">Exp</th>
                            <th class="num" style="width:4.5%">Mrp *</th>
                            <th class="num" style="width:4%">Ord</th>
                            <th class="num" style="width:4%">Rec *</th>
                            <th class="num" style="width:4%">Free</th>
                            <th class="num" style="width:4%">Dis%</th>
                            <th class="num" style="width:5%">U Price</th>
                            <th class="num" style="width:4%">Tax</th>
                            <th class="num" style="width:5%">Total</th>
                            <th style="width:7%">Rack</th>
                            <th class="qr-col">QR</th>
                            <th class="actions-col"></th>
                        </tr>
                        </thead>
                        <tbody id="invoice-lines-body">
                        @php
                            $existing = $invoice->lines ?? collect();
                            $oldLines = old('lines');
                            if (is_array($oldLines) && $oldLines !== []) {
                                $existing = collect($oldLines)->values()->map(function ($row) {
                                    $row = is_array($row) ? $row : [];

                                    return (object) array_merge([
                                        'id' => null,
                                        'line_uid' => null,
                                        'medicine_id' => null,
                                        'potency_id' => null,
                                        'company_id' => null,
                                        'packing_id' => null,
                                        'group_id' => null,
                                        'rack_id' => null,
                                        'batch' => null,
                                        'mfd' => null,
                                        'exp' => null,
                                        'mrp' => null,
                                        'ordered_qty' => 0,
                                        'received_qty' => null,
                                        'qty' => null,
                                        'free_qty' => 0,
                                        'discount_percent' => 0,
                                        'u_price' => null,
                                        'tax_percent' => null,
                                        'grand_total' => null,
                                        'hsn' => null,
                                    ], $row);
                                });
                            }
                        @endphp
                        @for ($i = 0; $i < max(5, $existing->count()); $i++)
                            @php $line = $existing[$i] ?? null; @endphp
                            @include('pharmacy.supplier-invoices.partials.line-row', ['i' => $i, 'line' => $line, 'invoice' => $invoice])
                        @endfor
                        </tbody>
                    </table>
                </div>
                @if (! $isReadOnly)
                    <button type="button" class="cci-add-line" id="add-invoice-line"><i class="fa fa-plus" aria-hidden="true"></i> Add a line</button>
                @endif
            </section>

            <div class="si-footer-row">
                <section class="si-card si-bill-options si-footer-left">
                    <div class="si-card-head">
                        <h2 class="si-card-title"><i class="fa fa-cog" aria-hidden="true"></i> Bill Options</h2>
                    </div>
                    <div class="si-card-body si-footer-card-body">
                        <table class="cci-summary-table">
                            <tr>
                                <td class="cci-summary-label">Bill Discount</td>
                                <td><input type="number" step="0.01" id="bill-discount" name="bill_discount" value="{{ number_format((float) old('bill_discount', $invoice->bill_discount ?? 0), 2, '.', '') }}"></td>
                            </tr>
                            <tr>
                                <td class="cci-summary-label">Validated By</td>
                                <td><input name="validated_by" value="{{ old('validated_by', $invoice->validated_by) }}"></td>
                            </tr>
                        </table>
                        <div class="si-footer-actions">
                            @if (! $isWizard)
                            <a
                                class="si-btn si-btn-primary"
                                id="si-open-search-link"
                                href="{{ route('supplier-invoices.open-search', array_filter([
                                    'pharmacy_supplier_id' => $selectedSupplierId,
                                    'date_from' => optional($invoice->invoice_date)->toDateString() ?? now()->toDateString(),
                                    'date_to' => optional($invoice->invoice_date)->toDateString() ?? now()->toDateString(),
                                    'from' => $invoice->id,
                                ])) }}"
                            >Open Search</a>
                            @endif
                        </div>
                    </div>
                </section>

                <section class="si-card si-grand-card">
                    <div class="si-card-head">
                        <h2 class="si-card-title"><i class="fa fa-calculator" aria-hidden="true"></i> Totals</h2>
                    </div>
                    <div class="si-card-body si-footer-card-body">
                        <table class="si-grand-rows cci-summary-table">
                            <tr>
                                <td class="cci-summary-label">Subtotal</td>
                                <td class="num"><input type="number" step="0.01" id="summary-subtotal" value="{{ number_format((float) ($invoice->subtotal ?? 0), 2, '.', '') }}" readonly></td>
                            </tr>
                            <tr>
                                <td class="cci-summary-label">Discount Total</td>
                                <td class="num"><input type="number" step="0.01" id="summary-discount-total" value="{{ number_format((float) ($invoice->discount_total ?? 0), 2, '.', '') }}" readonly></td>
                            </tr>
                            <tr>
                                <td class="cci-summary-label">Tax</td>
                                <td class="num"><input type="number" step="0.01" id="summary-tax" value="{{ number_format((float) ($invoice->tax ?? 0), 2, '.', '') }}" readonly></td>
                            </tr>
                            <tr>
                                <td class="cci-summary-label">Total</td>
                                <td class="num"><input type="number" step="0.01" id="summary-total" value="{{ number_format((float) ($invoice->total ?? 0), 2, '.', '') }}" readonly></td>
                            </tr>
                            <tr>
                                <td class="cci-summary-label">Balance</td>
                                <td class="num"><input type="number" step="0.01" id="summary-balance" value="{{ number_format((float) ($invoice->balance ?? $invoice->total ?? 0), 2, '.', '') }}" readonly></td>
                            </tr>
                        </table>
                        <div class="si-grand-top">
                            <div class="si-grand-copy">
                                <div class="si-grand-label"><i class="fa fa-calculator" aria-hidden="true"></i> Grand Total</div>
                                <div class="si-grand-value">₹ <span id="si-grand-total-display">{{ number_format((float) ($invoice->total ?? 0), 2, '.', '') }}</span></div>
                            </div>
                            <img class="si-grand-art" src="{{ asset('images/supplier-invoice/mortar.svg') }}" alt="">
                        </div>
                    </div>
                </section>

                <section class="si-card si-remarks-card">
                    <div class="si-card-head">
                        <h2 class="si-card-title"><i class="fa fa-commenting-o" aria-hidden="true"></i> Remarks</h2>
                    </div>
                    <div class="si-card-body si-footer-card-body">
                        <div class="si-remarks-field">
                            <label for="invoice-remarks" class="si-summary-hidden">Remarks</label>
                            <textarea
                                id="invoice-remarks"
                                name="remarks"
                                rows="3"
                                maxlength="500"
                                placeholder="Enter remarks (optional)..."
                            >{{ old('remarks', $invoice->remarks) }}</textarea>
                            <div class="si-remarks-count"><span id="si-remarks-count">0</span>/500</div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </form>

    <div class="si-warning-backdrop" id="si-back-warning" hidden>
        <div class="si-warning-dialog" role="alertdialog" aria-modal="true" aria-labelledby="si-back-warning-title" aria-describedby="si-back-warning-text">
            <div class="si-warning-icon" aria-hidden="true"><i class="fa fa-exclamation-triangle"></i></div>
            <div class="si-warning-body">
                <strong id="si-back-warning-title">Leave this page?</strong>
                <p id="si-back-warning-text">You have unsaved changes. Going back now will discard them.</p>
            </div>
            <div class="si-warning-actions">
                <button type="button" class="si-btn si-btn-ghost" id="si-back-warning-stay">Stay on page</button>
                <a class="si-btn si-btn-danger" href="{{ route('supplier-invoices.index') }}" id="si-back-warning-leave">Leave</a>
            </div>
        </div>
    </div>

    <div class="si-warning-backdrop" id="si-new-warning" hidden>
        <div class="si-warning-dialog" role="alertdialog" aria-modal="true" aria-labelledby="si-new-warning-title" aria-describedby="si-new-warning-text">
            <div class="si-warning-icon" aria-hidden="true"><i class="fa fa-exclamation-triangle"></i></div>
            <div class="si-warning-body">
                <strong id="si-new-warning-title">Save this invoice?</strong>
                <p id="si-new-warning-text">Do you want to save this invoice before starting a new bill?</p>
            </div>
            <div class="si-warning-actions">
                <button type="button" class="si-btn si-btn-ghost" id="si-new-warning-cancel">Cancel</button>
                <button type="button" class="si-btn si-btn-danger" id="si-new-warning-discard" hidden>Don't save</button>
                <button type="button" class="si-btn si-btn-primary" id="si-new-warning-save">Save &amp; New</button>
            </div>
        </div>
    </div>

    @if ($invoice->exists && in_array($invoiceState, ['draft', 'posted'], true))
        <form id="cancel-form" method="post" action="{{ route('supplier-invoices.cancel', $invoice) }}" style="display:none">@csrf</form>
        @include('pharmacy.supplier-invoices.partials.pay-modal', ['invoice' => $invoice])
    @endif
    @if ($invoice->exists && $invoiceState === 'draft')
        <form
            id="discard-form"
            method="post"
            action="{{ route('supplier-invoices.discard', $invoice) }}"
            style="display:none"
        >@csrf</form>
        <form id="group-discount-form" method="post" action="{{ route('supplier-invoices.group-discount', $invoice) }}" style="display:none">@csrf</form>
    @endif

    @if ($invoice->exists)
        @php
            // html=1 so Cancel / afterprint can close the print overlay; the paid bill stays open.
            $printAfterPayPath = session('print_after_pay_id')
                ? rtrim((string) parse_url(
                    route('supplier-invoices.print', (int) session('print_after_pay_id')),
                    PHP_URL_PATH
                ), '/').'?html=1'
                : null;
            $currentPrintPath = rtrim((string) parse_url(
                route('supplier-invoices.print', $invoice),
                PHP_URL_PATH
            ), '/').'?html=1';
        @endphp
        <div
            id="pay-print-overlay"
            @if (! $printAfterPayPath) hidden aria-hidden="true" @else aria-hidden="false" @endif
            data-current-print-path="{{ $currentPrintPath }}"
            data-auto-print-path="{{ $printAfterPayPath ?? '' }}"
            style="position:fixed;inset:0;z-index:100000;background:#fff;flex-direction:column;{{ $printAfterPayPath ? 'display:flex;' : 'display:none;' }}"
            aria-label="Print invoice"
        >
            <div style="flex:0 0 auto;display:flex;justify-content:flex-end;gap:0.5rem;padding:0.5rem 0.75rem;background:#0f172a;">
                <button type="button" id="pay-print-overlay-print" class="btn-primary" style="margin:0;">
                    Print
                </button>
                <button type="button" id="pay-print-overlay-close" class="btn-primary" style="margin:0;">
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
            id="si-hidden-print-frame"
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
            var frameAfterPrintBound = false;
            var directPrintFrame = document.getElementById('si-hidden-print-frame');
            var directPrintActive = false;
            var directPrintBusy = false;
            var directPrintLoaded = false;
            var directPrintWatch = null;
            var directPrintBlurred = false;
            var directPrintBlurHandler = null;
            var focusProductOnClose = @json((bool) session('print_after_pay_id'));

            window.addEventListener('afterprint', function () {
                if (directPrintActive) {
                    finishDirectSupplierPrint();
                }
            });

            function withHtmlPrintParam(path) {
                if (!path || path === 'about:blank') {
                    return path;
                }
                if (String(path).indexOf('html=1') !== -1) {
                    return path;
                }
                return String(path) + (String(path).indexOf('?') === -1 ? '?' : '&') + 'html=1';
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
                if (!frame || !frame.contentWindow || frameAfterPrintBound) {
                    return;
                }
                try {
                    // After printing, close the overlay and stay on this invoice.
                    // Ignore late events (e.g. the blank page printed by a closing frame).
                    frame.contentWindow.addEventListener('afterprint', function () {
                        if (!overlay || overlay.hidden) {
                            return;
                        }
                        closePayPrintOverlay();
                    });
                    frameAfterPrintBound = true;
                } catch (err) {}
            }

            function triggerFramePrint() {
                if (!frame || !overlay || overlay.hidden) {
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
                    if (!printPending || !overlay || overlay.hidden) {
                        return;
                    }
                    printPending = false;
                    triggerFramePrint();
                }, 350);
            }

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
                    // Drop the auto-print onload first: blanking the frame would
                    // otherwise schedule another (blank) print the user cannot close.
                    frame.onload = null;
                    frameAfterPrintBound = false;
                    frame.src = 'about:blank';
                }
                if (focusProductOnClose && typeof window.pharmacyFocusProductField === 'function') {
                    window.setTimeout(window.pharmacyFocusProductField, 0);
                }
            }

            function openPharmacyPrintOverlay(path, options) {
                options = options || {};
                if (!overlay || !frame || !path) {
                    return false;
                }
                path = withHtmlPrintParam(path);
                var autoPrint = options.autoPrint !== false;
                overlay.hidden = false;
                overlay.setAttribute('aria-hidden', 'false');
                overlay.style.display = 'flex';
                printPending = autoPrint;
                frameAfterPrintBound = false;

                frame.onload = function () {
                    bindFrameAfterPrint();
                    if (autoPrint) {
                        scheduleFramePrint();
                    }
                };

                if (frame.getAttribute('src') === path) {
                    bindFrameAfterPrint();
                    if (autoPrint) {
                        scheduleFramePrint();
                    }
                    return true;
                }
                frame.src = path;
                return true;
            }

            function persistSupplierInvoiceFormForPrint() {
                var invoiceForm = document.getElementById('invoice-form');
                if (!invoiceForm) {
                    return Promise.resolve(false);
                }
                if (invoiceForm.getAttribute('data-readonly') === '1') {
                    // Paid supplier bill: nothing to save, print the saved invoice.
                    return Promise.resolve(true);
                }
                var fd = new FormData(invoiceForm);
                fd.delete('open_print');
                fd.delete('open_pay');
                fd.delete('nav_after_save');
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

            function currentSupplierInvoicePrintPath() {
                var printBtn = document.getElementById('btn-print-invoice');
                var path = printBtn && printBtn.getAttribute('href')
                    ? printPathFromHref(printBtn.getAttribute('href'))
                    : '';
                if (!path && overlay) {
                    path = overlay.getAttribute('data-current-print-path') || '';
                }
                return path ? withHtmlPrintParam(path) : '';
            }

            function finishDirectSupplierPrint() {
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

            function watchDirectSupplierPrintClose() {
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
                                finishDirectSupplierPrint();
                            }
                        }, 200);
                    }
                }, 300);
            }

            function openHiddenSupplierPrint(path) {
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
                        frameWindow.addEventListener('afterprint', finishDirectSupplierPrint);
                    } catch (err) {}
                    watchDirectSupplierPrintClose();
                    try {
                        frameWindow.focus();
                        frameWindow.print();
                    } catch (err) {
                        finishDirectSupplierPrint();
                    }
                };
                directPrintFrame.src = path + separator + '_si_print=' + Date.now();
            }

            function printCurrentSupplierInvoiceDirect() {
                if (directPrintBusy) {
                    return;
                }
                var path = currentSupplierInvoicePrintPath();
                if (!path) {
                    return;
                }
                directPrintBusy = true;
                persistSupplierInvoiceFormForPrint().then(function (saved) {
                    if (!saved) {
                        directPrintBusy = false;
                        return;
                    }
                    openHiddenSupplierPrint(path);
                }).catch(function () {
                    directPrintBusy = false;
                });
            }

            window.closePharmacyPrintOverlay = closePayPrintOverlay;
            window.openPharmacyPrintOverlay = openPharmacyPrintOverlay;
            window.pharmacyPrintCurrentSupplierInvoice = printCurrentSupplierInvoiceDirect;

            var closeBtn = document.getElementById('pay-print-overlay-close');
            if (closeBtn) {
                closeBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    closePayPrintOverlay();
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
                    printCurrentSupplierInvoiceDirect();
                });
            }

            window.addEventListener('message', function (event) {
                var data = event.data || {};
                if (data.type === 'pharmacy-print-done') {
                    closePayPrintOverlay();
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && overlay && !overlay.hidden) {
                    closePayPrintOverlay();
                }
            });

            // After successful Pay only (server flash / print_paid). Never open print from a
            // client stash left behind by Enter on a failed staff-password attempt.
            var autoPath = overlay ? String(overlay.getAttribute('data-auto-print-path') || '') : '';
            try {
                sessionStorage.removeItem('si_print_after_pay_id');
            } catch (err) {}
            if (autoPath) {
                openPharmacyPrintOverlay(autoPath, { autoPrint: true });
            }
        })();
        </script>
    @endif

</div>

@php
    $lineRowTemplateHtml = view('pharmacy.supplier-invoices.partials.line-row', [
        'i' => '__I__',
        'line' => null,
        'invoice' => $invoice,
        'medicines' => $medicines,
        'potencies' => $potencies,
        'companies' => $companies,
        'packings' => $packings,
        'groups' => $groups,
        'racks' => $racks,
    ])->render();
@endphp
<template id="invoice-line-row-tpl">{!! $lineRowTemplateHtml !!}</template>
@endsection

@push('scripts')
<script src="{{ asset('js/pharmacy/invoice-master-combobox.js') }}?v={{ @filemtime(public_path('js/pharmacy/invoice-master-combobox.js')) ?: time() }}"></script>
<script>
(function () {
    var form = document.getElementById('invoice-form');
    // Paid invoices are read-only: lock every control so nothing can be changed.
    if (form && form.getAttribute('data-readonly') === '1') {
        form.querySelectorAll('input, select, textarea, button').forEach(function (el) {
            el.disabled = true;
        });
        form.classList.add('is-locked');
    }
    var groupProductLinks = @json($groupProductLinks ?? []);
    var groupPotencyLinks = @json($groupPotencyLinks ?? []);
    var groupHsns = @json($groupHsns ?? []);
    var groupTaxes = @json($groupTaxes ?? []);
    if (!form) {
        return;
    }

    var supplierField = document.getElementById('invoice-supplier');
    var supplierSearchField = document.getElementById('invoice-supplier-search');
    var addressField = document.getElementById('invoice-address');
    var previousInvoiceField = document.getElementById('previous-invoice');
    var poNumberField = document.getElementById('po-number');
    var poNumberSuggestions = document.getElementById('po-number-suggestions');
    var previousOptionsUrl = @json(route('supplier-invoices.previous-options'));
    var purchaseOrderOptionsUrl = @json(route('purchase-orders.options'));
    var purchaseOrderCopyLinesUrlTpl = @json(route('purchase-orders.copy-lines', ['purchase_order' => '__ID__']));
    var copyLinesUrlTpl = @json(route('supplier-invoices.copy-lines', ['supplier_invoice' => '__ID__']));
    var currentInvoiceId = @json($invoice->id);
    var poOrderMeta = {};
    var poOrderList = [];
    var poActiveIndex = -1;
    @foreach (($purchaseOrders ?? collect()) as $po)
        poOrderMeta[@json($po->name)] = {
            id: @json($po->id),
            pharmacy_supplier_id: @json($po->pharmacy_supplier_id),
            label: @json(collect([$po->name, $po->state ? ucfirst((string) $po->state) : null, $po->supplier?->name])->filter()->implode(' · '))
        };
        poOrderList.push({
            id: @json($po->id),
            name: @json($po->name),
            pharmacy_supplier_id: @json($po->pharmacy_supplier_id),
            label: @json(collect([$po->name, $po->state ? ucfirst((string) $po->state) : null, $po->supplier?->name])->filter()->implode(' · '))
        });
    @endforeach

    function selectedPreviousInvoiceId() {
        if (!previousInvoiceField) {
            return null;
        }
        var option = previousInvoiceField.options[previousInvoiceField.selectedIndex];
        if (!option || !option.value) {
            return null;
        }
        return option.getAttribute('data-id');
    }

    function refreshPreviousInvoices(preserveValue) {
        if (!previousInvoiceField || !supplierField) {
            return;
        }
        var supplierId = supplierField.value;
        previousInvoiceField.innerHTML = supplierId
            ? '<option value="">— Loading previous bills… —</option>'
            : '<option value="">— Select a supplier first —</option>';
        if (!supplierId) {
            return;
        }
        var url = previousOptionsUrl
            + '?pharmacy_supplier_id=' + encodeURIComponent(supplierId)
            + '&exclude_id=' + encodeURIComponent(currentInvoiceId || '');
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                var invoices = data.invoices || [];
                var keep = preserveValue || '';
                previousInvoiceField.innerHTML = '';
                var placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = invoices.length
                    ? '— Select previous bill —'
                    : '— No earlier bills for this supplier —';
                previousInvoiceField.appendChild(placeholder);
                invoices.forEach(function (inv) {
                    var opt = document.createElement('option');
                    opt.value = inv.number;
                    opt.setAttribute('data-id', String(inv.id));
                    opt.textContent = inv.label;
                    if (keep && (keep === inv.number || keep === String(inv.id))) {
                        opt.selected = true;
                    }
                    previousInvoiceField.appendChild(opt);
                });
            })
            .catch(function () {
                previousInvoiceField.innerHTML = '<option value="">— Could not load previous bills —</option>';
            });
    }

    function lookupPurchaseOrderMeta(name) {
        var key = String(name || '').trim();
        if (!key) {
            return null;
        }
        if (poOrderMeta[key]) {
            return poOrderMeta[key];
        }
        var upper = key.toUpperCase();
        var found = null;
        Object.keys(poOrderMeta).some(function (metaKey) {
            if (String(metaKey).toUpperCase() === upper) {
                found = poOrderMeta[metaKey];
                return true;
            }
            return false;
        });
        return found;
    }

    function clearPoSuggestionPlacement() {
        if (!poNumberSuggestions) {
            return;
        }
        poNumberSuggestions.classList.remove('is-fixed-placement');
        poNumberSuggestions.style.top = '';
        poNumberSuggestions.style.left = '';
        poNumberSuggestions.style.width = '';
        poNumberSuggestions.style.maxHeight = '';
        poNumberSuggestions.style.right = '';
    }

    function placePoSuggestions() {
        if (!poNumberSuggestions || !poNumberField || poNumberSuggestions.hidden) {
            return;
        }
        var rect = poNumberField.getBoundingClientRect();
        var viewportPad = 8;
        var spaceBelow = window.innerHeight - rect.bottom - viewportPad;
        var spaceAbove = rect.top - viewportPad;
        var preferred = Math.min(280, Math.max(140, spaceBelow > 120 ? spaceBelow : spaceAbove));
        var openUp = spaceBelow < 140 && spaceAbove > spaceBelow;
        var top = openUp
            ? Math.max(viewportPad, rect.top - preferred - 2)
            : Math.min(window.innerHeight - preferred - viewportPad, rect.bottom + 2);
        var width = Math.max(rect.width, 220);
        var left = Math.min(
            Math.max(viewportPad, rect.left),
            Math.max(viewportPad, window.innerWidth - width - viewportPad)
        );
        poNumberSuggestions.classList.add('is-fixed-placement');
        poNumberSuggestions.style.top = Math.round(top) + 'px';
        poNumberSuggestions.style.left = Math.round(left) + 'px';
        poNumberSuggestions.style.width = Math.round(width) + 'px';
        poNumberSuggestions.style.maxHeight = Math.round(preferred) + 'px';
        poNumberSuggestions.style.right = 'auto';
    }

    function hidePoSuggestions() {
        if (!poNumberSuggestions || !poNumberField) {
            return;
        }
        clearPoSuggestionPlacement();
        poNumberSuggestions.hidden = true;
        poNumberSuggestions.innerHTML = '';
        poActiveIndex = -1;
        poNumberField.setAttribute('aria-expanded', 'false');
    }

    function filterPoOrders(query) {
        query = String(query || '').trim().toLowerCase();
        if (!query) {
            return poOrderList.slice(0, 50);
        }
        return poOrderList.filter(function (order) {
            var hay = String(order.label || order.name || '').toLowerCase();
            return hay.indexOf(query) !== -1;
        }).slice(0, 50);
    }

    function renderPoSuggestions(query) {
        if (!poNumberSuggestions || !poNumberField) {
            return;
        }
        var filtered = filterPoOrders(query);
        poNumberSuggestions.innerHTML = '';
        if (!filtered.length) {
            var empty = document.createElement('li');
            empty.className = 'invoice-customer-suggestion';
            empty.setAttribute('role', 'option');
            empty.textContent = String(query || '').trim() ? 'No purchase order found' : 'No purchase orders in list';
            poNumberSuggestions.appendChild(empty);
            poActiveIndex = -1;
        } else {
            filtered.forEach(function (order, index) {
                var li = document.createElement('li');
                li.className = 'invoice-customer-suggestion';
                li.setAttribute('role', 'option');
                li.dataset.index = String(index);
                li.dataset.name = order.name || '';
                li.textContent = order.label || order.name || '';
                poNumberSuggestions.appendChild(li);
            });
            poActiveIndex = 0;
            poNumberSuggestions.querySelectorAll('.invoice-customer-suggestion').forEach(function (el, idx) {
                el.classList.toggle('is-active', idx === poActiveIndex);
            });
        }
        poNumberSuggestions.hidden = false;
        poNumberField.setAttribute('aria-expanded', 'true');
        poNumberSuggestions._filtered = filtered;
        placePoSuggestions();
    }

    function selectPoOrder(order) {
        if (!order || !order.name || !poNumberField) {
            return;
        }
        poNumberField.value = order.name;
        hidePoSuggestions();
        var meta = lookupPurchaseOrderMeta(order.name) || order;
        var poSupplierId = meta.pharmacy_supplier_id ? String(meta.pharmacy_supplier_id) : null;
        if (poSupplierId && supplierField && supplierField.value !== poSupplierId) {
            supplierField.value = poSupplierId;
            if (window.PharmacyInvoiceMasterCombobox) {
                window.PharmacyInvoiceMasterCombobox.syncSearchFromSelect(
                    supplierField.closest('.invoice-master-combobox')
                );
            }
            if (supplierField) {
                applySupplierOptionDetails(supplierField.options[supplierField.selectedIndex]);
            }
            refreshPreviousInvoices('');
        }
        loadPurchaseOrderLines();
    }

    function refreshPurchaseOrders(preserveValue) {
        if (!poNumberField) {
            return;
        }
        var hasPreserve = arguments.length > 0;
        var keep = hasPreserve ? String(preserveValue || '') : String(poNumberField.value || '');
        var url = purchaseOrderOptionsUrl;
        if (supplierField && supplierField.value) {
            url += '?pharmacy_supplier_id=' + encodeURIComponent(supplierField.value);
        }
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                poOrderMeta = {};
                poOrderList = [];
                (data.orders || []).forEach(function (order) {
                    if (!order || !order.name) {
                        return;
                    }
                    poOrderMeta[order.name] = {
                        id: order.id,
                        pharmacy_supplier_id: order.pharmacy_supplier_id || null,
                        label: order.label || order.name
                    };
                    poOrderList.push({
                        id: order.id,
                        name: order.name,
                        pharmacy_supplier_id: order.pharmacy_supplier_id || null,
                        label: order.label || order.name
                    });
                });
                if (hasPreserve) {
                    poNumberField.value = keep;
                }
                if (poNumberField === document.activeElement) {
                    renderPoSuggestions(poNumberField.value);
                }
            })
            .catch(function () { /* ignore */ });
    }

    function selectedPurchaseOrderId() {
        var meta = lookupPurchaseOrderMeta(poNumberField ? poNumberField.value : '');
        return meta && meta.id ? String(meta.id) : null;
    }

    function loadPurchaseOrderLines() {
        var orderId = selectedPurchaseOrderId();
        if (!orderId) {
            window.alert('Select a purchase order from the PO Number list first.');
            return;
        }

        var hasFilled = false;
        form.querySelectorAll('#invoice-lines-body .invoice-line-row').forEach(function (row) {
            if (lineRowHasAnyValue(row)) {
                hasFilled = true;
            }
        });
        if (hasFilled) {
            if (!window.confirm('Replace current lines with lines from the selected purchase order?')) {
                return;
            }
        }

        var url = purchaseOrderCopyLinesUrlTpl.replace('__ID__', encodeURIComponent(orderId));
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (res) {
                if (!res.ok) {
                    throw new Error('Could not load purchase order lines.');
                }
                return res.json();
            })
            .then(function (data) {
                var lines = data.lines || [];
                if (!lines.length) {
                    window.alert('That purchase order has no lines to add.');
                    return;
                }
                if (data.order && data.order.pharmacy_supplier_id && supplierField && !supplierField.value) {
                    supplierField.value = String(data.order.pharmacy_supplier_id);
                    if (window.PharmacyInvoiceMasterCombobox) {
                        window.PharmacyInvoiceMasterCombobox.syncSearchFromSelect(
                            supplierField.closest('.invoice-master-combobox')
                        );
                    }
                    if (supplierField) {
                        applySupplierOptionDetails(supplierField.options[supplierField.selectedIndex]);
                    }
                    refreshPreviousInvoices('');
                    refreshPurchaseOrders(data.order.name || '');
                }
                clearInvoiceLines();
                lines.forEach(function (line) {
                    var row = addLine();
                    fillLineRow(row, line);
                });
                addLine();
                recalcInvoice();
                var firstProduct = form.querySelector('#invoice-lines-body .js-line-medicine');
                if (firstProduct) {
                    focusField(firstProduct);
                }
            })
            .catch(function (err) {
                window.alert(err.message || 'Could not load purchase order lines.');
            });
    }

    if (poNumberField) {
        poNumberField.addEventListener('focus', function () {
            renderPoSuggestions('');
            try { poNumberField.select(); } catch (err) {}
        });
        poNumberField.addEventListener('input', function () {
            renderPoSuggestions(poNumberField.value);
        });
        poNumberField.addEventListener('keydown', function (e) {
            var filtered = (poNumberSuggestions && poNumberSuggestions._filtered) || [];
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (poNumberSuggestions && poNumberSuggestions.hidden) {
                    renderPoSuggestions(poNumberField.value);
                    filtered = poNumberSuggestions._filtered || [];
                }
                if (filtered.length) {
                    poActiveIndex = (poActiveIndex + 1) % filtered.length;
                    poNumberSuggestions.querySelectorAll('.invoice-customer-suggestion').forEach(function (el, idx) {
                        el.classList.toggle('is-active', idx === poActiveIndex);
                    });
                }
                return;
            }
            if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (filtered.length) {
                    poActiveIndex = poActiveIndex <= 0 ? filtered.length - 1 : poActiveIndex - 1;
                    poNumberSuggestions.querySelectorAll('.invoice-customer-suggestion').forEach(function (el, idx) {
                        el.classList.toggle('is-active', idx === poActiveIndex);
                    });
                }
                return;
            }
            if (e.key === 'Escape') {
                hidePoSuggestions();
                return;
            }
            if (e.key === 'Enter' || (e.key === 'Tab' && !e.shiftKey)) {
                e.preventDefault();
                if (poActiveIndex >= 0 && filtered[poActiveIndex]) {
                    selectPoOrder(filtered[poActiveIndex]);
                }
            }
        });
        poNumberField.addEventListener('blur', function () {
            window.setTimeout(hidePoSuggestions, 150);
        });
        if (poNumberSuggestions) {
            poNumberSuggestions.addEventListener('mousedown', function (e) {
                var li = e.target.closest('.invoice-customer-suggestion');
                if (!li || !li.dataset.name) {
                    return;
                }
                e.preventDefault();
                var filtered = poNumberSuggestions._filtered || [];
                var idx = Number(li.dataset.index);
                selectPoOrder(filtered[idx] || { name: li.dataset.name });
            });
        }
        window.addEventListener('resize', placePoSuggestions);
        window.addEventListener('scroll', placePoSuggestions, true);
        refreshPurchaseOrders(@json(old('po_number', $invoice->po_number)));
    }

    if (window.PharmacyInvoiceMasterCombobox) {
        window.PharmacyInvoiceMasterCombobox.bindAll(form);
    }

    // Do not steal focus from the staff-password wizard after Pay / invalid password.
    var skipSupplierAutofocus = !!window.pharmacySupplierPayPasswordPending
        || @json((bool) session('open_pay', false))
        || @json($errors->has('staff_password'));
    if (! skipSupplierAutofocus) {
        if (supplierSearchField) {
            supplierSearchField.focus();
        } else if (supplierField) {
            supplierField.focus();
        }
    } else if (supplierSearchField) {
        supplierSearchField.removeAttribute('autofocus');
    }

    if (@json((bool) session('print_after_pay_id'))) {
        // After successful payment, land on Product (not Supplier).
        window.setTimeout(focusFirstProductField, 0);
        window.addEventListener('load', function () {
            focusFirstProductField();
        });
    }

    function applySupplierOptionDetails(option) {
        if (addressField) {
            addressField.value = option ? (option.getAttribute('data-address') || '') : '';
        }
    }

    var openSearchLink = document.getElementById('si-open-search-link');

    /** Keep Open Search pointed at the supplier selected in this form, saved or not. */
    function syncOpenSearchSupplier() {
        if (!openSearchLink || !supplierField) {
            return;
        }
        var url = new URL(openSearchLink.getAttribute('href'), window.location.origin);
        if (supplierField.value) {
            url.searchParams.set('pharmacy_supplier_id', supplierField.value);
        } else {
            url.searchParams.delete('pharmacy_supplier_id');
        }
        openSearchLink.setAttribute('href', url.toString());
    }

    syncOpenSearchSupplier();

    if (supplierField) {
        supplierField.addEventListener('change', function () {
            applySupplierOptionDetails(supplierField.options[supplierField.selectedIndex]);
            syncOpenSearchSupplier();
            refreshPreviousInvoices('');
            refreshPurchaseOrders(poNumberField ? poNumberField.value : '');
        });
    }

    function setFieldValue(el, value) {
        if (!el) {
            return;
        }
        var next = value == null || value === undefined ? '' : String(value);
        if (el.classList && el.classList.contains('js-month-year')) {
            next = formatMonthYearValue(next);
        }
        if (el.tagName === 'SELECT') {
            if (next !== '') {
                var hasOption = false;
                for (var i = 0; i < el.options.length; i += 1) {
                    if (el.options[i].value === next) {
                        hasOption = true;
                        break;
                    }
                }
                if (!hasOption) {
                    // Stale id (deleted master) — clear so save asks for a real Group/etc.
                    next = '';
                }
            }
            el.value = next;
            if (window.PharmacyInvoiceMasterCombobox) {
                window.PharmacyInvoiceMasterCombobox.syncSearchFromSelect(
                    el.closest('.invoice-master-combobox')
                );
            }
            return;
        }
        el.value = next;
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

    function fillLineRow(row, line) {
        if (!row || !line) {
            return;
        }
        setFieldValue(row.querySelector('.js-line-medicine'), line.medicine_id || '');
        setFieldValue(row.querySelector('.js-line-potency'), line.potency_id || '');
        setFieldValue(row.querySelector('.js-line-company'), line.company_id || '');
        setFieldValue(row.querySelector('.js-line-packing'), line.packing_id || '');
        setFieldValue(row.querySelector('.js-line-group'), line.group_id || '');
        setFieldValue(row.querySelector('.js-line-hsn'), line.hsn || '');
        setFieldValue(row.querySelector('.js-line-rack'), line.rack_id || '');
        setFieldValue(row.querySelector('.js-line-batch'), line.batch || '');
        setFieldValue(row.querySelector('.js-line-mfd'), line.mfd || '');
        setFieldValue(row.querySelector('.js-line-exp'), line.exp || '');
        setFieldValue(row.querySelector('.js-line-mrp'), line.mrp != null ? line.mrp : '');
        setFieldValue(row.querySelector('.js-line-ordered'), line.ordered_qty != null ? line.ordered_qty : '0');
        setFieldValue(row.querySelector('.js-line-received'), line.received_qty != null ? line.received_qty : '');
        setFieldValue(row.querySelector('.js-line-free'), line.free_qty != null ? line.free_qty : '0');
        setFieldValue(row.querySelector('.js-line-disc'), line.discount_percent != null ? line.discount_percent : '0');
        setFieldValue(row.querySelector('.js-line-uprice'), line.u_price != null ? line.u_price : '');
        setFieldValue(row.querySelector('.js-line-tax'), line.tax_percent != null ? line.tax_percent : '');
        setFieldValue(row.querySelector('.js-line-total'), line.grand_total != null ? line.grand_total : '');
        syncLineRequiredFlags(row);
        initFreeQtyTracking(row);
        if (window.PharmacyInvoiceMasterCombobox) {
            window.PharmacyInvoiceMasterCombobox.bindAll(row);
            window.PharmacyInvoiceMasterCombobox.syncRow(row);
        }
    }

    function clearInvoiceLines() {
        var tbody = document.getElementById('invoice-lines-body');
        if (!tbody) {
            return;
        }
        tbody.innerHTML = '';
    }

    function loadPreviousInvoiceLines() {
        var previousId = selectedPreviousInvoiceId();
        if (!previousId) {
            window.alert('Select a previous supplier bill first.');
            if (previousInvoiceField) {
                previousInvoiceField.focus();
            }
            return;
        }
        loadInvoiceLinesById(previousId, { confirmReplace: true });
    }

    function num(el) {
        if (!el) {
            return 0;
        }
        var value = parseFloat(String(el.value || '').replace(/,/g, ''));
        return Number.isFinite(value) ? value : 0;
    }

    function round2(value) {
        return Math.round((value + Number.EPSILON) * 100) / 100;
    }

    function setVal(el, value) {
        if (!el) {
            return;
        }
        el.value = round2(value).toFixed(2);
    }

    function calcLineRow(row) {
        if (!row) {
            return { base: 0, tax: 0, total: 0, discountAmount: 0 };
        }

        var qtyEl = row.querySelector('.js-line-received');
        var orderedEl = row.querySelector('.js-line-ordered');
        var freeEl = row.querySelector('.js-line-free');
        var priceEl = row.querySelector('.js-line-uprice');
        var mrpEl = row.querySelector('.js-line-mrp');
        var discEl = row.querySelector('.js-line-disc');
        var taxEl = row.querySelector('.js-line-tax');
        var totalEl = row.querySelector('.js-line-total');

        var qty = num(qtyEl);
        if (qty <= 0) {
            // Ord is only a maths fallback — never write it into Received.
            qty = num(orderedEl);
        }
        // Received includes free units folded in by applyFreeQtyToReceived;
        // bill only the paid (non-free) portion.
        var freeQty = num(freeEl);
        if (freeQty > 0) {
            qty = Math.max(0, qty - freeQty);
        }

        var mrp = num(mrpEl);
        var disc = num(discEl);
        var taxPercent = num(taxEl);
        var price = num(priceEl);

        // Dis% / MRP onchange → unit price = MRP × (1 − Dis%/100)
        if (mrp > 0) {
            price = round2(mrp * (1 - (disc / 100)));
            setVal(priceEl, price);
        } else if (price <= 0) {
            price = 0;
        }

        var gross = round2(mrp > 0 ? mrp * qty : price * qty);
        // Tax exclusive (GST plus): Subtotal = Qty × U Price; Total = Subtotal + Tax.
        var base = round2(price * qty);
        var tax = round2(base * (taxPercent / 100));
        var total = round2(base + tax);
        var discountAmount = round2(gross - base);

        setVal(totalEl, total);

        return {
            base: base,
            tax: tax,
            total: total,
            discountAmount: discountAmount,
            qty: qty
        };
    }

    function recalcInvoice() {
        var subtotal = 0;
        var taxTotal = 0;
        var discountTotal = 0;
        var linesTotal = 0;
        var qtyTotal = 0;

        form.querySelectorAll('.invoice-line-row').forEach(function (row) {
            var line = calcLineRow(row);
            subtotal += line.base;
            taxTotal += line.tax;
            discountTotal += line.discountAmount;
            linesTotal += line.total;
            qtyTotal += line.qty;
        });

        subtotal = round2(subtotal);
        taxTotal = round2(taxTotal);
        discountTotal = round2(discountTotal);
        linesTotal = round2(linesTotal);

        var billDiscount = num(document.getElementById('bill-discount'));
        var total = round2(linesTotal - billDiscount);

        setVal(document.getElementById('summary-subtotal'), subtotal);
        setVal(document.getElementById('summary-discount-total'), discountTotal);
        setVal(document.getElementById('summary-tax'), taxTotal);
        setVal(document.getElementById('summary-total'), total);
        setVal(document.getElementById('summary-balance'), total);
        setVal(document.getElementById('invoice-amount'), total);
        setVal(document.getElementById('invoice-quantity-total'), qtyTotal);
        var grandDisplay = document.getElementById('si-grand-total-display');
        if (grandDisplay) {
            grandDisplay.textContent = Number(total).toFixed(2);
        }
    }

    function focusables() {
        return Array.prototype.slice.call(form.querySelectorAll(
            'input:not([type="hidden"]):not([disabled]):not([readonly]), select:not([disabled]), textarea:not([disabled]), button:not([disabled])'
        )).filter(function (el) {
            if (el.classList.contains('line-select-caret') || el.tabIndex < 0) {
                return false;
            }
            return el.offsetParent !== null || el.type === 'checkbox';
        });
    }

    function isLineRequiredEmpty(el) {
        if (!el || !el.classList.contains('js-line-required')) {
            return false;
        }
        var val = String(el.value || '').trim();
        if (val === '') {
            return true;
        }
        if (el.classList.contains('js-line-mrp') || el.classList.contains('js-line-received')) {
            return !(parseFloat(val) > 0);
        }
        return false;
    }

    function isRequiredEmpty(el) {
        if (!el) {
            return false;
        }
        el = masterFieldTarget(el) || el;
        // Always block Enter/leave on empty line required fields (any row).
        // Product is required: do not advance to potency unless a product is selected.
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
        // Ignore defaulted optional fields (tax/dis%/ord/free) — only user-entered keys.
        var markers = [
            '.js-line-medicine',
            '.js-line-potency',
            '.js-line-company',
            '.js-line-packing',
            '.js-line-group',
            '.js-line-batch',
            '.js-line-mfd',
            '.js-line-exp',
            '.js-line-mrp',
            '.js-line-received',
            '.js-line-uprice',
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
        return false;
    }

    function syncLineRequiredFlags(row) {
        if (!row) {
            return;
        }
        var active = lineRowHasAnyValue(row);
        row.querySelectorAll('.js-line-required').forEach(function (el) {
            // aria-required, not required: native validation would focus the hidden
            // <select> before submit and our own alert/focus would never run.
            if (active) {
                el.setAttribute('aria-required', 'true');
            } else {
                el.removeAttribute('aria-required');
            }
        });
    }

    function reportLineRequired(missing) {
        if (!missing) {
            return;
        }
        missing.setAttribute('aria-required', 'true');
        if (paymentPasswordWizardOpen()) {
            return;
        }
        var label = missing.getAttribute('data-required-label') || 'This field';
        // Always alert — master selects are visually hidden (combobox), so native
        // reportValidity often shows nothing and Save looks like it "did nothing".
        // Focus after the alert: dismissing it can otherwise hand focus back to the
        // field the user was on (e.g. Potency) instead of the missing one.
        alert(label + ' is required.');
        focusField(missing);
        reportFieldValidity(missing);
    }

    function validateRequiredLineFields() {
        var rows = form.querySelectorAll('#invoice-lines-body .invoice-line-row');
        var activeCount = 0;
        for (var r = 0; r < rows.length; r++) {
            var row = rows[r];
            syncLineRequiredFlags(row);
            if (!lineRowHasAnyValue(row)) {
                continue;
            }
            activeCount += 1;
            var missing = firstIncompleteRequiredInRow(row);
            if (missing) {
                reportLineRequired(missing);
                return false;
            }
        }
        // Empty form: still require Product / Potency / Company / Pack on the first line.
        if (activeCount === 0 && rows.length) {
            var first = rows[0];
            ['js-line-medicine', 'js-line-potency', 'js-line-company', 'js-line-packing', 'js-line-group'].forEach(function (cls) {
                var el = first.querySelector('.' + cls);
                if (el) {
                    el.classList.add('js-line-required');
                    el.setAttribute('aria-required', 'true');
                }
            });
            var firstMissing = first.querySelector('.js-line-medicine')
                || first.querySelector('.js-line-potency')
                || first.querySelector('.js-line-company')
                || first.querySelector('.js-line-packing')
                || first.querySelector('.js-line-group');
            // Alert first so dismissing it cannot pull focus back to the old field.
            if (!paymentPasswordWizardOpen()) {
                alert('Product, Potency, Company, Pack and Group are required before saving.');
            }
            if (firstMissing) {
                firstMissing.setAttribute('aria-required', 'true');
                focusField(firstMissing);
            }
            return false;
        }
        return true;
    }

    // Map combobox search input → its backing select (for value/required/nav class checks).
    // Do NOT map select → search here; that breaks moveFromLineField class checks.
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

    // An open dropdown (master combobox or customer/PO combobox) owns the Up/Down
    // keys. Master lists are usually portaled to <body>, so fall back to the
    // wrapper's cached reference.
    function suggestionsListOpen(el) {
        if (!el || !el.closest) {
            return false;
        }
        var list = null;
        var wrap = el.closest('.invoice-master-combobox');
        if (wrap) {
            list = wrap._masterSuggestionsList || wrap.querySelector('.invoice-master-suggestions');
        } else {
            var combo = el.closest('.invoice-customer-combobox');
            if (combo) {
                list = combo.querySelector('.invoice-customer-suggestions');
            }
        }
        return !!(list && !list.hidden);
    }

    // ArrowLeft navigation selects the text it lands on, so the value can be
    // overwritten straight away and the highlight shows which cell has focus.
    function selectFieldText(el) {
        if (!el || el.tagName === 'SELECT' || el.tagName === 'BUTTON') {
            return;
        }
        var type = String(el.type || '').toLowerCase();
        if (type === 'checkbox' || type === 'radio' || type === 'file' || type === 'date' || type === 'hidden') {
            return;
        }
        if (typeof el.setSelectionRange !== 'function') {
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
                // Restricted inputs keep a plain caret.
            }
        }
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
        return !!(payWizard && !payWizard.hidden);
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
    }

    function ciGridScroller() {
        return form.querySelector('.table-scroll.ci-grid-scroll');
    }
    function scrollCiLineIntoView(el) {
        if (!el) {
            return;
        }
        var scroller = ciGridScroller();
        if (!scroller) {
            return;
        }
        var scRect = scroller.getBoundingClientRect();
        var elRect = el.getBoundingClientRect();
        var headerH = 0;
        var header = scroller.querySelector('.invoice-lines-table thead');
        if (header) {
            headerH = header.getBoundingClientRect().height;
        }
        if (elRect.top < scRect.top + headerH) {
            scroller.scrollTop -= (scRect.top + headerH - elRect.top) + 8;
        } else if (elRect.bottom > scRect.bottom) {
            scroller.scrollTop += (elRect.bottom - scRect.bottom) + 8;
        }
        if (elRect.left < scRect.left) {
            scroller.scrollLeft -= (scRect.left - elRect.left) + 8;
        } else if (elRect.right > scRect.right) {
            scroller.scrollLeft += (elRect.right - scRect.right) + 8;
        }
    }

    var lineFieldClasses = [
        'js-line-medicine',
        'js-line-potency',
        'js-line-company',
        'js-line-batch',
        'js-line-packing',
        'js-line-group',
        'js-line-hsn',
        'js-line-mfd',
        'js-line-exp',
        'js-line-mrp',
        'js-line-ordered',
        'js-line-received',
        'js-line-free',
        'js-line-disc',
        'js-line-uprice',
        'js-line-tax',
        'js-line-rack'
    ];

    function lineFieldInRow(row, className) {
        return row ? row.querySelector('.' + className) : null;
    }

    function focusNextLineProduct(row) {
        if (paymentPasswordWizardOpen()) {
            return;
        }
        // Do not leave the current row until all required fields are filled.
        var missing = firstIncompleteRequiredInRow(row);
        if (missing) {
            focusField(missing);
            reportFieldValidity(missing);
            return;
        }
        var next = row ? row.nextElementSibling : null;
        if (!next || !next.classList.contains('invoice-line-row')) {
            next = addLine();
        }
        if (next) {
            focusField(next.querySelector('.js-line-medicine'));
        }
    }

    function focusPrevLineRack(row) {
        var prev = row ? row.previousElementSibling : null;
        if (!prev || !prev.classList.contains('invoice-line-row')) {
            return false;
        }
        var rack = lineFieldInRow(prev, 'js-line-rack') || lineFieldInRow(prev, 'js-line-disc');
        if (rack) {
            focusField(rack);
            return true;
        }
        return false;
    }

    // Step back one field after an ArrowLeft select-all has landed.
    function moveBackOneField(target) {
        if (target.closest('.invoice-line-row')) {
            if (moveBackFromLineField(target)) {
                selectFieldText(document.activeElement);
            }
            return;
        }
        var fieldsLeft = focusables();
        var leftIndex = fieldsLeft.indexOf(target);
        if (leftIndex > 0) {
            focusField(fieldsLeft[leftIndex - 1]);
            selectFieldText(document.activeElement);
        }
    }

    function isCaretAtStart(target) {
        if (!target || target.tagName === 'SELECT' || target.tagName === 'BUTTON') {
            return true;
        }
        if (typeof target.selectionStart !== 'number') {
            return true;
        }
        // A fully selected cell (left arrow's landing state) still moves back, so
        // repeated Left presses walk pack → group → … without clearing first.
        if (target.selectionStart === 0 && target.selectionEnd === String(target.value || '').length) {
            return true;
        }
        return target.selectionStart === 0 && target.selectionEnd === 0;
    }

    // A fresh focus starts with the caret, not a Left-arrow select-all.
    form.addEventListener('focusin', function (e) {
        if (e.target && e.target.dataset) {
            delete e.target.dataset.arrowSelectedAll;
        }
    });

    function moveFromLineField(target) {
        if (paymentPasswordWizardOpen()) {
            return false;
        }
        target = masterFieldTarget(target) || target;
        var row = target.closest('.invoice-line-row');
        if (!row) {
            return false;
        }

        // Dis% → Rack (if present) → next row Product
        if (target.classList.contains('js-line-disc')) {
            var rackFromDisc = lineFieldInRow(row, 'js-line-rack');
            if (rackFromDisc) {
                focusField(rackFromDisc);
            } else {
                focusNextLineProduct(row);
            }
            return true;
        }

        if (target.classList.contains('js-line-rack')) {
            focusNextLineProduct(row);
            return true;
        }

        var currentClass = lineFieldClasses.find(function (className) {
            return target.classList.contains(className);
        });
        if (!currentClass) {
            return false;
        }

        var currentIndex = lineFieldClasses.indexOf(currentClass);
        for (var i = currentIndex + 1; i < lineFieldClasses.length; i++) {
            // Dis% jumps to Rack (or next row); skip U Price / Tax on the normal Enter path.
            if (
                currentClass !== 'js-line-uprice'
                && currentClass !== 'js-line-tax'
                && (lineFieldClasses[i] === 'js-line-uprice' || lineFieldClasses[i] === 'js-line-tax')
            ) {
                continue;
            }
            var nextField = lineFieldInRow(row, lineFieldClasses[i]);
            if (nextField) {
                focusField(nextField);
                return true;
            }
        }

        focusNextLineProduct(row);
        return true;
    }

    function moveBackFromLineField(target) {
        target = masterFieldTarget(target) || target;
        var row = target.closest('.invoice-line-row');
        if (!row) {
            return false;
        }

        // Reverse of Enter: Rack → Dis%, Product → previous row Rack
        if (target.classList.contains('js-line-rack')) {
            var disc = lineFieldInRow(row, 'js-line-disc');
            if (disc) {
                focusField(disc);
                return true;
            }
        }

        if (target.classList.contains('js-line-medicine')) {
            if (focusPrevLineRack(row)) {
                return true;
            }
            var deliveryDate = document.getElementById('delivery-date');
            if (deliveryDate) {
                focusField(deliveryDate);
                return true;
            }
            return true;
        }

        var currentClass = lineFieldClasses.find(function (className) {
            return target.classList.contains(className);
        });
        if (!currentClass) {
            return false;
        }

        var currentIndex = lineFieldClasses.indexOf(currentClass);
        for (var i = currentIndex - 1; i >= 0; i--) {
            // Match Enter path: skip U Price / Tax when moving back from Dis% / later fields
            if (
                currentClass !== 'js-line-uprice'
                && currentClass !== 'js-line-tax'
                && (lineFieldClasses[i] === 'js-line-uprice' || lineFieldClasses[i] === 'js-line-tax')
            ) {
                continue;
            }
            var prevField = lineFieldInRow(row, lineFieldClasses[i]);
            if (prevField) {
                focusField(prevField);
                return true;
            }
        }

        return focusPrevLineRack(row);
    }

    // Tab is blocked inside the invoice line grid so it cannot shift focus
    // between cells; Enter, the arrow keys and clicking move through the grid.
    // Capture phase keeps the combobox/line handlers from also acting on Tab.
    form.addEventListener('keydown', function (e) {
        if (e.key !== 'Tab' || paymentPasswordWizardOpen()) {
            return;
        }
        var tabTarget = e.target;
        if (tabTarget && tabTarget.closest && tabTarget.closest('.invoice-line-row')) {
            e.preventDefault();
            e.stopPropagation();
        }
    }, true);

    form.addEventListener('keydown', function (e) {
        if (paymentPasswordWizardOpen()) {
            return;
        }
        var target = e.target;
        if (!target) {
            return;
        }

        // While a dropdown is open, Up/Down move through its suggestions and must
        // not also walk the invoice grid to another line/field.
        if (
            (e.key === 'ArrowDown' || e.key === 'ArrowUp')
            && suggestionsListOpen(target)
        ) {
            return;
        }

        if (e.key === 'ArrowLeft') {
            if (target.tagName === 'BUTTON' || (target.tagName === 'INPUT' && target.type === 'submit')) {
                return;
            }
            if (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA') {
                // Line number cells and Rack move back on one Left press: number
                // inputs reject selection APIs, and Rack is the end of the row.
                var lineMasterTarget = masterFieldTarget(target);
                var immediateBack = !!target.closest('.invoice-line-row') && (
                    target.type === 'number'
                    || (lineMasterTarget && lineMasterTarget.classList && lineMasterTarget.classList.contains('js-line-rack'))
                );
                if (immediateBack) {
                    e.preventDefault();
                    moveBackOneField(target);
                    return;
                }
                // Left arrow selects the whole value on the first press so the
                // next keystroke replaces it. A second press steps back.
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
                            // Masked / restricted inputs keep the native caret.
                        }
                        target.dataset.arrowSelectedAll = '1';
                        return;
                    }
                    delete target.dataset.arrowSelectedAll;
                    e.preventDefault();
                    moveBackOneField(target);
                    return;
                }
            }
            if (!isCaretAtStart(target)) {
                return;
            }
            e.preventDefault();
            moveBackOneField(target);
            return;
        }

        if (e.key === 'ArrowDown') {
            if (target.closest('.invoice-line-row')) {
                e.preventDefault();
                var row = target.closest('.invoice-line-row');
                var next = row ? row.nextElementSibling : null;
                if (!next || !next.classList.contains('invoice-line-row')) {
                    next = document.getElementById('invoice-lines-body') ? document.getElementById('invoice-lines-body').querySelector('.invoice-line-row:first-child') : null;
                }
                if (next) {
                    focusField(next.querySelector('.js-line-medicine'));
                }
                return;
            }
            var fieldsDown = focusables();
            var downIndex = fieldsDown.indexOf(target);
            if (downIndex > -1 && downIndex < fieldsDown.length - 1) {
                e.preventDefault();
                focusField(fieldsDown[downIndex + 1]);
            }
            return;
        }

        if (e.key === 'ArrowUp') {
            if (target.closest('.invoice-line-row')) {
                e.preventDefault();
                var row = target.closest('.invoice-line-row');
                var prev = row ? row.previousElementSibling : null;
                if (!prev || !prev.classList.contains('invoice-line-row')) {
                    var rows = document.querySelectorAll('#invoice-lines-body .invoice-line-row');
                    prev = rows.length > 0 ? rows[rows.length - 1] : null;
                }
                if (prev) {
                    focusField(prev.querySelector('.js-line-medicine'));
                }
                return;
            }
            var fieldsUp = focusables();
            var upIndex = fieldsUp.indexOf(target);
            if (upIndex > 0) {
                e.preventDefault();
                focusField(fieldsUp[upIndex - 1]);
            }
            return;
        }

        var isForwardTab = e.key === 'Tab' && !e.shiftKey;
        var isBackTab = e.key === 'Tab' && e.shiftKey;
        var isEnterNav = e.key === 'Enter';

        if (isBackTab) {
            if (target.tagName === 'BUTTON' || (target.tagName === 'INPUT' && target.type === 'submit')) {
                return;
            }
            if (target.tagName === 'TEXTAREA' && target.id !== 'invoice-address') {
                return;
            }
            e.preventDefault();
            if (target.closest('.invoice-line-row')) {
                moveBackFromLineField(target);
                return;
            }
            var fieldsBack = focusables();
            var backIndex = fieldsBack.indexOf(target);
            if (backIndex > 0) {
                focusField(fieldsBack[backIndex - 1]);
            }
            return;
        }

        if (!isEnterNav && !isForwardTab) {
            return;
        }
        // Address stays multiline only with Shift+Enter; plain Enter/Tab goes to next field.
        if (target.tagName === 'TEXTAREA' && target.id !== 'invoice-address') {
            return;
        }
        if (target.tagName === 'TEXTAREA' && target.id === 'invoice-address' && e.key === 'Enter' && e.shiftKey) {
            return;
        }
        if (target.tagName === 'BUTTON' || (target.tagName === 'INPUT' && target.type === 'submit')) {
            return;
        }
        e.preventDefault();
        var lineSelectTarget = masterFieldTarget(target) || target;
        if (isRequiredEmpty(target)) {
            // Mark required so the browser shows the native "fill this field" message.
            if (lineSelectTarget.classList.contains('js-line-required')) {
                lineSelectTarget.setAttribute('aria-required', 'true');
            }
            focusField(lineSelectTarget);
            reportFieldValidity(lineSelectTarget);
            return;
        }
        if (target.id === 'delivery-date') {
            var firstProduct = form.querySelector('#invoice-lines-body .js-line-medicine');
            if (firstProduct) {
                focusField(firstProduct);
                return;
            }
        }
        // Same as customer invoice: Enter/Tab on a filled line field advances to the next field.
        if (target.closest('.invoice-line-row') && moveFromLineField(target)) {
            return;
        }
        var fields = focusables();
        var index = fields.indexOf(target);
        if (index === -1) {
            return;
        }
        focusField(fields[index + 1]);
    });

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
        if (isRequiredEmpty(target)) {
            return;
        }
        window.setTimeout(function () {
            moveFromLineField(target);
        }, 0);
    });

    form.addEventListener('invoice-master-advance', function (e) {
        var target = e.target;
        if (!target || target.tagName !== 'SELECT' || !target.closest('.invoice-line-row')) {
            return;
        }
        if (isRequiredEmpty(target)) {
            return;
        }
        moveFromLineField(target);
    });

    function requireSupplierSelected() {
        if (!supplierField) {
            return true;
        }
        if (String(supplierField.value || '').trim() !== '') {
            supplierField.setCustomValidity('');
            return true;
        }
        supplierField.setCustomValidity('Supplier is required.');
        focusField(supplierSearchField || supplierField);
        reportFieldValidity(supplierField);
        supplierField.setCustomValidity('');
        return false;
    }

    form.addEventListener('submit', function (e) {
        if (!requireSupplierSelected()) {
            e.preventDefault();
            e.stopPropagation();
            return;
        }
        form.querySelectorAll('#invoice-lines-body .invoice-line-row').forEach(syncLineRequiredFlags);
        if (!validateRequiredLineFields()) {
            e.preventDefault();
            e.stopPropagation();
        }
    });

    form.addEventListener('change', function (e) {
        var target = e.target;
        if (!target) {
            return;
        }
        var row = target.closest('.invoice-line-row');
        if (row) {
            syncLineRequiredFlags(row);
        }
    });

    function applyFreeQtyToReceived(row) {
        if (!row) {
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

    form.addEventListener('input', function (e) {
        var target = e.target;
        if (!target) {
            return;
        }
        // Typing replaces a Left-arrow select-all, so drop the marker after any edit.
        if (target.dataset && target.dataset.arrowSelectedAll) {
            delete target.dataset.arrowSelectedAll;
        }
        var row = target.closest('.invoice-line-row');
        if (row) {
            syncLineRequiredFlags(row);
        }
        if (target.classList.contains('js-line-free') && row) {
            applyFreeQtyToReceived(row);
        }
        if (
            target.classList.contains('js-line-received')
            || target.classList.contains('js-line-ordered')
            || target.classList.contains('js-line-uprice')
            || target.classList.contains('js-line-mrp')
            || target.classList.contains('js-line-disc')
            || target.classList.contains('js-line-tax')
            || target.classList.contains('js-line-free')
            || target.id === 'bill-discount'
        ) {
            recalcInvoice();
        }
    });

    form.addEventListener('change', function (e) {
        var target = e.target;
        if (!target) {
            return;
        }
        var row = target.closest('.invoice-line-row');
        if (target.classList.contains('js-line-free') && row) {
            applyFreeQtyToReceived(row);
        }
        if (
            target.classList.contains('js-line-received')
            || target.classList.contains('js-line-ordered')
            || target.classList.contains('js-line-uprice')
            || target.classList.contains('js-line-mrp')
            || target.classList.contains('js-line-disc')
            || target.classList.contains('js-line-tax')
            || target.classList.contains('js-line-free')
            || target.id === 'bill-discount'
        ) {
            recalcInvoice();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'F10') {
            e.preventDefault();
            if (document.body.classList.contains('pay-modal-open')) {
                return;
            }
            @if ($invoice->exists)
                @php
                    $f10PrintUrl = route('supplier-invoices.print', $invoice);
                    $f10PrintPath = rtrim((string) parse_url($f10PrintUrl, PHP_URL_PATH), '/').'?html=1';
                @endphp
                if (typeof window.pharmacyPrintCurrentSupplierInvoice === 'function') {
                    window.pharmacyPrintCurrentSupplierInvoice();
                } else if (window.pharmacyPayFlow && typeof window.pharmacyPayFlow.openPrintWizard === 'function') {
                    window.pharmacyPayFlow.openPrintWizard();
                } else if (typeof window.openPharmacyPrintOverlay === 'function') {
                    window.openPharmacyPrintOverlay(@json($f10PrintPath), { autoPrint: true });
                } else {
                    window.open(@json($f10PrintUrl), '_blank');
                }
            @endif
        }
    });

    function bindRemoveLine(root) {
        root.querySelectorAll('.js-remove-line').forEach(function (btn) {
            btn.onclick = function () {
                var tbody = document.getElementById('invoice-lines-body');
                var row = btn.closest('tr');
                if (!tbody || !row) {
                    return;
                }
                if (tbody.querySelectorAll('tr').length > 1) {
                    row.remove();
                    recalcInvoice();
                }
            };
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
        select.click();
    }

    function bindLineSelectCarets(row) {
        if (!row) {
            return;
        }
        row.querySelectorAll('.line-select-caret').forEach(function (caret) {
            if (caret.dataset.caretBound === '1') {
                return;
            }
            caret.dataset.caretBound = '1';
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

    function initFreeQtyTracking(row) {
        if (!row) {
            return;
        }
        var freeEl = row.querySelector('.js-line-free');
        row.setAttribute('data-prev-free', String(Math.max(0, num(freeEl))));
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

    function syncSelectCombobox(select) {
        if (!select || !window.PharmacyInvoiceMasterCombobox) {
            return;
        }
        var wrap = select.closest('.invoice-master-combobox');
        if (wrap) {
            window.PharmacyInvoiceMasterCombobox.syncSearchFromSelect(wrap);
        }
    }

    function setSelectValue(select, value) {
        if (!select) {
            return;
        }
        select.value = value ? String(value) : '';
        syncSelectCombobox(select);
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

        var potencyMatch = lineHasCombination
            ? findBestPotencyLinkMatch(
                potencyId,
                preferredGroupId || groupSelect.value || ''
            )
            : null;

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
            return;
        }

        if (match && match.link) {
            // Matching Group Link combination → Group; tax/HSN from link or group header defaults.
            setSelectValue(groupSelect, match.groupId);
            applyResolvedTaxHsn(taxInput, hsnInput, match.groupId, match.link.tax, match.link.hsn, potencyId);
            return;
        }

        // No combination match → Tax/HSN from group header only when Group was chosen manually.
        if (groupSelect.value) {
            applyResolvedTaxHsn(taxInput, hsnInput, groupSelect.value, null, null, potencyId);
        }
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

    function bindLineRow(row) {
        bindRemoveLine(row);
        bindLineSelectCarets(row);
        syncLineRequiredFlags(row);
        initFreeQtyTracking(row);
        bindMedicineMasterLink(row);
        bindGroupMasterLink(row);
        bindGroupTaxResolvers(row);
        bindMonthYearFields(row);
        if (window.PharmacyInvoiceMasterCombobox) {
            window.PharmacyInvoiceMasterCombobox.bindAll(row);
        }
    }

    form.querySelectorAll('.invoice-line-row').forEach(bindLineRow);

    // Event delegation so Potency Link autofill still runs if a row bind was missed (FTC-522).
    form.addEventListener('change', function (e) {
        var target = e.target;
        if (!target || !target.classList) {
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
        syncLineRequiredFlags(row);
        if (typeof recalcInvoice === 'function') {
            recalcInvoice();
        }
    });

    // ArrowDown on a focused line select opens the dropdown list (same as customer invoice).
    form.addEventListener('keydown', function (e) {
        if (e.key !== 'ArrowDown') {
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
        setSelectValue(companySelect, prevValue);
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
        recalcInvoice();
        return row;
    }

    var addLineTopBtn = document.getElementById('add-invoice-line-top');
    if (addLineTopBtn) {
        addLineTopBtn.addEventListener('click', function () {
            var primary = document.getElementById('add-invoice-line');
            if (primary) {
                primary.click();
            }
        });
    }
    var addSupplierBtn = document.getElementById('si-add-supplier');
    if (addSupplierBtn) {
        addSupplierBtn.addEventListener('click', function () {
            var search = document.getElementById('invoice-supplier-search');
            if (search) {
                search.focus();
                search.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
    }
    var remarksField = document.getElementById('invoice-remarks');
    var remarksCount = document.getElementById('si-remarks-count');
    function syncRemarksCount() {
        if (remarksField && remarksCount) {
            remarksCount.textContent = String((remarksField.value || '').length);
        }
    }
    if (remarksField) {
        remarksField.addEventListener('input', syncRemarksCount);
        syncRemarksCount();
    }

    var addLineBtn = document.getElementById('add-invoice-line');
    if (addLineBtn) {
        addLineBtn.addEventListener('click', function () {
            var row = addLine();
            if (row) {
                focusField(row.querySelector('.js-line-medicine'));
            }
        });
    }

    if (form) {
        form.addEventListener('focusin', function (e) {
            var target = e.target;
            if (target && target.closest && target.closest('.invoice-line-row')) {
                window.setTimeout(function () {
                    scrollCiLineIntoView(target);
                }, 0);
            }
        });
    }

    var loadLineBtn = document.getElementById('load-invoice-line');
    if (loadLineBtn) {
        loadLineBtn.addEventListener('click', function () {
            if (selectedPurchaseOrderId()) {
                loadPurchaseOrderLines();
                return;
            }
            loadPreviousInvoiceLines();
        });
    }

    function loadInvoiceLinesById(sourceId, options) {
        options = options || {};
        sourceId = String(sourceId || '');
        if (!sourceId) {
            return;
        }

        var hasFilled = false;
        form.querySelectorAll('#invoice-lines-body .invoice-line-row').forEach(function (row) {
            if (lineRowHasAnyValue(row)) {
                hasFilled = true;
            }
        });
        if (hasFilled && options.confirmReplace !== false) {
            if (!window.confirm('Replace current lines with lines from the selected bill?')) {
                return;
            }
        }

        var url = copyLinesUrlTpl.replace('__ID__', encodeURIComponent(sourceId));
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (res) {
                if (!res.ok) {
                    throw new Error('Could not load invoice lines.');
                }
                return res.json();
            })
            .then(function (data) {
                var lines = data.lines || [];
                if (!lines.length) {
                    window.alert('That bill has no lines to copy.');
                    return;
                }
                if (data.invoice && data.invoice.pharmacy_supplier_id && supplierField) {
                    supplierField.value = String(data.invoice.pharmacy_supplier_id);
                    if (window.PharmacyInvoiceMasterCombobox) {
                        window.PharmacyInvoiceMasterCombobox.syncSearchFromSelect(
                            supplierField.closest('.invoice-master-combobox')
                        );
                    }
                    if (supplierField) {
                        applySupplierOptionDetails(supplierField.options[supplierField.selectedIndex]);
                    }
                    refreshPreviousInvoices(data.invoice.number || '');
                }
                if (previousInvoiceField && data.invoice && data.invoice.number) {
                    previousInvoiceField.value = data.invoice.number;
                }
                clearInvoiceLines();
                lines.forEach(function (line) {
                    var row = addLine();
                    fillLineRow(row, line);
                });
                addLine();
                recalcInvoice();
                var firstProduct = form.querySelector('#invoice-lines-body .js-line-medicine');
                if (firstProduct) {
                    focusField(firstProduct);
                }
                if (options.stripQuery) {
                    try {
                        var cleanUrl = new URL(window.location.href);
                        cleanUrl.searchParams.delete('add_lines_from');
                        window.history.replaceState({}, '', cleanUrl.pathname + cleanUrl.search);
                    } catch (e) { /* ignore */ }
                }
            })
            .catch(function (err) {
                window.alert(err.message || 'Could not load invoice lines.');
            });
    }

    var toggleGroup = document.getElementById('toggle-group-discount');
    var groupBar = document.getElementById('group-discount-panel');
    if (toggleGroup && groupBar) {
        toggleGroup.addEventListener('click', function () {
            groupBar.style.display = groupBar.style.display === 'none' ? 'flex' : 'none';
        });
    }

    recalcInvoice();

    // Save & Continue is no longer needed once this invoice has been saved;
    // Discard is only useful while the user is editing the current invoice.
    (function () {
        var form = document.getElementById('invoice-form');
        var saveContinue = document.getElementById('btn-save-continue');
        var discard = document.getElementById('btn-discard-invoice');
        var backLink = document.getElementById('btn-back-invoice');
        if (!form) {
            return;
        }
        // Paid bills are read-only: Save & Continue / Discard must never come back.
        var isReadOnlyForm = form.getAttribute('data-readonly') === '1';
        // A freshly created draft has no saved changes yet: Discard must stay
        // available so the user can throw the blank invoice away.
        var isUnsavedDraft = form.getAttribute('data-is-unsaved') === '1';
        var dirty = false;
        function update() {
            if (isReadOnlyForm) {
                return;
            }
            var saved = form.getAttribute('data-saved') === '1';
            if (saveContinue) {
                saveContinue.style.display = (!saved || dirty) ? '' : 'none';
            }
            if (discard) {
                discard.style.display = (dirty || isUnsavedDraft) ? '' : 'none';
            }
        }
        form.addEventListener('input', function () { dirty = true; update(); }, true);
        form.addEventListener('change', function () { dirty = true; update(); }, true);
        form.addEventListener('click', function (e) {
            var target = e.target;
            if (!target || !target.closest) {
                return;
            }
            if (target.closest('#add-invoice-line, #add-invoice-line-top, .js-remove-line')) {
                dirty = true;
                update();
            }
        }, true);

        // Save & Continue notification
        if (saveContinue) {
            saveContinue.onclick = function () {
                // Save will show native Laravel validation errors
                // We'll show a notification after form submission completes via the response handler
                return true;
            };
        }

        // Cancel with confirmation
        var cancelBtn = document.querySelector('button[form="cancel-form"]');
        if (cancelBtn) {
            cancelBtn.onclick = function () {
                if (!window.confirm('Are you sure you want to cancel the invoice?')) {
                    return false;
                }
                // Show notification after cancel
                showNotification('Invoice cancelled', 'The invoice has been cancelled.', 'info');
                return true;
            };
        }

        // Discard with confirmation
        if (discard) {
            discard.onclick = function () {
                if (!window.confirm('Are you sure you want to discard changes? Your unsaved work will be lost.')) {
                    return false;
                }
                // Show notification after discard
                showNotification('Changes discarded', 'Your unsaved changes have been discarded.', 'success');
                return true;
            };
        }

        // Back button opens a warning popup instead of leaving straight away.
        var backWarning = document.getElementById('si-back-warning');
        var backWarningText = document.getElementById('si-back-warning-text');
        var backWarningStay = document.getElementById('si-back-warning-stay');
        var backWarningLeave = document.getElementById('si-back-warning-leave');

        function closeBackWarning() {
            if (!backWarning) {
                return;
            }
            backWarning.hidden = true;
            if (backLink) {
                backLink.focus();
            }
        }

        if (backLink && backWarning) {
            if (backWarningLeave) {
                backWarningLeave.href = backLink.href;
            }
            backLink.addEventListener('click', function (e) {
                e.preventDefault();
                if (backWarningText) {
                    backWarningText.textContent = dirty
                        ? 'You have unsaved changes. Going back now will discard them.'
                        : 'You are leaving the supplier invoice page.';
                }
                backWarning.hidden = false;
                if (backWarningStay) {
                    backWarningStay.focus();
                }
            });
            if (backWarningStay) {
                backWarningStay.addEventListener('click', closeBackWarning);
            }
            backWarning.addEventListener('click', function (e) {
                if (e.target === backWarning) {
                    closeBackWarning();
                }
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !backWarning.hidden) {
                    closeBackWarning();
                }
            });
        }

        function showNotification(title, message, type) {
            // Create notification element
            var notification = document.createElement('div');
            notification.className = 'si-notification si-notification-' + type;
            notification.innerHTML =
                '<div class="si-notification-icon">' +
                    '<i class="fa ' + (type === 'success' ? 'fa-check-circle' : type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle') + '"></i>' +
                '</div>' +
                '<div class="si-notification-content">' +
                    '<strong>' + title + '</strong>' +
                    '<span>' + message + '</span>' +
                '</div>';
            document.body.appendChild(notification);

            // Auto-remove after 5 seconds
            setTimeout(function () {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 5000);
        }

        // Surface server-side flash messages (Save / Cancel / Discard results) as popups.
        document.querySelectorAll('.alert-success, .alert-error').forEach(function (alertEl) {
            var isError = alertEl.classList.contains('alert-error');
            showNotification(
                isError ? 'Action failed' : 'Saved',
                String(alertEl.textContent || '').trim(),
                isError ? 'warning' : 'success'
            );
            alertEl.style.display = 'none';
        });

        update();
    })();

    // Open staff-password wizard only after form/combobox init so supplier autofocus cannot win.
    if (
        window.pharmacySupplierPayPasswordPending
        && window.pharmacyPayFlow
        && typeof window.pharmacyPayFlow.openPasswordWizard === 'function'
    ) {
        window.pharmacyPayFlow.openPasswordWizard();
    }
})();
</script>
@endpush

@include('pharmacy.partials.highlight-invoice-line')

@push('scripts')
<script>
(function setupInvoiceF12Shortcut() {
    function isF12(e) {
        return e.key === 'F12' || e.code === 'F12' || e.keyCode === 123;
    }

    function findMasterSaveButton() {
        return document.getElementById('btn-save-invoice');
    }

    function triggerSupplierInvoiceSave() {
        var form = document.getElementById('invoice-form');
        if (!form || form.getAttribute('data-readonly') === '1') {
            return;
        }
        if (typeof window.pharmacyAllowUnload === 'function') {
            window.pharmacyAllowUnload();
        }
        var saveBtn = findMasterSaveButton();
        if (saveBtn && !saveBtn.disabled) {
            saveBtn.click();
            return;
        }
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    }

    document.addEventListener('keydown', function (e) {
        if (!isF12(e)) {
            return;
        }
        // Capture F12 so the browser does not open DevTools.
        e.preventDefault();
        e.stopPropagation();
        if (typeof e.stopImmediatePropagation === 'function') {
            e.stopImmediatePropagation();
        }
        if (e.type !== 'keydown') {
            return;
        }
        triggerSupplierInvoiceSave();
    }, true);
})();
</script>
@endpush

@push('scripts')
<script>
(function setupSupplierInvoiceActionVisibility() {
    var form = document.getElementById('invoice-form');
    if (!form) {
        return;
    }

    var isReadOnlyForm = form.getAttribute('data-readonly') === '1';
    var isUnsavedDraft = form.getAttribute('data-is-unsaved') === '1';
    var dirty = !isReadOnlyForm && !!document.querySelector('.flash-error');

    function updateActionButtons() {
        if (isReadOnlyForm) {
            return;
        }
        var saveBtn = document.getElementById('btn-save-invoice');
        var payBtn = document.getElementById('btn-pay-invoice');
        var discardBtn = document.getElementById('btn-discard-invoice');
        var discardChangesBtn = document.getElementById('btn-discard-changes');
        if (saveBtn) {
            saveBtn.style.display = dirty ? '' : 'none';
        }
        if (payBtn) {
            payBtn.style.display = dirty ? 'none' : '';
        }
        if (discardBtn) {
            discardBtn.style.display = (dirty || isUnsavedDraft) ? '' : 'none';
        }
        if (discardChangesBtn) {
            discardChangesBtn.style.display = dirty ? '' : 'none';
        }
    }

    function markDirty() {
        if (dirty) {
            return;
        }
        dirty = true;
        updateActionButtons();
    }

    form.addEventListener('input', markDirty, true);
    form.addEventListener('change', markDirty, true);

    var saveBtn = document.getElementById('btn-save-invoice');
    if (saveBtn) {
        saveBtn.addEventListener('click', function () {
            dirty = false;
        });
    }
    var discardChangesBtn = document.getElementById('btn-discard-changes');
    if (discardChangesBtn) {
        discardChangesBtn.addEventListener('click', function () {
            if (window.confirm('Discard unsaved changes?')) {
                window.location.reload();
            }
        });
    }

    updateActionButtons();
})();
</script>
@endpush

@push('scripts')
<script>
// New always asks save-or-discard, like the customer invoice header.
(function setupSupplierNewInvoicePrompt() {
    var newLink = document.getElementById('btn-new-invoice');
    var form = document.getElementById('invoice-form');
    var dialog = document.getElementById('si-new-warning');
    if (!newLink || !form || !dialog) {
        return;
    }

    var saveButton = document.getElementById('si-new-warning-save');
    var discardButton = document.getElementById('si-new-warning-discard');
    var cancelButton = document.getElementById('si-new-warning-cancel');
    var navAfterSaveInput = document.getElementById('si-nav-after-save');
    // route() renders an absolute URL; safeInternalRedirect() needs a root-relative path.
    var newUrl = (newLink && newLink.pathname) ? newLink.pathname : '/supplier-invoices/create';
    var isReadonlyPage = !!document.querySelector('.invoice-form-page.is-readonly');

    function allowUnload() {
        if (typeof window.pharmacyAllowUnload === 'function') {
            window.pharmacyAllowUnload();
        }
    }

    function closeDialog() {
        dialog.hidden = true;
        newLink.focus();
    }

    function goToNewInvoice() {
        if (navAfterSaveInput) {
            navAfterSaveInput.value = '';
        }
        allowUnload();
        window.location.assign(newUrl);
    }

    newLink.addEventListener('click', function (e) {
        e.preventDefault();
        if (isReadonlyPage) {
            goToNewInvoice();
            return;
        }
        dialog.hidden = false;
        if (saveButton) {
            saveButton.focus();
        }
    });

    if (cancelButton) {
        cancelButton.addEventListener('click', function (e) {
            e.preventDefault();
            closeDialog();
        });
    }

    if (discardButton) {
        discardButton.addEventListener('click', function (e) {
            e.preventDefault();
            closeDialog();
            goToNewInvoice();
        });
    }

    if (saveButton) {
        saveButton.addEventListener('click', function (e) {
            e.preventDefault();
            var saveInvoiceButton = document.getElementById('btn-save-invoice');
            if (!saveInvoiceButton) {
                closeDialog();
                goToNewInvoice();
                return;
            }
            if (navAfterSaveInput) {
                navAfterSaveInput.value = newUrl;
            }
            closeDialog();
            allowUnload();
            if (typeof form.requestSubmit !== 'function') {
                form.submit();
                return;
            }
            var submitEvent = null;
            function onSubmit(e) {
                submitEvent = e;
            }
            form.addEventListener('submit', onSubmit, true);
            form.requestSubmit(saveInvoiceButton);
            // Keep the New target only when the save really starts. Clear it when
            // validation blocks the save so a later Save stays on this invoice.
            window.setTimeout(function () {
                form.removeEventListener('submit', onSubmit, true);
                if (submitEvent && !submitEvent.defaultPrevented) {
                    return;
                }
                if (!submitEvent && form.dataset.busy === '1') {
                    return;
                }
                if (navAfterSaveInput) {
                    navAfterSaveInput.value = '';
                }
            }, 0);
        });
    }

    dialog.addEventListener('click', function (e) {
        if (e.target === dialog) {
            closeDialog();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !dialog.hidden) {
            closeDialog();
        }
    });
})();
</script>
@endpush
