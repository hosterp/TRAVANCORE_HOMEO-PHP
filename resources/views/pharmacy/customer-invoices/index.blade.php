@extends('layouts.pharmacy')

@section('title', $title)

@section('content')
@php
    $isHoldingList = str_contains($createRoute, 'holding');
    $isPackingList = str_contains($createRoute, 'packing');
    $isCreditNoteList = str_contains($createRoute, 'credit-notes');
    $isDebitNoteList = str_contains($createRoute, 'debit-notes');
    $useStatusTree = $isHoldingList || $isPackingList || $isCreditNoteList || $isDebitNoteList;
@endphp
<div class="list-page invoice-list-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $title }}</h1>
            <p class="list-page-subtitle">{{ $invoices->total() }} record{{ $invoices->total() === 1 ? '' : 's' }}</p>
        </div>
        <div class="list-page-header-actions" style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap;">
        @if (! empty($showBackToHome))
            @if (! empty($includeB2b))
                {{-- Payment History keeps its Excel/PDF exports; the Customer Invoices list does not. --}}
                @include('pharmacy.partials.tree-export-actions', ['exportKey' => 'payment-history'])
            @endif
            <a class="btn-ghost" href="{{ route('pharmacy.home') }}"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</a>
        @endif
        <a class="btn-primary btn-new" href="{{ route($createRoute) }}">
            <i class="fa fa-plus"></i>
            @if ($isCreditNoteList)
                New Credit Note
            @elseif ($isDebitNoteList)
                New Debit Note
            @elseif (str_contains($createRoute, 'quotations'))
                New Quotation
            @elseif ($isPackingList)
                New Packing Slip
            @elseif ($isHoldingList)
                New Holding Invoice
            @else
                New Invoice
            @endif
        </a>
        </div>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    @if (! empty($showSearch))
        <form method="get" class="odoo-search invoice-history-search" role="search">
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="search" name="q" value="{{ $searchTerm ?? '' }}" placeholder="Search invoice number or customer..." autocomplete="off">
            @if (! empty($includeB2b))
                <input type="hidden" name="include_b2b" value="1">
            @endif
            @if (($searchTerm ?? '') !== '')
                <a class="btn-ghost" href="{{ route('customer-invoices.index', ! empty($includeB2b) ? ['include_b2b' => 1] : []) }}">Clear</a>
            @endif
        </form>
    @endif

    <div class="odoo-list-legend invoice-status-reference">
        <span class="odoo-legend-label">Color &amp; Status Reference:</span>
        @if ($isPackingList)
            <span class="odoo-legend-item"><span class="dot dot-green"></span> Paid</span>
            <span class="odoo-legend-item"><span class="dot dot-orange"></span> Draft / Unpaid Bill</span>
            <span class="odoo-legend-item"><span class="dot dot-red"></span> Cancelled</span>
            <span class="odoo-legend-item"><span class="dot dot-blue"></span> Moved to Hold</span>
        @elseif (! $useStatusTree)
            @php
                $activeStatus = $statusFilter ?? '';
                $statusLinks = [
                    'unpaid' => ['Unpaid Bill', 'dot-orange', ''],
                    'paid' => ['Walk-in / Cash', 'dot-blue', 'legend-text-blue'],
                    'credit_unpaid' => ['Credit Unpaid', 'dot-red', 'legend-text-red'],
                    'credit_paid' => ['Credit Paid', 'dot-green', 'legend-text-green'],
                ];
            @endphp
            @foreach ($statusLinks as $statusKey => [$statusLabelText, $dotClass, $textClass])
                <a
                    class="odoo-legend-item {{ $activeStatus === $statusKey ? 'is-active' : '' }}"
                    href="{{ route('customer-invoices.index', array_merge(request()->except(['page', 'status']), ['status' => $statusKey])) }}"
                    title="Show only {{ $statusLabelText }} bills"
                >
                    <span class="dot {{ $dotClass }}"></span> <span class="legend-text {{ $textClass }}">{{ $statusLabelText }}</span>
                </a>
            @endforeach
            <a class="odoo-legend-item {{ $activeStatus === 'cancelled' ? 'is-active' : '' }}" href="{{ route('customer-invoices.index', array_merge(request()->except(['page', 'status']), ['status' => 'cancelled'])) }}"><span class="dot dot-sky"></span> <span class="legend-text legend-text-sky">Cancelled</span></a>
            @if ($activeStatus !== '')
                <a class="odoo-legend-item is-clear" href="{{ route('customer-invoices.index', request()->except(['page', 'status'])) }}"><i class="fa fa-times" aria-hidden="true"></i> Clear</a>
            @endif
        @else
            <span class="odoo-legend-item"><span class="dot dot-green"></span> Paid / Posted</span>
            <span class="odoo-legend-item"><span class="dot dot-orange"></span> Draft / Open</span>
            <span class="odoo-legend-item"><span class="dot dot-red"></span> Cancelled</span>
            <span class="odoo-legend-item"><span class="dot dot-blue"></span> Moved</span>
        @endif
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    @if ($useStatusTree)
                        <th>Invoice Number</th>
                        <th>{{ $isDebitNoteList ? 'Supplier Name' : 'Customer Name' }}</th>
                        <th>Invoice Date</th>
                        <th>Billed By</th>
                        <th class="num">Balance</th>
                        <th class="num">Total</th>
                        <th>Status</th>
                    @else
                        <th>Number</th>
                        <th>{{ $isCreditNoteList || $isDebitNoteList ? 'Supplier' : 'Customer' }}</th>
                        <th>Invoice Date</th>
                        <th>Verify Status</th>
                        <th>Billed By</th>
                        <th class="num">Subtotal</th>
                        <th class="num">Tax Amt</th>
                        <th class="num">Total</th>
                        <th class="num">Balance</th>
                        <th>Status</th>
                    @endif
                </tr>
                </thead>
                <tbody>
                @forelse ($invoices as $inv)
                    @php
                        $rowShowRoute = (! empty($includeB2b) && $inv->isB2bBill())
                            ? 'b2b-invoices.show'
                            : $showRoute;
                        $editRoute = str_replace('.show', '.edit', $rowShowRoute);
                        $invoiceState = strtolower((string) ($inv->state ?? 'draft'));
                        $isStandardInvoiceList = false;
                        // Customer bills (incl. cancelled) open the normal invoice form.
                        // Other lists keep the summary page for cancelled bills.
                        $openCancelledInForm = $invoiceState === 'cancelled'
                            && $showRoute === 'customer-invoices.show';
                        $openRoute = ($invoiceState !== 'cancelled' || $openCancelledInForm)
                            && \Illuminate\Support\Facades\Route::has($editRoute)
                            ? route($editRoute, $inv)
                            : route($rowShowRoute, $inv);
                        $verifyStatus = $inv->staff_verified_at ? 'Verified' : 'Not Verified';

                        if ($isCreditNoteList) {
                            // Credit notes use Draft / Posted / Cancelled (same as the form status bar).
                            $listState = match ($invoiceState) {
                                'moved' => 'moved',
                                'moved_to_holding' => 'moved_to_holding',
                                'cancelled' => 'cancelled',
                                'posted' => strtolower((string) ($inv->payment_state ?? '')) === 'paid' ? 'paid' : 'posted',
                                'draft' => 'draft',
                                default => $invoiceState !== '' ? $invoiceState : 'draft',
                            };
                        } elseif ($isDebitNoteList) {
                            // Debit notes: Open / Paid / Cancelled (Paid when payment_state=paid or balance cleared).
                            $dnPaid = strtolower((string) ($inv->payment_state ?? '')) === 'paid'
                                || (
                                    in_array($invoiceState, ['posted', 'paid'], true)
                                    && abs((float) ($inv->balance ?? 0)) <= 0.009
                                );
                            $listState = match ($invoiceState) {
                                'cancelled' => 'cancelled',
                                default => $dnPaid ? 'paid' : 'open',
                            };
                        } elseif (
                            $useStatusTree
                            || ! empty($inv->is_holding_invoice)
                            || ! empty($inv->is_packing_invoice)
                            || $invoiceState === 'moved_to_holding'
                        ) {
                            // Holding/packing trees: Open, Cancelled, Move to Holding, Moved to CI.
                            $listState = match ($invoiceState) {
                                'moved' => 'moved',
                                'moved_to_holding' => 'moved_to_holding',
                                'cancelled' => 'cancelled',
                                'posted' => strtolower((string) ($inv->payment_state ?? '')) === 'paid' ? 'paid' : 'posted',
                                default => strtolower((string) ($inv->payment_state ?? '')) === 'paid' ? 'paid' : 'open',
                            };
                        } else {
                            // Standard invoice list keeps its original state wording (draft, posted, paid, open).
                            $listState = strtolower((string) ($inv->payment_state ?? '')) === 'paid'
                                ? 'paid'
                                : ($inv->payment_mode === 'credit' && $invoiceState === 'posted' ? 'open' : $invoiceState);
                            $isStandardInvoiceList = true;
                        }

                        $listStateLabel = match ($listState) {
                            'moved' => 'Moved to Customer Invoice',
                            'moved_to_holding' => ! empty($inv->is_packing_invoice)
                                ? 'Import from packing slip'
                                : (! empty($inv->is_credit_note)
                                    ? ($inv->customer?->is_b2b ? 'Add it as B2B invoice' : 'Add it onto customer invoice')
                                    : ($isHoldingList
                                        ? 'Imported from Customer Invoice'
                                        : 'Move to Holding Invoice')),
                            'open' => 'Open',
                            'draft' => 'draft',
                            default => $listState,
                        };

                        $rowTone = match ($listState) {
                            'paid' => 'ci-row-paid',
                            'cancelled' => 'ci-row-cancelled',
                            'posted' => 'ci-row-posted',
                            'moved' => 'ci-row-moved',
                            'moved_to_holding' => 'ci-row-moved-to-holding',
                            'draft' => 'ci-row-draft',
                            'open', 'holding' => 'ci-row-open',
                            default => 'ci-row-'.$listState,
                        };
                    @endphp
                    <tr
                        class="ci-clickable-row {{ $rowTone }}"
                        data-href="{{ $openRoute }}"
                        tabindex="0"
                        role="link"
                        aria-label="Open invoice {{ $inv->displayNumber() }}"
                    >
                        @if ($useStatusTree)
                            <td><span class="cell-strong">{{ $inv->displayNumber() }}</span></td>
                            <td>
                                @if ($isCreditNoteList)
                                    {{ $inv->customer?->name ?? ($inv->supplier?->name ?? '—') }}
                                    @if ($inv->sourceSupplierInvoice)
                                        <div class="cell-muted" style="font-size:0.78rem;color:#64748b;">Return of {{ $inv->sourceSupplierInvoice->displayNumber() }}</div>
                                    @endif
                                @elseif ($isDebitNoteList)
                                    {{ $inv->supplier?->name ?? ($inv->customer?->name ?? '—') }}
                                    @if ($inv->sourceSupplierInvoice)
                                        <div class="cell-muted" style="font-size:0.78rem;color:#64748b;">Return of {{ $inv->sourceSupplierInvoice->displayNumber() }}</div>
                                    @elseif ($inv->sourceCustomerInvoice)
                                        <div class="cell-muted" style="font-size:0.78rem;color:#64748b;">Return of {{ $inv->sourceCustomerInvoice->displayNumber() }}</div>
                                    @endif
                                @else
                                    {{ $inv->customer?->name ?? 'Walk-in' }}
                                @endif
                            </td>
                            <td>{{ optional($inv->invoice_date)->format('d M Y') }}</td>
                            <td>{{ $inv->billedByUser?->name ?: '—' }}</td>
                            <td class="num">₹ {{ number_format($inv->outstandingBalance(), 2) }}</td>
                            <td class="num">₹ {{ number_format((float) ($inv->total ?? 0), 2) }}</td>
                            <td>
                                <span class="badge badge-{{ str_replace('_', '-', $listState) }}">{{ $listStateLabel }}</span>
                                @if ($listState === 'moved' && $inv->movedToCustomerInvoice)
                                    <div class="cell-muted" style="font-size:0.78rem;color:#64748b;">
                                        Moved to
                                        <a href="{{ route('customer-invoices.show', $inv->movedToCustomerInvoice) }}" style="color:#0d6efd;font-weight:600;">{{ $inv->movedToCustomerInvoice->displayNumber() }}</a>
                                    </div>
                                @endif
                            </td>
                        @else
                            <td>
                                <span class="cell-strong">{{ $inv->displayNumber() }}</span>
                            </td>
                            <td>
                                @if ($isCreditNoteList)
                                    {{ $inv->customer?->name ?? ($inv->supplier?->name ?? '—') }}
                                    @if ($inv->sourceSupplierInvoice)
                                        <div class="cell-muted" style="font-size:0.78rem;color:#64748b;">Return of {{ $inv->sourceSupplierInvoice->displayNumber() }}</div>
                                    @endif
                                @elseif ($isDebitNoteList)
                                    {{ $inv->supplier?->name ?? ($inv->customer?->name ?? '—') }}
                                    @if ($inv->sourceSupplierInvoice)
                                        <div class="cell-muted" style="font-size:0.78rem;color:#64748b;">Return of {{ $inv->sourceSupplierInvoice->displayNumber() }}</div>
                                    @elseif ($inv->sourceCustomerInvoice)
                                        <div class="cell-muted" style="font-size:0.78rem;color:#64748b;">Return of {{ $inv->sourceCustomerInvoice->displayNumber() }}</div>
                                    @endif
                                @else
                                    {{ $inv->customer?->name ?? 'Walk-in' }}
                                @endif
                            </td>
                            <td>{{ optional($inv->invoice_date)->format('d M Y') }}</td>
                            <td>
                                <span class="badge badge-{{ $inv->staff_verified_at ? 'paid' : 'draft' }}">
                                    {{ $verifyStatus }}
                                </span>
                            </td>
                            <td>{{ $inv->billedByUser?->name ?: '—' }}</td>
                            <td class="num">₹ {{ number_format((float) ($inv->subtotal ?? 0), 2) }}</td>
                            <td class="num">₹ {{ number_format((float) ($inv->tax_total ?? 0), 2) }}</td>
                            <td class="num">₹ {{ number_format((float) ($inv->total ?? 0), 2) }}</td>
                            <td class="num">₹ {{ number_format($inv->outstandingBalance(), 2) }}</td>
                            <td>
                                <span class="badge badge-{{ str_replace('_', '-', $listState) }}">{{ $listStateLabel }}</span>
                                @if ($listState === 'moved' && $inv->movedToCustomerInvoice)
                                    <div class="cell-muted" style="font-size:0.78rem;color:#64748b;">
                                        Moved to
                                        <a href="{{ route('customer-invoices.show', $inv->movedToCustomerInvoice) }}" style="color:#0d6efd;font-weight:600;">{{ $inv->movedToCustomerInvoice->displayNumber() }}</a>
                                    </div>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $useStatusTree ? 7 : 10 }}" class="empty-row">No invoices yet. Create your first bill to get started.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($invoices->hasPages())
            <div class="list-pagination">{{ $invoices->links() }}</div>
        @endif
    </div>
