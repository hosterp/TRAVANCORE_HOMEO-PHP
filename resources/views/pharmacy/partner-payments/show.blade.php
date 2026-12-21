@extends('layouts.pharmacy')

@section('title', $payment->name ?? 'Customer Payment')

@section('content')
@php
    $state = strtolower((string) ($payment->state ?? 'draft'));
    $pipeline = ['draft', 'bounced', 'paid', 'confirmed', 'cancelled'];
    $customerName = trim(($payment->customer?->name ?? '—').($payment->customer?->place ? ', '.$payment->customer->place : ''));
    $totalAmount = (float) $payment->lines->sum('total'); // Grand total = all customer bills
    $balanceAmount = (float) $payment->lines->sum(fn ($line) => $line->selected ? $line->balance_after : $line->balance_due);
    $payAmount = (float) $payment->lines->sum('amount_to_pay');
    // Advance balance is the customer's remaining advance; used is this payment's advance portion.
    $advanceBalance = (float) ($payment->customer?->advance_amount ?? 0);
    $advanceUsed = in_array($state, ['cancelled', 'bounced'], true)
        ? 0.0
        : (float) ($payment->advance_used ?? 0);
    $oldBalance = max(0, (float) ($payment->old_balance ?? 0) - (float) ($payment->old_balance_paid ?? 0));
    if ($oldBalance === 0.0 && (float) ($payment->old_balance ?? 0) === 0.0) {
        $oldBalance = (float) ($payment->customer?->old_balance ?? 0);
    }
    $validatedBy = $payment->validated_by ?: ($payment->isConfirmed() ? (auth()->user()?->name ?? 'Administrator') : '—');
    $clearanceDate = optional($payment->deposit_date)->format('d/m/Y');
    $position = $nav['position'] ?? null;
    $totalCount = $nav['total'] ?? null;
