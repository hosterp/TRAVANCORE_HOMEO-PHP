@extends('layouts.pharmacy')

@section('title', 'Purchase Order')

@push('styles')
<style>
    .po-tree-page .po-status-legend {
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
    .po-tree-page .po-status-legend strong {
        margin-right: 0.25rem;
        color: #0f172a;
    }
    .po-tree-page .po-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-weight: 600;
    }
    .po-tree-page .po-dot {
        width: 0.65rem;
        height: 0.65rem;
        border-radius: 999px;
        display: inline-block;
    }
    .po-tree-page .po-dot-cash { background: #2563eb; }
    .po-tree-page .po-dot-credit-unpaid { background: #dc2626; }
    .po-tree-page .po-dot-credit-paid { background: #16a34a; }
    .po-tree-page .po-dot-draft { background: #94a3b8; }
    .po-tree-page .pro-table thead th {
        background: #93c5fd;
        color: #0f172a;
        border-bottom-color: #60a5fa;
        font-size: 0.78rem;
        letter-spacing: 0.02em;
        text-transform: none;
        font-weight: 800;
    }
    .po-tree-page .po-check-col {
        width: 2.2rem;
        text-align: center;
    }
    .po-tree-page .po-supplier-cell {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        font-weight: 600;
    }
    .po-tree-page tr.po-clickable-row {
        cursor: pointer;
    }
    .po-tree-page tr.po-clickable-row:hover td {
        background: #eff6ff;
    }
    .po-tree-page .po-search {
        display: flex;
        flex-wrap: wrap;
        gap: 0.55rem;
        align-items: center;
        margin: 0 0 0.85rem;
    }
    .po-tree-page .po-search input[type="search"] {
        min-width: min(100%, 280px);
        height: 36px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 0 0.75rem;
        font: inherit;
    }
    .po-tree-page .po-status-label {
        font-weight: 700;
        text-transform: capitalize;
    }
</style>
@endpush

@section('content')
@php
    $poDotClass = static function (?string $state): string {
        return match (strtolower((string) $state)) {
            'order', 'purchased' => 'po-dot-credit-paid',
            'draft' => 'po-dot-draft',
            default => 'po-dot-cash',
        };
    };
    $poStatusLabel = static function (?string $state): string {
        return match (strtolower((string) $state)) {
            'order' => 'Order',
            'purchased' => 'Purchased',
            'draft' => 'Draft',
            default => ucfirst((string) ($state ?: 'Draft')),
        };
    };
@endphp
<div class="list-page invoice-page po-tree-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Purchase Order</h1>
            <p class="list-page-subtitle">{{ $orders->total() }} record{{ $orders->total() === 1 ? '' : 's' }}</p>
        </div>
        <a class="btn-new" href="{{ route('purchase-orders.create') }}"><i class="fa fa-plus"></i> New</a>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    <form method="get" action="{{ route('purchase-orders.index') }}" class="po-search">
        <input
            type="search"
            name="q"
            value="{{ $q }}"
            placeholder="SEARCH..."
            aria-label="Search purchase orders"
        >
        <button type="submit" class="btn-ghost btn-sm"><i class="fa fa-search"></i> Search</button>
        @if ($q !== '')
            <a class="btn-ghost btn-sm" href="{{ route('purchase-orders.index') }}">Clear</a>
        @endif
    </form>

    <div class="po-status-legend" aria-label="Color and status reference">
        <strong>Color &amp; Status Reference:</strong>
        <span class="po-legend-item"><span class="po-dot po-dot-cash"></span> Walk-In / Cash</span>
        <span class="po-legend-item"><span class="po-dot po-dot-credit-unpaid"></span> Credit unpaid</span>
        <span class="po-legend-item"><span class="po-dot po-dot-credit-paid"></span> Credit paid</span>
        <span class="po-legend-item"><span class="po-dot po-dot-draft"></span> Draft</span>
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th class="po-check-col"><input type="checkbox" disabled aria-label="Select all"></th>
                    <th>Reference</th>
                    <th>Supplier</th>
                    <th>Company</th>
                    <th>Date From</th>
                    <th>Date To</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($orders as $order)
                    <tr
                        class="po-clickable-row"
                        data-href="{{ route('purchase-orders.show', $order) }}"
                        tabindex="0"
                        role="link"
                        aria-label="Open purchase order {{ $order->name }}"
                    >
                        <td class="po-check-col" onclick="event.stopPropagation()">
                            <input type="checkbox" disabled aria-label="Select purchase order">
                        </td>
                        <td class="cell-strong">{{ $order->name }}</td>
                        <td>
                            <span class="po-supplier-cell">
                                <span class="po-dot {{ $poDotClass($order->state) }}" aria-hidden="true"></span>
                                {{ $order->supplier?->name ?: '—' }}
                            </span>
                        </td>
                        <td>{{ $order->company?->name ?: '—' }}</td>
                        <td>{{ optional($order->date_from)->format('d/m/Y') ?: '' }}</td>
                        <td>{{ optional($order->date_to)->format('d/m/Y') ?: '' }}</td>
                        <td><span class="po-status-label">{{ $poStatusLabel($order->state) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-row">No purchase orders found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $orders->withQueryString()->links() }}
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    document.querySelectorAll('tr.po-clickable-row[data-href]').forEach(function (row) {
        row.addEventListener('click', function () {
            window.location.href = row.getAttribute('data-href');
        });
        row.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                window.location.href = row.getAttribute('data-href');
            }
        });
    });
})();
</script>
@endpush
