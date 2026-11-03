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
            <a class="odoo-btn-new" href="{{ route('partner-payments.create') }}">New</a>
            <span class="odoo-list-title">Customer Payments</span>
        </div>
        <form method="get" class="odoo-search" role="search">
            @if (! empty($filters['state']))
                <input type="hidden" name="state" value="{{ $filters['state'] }}">
            @endif
            @if (! empty($filters['pharmacy_customer_id']))
                <input type="hidden" name="pharmacy_customer_id" value="{{ $filters['pharmacy_customer_id'] }}">
            @endif
            @if (! empty($filters['credit_only']))
                <input type="hidden" name="credit_only" value="1">
            @endif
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

    <form method="get" class="odoo-list-legend payment-credit-filter" id="payment-credit-filter">
        @if (! empty($filters['state']))
            <input type="hidden" name="state" value="{{ $filters['state'] }}">
        @endif
        @if (($q ?? '') !== '')
            <input type="hidden" name="q" value="{{ $q }}">
        @endif
        <label class="odoo-legend-item">
            <input type="checkbox" name="credit_only" value="1" @checked(! empty($filters['credit_only'])) onchange="this.form.submit()">
            Credit customers only
        </label>
        <label class="odoo-legend-item">
            Customer
            <select name="pharmacy_customer_id" onchange="this.form.submit()">
                <option value="">{{ ! empty($filters['credit_only']) ? 'All credit customers' : 'All customers' }}</option>
                @foreach ($customers as $customerOption)
                    <option value="{{ $customerOption->id }}" @selected(($filters['pharmacy_customer_id'] ?? null) == $customerOption->id)>
                        {{ $customerOption->name }}{{ $customerOption->place ? ', '.$customerOption->place : '' }}
                    </option>
                @endforeach
            </select>
        </label>
        @if (! empty($filters['credit_only']) || ! empty($filters['pharmacy_customer_id']))
            <a class="btn-ghost" href="{{ route('partner-payments.index', array_filter(['state' => $filters['state'] ?? null, 'q' => ($q ?? '') !== '' ? $q : null])) }}">Clear</a>
        @endif
    </form>

    <div class="odoo-list-legend">
        <span class="odoo-legend-label">Color &amp; Status Reference:</span>
        <span class="odoo-legend-item"><span class="dot dot-orange"></span> Credit Customer</span>
        <span class="odoo-legend-item"><span class="dot dot-green"></span> Paid</span>
        <span class="odoo-legend-item"><span class="dot dot-grey"></span> Draft</span>
        <span class="odoo-legend-item"><span class="dot dot-blue"></span> Cancelled</span>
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
                        $selectedLines = $p->lines->where('selected', true);
                        $balanceAmount = $selectedLines->isNotEmpty()
                            ? (float) $selectedLines->sum('balance_after')
                            : max(0, $totalAmount - (float) $p->received_amount);
                        $rowClass = match (true) {
                            $state === 'cancelled' => 'row-cancelled',
                            $state === 'paid' => 'row-paid',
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
                        $canConfirm = in_array($state, ['draft', 'paid'], true);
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
                                <form method="post" action="{{ route('partner-payments.confirm', $p) }}" class="inline-action">
                                    @csrf
                                    <button type="submit" class="pay-tree-btn pay-tree-confirm" title="Confirm">
                                        <i class="fa fa-check" aria-hidden="true"></i>
                                        <span>Confirm</span>
                                    </button>
                                </form>
                            @endif
                            @if ($canCancel)
                                <form method="post" action="{{ route('partner-payments.cancel', $p) }}" class="inline-action" onsubmit="return confirm('Cancel this payment?')">
                                    @csrf
                                    <button type="submit" class="pay-tree-btn pay-tree-cancel" title="Cancel">
                                        <i class="fa fa-times" aria-hidden="true"></i>
                                        <span>Cancel</span>
                                    </button>
                                </form>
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
})();
</script>
@endpush
