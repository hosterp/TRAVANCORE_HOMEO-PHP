@extends('layouts.pharmacy')

@section('title', $invoice->invoice_number ?? 'Invoice')

@section('content')
@php
    $prefix = $routePrefix ?? 'customer-invoices';
    $invoiceState = strtolower((string) ($invoice->state ?? 'draft'));
    $canCancel = $invoiceState !== 'cancelled'
        && (in_array($invoiceState, ['draft', 'holding', 'posted', 'paid'], true) || ($invoice->payment_state ?? '') === 'paid');
@endphp
<div class="list-page invoice-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $invoice->displayNumber() }}</h1>
            <p class="list-page-subtitle">
                {{ $invoice->customer?->name ?? 'Walk-in' }}
                @if ($invoice->doctor) · Doctor: {{ $invoice->doctor->name }} @endif
                · {{ strtoupper($invoice->gst_type) }}
                · {{ ucfirst($invoice->payment_mode) }}
                @if ($invoice->sequence_name) · {{ $invoice->sequence_name }} @endif
            </p>
        </div>
        <div class="header-actions cci-actions">
            <span class="badge badge-{{ str_replace(' ', '-', strtolower($invoice->state ?? 'draft')) }} badge-lg">
                {{ $invoice->state }}
            </span>
            @if ($invoice->pharmacy_customer_id)
                <a class="btn-secondary" href="#invoice-payment-history">Payment History</a>
            @endif
            @if ($canCancel)
                <button type="button" class="btn-danger js-open-cancel-wizard" id="btn-cancel-invoice">Cancel Invoice</button>
            @endif
            <a class="btn-secondary" id="btn-print-invoice" href="{{ route('customer-invoices.print', $invoice) }}" target="_blank">Print Invoice(F10)</a>
            @if (! in_array($invoiceState, ['posted', 'cancelled', 'paid'], true))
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
                    <tr>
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
        @if (! in_array($invoiceState, ['posted', 'cancelled', 'paid'], true))
            <a class="btn-ghost" href="{{ route($prefix.'.edit', $invoice) }}">Edit</a>
            <form method="post" action="{{ route('customer-invoices.verify', $invoice) }}" class="inline-action">
                @csrf
                <input type="password" name="password" placeholder="Staff password" required>
                <button class="btn-primary" type="submit">Verify</button>
            </form>
            @if (! $invoice->is_holding_invoice)
                <form method="post" action="{{ route('customer-invoices.hold', $invoice) }}" class="inline-action">
                    @csrf
                    <input type="password" name="password" placeholder="Password to hold" required>
                    <button class="btn-secondary" type="submit">Save As Holding Invoice</button>
                </form>
            @endif
            <form method="post" action="{{ route('customer-invoices.post', $invoice) }}" class="inline-action">
                @csrf
                <button class="btn-primary" type="submit">Post</button>
            </form>
        @endif
        <a class="btn-secondary" href="{{ route('customer-invoices.print', $invoice) }}" target="_blank">Print Invoice(F10)</a>
    </div>

    <div class="invoice-payment-history-wrap" id="invoice-payment-history-wrap">
        @include('pharmacy.partner-payments._history_tables', [
            'customer' => $paymentHistoryCustomer ?? $invoice->customer,
            'receipts' => $paymentReceipts ?? collect(),
            'lineHistory' => $paymentLineHistory ?? collect(),
            'totalAmount' => $paymentHistoryTotal ?? 0,
            'balanceAmount' => $paymentHistoryBalance ?? 0,
        ])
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
@endsection

@push('scripts')
<script>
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
            if (printBtn && printBtn.href) {
                window.open(printBtn.href, '_blank');
            }
        }
    });
})();
</script>
@endpush
