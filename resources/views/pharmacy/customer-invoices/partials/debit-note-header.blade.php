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
    $deliveryDateValue = old('delivery_date', optional($invoice->delivery_date)->toDateString() ?? '');
    $selectedResponsibleId = old('responsible_person_id', $invoice->responsible_person_id);
    $selectedResponsibleName = '';
    foreach ($responsibles as $r) {
        if ((string) $selectedResponsibleId === (string) $r->id) {
            $selectedResponsibleName = $r->name;
            break;
        }
    }
@endphp
{{-- Debit note header: supplier-style two-row layout. --}}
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
                    placeholder="Type to filter supplier…"
                    autocomplete="off"
                    autofocus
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
        <td class="invoice-header-label">Previous Invoice</td>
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
                    placeholder="Type previous invoice number…"
                    autocomplete="off"
                    title="Type to search previous supplier invoice"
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
    </tr>
    <tr>
        <td class="invoice-header-label">Invoice Number</td>
        <td class="invoice-header-value">
            <input type="text" value="{{ $invoice->exists ? $invoice->displayNumber() : 'NEW' }}" readonly>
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
            <input type="date" name="delivery_date" id="delivery-date" value="{{ $deliveryDateValue }}">
        </td>
        <td class="invoice-header-label">PO Number</td>
        <td class="invoice-header-value">
            <input type="text" name="po_number" id="po-number" value="{{ old('po_number', $invoice->po_number) }}" autocomplete="off">
        </td>
    </tr>
    <tr>
        <td class="invoice-header-label" id="responsible-label">Responsible</td>
        <td class="invoice-header-value">
            <div class="invoice-master-combobox">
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
                    placeholder="Type to filter…"
                    autocomplete="off"
                    aria-autocomplete="list"
                    aria-expanded="false"
                >
                <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
            </div>
        </td>
        <td class="invoice-header-label">Payment Mode</td>
        <td class="invoice-header-value">
            <select name="payment_mode" id="payment-mode">
                @foreach (['cash','credit','upi','card','cheque'] as $mode)
                    <option value="{{ $mode }}" @selected(old('payment_mode', $invoice->payment_mode ?: 'cash') === $mode)>{{ ucfirst($mode) }}</option>
                @endforeach
            </select>
        </td>
        <td class="invoice-header-label">GST Type</td>
        <td class="invoice-header-value">
            <select name="gst_type">
                <option value="minus" @selected(old('gst_type', $invoice->gst_type ?: 'minus') === 'minus')>GST MINUS</option>
                <option value="plus" @selected(old('gst_type', $invoice->gst_type) === 'plus')>GST PLUS</option>
            </select>
        </td>
        <td class="invoice-header-label">Phone No</td>
        <td class="invoice-header-value">
            <input name="phone_no" id="invoice-phone" value="{{ old('phone_no', $invoice->phone_no) }}">
        </td>
    </tr>
    </tbody>
</table>
<input type="hidden" name="expiry_medicine" value="0">
