@extends('layouts.pharmacy')

@section('title', 'Open Search')

@push('styles')
<style>
    .si-open-search-page .si-open-search-toolbar {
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
    .si-open-search-page .si-open-search-field {
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
        min-width: 11rem;
        flex: 1 1 11rem;
    }
    .si-open-search-page .si-open-search-field label {
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #334155;
    }
    .si-open-search-page .si-open-search-field select,
    .si-open-search-page .si-open-search-field input {
        height: 36px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 0 0.55rem;
        background: #f3e8ff;
        color: #0f172a;
        font: inherit;
        box-sizing: border-box;
    }
    .si-open-search-page .si-open-search-field select:focus,
    .si-open-search-page .si-open-search-field input:focus {
        outline: none;
        border-color: #7c3aed;
        box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.25);
        background: #fff;
    }
    .si-open-search-page .si-open-search-actions {
        display: flex;
        align-items: flex-end;
        margin-left: auto;
    }
    .si-open-search-page .pro-table thead th {
        background: #2563eb;
        color: #fff;
        border-bottom-color: #1d4ed8;
        font-size: 0.72rem;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }
    .si-open-search-page .si-open-search-tabs {
        margin: 0 0 0.55rem;
        font-weight: 800;
        color: #1d4ed8;
        border-bottom: 2px solid #2563eb;
        display: inline-block;
        padding: 0.2rem 0.55rem 0.35rem;
    }
    .si-open-search-page .si-open-search-row-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem;
        align-items: center;
        white-space: nowrap;
    }
    .si-open-search-page .si-open-search-row-actions .btn-sm {
        font-size: 0.78rem;
        padding: 0.28rem 0.65rem;
        height: auto;
        min-height: 30px;
    }
    .si-bill-view-dialog {
        width: min(1100px, 96vw);
        max-height: calc(100vh - 2rem);
        display: flex;
        flex-direction: column;
    }
    .si-bill-view-header-actions {
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }
    .si-bill-view-body {
        overflow: auto;
        max-height: calc(100vh - 6rem);
        padding: 0.85rem 1rem 1.1rem;
        background: #f8fafc;
    }
    .si-bill-preview {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.75rem 0.85rem 1rem;
    }
    .si-bill-preview-topbar {
        margin-bottom: 0.85rem;
    }
    .si-bill-preview-header {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.65rem 1rem;
        margin-bottom: 0.85rem;
    }
    .si-bill-preview-span-2 { grid-column: span 2; }
    .si-bill-preview-label {
        font-size: 0.68rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #64748b;
        margin-bottom: 0.15rem;
    }
    .si-bill-preview-value {
        font-size: 0.9rem;
        color: #0f172a;
        font-weight: 600;
        word-break: break-word;
    }
    .si-bill-preview-lines {
        margin-bottom: 0.85rem;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
    }
    .si-bill-preview-lines .pro-table thead th {
        background: #2563eb;
        color: #fff;
        border-bottom-color: #1d4ed8;
        font-size: 0.68rem;
        text-transform: uppercase;
    }
    .si-bill-preview-footer {
        display: grid;
        grid-template-columns: minmax(12rem, 18rem) minmax(12rem, 16rem);
        justify-content: space-between;
        gap: 1rem;
        align-items: start;
    }
    @media (max-width: 900px) {
        .si-bill-preview-header { grid-template-columns: 1fr 1fr; }
        .si-bill-preview-span-2 { grid-column: span 2; }
        .si-bill-preview-footer { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
@php
    $backUrl = ! empty($filters['from'])
        ? route('supplier-invoices.edit', $filters['from'])
        : route('supplier-invoices.index');
    $crumb = $fromInvoice
        ? ($fromInvoice->displayNumber()
            .($fromInvoice->supplier?->name ? ' - '.$fromInvoice->supplier->name : '')
            .' - '.(optional($fromInvoice->invoice_date)->format('Y-m-d') ?: ''))
        : null;
@endphp
<div class="list-page si-open-search-page">
    <div class="list-page-header">
        <div>
            <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;margin-bottom:0.35rem">
                <a class="btn-ghost btn-sm" href="{{ $backUrl }}">Back</a>
                <p class="list-page-subtitle" style="margin:0">
                    Supplier Invoices
                    @if ($crumb)
                        / {{ $crumb }}
                    @endif
                </p>
            </div>
            <h1 class="list-page-title">Open Search</h1>
        </div>
    </div>

    <form method="get" action="{{ route('supplier-invoices.open-search') }}" class="si-open-search-toolbar">
        @if (! empty($filters['from']))
            <input type="hidden" name="from" value="{{ $filters['from'] }}">
        @endif

        <div class="si-open-search-field">
            <label for="open-search-supplier">Supplier</label>
            <select id="open-search-supplier" name="pharmacy_supplier_id">
                <option value="">—</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" @selected((string) ($filters['pharmacy_supplier_id'] ?? '') === (string) $supplier->id)>
                        {{ $supplier->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="si-open-search-field">
            <label for="open-search-type">Type</label>
            <select id="open-search-type" name="type">
                <option value="supplier" @selected(($filters['type'] ?? 'supplier') === 'supplier')>Supplier Invoice</option>
            </select>
        </div>

        <div class="si-open-search-field">
            <label for="open-search-date-from">Date From</label>
            <input id="open-search-date-from" type="date" name="date_from" value="{{ $filters['date_from'] }}">
        </div>

        <div class="si-open-search-field">
            <label for="open-search-date-to">Date To</label>
            <input id="open-search-date-to" type="date" name="date_to" value="{{ $filters['date_to'] }}">
        </div>

        <div class="si-open-search-actions">
            <button class="btn-primary" type="submit" name="search" value="1">Get Invoice Details</button>
        </div>
    </form>

    <div class="list-panel">
        <div class="si-open-search-tabs">Invoices</div>
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Invoice Number</th>
                    <th>Supplier</th>
                    <th>Invoice Date</th>
                    <th class="num">Balance</th>
                    <th class="num">SubTotal</th>
                    <th class="num">Total</th>
                    <th>View Invoice</th>
                    <th>Add All Invoice Line</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($invoices as $invoice)
                    <tr>
                        <td class="cell-strong">{{ $invoice->displayNumber() }}</td>
                        <td>{{ $invoice->supplier?->name ?: '—' }}</td>
                        <td>{{ optional($invoice->invoice_date)->format('d/m/Y') ?: '—' }}</td>
                        <td class="num">{{ number_format((float) ($invoice->balance ?? 0), 2) }}</td>
                        <td class="num">{{ number_format((float) ($invoice->subtotal ?? 0), 2) }}</td>
                        <td class="num">{{ number_format((float) ($invoice->total ?? 0), 2) }}</td>
                        <td>
                            <button
                                type="button"
                                class="btn-ghost btn-sm js-open-bill-view"
                                data-preview-url="{{ route('supplier-invoices.preview', $invoice) }}"
                                data-edit-url="{{ route('supplier-invoices.edit', $invoice) }}"
                                data-print-url="{{ route('supplier-invoices.print', $invoice) }}"
                                data-title="{{ $invoice->displayNumber() }}"
                            >View Invoice</button>
                        </td>
                        <td>
                            @if (! empty($filters['from']) && (int) $filters['from'] !== (int) $invoice->id)
                                <form
                                    method="post"
                                    action="{{ route('supplier-invoices.add-lines-from', ['supplier_invoice' => $filters['from'], 'source' => $invoice->id]) }}"
                                    class="si-open-search-row-actions"
                                    onsubmit="return confirm('Replace current draft lines with lines from {{ $invoice->displayNumber() }}?')"
                                >
                                    @csrf
                                    <button type="submit" class="btn-primary btn-sm">Add All Invoice Line</button>
                                </form>
                            @elseif (! empty($filters['from']))
                                <span class="text-muted">—</span>
                            @else
                                <a class="btn-ghost btn-sm" href="{{ route('supplier-invoices.edit', $invoice) }}">Open Invoice</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty-row">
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

    @include('pharmacy.supplier-invoices.partials.bill-view-modal')
</div>
@endsection

@push('scripts')
<script>
(function () {
    var modal = document.getElementById('si-bill-view-modal');
    var body = document.getElementById('si-bill-view-body');
    var title = document.getElementById('si-bill-view-title');
    var editLink = document.getElementById('si-bill-view-edit');
    var printLink = document.getElementById('si-bill-view-print');
    if (!modal || !body) {
        return;
    }

    function openBillView(btn) {
        var previewUrl = btn.getAttribute('data-preview-url');
        var editUrl = btn.getAttribute('data-edit-url');
        var printUrl = btn.getAttribute('data-print-url');
        var billTitle = btn.getAttribute('data-title') || 'Supplier Invoice';
        if (!previewUrl) {
            return;
        }

        if (title) {
            title.textContent = billTitle;
        }
        if (editLink) {
            if (editUrl) {
                editLink.href = editUrl;
                editLink.hidden = false;
            } else {
                editLink.hidden = true;
            }
        }
        if (printLink) {
            if (printUrl) {
                printLink.href = printUrl;
                printLink.hidden = false;
            } else {
                printLink.hidden = true;
            }
        }

        body.innerHTML = '<p class="text-muted">Loading bill…</p>';
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('pay-modal-open');

        fetch(previewUrl, {
            headers: {
                'Accept': 'text/html',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(function (res) {
                if (!res.ok) {
                    throw new Error('Could not load bill details.');
                }
                return res.text();
            })
            .then(function (html) {
                body.innerHTML = html;
            })
            .catch(function (err) {
                body.innerHTML = '<p class="flash flash-error" style="margin:0">' +
                    (err && err.message ? err.message : 'Could not load bill details.') +
                    '</p>';
            });
    }

    function closeBillView() {
        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('pay-modal-open');
        body.innerHTML = '<p class="text-muted" id="si-bill-view-loading">Loading bill…</p>';
    }

    document.querySelectorAll('.js-open-bill-view').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openBillView(btn);
        });
    });

    modal.querySelectorAll('.js-close-bill-view').forEach(function (el) {
        el.addEventListener('click', closeBillView);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hidden) {
            closeBillView();
        }
    });
})();
</script>
@endpush
