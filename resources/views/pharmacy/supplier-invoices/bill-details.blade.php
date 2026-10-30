@extends('layouts.pharmacy')

@section('title', 'Supplier Bill Details')

@push('styles')
<style>
    .si-bill-details-page .si-status-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 0.85rem 1.25rem;
        align-items: center;
        margin: 0 0 0.85rem;
        padding: 0.55rem 0.75rem;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #f8fafc;
        font-size: 0.8rem;
        color: #334155;
    }
    .si-bill-details-page .si-status-legend strong {
        margin-right: 0.25rem;
        color: #0f172a;
    }
    .si-bill-details-page .si-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-weight: 600;
    }
    .si-bill-details-page .si-dot {
        width: 0.65rem;
        height: 0.65rem;
        border-radius: 999px;
        display: inline-block;
    }
    .si-bill-details-page .si-dot-cash { background: #2563eb; }
    .si-bill-details-page .si-dot-credit-unpaid { background: #dc2626; }
    .si-bill-details-page .si-dot-credit-paid { background: #16a34a; }
    .si-bill-details-page .si-dot-draft { background: #0f172a; }
    .si-bill-details-page .pro-table thead th {
        background: #93c5fd;
        color: #0f172a;
        border-bottom-color: #60a5fa;
        font-size: 0.78rem;
        letter-spacing: 0.02em;
        text-transform: none;
        font-weight: 800;
    }
    .si-bill-details-page .si-check-col {
        width: 2.2rem;
        text-align: center;
    }
    .si-bill-details-page .si-supplier-cell {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        font-weight: 600;
    }
    .si-bill-details-page tr.si-clickable-row {
        cursor: pointer;
    }
    .si-bill-details-page tr.si-clickable-row:hover td {
        background: #eff6ff;
    }
    .si-bill-details-page .si-bill-search {
        display: flex;
        flex-wrap: wrap;
        gap: 0.55rem;
        align-items: center;
        margin: 0 0 0.85rem;
    }
    .si-bill-details-page .si-bill-search input[type="search"] {
        min-width: min(100%, 280px);
        height: 36px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 0 0.75rem;
        font: inherit;
    }
</style>
@endpush

@section('content')
@php
    $billStatus = static function ($invoice): string {
        $state = strtolower((string) ($invoice->state ?? 'draft'));
        $mode = strtolower((string) ($invoice->payment_mode ?? 'cash'));

        if ($state === 'draft') {
            return 'draft';
        }
        if ($mode === 'credit') {
            return $state === 'paid' ? 'credit_paid' : 'credit_unpaid';
        }

        return 'cash';
    };
    $billDotClass = static function (string $status): string {
        return match ($status) {
            'credit_paid' => 'si-dot-credit-paid',
            'credit_unpaid' => 'si-dot-credit-unpaid',
            'draft' => 'si-dot-draft',
            default => 'si-dot-cash',
        };
    };
@endphp
<div class="list-page invoice-page si-bill-details-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Supplier Bill Details</h1>
            <p class="list-page-subtitle">{{ $invoices->total() }} record{{ $invoices->total() === 1 ? '' : 's' }}</p>
        </div>
        <a class="btn-new" href="{{ route('supplier-invoices.create') }}"><i class="fa fa-plus"></i> New</a>
    </div>

    <form method="get" action="{{ route('supplier-invoices.bill-details') }}" class="si-bill-search">
        <input
            type="search"
            name="q"
            value="{{ $q }}"
            placeholder="SEARCH..."
            aria-label="Search supplier bill details"
        >
        <button type="submit" class="btn-ghost btn-sm"><i class="fa fa-search"></i> Search</button>
        @if ($q !== '')
            <a class="btn-ghost btn-sm" href="{{ route('supplier-invoices.bill-details') }}">Clear</a>
        @endif
    </form>

    <div class="si-status-legend" aria-label="Color and status reference">
        <strong>Color &amp; Status Reference:</strong>
        <span class="si-legend-item"><span class="si-dot si-dot-cash"></span> Walk-In / Cash</span>
        <span class="si-legend-item"><span class="si-dot si-dot-credit-unpaid"></span> Credit unpaid</span>
        <span class="si-legend-item"><span class="si-dot si-dot-credit-paid"></span> Credit paid</span>
        <span class="si-legend-item"><span class="si-dot si-dot-draft"></span> Draft</span>
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th class="si-check-col"><input type="checkbox" disabled aria-label="Select all"></th>
                    <th>Invoice Date</th>
                    <th>Invoice No</th>
                    <th>Supplier</th>
                    <th>Company</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($invoices as $invoice)
                    @php
                        $status = $billStatus($invoice);
                        $openRoute = strtolower((string) $invoice->state) === 'cancelled'
                            ? route('supplier-invoices.show', $invoice)
                            : route('supplier-invoices.edit', $invoice);
                        $invoiceNo = $invoice->supplier_invoice_no ?: $invoice->displayNumber();
                        $companies = $invoice->lines
                            ->map(fn ($line) => $line->company?->name)
                            ->filter()
                            ->unique()
                            ->values();
                    @endphp
                    <tr
                        class="si-clickable-row"
                        data-href="{{ $openRoute }}"
                        tabindex="0"
                        role="link"
                        aria-label="Open bill {{ $invoiceNo }}"
                    >
                        <td class="si-check-col" onclick="event.stopPropagation()">
                            <input type="checkbox" disabled aria-label="Select bill">
                        </td>
                        <td>{{ optional($invoice->invoice_date)->format('d/m/Y') ?: '—' }}</td>
                        <td class="cell-strong">{{ $invoiceNo }}</td>
                        <td>
                            <span class="si-supplier-cell">
                                <span class="si-dot {{ $billDotClass($status) }}" aria-hidden="true"></span>
                                {{ $invoice->supplier?->name ?: '—' }}
                            </span>
                        </td>
                        <td>{{ $companies->isNotEmpty() ? $companies->implode(', ') : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-row">No supplier bills found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $invoices->withQueryString()->links() }}
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    document.querySelectorAll('tr.si-clickable-row[data-href]').forEach(function (row) {
        row.addEventListener('click', function () {
            window.location.href = row.getAttribute('data-href');
        });
        row.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                window.location.href = row.getAttribute('data-href');
            }
        });
    });
})();
</script>
@endpush
