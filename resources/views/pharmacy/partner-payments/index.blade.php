@extends('layouts.pharmacy')

@section('title', 'Customer Payments')

@section('content')
@php
    $from = $payments->firstItem() ?? 0;
    $to = $payments->lastItem() ?? 0;
    $total = $payments->total();
@endphp
<div class="odoo-list-page payment-tree-page">
    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="odoo-control-panel odoo-list-cp">
        <div class="odoo-cp-left">
            <a class="btn-ghost" href="{{ route('pharmacy.home') }}"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</a>
            @include('pharmacy.partials.tree-export-actions', ['exportKey' => 'credit-payment'])
            <a class="odoo-btn-new" href="{{ route('partner-payments.create') }}">New</a>
            <span class="odoo-list-title">Customer Payments</span>
        </div>
        <form method="get" class="odoo-search" role="search">
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="Search..." autocomplete="off">
        </form>
        <div class="odoo-cp-right">
            <span class="odoo-pager-count">{{ $from }}-{{ $to }} / {{ $total }}</span>
            <div class="odoo-pager">
                @if ($payments->onFirstPage())
                    <span class="odoo-pager-btn is-disabled">‹</span>
                @else
                    <a class="odoo-pager-btn" href="{{ $payments->previousPageUrl() }}">‹</a>
                @endif
                @if ($payments->hasMorePages())
                    <a class="odoo-pager-btn" href="{{ $payments->nextPageUrl() }}">›</a>
                @else
                    <span class="odoo-pager-btn is-disabled">›</span>
                @endif
            </div>
        </div>
    </div>

    <div class="odoo-list-legend">
        <span class="odoo-legend-label">Color &amp; Status Reference:</span>
        <span class="odoo-legend-item"><span class="dot dot-orange"></span> Credit Customer</span>
        <span class="odoo-legend-item"><span class="dot dot-blue"></span> Paid</span>
        <span class="odoo-legend-item"><span class="dot dot-grey"></span> Draft</span>
        <span class="odoo-legend-item"><span class="dot dot-red"></span> Cancelled</span>
    </div>

    <div class="odoo-list-sheet">
        <div class="table-scroll">
            <table class="odoo-list-table payment-tree-table">
                <thead>
                <tr>
                    <th class="col-check"><input type="checkbox" id="payment-check-all" title="Select all"></th>
                    <th>Reference No</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Responsible Person</th>
                    <th>Payment Method</th>
                    <th class="num">Total Amount</th>
                    <th class="num">Payment Amount</th>
                    <th class="num">Balance Amount</th>
                    <th>Cheque No</th>
                    <th>Clearance Date</th>
                    <th>Status</th>
                    <th class="col-actions">Actions</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($payments as $p)
                    @php
                        $state = strtolower((string) ($p->state ?? 'draft'));
                        $customerName = trim(($p->customer?->name ?? '—').($p->customer?->place ? ', '.$p->customer->place : ''));
                        $isCreditCustomer = (bool) ($p->customer?->is_credit_customer ?? false);
                        $lineTotal = (float) $p->lines->sum('total');
                        $totalAmount = $lineTotal > 0 ? $lineTotal : (float) $p->received_amount;
                        $balanceAmount = $p->lines->isNotEmpty()
                            ? (float) $p->lines->sum(fn ($line) => (float) ($line->selected ? $line->balance_after : $line->balance_due))
                            : max(0, $totalAmount - (float) $p->received_amount);
                        $rowClass = match (true) {
                            $state === 'cancelled' => 'row-cancelled',
                            in_array($state, ['paid', 'confirmed'], true) => 'row-paid',
                            $state === 'draft' => 'row-draft',
                            $isCreditCustomer => 'row-credit',
                            default => '',
                        };
                        $statusLabel = match ($state) {
                            'draft' => 'Draft',
                            'confirmed' => 'confirmed',
                            'paid' => 'Paid',
                            'cancelled' => 'Cancelled',
                            'bounced' => 'Bounced',
                            default => $state,
                        };
                        // Confirm is only available after the payment has been submitted (paid).
                        $canConfirm = $state === 'paid';
                        $canCancel = $state !== 'cancelled';
                        $openRoute = $state === 'draft'
                            ? route('partner-payments.edit', $p)
                            : route('partner-payments.show', $p);
                    @endphp
                    <tr
                        class="{{ $rowClass }} pay-clickable-row"
                        data-href="{{ $openRoute }}"
                        tabindex="0"
                        role="link"
                        aria-label="Open payment {{ $p->name ?? '#'.$p->id }}"
                    >
                        <td class="col-check"><input type="checkbox" class="payment-row-check" value="{{ $p->id }}"></td>
                        <td class="cell-strong">
                            <a class="odoo-row-link" href="{{ $openRoute }}">{{ $p->name ?? '#'.$p->id }}</a>
                        </td>
                        <td>{{ optional($p->date)->format('d/m/Y') ?? '—' }}</td>
                        <td>{{ $customerName }}</td>
                        <td>{{ $p->responsiblePerson?->name ?? '—' }}</td>
                        <td>{{ ucfirst((string) $p->payment_mode) }}</td>
                        <td class="num">{{ number_format($totalAmount, 2) }}</td>
                        <td class="num">{{ number_format((float) $p->received_amount, 2) }}</td>
                        <td class="num">{{ number_format($balanceAmount, 2) }}</td>
                        <td>{{ $p->isCheque() ? ($p->cheque_no ?: '') : '' }}</td>
                        <td>{{ $p->isCheque() ? (optional($p->deposit_date)->format('d/m/Y') ?: '') : '' }}</td>
                        <td>{{ $statusLabel }}</td>
                        <td class="col-actions payment-tree-actions">
                            @if ($canConfirm)
                                <button
                                    type="button"
                                    class="pay-tree-btn pay-tree-confirm js-cpay-tree-action"
                                    title="Confirm"
                                    data-action="{{ route('partner-payments.confirm', $p) }}"
                                    data-title="Staff Password — Confirm"
                                    data-submit="Confirm"
                                >
                                    <i class="fa fa-check" aria-hidden="true"></i>
                                    <span>Confirm</span>
                                </button>
                            @endif
                            @if ($canCancel)
                                <button
                                    type="button"
                                    class="pay-tree-btn pay-tree-cancel js-cpay-tree-action"
                                    title="Cancel"
                                    data-action="{{ route('partner-payments.cancel', $p) }}"
                                    data-title="Staff Password — Cancel"
                                    data-submit="Cancel Payment"
                                >
                                    <i class="fa fa-times" aria-hidden="true"></i>
                                    <span>Cancel</span>
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="13" class="empty-row">No payments recorded.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@include('pharmacy.customer-invoices.partials.staff-password-wizard', [
    'wizardId' => 'cpay-tree-password-wizard',
    'title' => 'Staff Password',
    'formId' => 'cpay-tree-password-form',
    'action' => '#',
    'submitLabel' => 'Continue',
])
@endsection

