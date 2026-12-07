@extends('layouts.pharmacy')

@section('title', 'Open Search')

@push('styles')
<style>
    .cci-open-search-page .cci-open-search-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 0.75rem 1rem;
        margin-bottom: 1rem;
        padding: 0.85rem 1rem;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #f8fafc;
    }
    .cci-open-search-page .cci-open-search-field {
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
        min-width: 11rem;
        flex: 1 1 11rem;
    }
    .cci-open-search-page .cci-open-search-field label {
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #334155;
    }
    .cci-open-search-page .cci-open-search-field select,
    .cci-open-search-page .cci-open-search-field input {
        height: 36px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 0 0.55rem;
        background: #fff;
        color: #0f172a;
        font: inherit;
        box-sizing: border-box;
    }
    .cci-open-search-page .cci-open-search-actions {
        display: flex;
        align-items: flex-end;
        margin-left: auto;
    }
    .cci-invoice-wizard {
        position: fixed;
        inset: 0;
        z-index: 100000;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.25rem;
        background: rgba(15, 23, 42, 0.45);
    }
    .cci-invoice-wizard[hidden] {
        display: none !important;
    }
    .cci-invoice-wizard-dialog {
        display: flex;
        flex-direction: column;
        width: min(1100px, 94vw);
        height: min(85vh, 900px);
        border-radius: 14px;
        overflow: hidden;
        background: #fff;
        box-shadow: 0 24px 60px rgba(15, 23, 42, 0.35);
    }
    .cci-invoice-wizard-head {
        flex: 0 0 auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.55rem 0.85rem;
        background: #0f172a;
        color: #fff;
    }
    .cci-invoice-wizard-head h2 {
        margin: 0;
        font-size: 0.95rem;
        font-weight: 700;
    }
    .cci-invoice-wizard-close {
        border: none;
        border-radius: 8px;
        padding: 0.4rem 0.9rem;
        background: #e2e8f0;
        color: #0f172a;
        font-weight: 700;
        cursor: pointer;
    }
    .cci-invoice-wizard iframe {
        flex: 1 1 auto;
        width: 100%;
        border: 0;
        background: #fff;
    }
</style>
@endpush

