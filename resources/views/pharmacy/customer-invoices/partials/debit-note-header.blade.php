@php
    $selectedCustomerId = old('pharmacy_customer_id', $invoice->pharmacy_customer_id);
    $selectedSourceCustomerInvoiceId = old('source_customer_invoice_id', $invoice->source_customer_invoice_id);
    $debitNoteSourceInvoices = $sourceCustomerInvoices ?? collect();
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
            <select
                name="pharmacy_customer_id"
                id="invoice-customer"
                autofocus
                required
                aria-required="true"
            >
                <option value="">— Select supplier —</option>
                @foreach ($customersCatalog as $c)
                    <option
                        value="{{ $c['id'] }}"
                        data-phone="{{ $c['phone'] ?? '' }}"
                        data-address="{{ $c['address'] ?? '' }}"
                        data-old-balance="{{ number_format((float) $c['old_balance'], 2, '.', '') }}"
                        data-credit-limit="{{ number_format((float) $c['credit_limit'], 2, '.', '') }}"
                        data-credit-used="{{ number_format((float) $c['credit_used'], 2, '.', '') }}"
                        data-credit-remaining="{{ number_format((float) $c['credit_remaining'], 2, '.', '') }}"
                        data-is-credit="{{ ! empty($c['is_credit_customer']) ? '1' : '0' }}"
                        @selected((string) $selectedCustomerId === (string) $c['id'])
                    >{{ $c['name'] }}</option>
                @endforeach
            </select>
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
                foreach ($debitNoteSourceInvoices as $ci) {
                    if ((string) $selectedSourceCustomerInvoiceId === (string) $ci->id) {
                        $selectedSourceLabel = $ci->displayNumber()
                            .' · '.(optional($ci->invoice_date)->format('d/m/Y') ?: '—')
                            .' · ₹'.number_format((float) $ci->total, 2);
                        break;
                    }
                }
                if ($selectedSourceLabel === '' && old('previous_invoice', $invoice->previous_invoice)) {
                    $selectedSourceLabel = (string) old('previous_invoice', $invoice->previous_invoice);
                }
            @endphp
            <div class="cci-invoice-lookup" data-debit-source="1">
                <input type="hidden" name="source_customer_invoice_id" id="source-customer-invoice" value="{{ $selectedSourceCustomerInvoiceId ?: '' }}">
                <input
                    type="text"
                    id="source-customer-invoice-search"
                    class="cci-lookup-search"
                    list="debit-previous-invoice-options"
                    value="{{ $selectedSourceLabel }}"
                    placeholder="Type previous invoice number…"
                    autocomplete="off"
                    title="Type to search previous invoice"
                >
                <datalist id="debit-previous-invoice-options">
                    @foreach ($debitNoteSourceInvoices as $ci)
                        @php
                            $ciLabel = $ci->displayNumber()
                                .' · '.(optional($ci->invoice_date)->format('d/m/Y') ?: '—')
                                .' · ₹'.number_format((float) $ci->total, 2);
                        @endphp
                        <option value="{{ $ciLabel }}" data-id="{{ $ci->id }}" data-number="{{ $ci->displayNumber() }}"></option>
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
