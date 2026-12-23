@php
    $selectedSupplierId = old('pharmacy_supplier_id', $invoice->pharmacy_supplier_id);
    $selectedSourceSupplierInvoiceId = old('source_supplier_invoice_id', $invoice->source_supplier_invoice_id);
    $debitNoteSuppliers = ($debitNoteSuppliers ?? null) ?: ($suppliers ?? collect());
    $debitNoteSourceInvoices = ($debitNoteSourceInvoices ?? null) ?: ($supplierInvoices ?? collect());
    $selectedSupplierName = '';
    foreach ($debitNoteSuppliers as $s) {
        if ((string) $selectedSupplierId === (string) $s->id) {
            $selectedSupplierName = $s->name;
            break;
        }
    }
    $invoiceDateValue = old('invoice_date', optional($invoice->invoice_date)->toDateString() ?? now()->toDateString());
    $deliveryDateValue = old('delivery_date', optional($invoice->delivery_date)->format('d/m/Y') ?? '');
@endphp
{{-- Debit note header: supplier-style two-row layout (no Responsible / GST Type / Phone). --}}
<table class="invoice-header-table">
    <colgroup>
        <col class="cci-col-label"><col class="cci-col-value">
        <col class="cci-col-label"><col class="cci-col-value">
        <col class="cci-col-label"><col class="cci-col-value">
        <col class="cci-col-label"><col class="cci-col-value">
    </colgroup>
    <tbody>
    <tr>
        <td class="invoice-header-label">Supplier <span class="req">*</span></td>
        <td class="invoice-header-value">
            <div class="invoice-master-combobox" data-master="supplier" data-list-all-on-focus="1">
                <select
                    name="pharmacy_supplier_id"
                    id="invoice-supplier"
                    class="invoice-master-select-sr js-invoice-supplier"
                    required
                    aria-required="true"
                    tabindex="-1"
                    aria-hidden="true"
                >
                    <option value="">—</option>
                    @foreach ($debitNoteSuppliers as $supplier)
                        <option
                            value="{{ $supplier->id }}"
                            data-phone="{{ $supplier->mobile ?? '' }}"
                            data-address="{{ $supplier->address ?? '' }}"
                            @selected((string) $selectedSupplierId === (string) $supplier->id)
                        >{{ $supplier->name }}</option>
                    @endforeach
                </select>
                <input
                    type="text"
                    id="invoice-supplier-search"
                    class="js-master-combobox-search"
                    value="{{ $selectedSupplierName }}"
                    placeholder=""
                    autocomplete="off"
                    aria-autocomplete="list"
                    aria-expanded="false"
                    aria-required="true"
                >
                <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
            </div>
        </td>
        <td class="invoice-header-label">Address</td>
        <td class="invoice-header-value">
            <input name="address" id="invoice-address" value="{{ old('address', $invoice->address) }}">
        </td>
        <td class="invoice-header-label">Invoice Date</td>
        <td class="invoice-header-value">
            <input type="date" name="invoice_date" id="invoice-date" value="{{ $invoiceDateValue }}">
        </td>
        <td class="invoice-header-label">Payment Mode</td>
        <td class="invoice-header-value">
            <select name="payment_mode" id="payment-mode">
                @foreach (['cash','credit','upi','card','cheque'] as $mode)
                    <option value="{{ $mode }}" @selected(old('payment_mode', $invoice->payment_mode ?: 'cash') === $mode)>{{ ucfirst($mode) }}</option>
                @endforeach
            </select>
        </td>
    </tr>
    <tr>
        <td class="invoice-header-label">Invoice Number</td>
        <td class="invoice-header-value">
            @php
                $selectedSourceLabel = '';
                foreach ($debitNoteSourceInvoices as $si) {
                    if ((string) $selectedSourceSupplierInvoiceId === (string) $si->id) {
                        $selectedSourceLabel = $si->displayNumber()
                            .' · '.(optional($si->invoice_date)->format('d/m/Y') ?: '—')
                            .' · ₹'.number_format((float) $si->total, 2);
                        break;
                    }
                }
                if ($selectedSourceLabel === '' && old('previous_invoice', $invoice->previous_invoice)) {
                    $selectedSourceLabel = (string) old('previous_invoice', $invoice->previous_invoice);
                }
            @endphp
            <div class="cci-invoice-lookup" data-debit-source="1">
                <input type="hidden" name="source_supplier_invoice_id" id="source-supplier-invoice" value="{{ $selectedSourceSupplierInvoiceId ?: '' }}">
                <input
                    type="text"
                    id="source-supplier-invoice-search"
                    class="cci-lookup-search"
                    list="debit-previous-invoice-options"
                    value="{{ $selectedSourceLabel }}"
                    placeholder="Type supplier invoice number…"
                    autocomplete="off"
                    title="Supplier invoice number"
                >
                <datalist id="debit-previous-invoice-options">
                    @foreach ($debitNoteSourceInvoices as $si)
                        @php
                            $siLabel = $si->displayNumber()
                                .' · '.(optional($si->invoice_date)->format('d/m/Y') ?: '—')
                                .' · ₹'.number_format((float) $si->total, 2);
                        @endphp
                        <option value="{{ $siLabel }}" data-id="{{ $si->id }}" data-number="{{ $si->displayNumber() }}"></option>
                    @endforeach
                </datalist>
            </div>
            <input type="hidden" name="previous_invoice" id="debit-previous-invoice" value="{{ old('previous_invoice', $invoice->previous_invoice) }}">
        </td>
        <td class="invoice-header-label">Invoice Amt</td>
        <td class="invoice-header-value">
            <input
                type="number"
                step="0.01"
                name="invoice_amount"
                id="debit-invoice-amount"
                value="{{ number_format((float) old('invoice_amount', $invoice->invoice_amount ?? $invoice->total ?? 0), 2, '.', '') }}"
                readonly
            >
        </td>
        <td class="invoice-header-label">Delivery Date</td>
        <td class="invoice-header-value">
            <input type="text" class="rpt-date-input" name="delivery_date" id="delivery-date" value="{{ $deliveryDateValue }}" placeholder="DD/MM/YYYY" autocomplete="off">
        </td>
        <td class="invoice-header-label">PO Number</td>
        <td class="invoice-header-value">
            <input type="text" name="po_number" id="po-number" value="{{ old('po_number', $invoice->po_number) }}" autocomplete="off">
        </td>
    </tr>
    <tr>
        <td class="invoice-header-label">Remark</td>
        <td class="invoice-header-value" colspan="7">
            <textarea
                name="expense_note"
                id="invoice-expense-note"
                class="debit-note-remark-box"
                rows="2"
                placeholder="Remark"
                autocomplete="off"
            >{{ old('expense_note', old('remarks', $invoice->expense_note ?? '')) }}</textarea>
        </td>
    </tr>
    </tbody>
</table>
<input type="hidden" name="gst_type" value="{{ old('gst_type', $invoice->gst_type ?: 'plus') }}">
<input type="hidden" name="expiry_medicine" value="0">

@push('styles')
<style>
.rpt-date-wrap { position: relative; display: block; width: 100%; }
.rpt-date-wrap .rpt-date-input { width: 100%; padding-right: 2.35rem !important; box-sizing: border-box; }
.rpt-date-wrap .rpt-date-native { position: absolute; opacity: 0; pointer-events: none; width: 1px; height: 1px; left: 0; bottom: 0; border: 0; padding: 0; margin: 0; }
.rpt-date-wrap .rpt-date-cal-btn { position: absolute; top: 50%; right: 0.2rem; transform: translateY(-50%); width: 30px; height: 30px; border: 0; border-radius: 4px; background: transparent; color: #475569; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; }
</style>
@endpush

@push('scripts')
<script src="{{ asset('js/pharmacy/report-date-picker.js') }}?v={{ @filemtime(public_path('js/pharmacy/report-date-picker.js')) ?: time() }}"></script>
@endpush