@endphp
<div class="list-page payment-book customer-payment-page">
    <div class="cpay-toolbar">
        <div class="cpay-toolbar-left">
            <nav class="cpay-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('partner-payments.index') }}">Customer Payments</a>
                <span>/</span>
                <strong>{{ $payment->name ?? 'PAY' }}</strong>
            </nav>
            <div class="cpay-actions cpay-action-bar">
                <a class="odoo-btn-new" href="{{ route('partner-payments.create') }}">New</a>
                @if ($payment->isDraft())
                    <button type="button" class="btn-pay-bill js-open-cpay-pay-wizard">Pay Bill</button>
                @endif
                @if ($payment->isPaid())
                    <button type="button" class="btn-confirm-pay js-open-cpay-confirm-wizard">Confirm</button>
                @endif
                <a class="btn-primary" href="{{ route('partner-payments.print', ['partner_payment' => $payment, 'html' => 1, 'autoprint' => 1]) }}" target="_blank" rel="noopener">
                    <i class="fa fa-print"></i> Print
                </a>
                @if ($payment->pharmacy_customer_id)
                    <a class="btn-secondary" href="#invoice-payment-history" id="btn-payment-history">Payment History</a>
                @endif
                @if ($payment->isCheque() && ! $payment->isBounced() && $payment->state !== 'cancelled')
                    <button type="button" class="btn-bounce-cheque js-open-cpay-bounce-wizard">Bounce Cheque</button>
                    <form method="post" action="{{ route('partner-payments.clear-cheque', $payment) }}" class="inline-action">
                        @csrf
                        <button class="btn-clear-cheque" type="submit">Clear Cheque</button>
                    </form>
                @endif
                @if ($payment->isDraft())
                    <form method="post" action="{{ route('partner-payments.destroy', $payment) }}" class="inline-action" onsubmit="return confirm('Cancel this draft payment?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn-cancel-pay" type="submit">Cancel</button>
                    </form>
                    <a class="btn-ghost" href="{{ route('partner-payments.edit', $payment) }}">Edit</a>
                @elseif ($payment->isPaid() || $payment->isConfirmed())
                    <button type="button" class="btn-cancel-pay js-open-cpay-cancel-wizard">Cancel</button>
                @else
                    <a class="btn-cancel-pay" href="{{ route('partner-payments.index') }}">Cancel</a>
                @endif
            </div>
        </div>
        <div class="cpay-toolbar-right">
            <ol class="cpay-pipeline" aria-label="Payment status">
                @foreach ($pipeline as $step)
                    <li class="{{ $state === $step ? 'is-active' : '' }}{{ $state === 'confirmed' && $step === 'paid' ? 'is-done' : '' }}">
                        {{ $step === 'confirmed' ? 'confirmed' : ucfirst($step) }}
                    </li>
                @endforeach
            </ol>
            @if ($position && $totalCount)
                <div class="cpay-pager">
                    @if ($nav['prev'] ?? null)
                        <a class="cpay-pager-btn" href="{{ route('partner-payments.show', $nav['prev']) }}" title="Previous">&lsaquo;</a>
                    @else
                        <span class="cpay-pager-btn is-disabled">&lsaquo;</span>
                    @endif
                    <span>{{ $position }} / {{ $totalCount }}</span>
                    @if ($nav['next'] ?? null)
                        <a class="cpay-pager-btn" href="{{ route('partner-payments.show', $nav['next']) }}" title="Next">&rsaquo;</a>
                    @else
                        <span class="cpay-pager-btn is-disabled">&rsaquo;</span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    <header class="cpay-hero">
        <div class="cpay-hero-title">
            <i class="fa fa-credit-card" aria-hidden="true"></i>
            <div>
                <span class="cpay-hero-label">Customer Payment</span>
                <strong>{{ $payment->name ?? 'PAY' }}</strong>
            </div>
        </div>
        <div class="cpay-hero-balance">
            <span>Outstanding Balance</span>
            <strong>₹ {{ number_format($balanceAmount, 2) }}</strong>
        </div>
    </header>

    <div class="cpay-info-grid {{ $payment->isCheque() ? 'cpay-info-grid-3' : '' }}">
        <section class="cpay-card">
            <h2><i class="fa fa-user"></i> Customer &amp; Payment Info</h2>
            <dl class="cpay-fields">
                <div>
                    <dt>Customer</dt>
                    <dd>{{ $customerName }}</dd>
                </div>
                <div>
                    <dt>Resp. Person</dt>
                    <dd>{{ $payment->responsiblePerson?->name ?? '—' }}</dd>
                </div>
                <div>
                    <dt>Date</dt>
                    <dd>{{ optional($payment->date)->format('d/m/Y') ?? '—' }}</dd>
                </div>
                <div>
                    <dt>Clearance Date</dt>
                    <dd>
                        <span class="cpay-plain-input {{ $clearanceDate ? '' : 'is-empty' }}">{{ $clearanceDate ?: '' }}</span>
                    </dd>
                </div>
            </dl>
        </section>

        <section class="cpay-card">
            <h2><i class="fa fa-inr"></i> Financial Details</h2>
            <dl class="cpay-fields">
                <div>
                    <dt>Payment Amount</dt>
                    <dd>
                        <span class="cpay-amount-pill">₹ {{ number_format((float) $payment->received_amount, 2) }}</span>
                    </dd>
                </div>
                <div>
                    <dt>Advance Amt</dt>
                    <dd>{{ number_format($advanceBalance, 2) }}</dd>
                </div>
                <div>
                    <dt>Advance Used</dt>
                    <dd>{{ number_format($advanceUsed, 2) }}</dd>
                </div>
                <div>
                    <dt>Use Advance</dt>
                    <dd>
                        <label class="cpay-check">
                            <input type="checkbox" {{ $payment->use_advance ? 'checked' : '' }} disabled>
                        </label>
                    </dd>
                </div>
                <div>
                    <dt>Old Balance</dt>
                    <dd>{{ number_format($oldBalance, 2) }}</dd>
                </div>
                <div>
                    <dt>Pay Old Balance</dt>
                    <dd>
                        <label class="cpay-check">
                            <input type="checkbox" {{ $payment->paid_old_balance ? 'checked' : '' }} disabled>
                        </label>
                    </dd>
                </div>
                <div>
                    <dt>Payment Mode</dt>
                    <dd><span class="cpay-mode">{{ ucfirst($payment->payment_mode) }}</span></dd>
                </div>
                <div>
                    <dt>Validated By</dt>
                    <dd>{{ $validatedBy }}</dd>
                </div>
            </dl>
        </section>

        @if ($payment->isCheque())
            <section class="cpay-card">
                <h2><i class="fa fa-university"></i> Cheque Details</h2>
                <dl class="cpay-fields">
                    <div>
                        <dt>Cheque No</dt>
                        <dd>{{ $payment->cheque_no ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt>Bank</dt>
                        <dd>
                            @if ($payment->cheque_bank)
                                <a class="pdc-link" href="{{ route('masters.bank-details.index') }}">{{ $payment->cheque_bank }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt>Branch</dt>
                        <dd>{{ $payment->cheque_branch ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt>IFSC</dt>
                        <dd>{{ $payment->cheque_ifsc ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt>Credited To</dt>
                        <dd>{{ $payment->bankDetail?->bank_name ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt>Cheque Date</dt>
                        <dd>{{ optional($payment->cheque_date)->format('d/m/Y') ?: '—' }}</dd>
                    </div>
                </dl>
            </section>
        @endif
    </div>

    <div class="cpay-invoices list-panel">
        <div class="cpay-tab">Invoices</div>
        <div class="table-scroll">
            <table class="pro-table cpay-table">
                <thead>
                <tr>
                    <th>Number</th>
                    <th>Invoice Date</th>
                    <th class="num">Total</th>
                    <th class="num">Balance</th>
                    <th class="num">Pay Amount</th>
                    <th>Status</th>
                    <th>Responsible Person</th>
                    <th>Narration</th>
                    <th class="actions-col">Actions</th>
                    <th class="num">Select</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($payment->lines as $line)
                    @php
                        $invoice = $line->invoice;
                        $invoiceStatus = $invoice?->payment_state
                            ?: ($line->balance_after <= 0 ? 'paid' : ($line->amount_to_pay > 0 ? 'partially_paid' : 'not_paid'));
                        $statusLabel = str_replace('_', ' ', ucwords(str_replace('_', ' ', (string) $invoiceStatus)));
                        $phone = preg_replace('/\D+/', '', (string) ($payment->customer?->mobile ?: $payment->customer?->phone ?: ''));
                        $shareText = rawurlencode('Bill '.$line->invoice_number.' — Total ₹'.number_format((float) $line->total, 2).' — Balance ₹'.number_format((float) $line->balance_after, 2));
                        $waHref = $phone
                            ? 'https://wa.me/91'.ltrim($phone, '0').'?text='.$shareText
                            : 'https://wa.me/?text='.$shareText;
                    @endphp
                    <tr>
                        <td class="cell-strong">{{ $line->invoice_number }}</td>
                        <td>{{ optional($invoice?->invoice_date)->format('d/m/Y') ?? '—' }}</td>
                        <td class="num">₹ {{ number_format((float) $line->total, 2) }}</td>
                        <td class="num">₹ {{ number_format((float) $line->balance_after, 2) }}</td>
                        <td class="num">₹ {{ number_format((float) $line->amount_to_pay, 2) }}</td>
                        <td>
                            <span class="badge badge-{{ str_replace(' ', '-', strtolower((string) $invoiceStatus)) }}">
                                {{ $statusLabel }}
                            </span>
                        </td>
                        <td>{{ $invoice?->responsiblePerson?->name ?? $payment->responsiblePerson?->name ?? '—' }}</td>
                        <td>{{ $payment->remarks ?: '' }}</td>
                        <td class="actions-col cpay-row-actions">
                            @if ($invoice)
                                {{-- Row Print carries the payment so the invoice print can show amount paid + balance. --}}
                                <a class="btn-sm btn-secondary" href="{{ route('customer-invoices.print', ['customer_invoice' => $invoice, 'partner_payment' => $payment->id, 'html' => 1, 'autoprint' => 1]) }}" target="_blank" rel="noopener" title="Print">
                                    <i class="fa fa-print"></i> Print
                                </a>
                            @endif
                            <a class="btn-sm cpay-share" href="{{ $waHref }}" target="_blank" rel="noopener" title="Share bill on WhatsApp">
                                <i class="fa fa-whatsapp"></i> Share
                            </a>
                        </td>
                        <td class="num">
                            <input type="checkbox" {{ $line->selected ? 'checked' : '' }} disabled aria-label="Selected">
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="empty-row">No unpaid credit invoices for this customer.</td></tr>
                @endforelse
                </tbody>
                @if ($payment->lines->isNotEmpty())
                    <tfoot>
                    <tr>
                        <td colspan="2" class="cell-strong">Totals</td>
                        <td class="num cell-strong">₹ {{ number_format($totalAmount, 2) }}</td>
                        <td class="num cell-strong">₹ {{ number_format($balanceAmount, 2) }}</td>
                        <td class="num cell-strong">₹ {{ number_format($payAmount, 2) }}</td>
                        <td colspan="5"></td>
                    </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <aside class="cpay-footer-summary">
        <div><span>Total Amount</span><strong>₹ {{ number_format($totalAmount, 2) }}</strong></div>
        <div><span>Balance Amount</span><strong>₹ {{ number_format($balanceAmount, 2) }}</strong></div>
        <div><span>Validated By</span><strong>{{ $validatedBy }}</strong></div>
    </aside>

    <div class="invoice-payment-history-wrap" id="invoice-payment-history-wrap" hidden>
        @include('pharmacy.partner-payments._history_tables', [
            'customer' => $paymentHistoryCustomer ?? $payment->customer,
            'receipts' => $paymentReceipts ?? collect(),
            'lineHistory' => $paymentLineHistory ?? collect(),
            'totalAmount' => $paymentHistoryTotal ?? 0,
            'balanceAmount' => $paymentHistoryBalance ?? 0,
        ])
    </div>
</div>

@if ($payment->isDraft())
    @include('pharmacy.customer-invoices.partials.staff-password-wizard', [
        'wizardId' => 'cpay-pay-password-wizard',
        'title' => 'Staff Password — Pay Bill',
        'formId' => 'cpay-pay-password-form',
        'action' => route('partner-payments.allocate', $payment),
        'submitLabel' => 'Pay Bill',
    ])
@endif
@if ($payment->isPaid())
    @include('pharmacy.customer-invoices.partials.staff-password-wizard', [
        'wizardId' => 'cpay-confirm-password-wizard',
        'title' => 'Staff Password — Confirm',
        'formId' => 'cpay-confirm-password-form',
        'action' => route('partner-payments.confirm', $payment),
        'submitLabel' => 'Confirm',
    ])
@endif
@if ($payment->isPaid() || $payment->isConfirmed())
    @include('pharmacy.customer-invoices.partials.staff-password-wizard', [
        'wizardId' => 'cpay-cancel-password-wizard',
        'title' => 'Staff Password — Cancel',
        'formId' => 'cpay-cancel-password-form',
        'action' => route('partner-payments.cancel', $payment),
        'submitLabel' => 'Cancel Payment',
    ])
@endif
@if ($payment->isCheque() && ! $payment->isBounced() && $payment->state !== 'cancelled')
    @include('pharmacy.customer-invoices.partials.staff-password-wizard', [
        'wizardId' => 'cpay-bounce-password-wizard',
        'title' => 'Staff Password — Bounce Cheque',
        'formId' => 'cpay-bounce-password-form',
        'action' => route('partner-payments.bounce', $payment),
        'submitLabel' => 'Bounce Cheque',
    ])
@endif

@push('scripts')
<script>
(function () {
    var btn = document.getElementById('btn-payment-history');
    var wrap = document.getElementById('invoice-payment-history-wrap');
    if (btn && wrap) {
        function openHistoryTrees() {
            wrap.hidden = false;
            var section = document.getElementById('invoice-payment-history') || wrap;
            section.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        btn.addEventListener('click', function (event) {
            event.preventDefault();
            openHistoryTrees();
            if (window.history && window.history.replaceState) {
                window.history.replaceState(null, '', '#invoice-payment-history');
            }
        });

        if (window.location.hash === '#invoice-payment-history') {
            openHistoryTrees();
        }
    }

    function bindWizard(openSelector, wizardId) {
        var wizard = document.getElementById(wizardId);
        if (!wizard) {
            return;
        }
        var passwordInput = wizard.querySelector('input[data-password-field]') || wizard.querySelector('input[type="password"]');
        document.querySelectorAll(openSelector).forEach(function (el) {
            el.addEventListener('click', function () {
                wizard.hidden = false;
                wizard.setAttribute('aria-hidden', 'false');
                if (passwordInput) {
                    passwordInput.value = '';
                    passwordInput.focus();
                }
            });
        });
        wizard.querySelectorAll('.js-close-' + wizardId).forEach(function (el) {
            el.addEventListener('click', function () {
                wizard.hidden = true;
                wizard.setAttribute('aria-hidden', 'true');
            });
        });
    }

    bindWizard('.js-open-cpay-pay-wizard', 'cpay-pay-password-wizard');
    bindWizard('.js-open-cpay-confirm-wizard', 'cpay-confirm-password-wizard');
    bindWizard('.js-open-cpay-cancel-wizard', 'cpay-cancel-password-wizard');
    bindWizard('.js-open-cpay-bounce-wizard', 'cpay-bounce-password-wizard');

    // F12: open Pay Bill / Confirm (whichever the payment state offers), then press
    // the open wizard's confirm button on the next press.
    document.addEventListener('keydown', function (event) {
        if (event.key !== 'F12' || event.shiftKey || event.ctrlKey || event.altKey || event.metaKey) {
            return;
        }
        event.preventDefault();
        var openWizard = document.querySelector('.pay-modal[id^="cpay-"]:not([hidden])');
        if (openWizard) {
            var confirmButton = openWizard.querySelector('button[type="submit"]');
            if (confirmButton) {
                confirmButton.click();
            }
            return;
        }
        var actionButton = document.querySelector('.js-open-cpay-confirm-wizard')
            || document.querySelector('.js-open-cpay-pay-wizard');
        if (actionButton) {
            actionButton.click();
        }
    });

    @if ($errors->has('password'))
        var firstWizard = document.querySelector('.pay-modal[id^="cpay-"]');
        if (firstWizard) {
            firstWizard.hidden = false;
            firstWizard.setAttribute('aria-hidden', 'false');
        }
    @endif
})();
</script>
@endpush
@endsection
