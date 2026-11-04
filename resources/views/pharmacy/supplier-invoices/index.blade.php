@extends('layouts.pharmacy')

@section('title', $title ?? 'Supplier Invoices')

@push('styles')
<style>
    .si-tree-page .si-dot {
        width: 0.65rem;
        height: 0.65rem;
        border-radius: 999px;
        display: inline-block;
    }
    .si-tree-page .si-dot-open { background: #16a34a; }
    .si-tree-page .si-dot-paid { background: #7c3aed; }
    .si-tree-page .si-dot-draft { background: #94a3b8; }
    .si-tree-page .si-dot-cancelled { background: #0d9488; }

    .si-tree-page .pro-table thead th {
        background: #2563eb;
        color: #fff;
        border-bottom-color: #1d4ed8;
        font-size: 0.72rem;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }
    .si-tree-page .si-check-col {
        width: 2.2rem;
        text-align: center;
    }
    .si-tree-page .si-status {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-weight: 700;
        font-size: 0.8rem;
        text-transform: capitalize;
    }
    .si-tree-page .si-status::before {
        content: '';
        width: 0.55rem;
        height: 0.55rem;
        border-radius: 999px;
        background: #94a3b8;
    }
    .si-tree-page .si-status-draft { color: #0f172a; }
    .si-tree-page .si-status-draft::before { background: #94a3b8; }
    .si-tree-page .si-status-open,
    .si-tree-page .si-status-posted { color: #166534; }
    .si-tree-page .si-status-open::before,
    .si-tree-page .si-status-posted::before { background: #16a34a; }
    .si-tree-page .si-status-paid { color: #6d28d9; }
    .si-tree-page .si-status-paid::before { background: #7c3aed; }
    .si-tree-page .si-status-cancelled { color: #0f766e; }
    .si-tree-page .si-status-cancelled::before { background: #0d9488; }
    .si-tree-page .si-row-link {
        color: inherit;
        text-decoration: none;
    }
    .si-tree-page .si-row-link:hover {
        color: #1d4ed8;
        text-decoration: underline;
    }
    .si-tree-page tr.si-clickable-row {
        cursor: pointer;
    }
    .si-tree-page tr.si-clickable-row:hover td {
        background: #eff6ff;
    }
    /* Odoo-style window view / search filter facets */
    .si-tree-page .si-window-views {
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem;
        align-items: center;
        margin: 0 0 0.85rem;
    }
    .si-tree-page .si-window-views-label {
        font-size: 0.78rem;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-right: 0.15rem;
    }
    .si-tree-page .si-window-view {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.35rem 0.75rem;
        border: 1px solid #cbd5e1;
        border-radius: 999px;
        background: #fff;
        color: #0f172a;
        font-size: 0.82rem;
        font-weight: 600;
        text-decoration: none;
        line-height: 1.2;
    }
    .si-tree-page .si-window-view:hover {
        border-color: #94a3b8;
        background: #f8fafc;
    }
    .si-tree-page .si-window-view.is-active {
        border-color: #1d4ed8;
        background: #eff6ff;
        color: #1d4ed8;
        box-shadow: inset 0 0 0 1px #1d4ed8;
    }
    .si-tree-page .si-window-view .si-dot {
        width: 0.5rem;
        height: 0.5rem;
    }
    .si-tree-page .si-th-stack {
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        min-width: 5.5rem;
    }
    .si-tree-page .si-th-label {
        line-height: 1.2;
    }
    .si-tree-page .si-th-filter,
    .si-tree-page select.si-th-filter {
        width: 100%;
        min-width: 0;
        box-sizing: border-box;
        border: 1px solid rgba(255, 255, 255, 0.55);
        border-radius: 4px;
        background: #fff;
        color: #0f172a;
        font-size: 0.75rem;
        font-weight: 500;
        text-transform: none;
        letter-spacing: normal;
        padding: 0.28rem 0.4rem;
        line-height: 1.2;
    }
    .si-tree-page .si-th-filter::placeholder {
        color: #94a3b8;
        text-transform: none;
    }
    .si-tree-page .si-th-filter:focus {
        outline: 2px solid #93c5fd;
        outline-offset: 1px;
        border-color: #fff;
    }
    .si-tree-page .si-check-col .si-th-stack {
        min-width: 0;
        align-items: center;
    }
    .si-tree-page .si-col-filters-clear {
        margin: 0 0 0.65rem;
        font-size: 0.8rem;
    }
</style>
@endpush

@section('content')
@php
    $activeView = $activeView ?? 'all';
    $title = $title ?? 'Supplier Invoices';
    $filters = $filters ?? [
        'supplier' => '',
        'invoice_date' => '',
        'number' => '',
        'balance' => '',
        'subtotal' => '',
        'total' => '',
        'status' => '',
    ];
    $hasColumnFilters = collect($filters)->contains(fn ($value) => trim((string) $value) !== '');
    $windowViews = $windowViews ?? [
        'all' => 'All Bills',
        'unpaid' => 'Unpaid Bills',
        'paid' => 'Paid Bills',
        'cancelled' => 'Cancelled Bills',
    ];
    $statusLabel = static function (?string $state): string {
        $state = strtolower((string) $state);

        return match ($state) {
            'paid' => 'Paid',
            'cancelled' => 'Cancelled',
            'posted' => 'Open',
            default => 'Draft',
        };
    };
    $statusClass = static function (?string $state): string {
        $state = strtolower((string) $state);

        return match ($state) {
            'paid' => 'si-status-paid',
            'cancelled' => 'si-status-cancelled',
            'posted' => 'si-status-open',
            default => 'si-status-draft',
        };
    };
    $viewDotClass = static function (string $view): string {
        return match ($view) {
            'paid' => 'si-dot-paid',
            'cancelled' => 'si-dot-cancelled',
            'unpaid' => 'si-dot-open',
            default => 'si-dot-draft',
        };
    };
    $viewQuery = static function (string $viewKey) use ($filters): array {
        $query = array_filter(
            $filters,
            static fn ($value) => trim((string) $value) !== ''
        );
        if ($viewKey !== 'all') {
            $query['view'] = $viewKey;
        }

        return $query;
    };
@endphp
<div class="list-page invoice-page si-tree-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $title }}</h1>
            <p class="list-page-subtitle">{{ $invoices->total() }} record{{ $invoices->total() === 1 ? '' : 's' }}</p>
        </div>
        <a class="btn-new" href="{{ route('supplier-invoices.create') }}"><i class="fa fa-plus"></i> New</a>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    <nav class="si-window-views" aria-label="Supplier invoice window views">
        <span class="si-window-views-label">Views</span>
        @foreach ($windowViews as $viewKey => $viewLabel)
            <a
                class="si-window-view {{ $activeView === $viewKey ? 'is-active' : '' }}"
                href="{{ route('supplier-invoices.index', $viewQuery($viewKey)) }}"
                @if ($activeView === $viewKey) aria-current="page" @endif
            >
                <span class="si-dot {{ $viewDotClass($viewKey) }}" aria-hidden="true"></span>
                {{ $viewLabel }}
            </a>
        @endforeach
    </nav>

    @if ($hasColumnFilters)
        <div class="si-col-filters-clear">
            <a class="btn-ghost" href="{{ route('supplier-invoices.index', $activeView === 'all' ? [] : ['view' => $activeView]) }}">Clear column filters</a>
        </div>
    @endif

    <form method="get" action="{{ route('supplier-invoices.index') }}" id="si-col-filters" class="si-col-filters">
        @if ($activeView !== 'all')
            <input type="hidden" name="view" value="{{ $activeView }}">
        @endif
        <div class="list-panel">
            <div class="table-scroll">
                <table class="pro-table">
                    <thead>
                    <tr>
                        <th class="si-check-col">
                            <div class="si-th-stack">
                                <span class="si-th-label" aria-hidden="true">&nbsp;</span>
                                <input type="checkbox" disabled aria-label="Select all">
                            </div>
                        </th>
                        <th>
                            <div class="si-th-stack">
                                <span class="si-th-label">Supplier</span>
                                <input
                                    type="search"
                                    class="si-th-filter"
                                    name="supplier"
                                    value="{{ $filters['supplier'] }}"
                                    placeholder="Search…"
                                    autocomplete="off"
                                    aria-label="Filter by supplier"
                                >
                            </div>
                        </th>
                        <th>
                            <div class="si-th-stack">
                                <span class="si-th-label">Invoice Date</span>
                                <input
                                    type="search"
                                    class="si-th-filter"
                                    name="invoice_date"
                                    value="{{ $filters['invoice_date'] }}"
                                    placeholder="dd/mm/yyyy"
                                    autocomplete="off"
                                    aria-label="Filter by invoice date"
                                >
                            </div>
                        </th>
                        <th>
                            <div class="si-th-stack">
                                <span class="si-th-label">Number</span>
                                <input
                                    type="search"
                                    class="si-th-filter"
                                    name="number"
                                    value="{{ $filters['number'] }}"
                                    placeholder="Search…"
                                    autocomplete="off"
                                    aria-label="Filter by number"
                                >
                            </div>
                        </th>
                        <th class="num">
                            <div class="si-th-stack">
                                <span class="si-th-label">Balance</span>
                                <input
                                    type="search"
                                    class="si-th-filter"
                                    name="balance"
                                    value="{{ $filters['balance'] }}"
                                    placeholder="Search…"
                                    autocomplete="off"
                                    inputmode="decimal"
                                    aria-label="Filter by balance"
                                >
                            </div>
                        </th>
                        <th class="num">
                            <div class="si-th-stack">
                                <span class="si-th-label">Subtotal</span>
                                <input
                                    type="search"
                                    class="si-th-filter"
                                    name="subtotal"
                                    value="{{ $filters['subtotal'] }}"
                                    placeholder="Search…"
                                    autocomplete="off"
                                    inputmode="decimal"
                                    aria-label="Filter by subtotal"
                                >
                            </div>
                        </th>
                        <th class="num">
                            <div class="si-th-stack">
                                <span class="si-th-label">Total</span>
                                <input
                                    type="search"
                                    class="si-th-filter"
                                    name="total"
                                    value="{{ $filters['total'] }}"
                                    placeholder="Search…"
                                    autocomplete="off"
                                    inputmode="decimal"
                                    aria-label="Filter by total"
                                >
                            </div>
                        </th>
                        <th>
                            <div class="si-th-stack">
                                <span class="si-th-label">Status</span>
                                <select class="si-th-filter" name="status" aria-label="Filter by status">
                                    <option value="">All</option>
                                    <option value="draft" @selected($filters['status'] === 'draft')>Draft</option>
                                    <option value="open" @selected(in_array($filters['status'], ['open', 'posted'], true))>Open</option>
                                    <option value="paid" @selected($filters['status'] === 'paid')>Paid</option>
                                    <option value="cancelled" @selected($filters['status'] === 'cancelled')>Cancelled</option>
                                </select>
                            </div>
                        </th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($invoices as $inv)
                        @php
                            $openRoute = strtolower((string) $inv->state) === 'draft'
                                ? route('supplier-invoices.edit', $inv)
                                : route('supplier-invoices.show', $inv);
                        @endphp
                        <tr
                            class="si-clickable-row"
                            data-href="{{ $openRoute }}"
                            tabindex="0"
                            role="link"
                            aria-label="Open invoice {{ $inv->displayNumber() }}"
                        >
                            <td class="si-check-col"><input type="checkbox" class="si-row-check" aria-label="Select invoice {{ $inv->displayNumber() }}"></td>
                            <td>{{ $inv->supplier?->name ?: '—' }}</td>
                            <td>{{ optional($inv->invoice_date)->format('d/m/Y') }}</td>
                            <td class="cell-strong">
                                <a class="si-row-link" href="{{ $openRoute }}">{{ $inv->displayNumber() }}</a>
                            </td>
                            <td class="num">{{ number_format((float) ($inv->balance ?? $inv->total ?? 0), 2) }}</td>
                            <td class="num">{{ number_format((float) ($inv->subtotal ?? 0), 2) }}</td>
                            <td class="num">{{ number_format((float) ($inv->total ?? 0), 2) }}</td>
                            <td>
                                <span class="si-status {{ $statusClass($inv->state) }}">{{ $statusLabel($inv->state) }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty-row">No supplier invoices match these filters.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if(method_exists($invoices, 'hasPages') && $invoices->hasPages())
                <div class="list-pagination">{{ $invoices->links() }}</div>
            @endif
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    document.querySelectorAll('tr.si-clickable-row[data-href]').forEach(function (row) {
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

    var filterForm = document.getElementById('si-col-filters');
    if (!filterForm) {
        return;
    }

    var debounceTimer = null;
    function submitFilters() {
        if (typeof filterForm.requestSubmit === 'function') {
            filterForm.requestSubmit();
        } else {
            filterForm.submit();
        }
    }

    filterForm.querySelectorAll('input.si-th-filter').forEach(function (input) {
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                submitFilters();
            }
        });
        input.addEventListener('input', function () {
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(submitFilters, 450);
        });
    });

    var statusFilter = filterForm.querySelector('select.si-th-filter[name="status"]');
    if (statusFilter) {
        statusFilter.addEventListener('change', submitFilters);
    }
})();
</script>
@endpush
