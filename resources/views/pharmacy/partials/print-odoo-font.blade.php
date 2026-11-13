{{-- Shared Odoo tax/credit-note print typography (Arial metrics via Liberation Sans on Linux). --}}
<style id="pharmacy-print-odoo-font">
    html, body, body * {
        font-family: Arial, "Liberation Sans", "Nimbus Sans", "DejaVu Sans", Helvetica, sans-serif !important;
        letter-spacing: 0 !important;
        -webkit-font-smoothing: antialiased;
    }
    html, body {
        color: #000;
        font-weight: 400;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* Bold — company, titles, labels, meta values, table headers, product names */
    h1, h2, h3,
    .header h1,
    .company-title,
    .order-title,
    .title strong,
    .title span,
    .doc-title,
    .report-title,
    th,
    b, strong,
    .lab,
    .lbl,
    .bank-h,
    .words,
    .totals .lab,
    .totals strong,
    table.party .lab,
    table.party .row,
    table.party-meta th,
    table.party-meta td,
    table.items th,
    table.items td,
    table.items td.l,
    table.items td.product,
    table.tax th,
    table.totals td.lbl,
    table.totals tr.grand td,
    table.bottom td.right {
        font-weight: bold !important;
    }

    /* Table headers + line cells — bold 14px */
    table.items th,
    table.items td {
        font-size: 14px !important;
        font-weight: bold !important;
    }

    /* Bold — address / GST / DL header lines (same weight as company block) */
    .header .line,
    .header .gst,
    .top-dl,
    .top-dl span {
        font-weight: bold !important;
    }

    .header h1,
    .header .line,
    .header .gst,
    .title strong,
    table.items th,
    table.items td.l,
    table.items td.product {
        text-transform: uppercase;
    }
</style>