</div>
@endsection

@push('styles')
<style>
.ci-clickable-row {
    cursor: pointer;
}
.ci-clickable-row:hover {
    filter: brightness(0.98);
}
.ci-clickable-row:focus {
    outline: 2px solid #c4b5fd;
    outline-offset: -2px;
}
.invoice-status-reference .dot-sky { background: #0ea5e9; }
.invoice-status-reference .legend-text-blue { color: #0d6efd; }
.invoice-status-reference .legend-text-red { color: #dc3545; }
.invoice-status-reference .legend-text-green { color: #198754; }
.invoice-status-reference .legend-text-sky { color: #0ea5e9; }
.invoice-status-reference .legend-text { font-weight: 600; }
.ci-row-paid { background: #ecfdf5; }
.ci-row-cancelled { background: #fef2f2; }
.ci-row-cancelled .badge-cancelled { background: #e0f2fe; color: #0369a1; }
.ci-row-posted { background: #f0fdf4; }
.ci-row-moved { background: #eef2ff; }
.ci-row-moved-to-holding { background: #e0e7ff; }
.ci-row-holding,
.ci-row-draft { background: #fffbeb; }
.ci-row-open { background: #fef2f2; }
.invoice-status-reference a.odoo-legend-item { text-decoration: none; cursor: pointer; border-radius: 999px; padding: 0.1rem 0.5rem; }
.invoice-status-reference a.odoo-legend-item:hover { background: #f1f5f9; }
.invoice-status-reference a.odoo-legend-item.is-active { background: #e8f5e9; box-shadow: inset 0 0 0 1px #1a8a34; font-weight: 700; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    document.querySelectorAll('tr.ci-clickable-row[data-href]').forEach(function (row) {
        row.addEventListener('click', function (e) {
            if (e.target.closest('a, button, input, label, select, textarea')) {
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
