@extends('layouts.pharmacy')

@section('title', $title)

@section('content')
<div class="list-page invoice-list-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $title }}</h1>
            <p class="list-page-subtitle">{{ $invoices->total() }} record{{ $invoices->total() === 1 ? '' : 's' }}</p>
        </div>
        <a class="btn-primary btn-new" href="{{ route($createRoute) }}">
            <i class="fa fa-plus"></i>
            @if (str_contains($createRoute, 'credit-notes'))
                New Credit Note
            @elseif (str_contains($createRoute, 'debit-notes'))
                New Debit Note
            @elseif (str_contains($createRoute, 'quotations'))
                New Quotation
            @else
                New Invoice
            @endif
        </a>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Number</th>
                    <th>{{ str_contains($createRoute, 'credit-notes') ? 'Supplier' : 'Customer' }}</th>
                    <th>Date</th>
                    <th>Expiry Medicine Bill</th>
                    <th>Verify Status</th>
                    <th>Billed By</th>
                    <th class="num">Subtotal</th>
                    <th class="num">Tax Amt</th>
                    <th class="num">Total</th>
                    <th class="num">Balance</th>
                    <th>Status</th>
                    <th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($invoices as $inv)
                    @php
                        $editRoute = str_replace('.show', '.edit', $showRoute);
                        $invoiceState = strtolower((string) ($inv->state ?? 'draft'));
                        $openRoute = $invoiceState !== 'cancelled' && \Illuminate\Support\Facades\Route::has($editRoute)
                            ? route($editRoute, $inv)
                            : route($showRoute, $inv);
                        $verifyStatus = $inv->staff_verified_at ? 'Verified' : 'Not Verified';
                    @endphp
                    <tr
                        class="ci-clickable-row"
                        data-href="{{ $openRoute }}"
                        tabindex="0"
                        role="link"
                        aria-label="Open invoice {{ $inv->displayNumber() }}"
                    >
                        <td>
                            <span class="cell-strong">{{ $inv->displayNumber() }}</span>
                        </td>
                        <td>
                            @if (str_contains($createRoute, 'credit-notes'))
                                {{ $inv->supplier?->name ?? '—' }}
                                @if ($inv->sourceSupplierInvoice)
                                    <div class="cell-muted" style="font-size:0.78rem;color:#64748b;">Return of {{ $inv->sourceSupplierInvoice->displayNumber() }}</div>
                                @endif
                            @elseif (str_contains($createRoute, 'debit-notes'))
                                {{ $inv->customer?->name ?? '—' }}
                                @if ($inv->sourceCustomerInvoice)
                                    <div class="cell-muted" style="font-size:0.78rem;color:#64748b;">Return of {{ $inv->sourceCustomerInvoice->displayNumber() }}</div>
                                @endif
                            @else
                                {{ $inv->customer?->name ?? 'Walk-in' }}
                            @endif
                        </td>
                        <td>{{ optional($inv->invoice_date)->format('d M Y') }}</td>
                        <td>{{ ! empty($inv->expiry_medicine) ? 'Yes' : 'No' }}</td>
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
                            @php
                                if (! empty($inv->is_holding_invoice)) {
                                    $listState = match (strtolower((string) ($inv->state ?? 'draft'))) {
                                        'moved' => 'moved',
                                        'cancelled' => 'cancelled',
                                        'draft' => 'draft',
                                        default => (! empty($inv->holding_is_open) ? 'open' : 'moved'),
                                    };
                                } else {
                                    $listState = strtolower((string) ($inv->payment_state ?? '')) === 'paid'
                                        ? 'paid'
                                        : strtolower((string) ($inv->state ?? 'draft'));
                                }
                                $listStateLabel = match ($listState) {
                                    'moved' => 'Moved to Customer Invoice',
                                    'open' => 'Open',
                                    default => $listState,
                                };
                            @endphp
                            <span class="badge badge-{{ str_replace(' ', '-', $listState) }}">
                                {{ $listStateLabel }}
                            </span>
                        </td>
                        <td class="actions-col">
                            <a class="btn-ghost" href="{{ $openRoute }}">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="empty-row">No invoices yet. Create your first bill to get started.</td>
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
    background: #f8fafc;
}
.ci-clickable-row:focus {
    outline: 2px solid #c4b5fd;
    outline-offset: -2px;
}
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