@section('content')
<div class="list-page cci-open-search-page">
    <div class="list-page-header">
        <div>
            <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;margin-bottom:0.35rem">
                <a class="btn-ghost btn-sm" href="{{ $backUrl }}">Back</a>
                <p class="list-page-subtitle" style="margin:0">
                    {{ $type === 'packing' ? 'Packing Slips' : ($type === 'holding' ? 'Holding Invoices' : 'Customer Invoices') }}
                </p>
            </div>
            <h1 class="list-page-title">Open Search</h1>
        </div>
    </div>

    <form method="get" action="{{ route('customer-invoices.open-search') }}" class="cci-open-search-toolbar">
        @if (! empty($filters['from']))
            <input type="hidden" name="from" value="{{ $filters['from'] }}">
        @endif

        <div class="cci-open-search-field">
            <label for="open-search-type">Type</label>
            <select id="open-search-type" name="type">
                <option value="customer" @selected($type === 'customer')>Customer Invoice</option>
                <option value="holding" @selected($type === 'holding')>Holding Invoice</option>
                <option value="packing" @selected($type === 'packing')>Packing Slip</option>
            </select>
        </div>

        @php
            $selectedCustomerName = '';
            foreach ($customers as $customerOption) {
                if ((string) ($filters['pharmacy_customer_id'] ?? '') === (string) $customerOption->id) {
                    $selectedCustomerName = $customerOption->name;
                    break;
                }
            }
        @endphp
        <div class="cci-open-search-field">
            <label for="open-search-customer-search">Customer</label>
            <div
                class="invoice-master-combobox"
                data-options-url="{{ route('masters.customers.options') }}"
                data-create-url="{{ route('masters.customers.quick-store') }}"
                data-edit-url="{{ route('masters.customers.quick-update', ['customer' => '__ID__']) }}"
            >
                <select
                    id="open-search-customer"
                    name="pharmacy_customer_id"
                    class="invoice-master-select-sr"
                    tabindex="-1"
                    aria-hidden="true"
                >
                    <option value="">—</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" @selected((string) ($filters['pharmacy_customer_id'] ?? '') === (string) $customer->id)>
                            {{ $customer->name }}
                        </option>
                    @endforeach
                </select>
                <input
                    type="text"
                    id="open-search-customer-search"
                    class="js-master-combobox-search"
                    value="{{ $selectedCustomerName }}"
                    placeholder="Type to filter or add…"
                    autocomplete="off"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-expanded="false"
                >
                <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
            </div>
        </div>

        <div class="cci-open-search-field">
            <label for="open-search-date-from">Date From</label>
            <input id="open-search-date-from" type="date" name="date_from" value="{{ $filters['date_from'] }}">
        </div>

        <div class="cci-open-search-field">
            <label for="open-search-date-to">Date To</label>
            <input id="open-search-date-to" type="date" name="date_to" value="{{ $filters['date_to'] }}">
        </div>

        <div class="cci-open-search-actions">
            {{-- Hidden keeps search=1 even if a submitter is disabled mid-submit. --}}
            <input type="hidden" name="search" value="1">
            <button class="btn-primary" type="submit">Get Invoice Details</button>
        </div>
    </form>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>{{ $type === 'packing' ? 'Packing Slip' : 'Invoice Number' }}</th>
                    <th>Customer</th>
                    <th>Invoice Date</th>
                    <th class="num">Balance</th>
                    <th class="num">Total</th>
                    <th>Open</th>
                    <th>Add All Lines</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($invoices as $invoice)
                    <tr>
                        <td class="cell-strong">{{ $invoice->displayNumber() }}</td>
                        <td>{{ $invoice->customer?->name ?: 'Walk-in' }}</td>
                        <td>{{ optional($invoice->invoice_date)->format('d/m/Y') ?: '—' }}</td>
                        <td class="num">{{ number_format((float) $invoice->outstandingBalance(), 2) }}</td>
                        <td class="num">{{ number_format((float) ($invoice->total ?? 0), 2) }}</td>
                        <td>
                            @php
                                $openInvoiceRoute = $type === 'packing'
                                    ? 'packing-slips.edit'
                                    : ($type === 'holding' ? 'holding-invoices.edit' : ($invoice->isB2bBill() ? 'b2b-invoices.edit' : 'customer-invoices.edit'));
                                $openInvoiceUrl = route($openInvoiceRoute, $invoice).'?readonly=1';
                            @endphp
                            <a
                                class="btn-ghost btn-sm js-open-invoice-wizard"
                                href="{{ $openInvoiceUrl }}"
                                data-invoice-url="{{ $openInvoiceUrl }}"
                            >Open Invoice</a>
                        </td>
                        <td>
                            @if (! empty($filters['from']) && (int) $filters['from'] !== (int) $invoice->id)
                                <form
                                    method="post"
                                    action="{{ route('customer-invoices.add-lines-from', ['customer_invoice' => $filters['from'], 'source' => $invoice->id]) }}"
                                    onsubmit="return confirm('Replace current draft lines with lines from {{ $invoice->displayNumber() }}?')"
                                >
                                    @csrf
                                    <button type="submit" class="btn-primary btn-sm">Add All Invoice Line</button>
                                </form>
                            @elseif (! empty($filters['from']))
                                <span class="text-muted">—</span>
                            @else
                                <a
                                    class="btn-ghost btn-sm js-open-invoice-wizard"
                                    href="{{ route($openInvoiceRoute, $invoice).'?readonly=1' }}"
                                    data-invoice-url="{{ route($openInvoiceRoute, $invoice).'?readonly=1' }}"
                                >Open Invoice</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty-row">
                            @if ($runSearch)
                                No invoices found for this filter.
                            @else
                                Choose filters and click Get Invoice Details.
                            @endif
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="cci-invoice-wizard" id="cci-invoice-wizard" hidden aria-hidden="true">
    <div class="cci-invoice-wizard-dialog" role="dialog" aria-modal="true" aria-label="Invoice preview">
        <div class="cci-invoice-wizard-head">
            <h2>Invoice</h2>
            <button type="button" class="cci-invoice-wizard-close" id="cci-invoice-wizard-close">Close</button>
        </div>
        <iframe id="cci-invoice-wizard-frame" title="Invoice" src="about:blank"></iframe>
    </div>
</div>

<script src="{{ asset('js/pharmacy/invoice-master-combobox.js') }}?v={{ @filemtime(public_path('js/pharmacy/invoice-master-combobox.js')) ?: time() }}"></script>
<script>
(function () {
    if (window.PharmacyInvoiceMasterCombobox) {
        window.PharmacyInvoiceMasterCombobox.bindAll(document);
        window.PharmacyInvoiceMasterCombobox.refreshAllOptions(false);
    }
})();
</script>

<script>
(function () {
    var wizard = document.getElementById('cci-invoice-wizard');
    var frame = document.getElementById('cci-invoice-wizard-frame');
    var closeBtn = document.getElementById('cci-invoice-wizard-close');
    if (!wizard || !frame) {
        return;
    }

    function closeWizard() {
        wizard.hidden = true;
        wizard.setAttribute('aria-hidden', 'true');
        frame.src = 'about:blank';
        document.body.classList.remove('pay-modal-open');
    }

    function openWizard(url) {
        if (!url) {
            return;
        }
        // Load the invoice form inside a small popup: no full-page reload/buffering.
        frame.src = url;
        wizard.hidden = false;
        wizard.removeAttribute('hidden');
        wizard.setAttribute('aria-hidden', 'false');
        document.body.classList.add('pay-modal-open');
    }

    document.querySelectorAll('.js-open-invoice-wizard').forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            openWizard(link.getAttribute('data-invoice-url') || link.getAttribute('href'));
        });
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', function (e) {
            e.preventDefault();
            closeWizard();
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && wizard && !wizard.hidden) {
            closeWizard();
        }
    });
})();
</script>
@endsection