@push('styles')
<style>
.pay-clickable-row { cursor: pointer; }
.pay-clickable-row:focus { outline: 2px solid #93c5fd; outline-offset: -2px; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    var all = document.getElementById('payment-check-all');
    if (all) {
        all.addEventListener('change', function () {
            document.querySelectorAll('.payment-row-check').forEach(function (el) { el.checked = all.checked; });
        });
    }

    document.querySelectorAll('tr.pay-clickable-row[data-href]').forEach(function (row) {
        row.addEventListener('click', function (e) {
            if (e.target.closest('a, button, input, label, select, textarea, form')) {
                return;
            }
            var href = row.getAttribute('data-href');
            if (href) {
                window.location.href = href;
            }
        });
        row.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') {
                return;
            }
            if (e.target !== row) {
                return;
            }
            e.preventDefault();
            var href = row.getAttribute('data-href');
            if (href) {
                window.location.href = href;
            }
        });
    });

    var wizard = document.getElementById('cpay-tree-password-wizard');
    var form = document.getElementById('cpay-tree-password-form');
    var titleEl = document.getElementById('cpay-tree-password-wizard-title');
    var submitBtn = form ? form.querySelector('button[type="submit"]') : null;
    var passwordInput = wizard ? (wizard.querySelector('input[data-password-field]') || wizard.querySelector('input[type="password"]')) : null;

    document.querySelectorAll('.js-cpay-tree-action').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (!wizard || !form) {
                return;
            }
            form.action = btn.getAttribute('data-action') || '#';
            if (titleEl) {
                titleEl.textContent = btn.getAttribute('data-title') || 'Staff Password';
            }
            if (submitBtn) {
                submitBtn.textContent = btn.getAttribute('data-submit') || 'Continue';
            }
            if (passwordInput) {
                passwordInput.value = '';
            }
            wizard.hidden = false;
            wizard.setAttribute('aria-hidden', 'false');
            if (passwordInput) {
                passwordInput.focus();
            }
        });
    });

    if (wizard) {
        wizard.querySelectorAll('.js-close-cpay-tree-password-wizard').forEach(function (el) {
            el.addEventListener('click', function () {
                wizard.hidden = true;
                wizard.setAttribute('aria-hidden', 'true');
            });
        });
    }
})();
</script>
@endpush
