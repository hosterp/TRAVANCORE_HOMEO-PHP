@extends('layouts.pharmacy')

@section('title', $invoice->invoice_number ?? 'Invoice')

@section('content')
@php
    $prefix = $routePrefix ?? 'customer-invoices';
    $invoiceState = strtolower((string) ($invoice->state ?? 'draft'));
    $isPaidInvoice = strtolower((string) ($invoice->payment_state ?? '')) === 'paid'
        || $invoiceState === 'paid';
    // Debit notes (and any paid bill): show Paid after payment, not only "posted".
    $statusBadge = $isPaidInvoice ? 'paid' : ($invoice->state ?? 'draft');
    $canCancel = $invoiceState !== 'cancelled'
        && (in_array($invoiceState, ['draft', 'holding', 'posted', 'paid'], true) || $isPaidInvoice);
    $canRebill = $isPaidInvoice
        && $invoiceState !== 'cancelled'
        && ! $invoice->is_holding_invoice
        && ! $invoice->is_packing_invoice
        && ! $invoice->is_quotation_invoice
        && ! $invoice->is_credit_note
        && ! $invoice->is_debit_note;
@endphp
<div class="list-page invoice-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $invoice->displayNumber() }}</h1>
            <p class="list-page-subtitle">
                {{ $invoice->customer?->name ?? ($invoice->supplier?->name ?? 'Walk-in') }}
                @if ($invoice->doctor) · Doctor: {{ $invoice->doctor->name }} @endif
                · {{ strtoupper($invoice->gst_type) }}
                · {{ ucfirst($invoice->payment_mode) }}
                @if ($invoice->sequence_name) · {{ $invoice->sequence_name }} @endif
            </p>
        </div>
        <div class="header-actions cci-actions">
            <span class="badge badge-{{ str_replace(' ', '-', strtolower((string) $statusBadge)) }} badge-lg" data-status-badge="{{ strtolower((string) $statusBadge) }}">
                {{ $statusBadge }}
            </span>
            @if ($canCancel)
                <button type="button" class="btn-danger js-open-cancel-wizard" id="btn-cancel-invoice">Cancel Invoice</button>
            @endif
            <a class="btn-secondary" id="btn-print-invoice" href="{{ route('customer-invoices.print', $invoice) }}" target="_blank">Print Invoice(F10)</a>
            @if ($canRebill)
                <form method="post" action="{{ route($prefix.'.rebill', $invoice) }}" class="inline-action">
                    @csrf
                    <button type="submit" class="btn-secondary btn-rebill" id="btn-rebill-invoice">Rebill</button>
                </form>
            @endif
            @if ($invoiceState !== 'cancelled')
                <a class="btn-ghost" href="{{ route($prefix.'.edit', $invoice) }}">Edit</a>
            @endif
            <a class="btn-ghost" href="{{ route($prefix.'.index') }}">Back</a>
        </div>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash flash-error">
            <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="invoice-summary-cards">
        <div class="summary-card">
            <span class="summary-label">Subtotal</span>
            <strong>₹ {{ number_format($invoice->subtotal, 2) }}</strong>
        </div>
        <div class="summary-card">
            <span class="summary-label">CGST / SGST</span>
            <strong>₹ {{ number_format($invoice->cgst, 2) }} / {{ number_format($invoice->sgst, 2) }}</strong>
        </div>
        <div class="summary-card highlight">
            <span class="summary-label">Grand Total</span>
            <strong>₹ {{ number_format($invoice->total, 2) }}</strong>
        </div>
        <div class="summary-card">
            <span class="summary-label">Balance</span>
            <strong>₹ {{ number_format($invoice->balance, 2) }}</strong>
        </div>
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Medicine</th>
                    <th>Batch</th>
                    <th class="num">MRP</th>
                    <th class="num">Qty</th>
                    <th class="num">Tax %</th>
                    <th class="num">Tax Amt</th>
                    <th class="num">Total</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($invoice->lines as $line)
                    <tr data-line-id="{{ $line->id }}" data-entry-stock-id="{{ $line->entry_stock_id }}">
                        <td class="cell-strong">{{ $line->medicine?->name }}</td>
                        <td>{{ $line->batch }}</td>
                        <td class="num">{{ number_format($line->mrp, 2) }}</td>
                        <td class="num">{{ number_format($line->qty, 2) }}</td>
                        <td class="num">{{ number_format($line->tax_percent, 2) }}</td>
                        <td class="num">{{ number_format($line->tax_amt, 2) }}</td>
                        <td class="num cell-strong">{{ number_format($line->total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-row">No line items.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="invoice-actions-bar">
        @if ($invoiceState !== 'cancelled')
            <a class="btn-ghost" href="{{ route($prefix.'.edit', $invoice) }}">Edit</a>
        @endif
        @if (! in_array($invoiceState, ['posted', 'cancelled', 'paid'], true))
            @if (! $invoice->is_holding_invoice)
                <form method="post" action="{{ route('customer-invoices.hold', $invoice) }}" class="inline-action">
                    @csrf
                    <div class="password-field password-field-inline">
                        <input type="password" name="password" placeholder="Password to hold" required data-password-field="1">
                        <button type="button" class="password-toggle" aria-label="Show password" tabindex="-1"><i class="fa fa-eye"></i></button>
                    </div>
                    <button class="btn-secondary" type="submit">Save As Holding Invoice</button>
                </form>
            @endif
            <form method="post" action="{{ route('customer-invoices.post', $invoice) }}" class="inline-action">
                @csrf
                <button class="btn-primary" type="submit">Post</button>
            </form>
        @endif
        <a class="btn-secondary" href="{{ route('customer-invoices.print', $invoice) }}" target="_blank">Print Invoice(F10)</a>
        @if ($canRebill)
            <form method="post" action="{{ route($prefix.'.rebill', $invoice) }}" class="inline-action">
                @csrf
                <button type="submit" class="btn-secondary btn-rebill">Rebill</button>
            </form>
        @endif
    </div>

    @if ($canCancel)
        @include('pharmacy.customer-invoices.partials.staff-password-wizard', [
            'wizardId' => 'cancel-password-wizard',
            'title' => 'Cancel Invoice',
            'formId' => 'cancel-password-form',
            'action' => route('customer-invoices.cancel', $invoice),
            'submitLabel' => 'Cancel Invoice',
        ])
    @endif
</div>

{{-- Browser popup print module: same overlay/preview used by the invoice form (F10). --}}
<div
    id="invoice-print-overlay"
    hidden
    aria-hidden="true"
    aria-label="Print invoice"
    style="position:fixed;inset:0;z-index:100000;background:#fff;flex-direction:column;display:none;"
>
    <div style="flex:0 0 auto;display:flex;justify-content:flex-end;gap:0.5rem;padding:0.5rem 0.75rem;background:#0f172a;">
        <button type="button" id="invoice-print-overlay-print" class="btn-primary" style="margin:0;">Print</button>
        <button type="button" id="invoice-print-overlay-close" class="btn-primary" style="margin:0;">Close</button>
    </div>
    <iframe
        id="invoice-print-frame"
        title="Print invoice"
        src="about:blank"
        style="flex:1 1 auto;width:100%;height:100%;border:0;background:#fff;"
    ></iframe>
</div>
<style>
    /* While the browser's native print dialog is open, hide the preview
       behind it so the printed sheet is the only thing on screen. */
    #invoice-print-overlay.is-native-printing > div,
    #invoice-print-overlay.is-native-printing > iframe {
        visibility: hidden;
    }
</style>
@endsection

@push('scripts')
<script>
(function () {
    var overlay = document.getElementById('invoice-print-overlay');
    var frame = document.getElementById('invoice-print-frame');
    if (!overlay || !frame) {
        return;
    }

    var printPending = false;
    var nativePrintPending = false;

    function withHtmlPrintParam(path) {
        if (!path || path === 'about:blank') {
            return path;
        }
        if (String(path).indexOf('html=1') !== -1) {
            return path;
        }
        return String(path) + (String(path).indexOf('?') === -1 ? '?' : '&') + 'html=1';
    }

    function triggerFramePrint() {
        nativePrintPending = true;
        try {
            if (frame.contentWindow) {
                frame.contentWindow.focus();
                frame.contentWindow.print();
                window.setTimeout(function () {
                    if (nativePrintPending && !overlay.hidden && !document.hasFocus()) {
                        hidePreviewForNativePrint();
                    }
                }, 500);
            }
        } catch (err) {}
    }

    // Blank the preview while the native print dialog is open over it, so the
    // printed sheet stays in front instead of a duplicate invoice page behind.
    function hidePreviewForNativePrint() {
        if (nativePrintPending && !overlay.hidden) {
            overlay.classList.add('is-native-printing');
        }
    }

    window.addEventListener('blur', hidePreviewForNativePrint);

    window.addEventListener('focus', function () {
        nativePrintPending = false;
        overlay.classList.remove('is-native-printing');
    });

    function closeOverlay() {
        printPending = false;
        nativePrintPending = false;
        overlay.hidden = true;
        overlay.setAttribute('aria-hidden', 'true');
        overlay.style.display = 'none';
        overlay.classList.remove('is-native-printing');
        frame.src = 'about:blank';
    }

    function openOverlay(href) {
        if (!href) {
            return false;
        }
        var path;
        try {
            var url = new URL(href, window.location.origin);
            path = url.pathname + (url.search || '');
        } catch (err) {
            path = String(href).split('#')[0];
        }
        path = withHtmlPrintParam(path);

        printPending = true;
        overlay.hidden = false;
        overlay.setAttribute('aria-hidden', 'false');
        overlay.style.display = 'flex';

        frame.onload = function () {
            if (printPending) {
                printPending = false;
                triggerFramePrint();
            }
        };

        if (frame.getAttribute('src') === path) {
            // Force a reload so a second F10 prints again.
            frame.src = 'about:blank';
            window.setTimeout(function () {
                frame.src = path;
            }, 0);
            return true;
        }
        frame.src = path;
        return true;
    }

    window.openInvoicePrintOverlay = openOverlay;

    document.querySelectorAll('.js-print-invoice').forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            openOverlay(link.getAttribute('href'));
        });
    });

    var printBtn = document.getElementById('invoice-print-overlay-print');
    if (printBtn) {
        printBtn.addEventListener('click', function () {
            triggerFramePrint();
        });
    }

    var closeBtn = document.getElementById('invoice-print-overlay-close');
    if (closeBtn) {
        closeBtn.addEventListener('click', closeOverlay);
    }

    // The print preview posts this when its own Cancel / Escape is used.
    window.addEventListener('message', function (event) {
        var data = event.data || {};
        if (data.type === 'pharmacy-print-done') {
            closeOverlay();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !overlay.hidden) {
            closeOverlay();
        }
    });
})();

(function () {
    var wizard = document.getElementById('cancel-password-wizard');
    if (wizard) {
        var passwordInput = document.getElementById('cancel-password-wizard-password');
        function openWizard() {
            wizard.hidden = false;
            wizard.setAttribute('aria-hidden', 'false');
            document.body.classList.add('pay-modal-open');
            if (passwordInput) {
                passwordInput.value = '';
                passwordInput.focus();
            }
        }
        function closeWizard() {
            wizard.hidden = true;
            wizard.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('pay-modal-open');
        }
        document.querySelectorAll('.js-open-cancel-wizard').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                openWizard();
            });
        });
        document.querySelectorAll('.js-close-cancel-password-wizard').forEach(function (el) {
            el.addEventListener('click', closeWizard);
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'F10') {
            e.preventDefault();
            var printBtn = document.getElementById('btn-print-invoice');
            if (!printBtn) {
                return;
            }
            if (typeof window.openInvoicePrintOverlay === 'function') {
                window.openInvoicePrintOverlay(printBtn.getAttribute('href'));
                return;
            }
            if (printBtn.href) {
                window.open(printBtn.href, '_blank');
            }
        }
    });
})();
</script>
@endpush

@include('pharmacy.partials.highlight-invoice-line')
