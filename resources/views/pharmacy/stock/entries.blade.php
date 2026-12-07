@extends(($wizard ?? false) ? 'layouts.pharmacy-wizard' : 'layouts.pharmacy')

@section('title', 'Stock Entry')

@push('styles')
<style>
    .pharmacy-main:has(.stock-entry-page) {
        max-width: none !important;
        width: 100% !important;
        padding: 0.85rem 1.25rem 1.5rem !important;
        box-sizing: border-box !important;
    }
    .list-page.stock-entry-page,
    .stock-page.stock-entry-page,
    .stock-entry-page {
        max-width: none !important;
        width: 100% !important;
        margin: 0 !important;
        box-sizing: border-box !important;
    }
    .stock-entry-page .list-panel,
    .stock-entry-page .table-scroll {
        max-width: none !important;
        width: 100% !important;
    }
    .stock-entry-page .stock-entry-table {
        width: 100% !important;
        min-width: 100% !important;
    }
    /* Wide table: a horizontal scrollbar on top as well, and a vertical scroll with a sticky header. */
    .stock-entry-page .table-scroll {
        overflow: auto !important;
        max-height: 68vh;
    }
    .stock-entry-page .table-scroll thead th {
        position: sticky;
        top: 0;
        z-index: 2;
    }
    .stock-entry-top-scroll {
        overflow-x: auto;
        overflow-y: hidden;
        height: 22px;
        margin-bottom: 6px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #f1f5f9;
    }
    .stock-entry-top-scroll[hidden] {
        display: none !important;
    }
    .stock-entry-top-scroll-inner {
        height: 1px;
    }
    .stock-entry-top-scroll::-webkit-scrollbar {
        height: 14px;
    }
    .stock-entry-top-scroll::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 8px;
    }
    .stock-entry-top-scroll::-webkit-scrollbar-thumb {
        background: #94a3b8;
        border-radius: 8px;
        border: 2px solid #f1f5f9;
    }
    .stock-entry-top-scroll::-webkit-scrollbar-thumb:hover {
        background: #64748b;
    }
    /* Firefox */
    .stock-entry-page .stock-entry-top-scroll,
    .stock-entry-page .table-scroll {
        scrollbar-width: auto;
    }
</style>
@endpush

@section('content')
@php
    $isWizard = (bool) ($wizard ?? false);
    $expiryMedicine = (bool) ($expiryMedicine ?? false);
    $expiryBucket = $expiryBucket ?? null;
    $legend = [
        'expired' => ['label' => 'Expired', 'dot' => '#dc2626'],
        'expiring_30' => ['label' => 'Expiring in 30 Days', 'dot' => '#be123c'],
        'expiring_60' => ['label' => 'Expiring in 60 Days', 'dot' => '#e11d48'],
        'expiring_90' => ['label' => 'Expiring in 90 Days', 'dot' => '#f59e0b'],
        'expiring_120' => ['label' => 'Expiring in 120 Days', 'dot' => '#2563eb'],
        'expiring_150' => ['label' => 'Expiring in 150 Days', 'dot' => '#0891b2'],
        'expiring_180' => ['label' => 'Expiring in 180 Days', 'dot' => '#7c3aed'],
        'expiring_210' => ['label' => 'Expiring in 210 Days', 'dot' => '#db2777'],
        'safe' => ['label' => 'Safe Medicine', 'dot' => '#16a34a'],
        'no_expiry' => ['label' => 'No Expiry', 'dot' => '#94a3b8'],
    ];
    $offices = $offices ?? collect();
    $officeKey = $officeKey ?? 'main';
    $showOfficeColumn = (bool) ($showOfficeColumn ?? false);
    $userIsMainOffice = (bool) ($userIsMainOffice ?? false);
    $legendBaseQuery = array_filter([
        'wizard' => $isWizard ? 1 : null,
        'expiry_medicine' => $isWizard ? ($expiryMedicine ? 1 : 0) : null,
        'q' => $q !== '' ? $q : null,
        'office' => (! $isWizard && $officeKey !== 'main') ? $officeKey : null,
    ], fn ($v) => $v !== null && $v !== '');
@endphp
<div class="list-page stock-page stock-entry-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $isWizard ? 'Stock Search' : 'Stock Entry' }}</h1>
            <p class="list-page-subtitle">
                {{ $isWizard ? 'Live batch inventory across racks' : 'Inventory created when supplier invoices are saved' }}
                @if ($userIsMainOffice && ! $isWizard)
                    · MAIN can view every office database
                @endif
            </p>
        </div>
        <div class="list-page-header-actions" style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap;">
            @if (! $isWizard && ($officeKey ?? '') === 'main')
                @include('pharmacy.partials.tree-export-actions', ['exportKey' => 'store1'])
            @elseif (! $isWizard && ($officeKey ?? '') === 'branch')
                @include('pharmacy.partials.tree-export-actions', ['exportKey' => 'store2'])
            @elseif (! $isWizard && ($officeKey ?? '') === 'store3')
                @include('pharmacy.partials.tree-export-actions', ['exportKey' => 'store3'])
            @endif
            <div class="stock-entry-count" id="stock-entry-count" aria-live="polite">
                {{ number_format($items->total()) }} records
            </div>
        </div>
    </div>

    <form method="get" class="toolbar stock-entry-toolbar" action="{{ route('stock.entries.index') }}" id="stock-entry-filter-form">
        @if ($isWizard)
            <input type="hidden" name="wizard" value="1">
            <input type="hidden" name="expiry_medicine" value="{{ $expiryMedicine ? '1' : '0' }}">
        @endif
        @if ($expiryBucket)
            <input type="hidden" name="expiry" id="stock-entry-expiry" value="{{ $expiryBucket }}">
        @endif
        @if (! $isWizard && $userIsMainOffice && $offices->isNotEmpty())
            <label>
                Office / DB
                <select name="office" class="odoo-input" onchange="this.form.submit()">
                    <option value="all" @selected($officeKey === 'all')>All offices (MAIN view)</option>
                    @foreach ($offices as $office)
                        <option value="{{ $office['key'] }}" @selected($officeKey === $office['key'])>{{ $office['name'] }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <label class="stock-entry-search">
            Search
            <input
                type="search"
                name="q"
                id="stock-entry-q"
                value="{{ $q }}"
                placeholder="Type letter by letter — medicine, batch, company…"
                autocomplete="off"
                autofocus
            >
        </label>
        <span class="stock-entry-typing" id="stock-entry-typing" hidden>Filtering…</span>
        <a
            class="btn-ghost"
            href="{{ route('stock.entries.index', $isWizard ? ['wizard' => 1, 'expiry_medicine' => $expiryMedicine ? 1 : 0] : []) }}"
            id="stock-entry-clear"
            @if ($q === '' && ! $expiryBucket) hidden @endif
        >Clear</a>
        <div class="stock-expiry-legend stock-expiry-legend-toolbar" aria-label="Expiring medicine filter">
            <span class="stock-expiry-legend-title">Expiring medicine</span>
            @foreach ($legend as $key => $item)
                @php
                    $isActiveBucket = $expiryBucket === $key;
                    $bucketQuery = $isActiveBucket
                        ? $legendBaseQuery
                        : array_merge($legendBaseQuery, ['expiry' => $key]);
                @endphp
                <a
                    class="stock-expiry-legend-item{{ $isActiveBucket ? ' is-active' : '' }}"
                    href="{{ route('stock.entries.index', $bucketQuery) }}"
                    title="{{ $isActiveBucket ? 'Clear expiry filter' : 'Filter: '.$item['label'] }}"
                >
                    <span class="stock-expiry-dot" style="background: {{ $item['dot'] }}"></span>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </div>
    </form>

    <div class="list-panel">
        <div class="stock-entry-top-scroll" id="stock-entry-top-scroll" aria-hidden="true">
            <div class="stock-entry-top-scroll-inner" id="stock-entry-top-scroll-inner"></div>
        </div>
        <div class="table-scroll" id="stock-entry-scroll">
            <table class="pro-table stock-entry-table" id="stock-entry-table">
                <thead>
                <tr>
                    @if ($isWizard)
                        {{-- Search Stock wizard: product first, Qty right after Group, ids last. --}}
                        <th>Medicine</th>
                        <th>Potency</th>
                        <th>Packing</th>
                        <th>Company</th>
                        <th>Group</th>
                        <th class="num">Qty</th>
                        <th class="num">Stock</th>
                        <th class="num">MRP</th>
                        <th>Batch</th>
                        <th class="num">Item Qty</th>
                        <th>Mfd</th>
                        <th>Exp</th>
                        <th>Rack</th>
                        <th>Location</th>
                        @if ($showOfficeColumn)
                            <th>Office / DB</th>
                        @endif
                        <th>HSN</th>
                        <th class="num">GST %</th>
                        <th class="num">Stock No</th>
                        <th>Stock Date</th>
                        <th></th>
                    @else
                        <th class="num">Stock No</th>
                        <th>Stock Date</th>
                        <th>Medicine</th>
                        <th>Potency</th>
                        <th>Packing</th>
                        <th>Company</th>
                        <th>Group</th>
                        <th class="num">Item Qty</th>
                        <th class="num">Stock</th>
                        <th class="num">MRP</th>
                        <th>Batch</th>
                        <th>Mfd</th>
                        <th>Exp</th>
                        <th>Rack</th>
                        <th>Location</th>
                        @if ($showOfficeColumn)
                            <th>Office / DB</th>
                        @endif
                        <th>HSN</th>
                        <th class="num">GST %</th>
                        <th class="actions-col">Edit</th>
                    @endif
                </tr>
                </thead>
                <tbody id="stock-entry-tbody">
                    @include('pharmacy.stock.partials.entries-table-body', [
                        'items' => $items,
                        'q' => $q,
                        'wizard' => $isWizard,
                        'showOfficeColumn' => $showOfficeColumn,
                    ])
                </tbody>
            </table>
        </div>
        <div class="list-pagination" id="stock-entry-pagination">
            @if (method_exists($items, 'links'))
                {{ $items->links() }}
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var input = document.getElementById('stock-entry-q');
    var tbody = document.getElementById('stock-entry-tbody');
    var pagination = document.getElementById('stock-entry-pagination');
    var countEl = document.getElementById('stock-entry-count');
    var typingEl = document.getElementById('stock-entry-typing');
    var clearBtn = document.getElementById('stock-entry-clear');
    var form = document.getElementById('stock-entry-filter-form');
    if (!input || !tbody) {
        return;
    }

    var endpoint = @json(route('stock.entries.index'));
    var isWizard = @json($isWizard);
    var expiryMedicine = @json($expiryMedicine);
    var expiryBucket = @json($expiryBucket);
    var officeKey = @json($officeKey ?? null);
    var colCount = isWizard ? 19 : 17;
    var timer = null;
    var lastQuery = input.value || '';
    var abortController = null;
    // Products already given a Qty, keyed by entry_stock_id. Every search keystroke
    // rebuilds the table, so the payload is kept here to survive the re-render and to
    // be picked even after the search moves on to another product.
    var pendingPicks = {};

    function rememberPick(row) {
        if (!row) {
            return;
        }
        var stockId = row.getAttribute('data-entry-stock-id') || '';
        var qtyInput = row.querySelector('.js-stock-pick-qty');
        if (!stockId || !qtyInput) {
            return;
        }
        var qty = Number(qtyInput.value || 0);
        if (qty > 0) {
            pendingPicks[stockId] = stockPayloadFromRow(row, qty);
        } else {
            delete pendingPicks[stockId];
        }
    }

    function restorePickQty() {
        if (!Object.keys(pendingPicks).length) {
            return;
        }
        tbody.querySelectorAll('tr.stock-entry-row').forEach(function (row) {
            var stockId = row.getAttribute('data-entry-stock-id') || '';
            var qtyInput = row.querySelector('.js-stock-pick-qty');
            if (!stockId || !qtyInput || qtyInput.disabled || !pendingPicks[stockId]) {
                return;
            }
            var available = Number(row.getAttribute('data-available') || 0);
            var qty = Number(pendingPicks[stockId].qty || 0);
            if (available > 0 && qty > available) {
                qty = available;
                pendingPicks[stockId].qty = String(qty);
            }
            qtyInput.value = String(qty);
            previewStockQty(row);
        });
    }

    function setTyping(on) {
        if (typingEl) {
            typingEl.hidden = !on;
        }
    }

    function syncClear() {
        if (!clearBtn) {
            return;
        }
        clearBtn.hidden = String(input.value || '').trim() === '';
    }

    @if ($isWizard)
    function requestCloseWizard() {
        if (!window.parent || window.parent === window) {
            return;
        }
        window.parent.postMessage(
            { type: 'pharmacy-stock-close' },
            window.location.origin
        );
    }

    function visiblePickableRows() {
        return Array.prototype.filter.call(
            tbody.querySelectorAll('tr.stock-entry-row'),
            function (row) {
                if (row.hidden) {
                    return false;
                }
                var qtyInput = row.querySelector('.js-stock-pick-qty');
                return !!(qtyInput && !qtyInput.disabled);
            }
        );
    }

    function resetPickQtyInputs() {
        pendingPicks = {};
        tbody.querySelectorAll('tr.stock-entry-row').forEach(function (row) {
            var qtyInput = row.querySelector('.js-stock-pick-qty');
            if (!qtyInput || qtyInput.disabled) {
                return;
            }
            qtyInput.value = '';
        });
    }

    function previewStockQty(row) {
        if (!row) {
            return;
        }
        var available = Number(row.getAttribute('data-available') || 0);
        var qtyInput = row.querySelector('.js-stock-pick-qty');
        var entered = qtyInput ? Number(qtyInput.value || 0) : 0;
        if (!isFinite(entered) || entered < 0) {
            entered = 0;
        }
        var stockCell = row.querySelector('[class*="stock-qty-"]');
        if (stockCell) {
            stockCell.textContent = Math.max(0, available - entered).toFixed(2);
        }
    }

    var pendingByStock = {};

    function applyLocalStockDeduction(row, qty) {
        var available = Number(row.getAttribute('data-available') || 0);        var nextAvailable = Math.max(0, available - qty);
        row.setAttribute('data-available', String(nextAvailable));

        var stockCell = row.querySelector('[class*="stock-qty-"]');
        if (stockCell) {
            stockCell.textContent = nextAvailable.toFixed(2);
        }

        var qtyInput = row.querySelector('.js-stock-pick-qty');
        var addBtn = row.querySelector('.js-stock-pick-add');
        // Qty was committed into the invoice, so forget the pending value.
        delete pendingPicks[row.getAttribute('data-entry-stock-id') || ''];
        if (qtyInput) {
            qtyInput.value = '';
            if (nextAvailable > 0) {
                qtyInput.max = String(nextAvailable);
                qtyInput.disabled = false;
            } else {
                qtyInput.max = '';
                qtyInput.disabled = true;
            }
        }
        if (addBtn) {
            addBtn.disabled = nextAvailable <= 0;
        }
    }

    /**
     * The invoice form opens this wizard before saving, so picked qty is still in the
     * database stock. Subtract those pending qtys so a reopened Search Stock shows
     * the remaining stock.
     */
    function applyPendingStockDeductions() {
        var hasPending = Object.keys(pendingByStock).some(function (key) {
            return Number(pendingByStock[key] || 0) > 0;
        });
        if (!hasPending) {
            return;
        }

        tbody.querySelectorAll('tr.stock-entry-row').forEach(function (row) {
            if (row.getAttribute('data-pending-applied') === '1') {
                return;
            }
            row.setAttribute('data-pending-applied', '1');

            var stockId = row.getAttribute('data-entry-stock-id') || '';
            var qty = Number(pendingByStock[stockId] || 0);
            if (stockId && qty > 0) {
                applyLocalStockDeduction(row, qty);
            }
        });
    }

    function stockPayloadFromRow(row, qty) {
        return {
            entry_stock_id: row.getAttribute('data-entry-stock-id') || '',
            medicine_id: row.getAttribute('data-medicine-id') || '',
            medicine_name: row.getAttribute('data-medicine-name') || '',
            potency_id: row.getAttribute('data-potency-id') || '',
            potency_name: row.getAttribute('data-potency-name') || '',
            company_id: row.getAttribute('data-company-id') || '',
            company_name: row.getAttribute('data-company-name') || '',
            packing_id: row.getAttribute('data-packing-id') || '',
            packing_name: row.getAttribute('data-packing-name') || '',
            group_id: row.getAttribute('data-group-id') || '',
            group_name: row.getAttribute('data-group-name') || '',
            rack_id: row.getAttribute('data-rack-id') || '',
            rack_name: row.getAttribute('data-rack-name') || '',
            batch: row.getAttribute('data-batch') || '',
            mfg: row.getAttribute('data-mfg') || '',
            exp: row.getAttribute('data-exp') || '',
            mrp: row.getAttribute('data-mrp') || '',
            hsn: row.getAttribute('data-hsn') || '',
            tax_percent: row.getAttribute('data-tax') || '5',
            qty: String(qty)
        };
    }

    function rowsWithEnteredQty() {
        return visiblePickableRows().filter(function (row) {
            var qtyInput = row.querySelector('.js-stock-pick-qty');
            return !!(qtyInput && Number(qtyInput.value || 0) > 0);
        });
    }

    /**
     * Add every visible row that has Qty filled (multi-item pick).
     */
    function pickAllEnteredQty(options) {
        options = options || {};
        if (!window.parent || window.parent === window) {
            return false;
        }

        var rows = rowsWithEnteredQty();
        var queuedIds = Object.keys(pendingPicks);
        if (!rows.length && !queuedIds.length) {
            return false;
        }

        var stocks = [];
        var seenIds = {};
        for (var i = 0; i < rows.length; i += 1) {
            var row = rows[i];
            var qtyInput = row.querySelector('.js-stock-pick-qty');
            var qty = qtyInput ? Number(qtyInput.value || 0) : 0;
            var available = Number(row.getAttribute('data-available') || 0);

            if (available > 0 && qty > available) {
                alert('Qty cannot exceed available stock (' + available.toFixed(2) + ').');
                if (qtyInput) {
                    qtyInput.focus();
                    qtyInput.select();
                }
                return false;
            }

            seenIds[row.getAttribute('data-entry-stock-id') || ''] = true;
            stocks.push(stockPayloadFromRow(row, qty));
            applyLocalStockDeduction(row, qty);
        }

        // Products picked under an earlier search term: their rows are already gone
        // from the table, but the pick is still queued.
        queuedIds.forEach(function (stockId) {
            if (seenIds[stockId]) {
                return;
            }
            stocks.push(pendingPicks[stockId]);
        });

        pendingPicks = {};

        window.parent.postMessage({
            type: 'pharmacy-stock-pick-batch',
            stocks: stocks,
            close: options.close !== false
        }, window.location.origin);

        return true;
    }

    function pickStockFromRow(row) {
        if (!row || !window.parent || window.parent === window) {
            return false;
        }

        var qtyInput = row.querySelector('.js-stock-pick-qty');
        var qty = qtyInput ? Number(qtyInput.value || 0) : 0;
        var available = Number(row.getAttribute('data-available') || 0);

        if (!(qty > 0)) {
            if (qtyInput) {
                qtyInput.focus();
                qtyInput.reportValidity && qtyInput.reportValidity();
            }
            return false;
        }

        if (available > 0 && qty > available) {
            alert('Qty cannot exceed available stock (' + available.toFixed(2) + ').');
            if (qtyInput) {
                qtyInput.focus();
                qtyInput.select();
            }
            return false;
        }

        applyLocalStockDeduction(row, qty);

        window.parent.postMessage({
            type: 'pharmacy-stock-pick',
            stock: stockPayloadFromRow(row, qty)
        }, window.location.origin);

        return true;
    }

    function addEnteredQtyAndExit(preferredRow) {
        // Space / Add: commit every filled Qty and close the stock wizard.
        if (pickAllEnteredQty({ close: true })) {
            return true;
        }
        if (preferredRow && pickStockFromRow(preferredRow)) {
            return true;
        }
        return false;
    }

    tbody.addEventListener('input', function (e) {
        var qtyInput = e.target && e.target.classList && e.target.classList.contains('js-stock-pick-qty')
            ? e.target
            : null;
        if (!qtyInput) {
            return;
        }
        var inputRow = qtyInput.closest('tr.stock-entry-row');
        previewStockQty(inputRow);
        rememberPick(inputRow);
    });
    tbody.addEventListener('change', function (e) {
        var qtyInput = e.target && e.target.classList && e.target.classList.contains('js-stock-pick-qty')
            ? e.target
            : null;
        if (!qtyInput) {
            return;
        }
        var changeRow = qtyInput.closest('tr.stock-entry-row');
        previewStockQty(changeRow);
        rememberPick(changeRow);
    });

    tbody.addEventListener('click', function (e) {
        var btn = e.target && e.target.closest ? e.target.closest('.js-stock-pick-add') : null;
        if (!btn) {
            return;
        }
        e.preventDefault();
        addEnteredQtyAndExit(btn.closest('tr.stock-entry-row'));
    });

    tbody.addEventListener('keydown', function (e) {
        var qtyInput = e.target && e.target.classList && e.target.classList.contains('js-stock-pick-qty')
            ? e.target
            : null;
        var isSpace = e.key === ' ' || e.key === 'Spacebar' || e.code === 'Space';

        // Space on Qty = Add and exit (same as Add button).
        if (isSpace) {
            var spaceRow = qtyInput
                ? qtyInput.closest('tr.stock-entry-row')
                : (e.target && e.target.closest ? e.target.closest('tr.stock-entry-row') : null);
            if (!spaceRow && !qtyInput) {
                return;
            }
            e.preventDefault();
            addEnteredQtyAndExit(spaceRow);
            return;
        }

        if (e.key !== 'Enter') {
            return;
        }
        if (!qtyInput) {
            return;
        }
        e.preventDefault();

        // Enter moves to the next visible row Qty; no next row → add all entered qtys.
        var currentRow = qtyInput.closest('tr.stock-entry-row');
        if (!currentRow) {
            requestCloseWizard();
            return;
        }
        var rows = tbody.querySelectorAll('tr.stock-entry-row');
        var passedCurrent = false;
        for (var i = 0; i < rows.length; i += 1) {
            var row = rows[i];
            if (!passedCurrent) {
                if (row === currentRow) {
                    passedCurrent = true;
                }
                continue;
            }
            if (row.hidden) {
                continue;
            }
            var nextQty = row.querySelector('.js-stock-pick-qty');
            if (nextQty && !nextQty.disabled) {
                nextQty.focus();
                if (typeof nextQty.select === 'function') {
                    nextQty.select();
                }
                return;
            }
        }

        // Last row: add every filled Qty in one batch, then exit if nothing to add.
        if (pickAllEnteredQty({ close: true })) {
            return;
        }
        requestCloseWizard();
    });

    window.addEventListener('message', function (event) {
        if (event.origin !== window.location.origin) {
            return;
        }
        var data = event.data || {};
        if (data.type === 'pharmacy-stock-reset-qty') {
            resetPickQtyInputs();
        }
        if (data.type === 'pharmacy-stock-pending') {
            pendingByStock = (data.pending && typeof data.pending === 'object') ? data.pending : {};
            applyPendingStockDeductions();
        }
    });
    @endif

    function applyClientFilter(term) {
        term = String(term || '').trim().toLowerCase();
        var rows = tbody.querySelectorAll('tr.stock-entry-row');
        if (!rows.length) {
            return;
        }
        var visible = 0;
        rows.forEach(function (row) {
            var hay = (row.getAttribute('data-search') || '').toLowerCase();
            var show = term === '';
            if (!show) {
                if (term.length === 1) {
                    // Letter filter: match starts-with on any token (case-insensitive).
                    show = hay.split(/\s+/).some(function (part) {
                        return part.indexOf(term) === 0;
                    });
                } else {
                    show = hay.indexOf(term) !== -1;
                }
            }
            row.hidden = !show;
            if (show) {
                visible += 1;
            }
        });
        var empty = document.getElementById('stock-entry-empty-live');
        if (visible === 0 && term !== '') {
            if (!empty) {
                empty = document.createElement('tr');
                empty.id = 'stock-entry-empty-live';
                empty.innerHTML = '<td colspan="' + colCount + '" class="empty-row">No stock entries match on this page.</td>';
                tbody.appendChild(empty);
            }
            empty.hidden = false;
        } else if (empty) {
            empty.hidden = true;
        }
    }

    function fetchFiltered(term) {
        if (abortController) {
            abortController.abort();
        }
        abortController = new AbortController();
        setTyping(true);

        var url = endpoint + '?ajax=1&q=' + encodeURIComponent(term)
            + (isWizard ? '&wizard=1' : '')
            + (isWizard ? ('&expiry_medicine=' + (expiryMedicine ? '1' : '0')) : '')
            + (expiryBucket ? ('&expiry=' + encodeURIComponent(expiryBucket)) : '')
            + (officeKey ? ('&office=' + encodeURIComponent(officeKey)) : '');
        return fetch(url, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            signal: abortController.signal
        })
            .then(function (res) {
                if (!res.ok) {
                    throw new Error('Filter failed');
                }
                return res.json();
            })
            .then(function (payload) {
                tbody.innerHTML = payload.html || '';
                document.dispatchEvent(new CustomEvent('stock-entry-updated'));
                if (isWizard && typeof applyPendingStockDeductions === 'function') {
                    applyPendingStockDeductions();
                }
                if (pagination) {
                    pagination.innerHTML = payload.pagination || '';
                }
                if (countEl) {
                    countEl.textContent = Number(payload.count || 0).toLocaleString() + ' records';
                }
                var params = [];
                if (term) {
                    params.push('q=' + encodeURIComponent(term));
                }
                if (isWizard) {
                    params.push('wizard=1');
                    params.push('expiry_medicine=' + (expiryMedicine ? '1' : '0'));
                }
                if (expiryBucket) {
                    params.push('expiry=' + encodeURIComponent(expiryBucket));
                }
                if (officeKey) {
                    params.push('office=' + encodeURIComponent(officeKey));
                }
                var nextUrl = endpoint + (params.length ? ('?' + params.join('&')) : '');
                if (window.history && window.history.replaceState) {
                    window.history.replaceState({}, '', nextUrl);
                }
                lastQuery = term;
                setTyping(false);
                syncClear();
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') {
                    return;
                }
                setTyping(false);
            });
    }

    function focusFirstQtyField() {
        if (!isWizard) {
            return false;
        }
        var rows = tbody.querySelectorAll('tr.stock-entry-row');
        for (var i = 0; i < rows.length; i += 1) {
            var row = rows[i];
            if (row.hidden) {
                continue;
            }
            var qtyInput = row.querySelector('.js-stock-pick-qty');
            if (qtyInput && !qtyInput.disabled) {
                qtyInput.focus();
                if (typeof qtyInput.select === 'function') {
                    qtyInput.select();
                }
                return true;
            }
        }
        return false;
    }

    function onType() {
        var term = String(input.value || '');
        syncClear();
        // Instant feedback on currently loaded rows while the server request runs.
        applyClientFilter(term);
        clearTimeout(timer);
        timer = setTimeout(function () {
            if (term === lastQuery && tbody.querySelector('tr.stock-entry-row, #stock-entry-empty')) {
                // Still refresh from server so pagination/totals stay correct.
            }
            fetchFiltered(term.trim());
        }, 350);
    }

    input.addEventListener('input', onType);
    function onSearchEnter() {
        clearTimeout(timer);
        var term = String(input.value || '').trim();
        applyClientFilter(term);

        function afterFilter() {
            if (!isWizard) {
                return;
            }
            if (typeof visiblePickableRows === 'function' && visiblePickableRows().length === 0) {
                if (typeof requestCloseWizard === 'function') {
                    requestCloseWizard();
                }
                return;
            }
            focusFirstQtyField();
        }

        focusFirstQtyField();
        fetchFiltered(term).then(afterFilter);
    }

    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            onSearchEnter();
            return;
        }
        if (e.key === 'Escape') {
            input.value = '';
            onType();
        }
    });

    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            onSearchEnter();
        });
    }

    function focusSearchField() {
        if (!input) {
            return;
        }
        input.focus();
        if (typeof input.select === 'function' && input.value) {
            input.select();
        }
    }

    @if ($isWizard)
    window.addEventListener('message', function (event) {
        if (event.origin !== window.location.origin) {
            return;
        }
        var data = event.data || {};
        if (data.type === 'pharmacy-stock-focus-search') {
            focusSearchField();
        }
    });
    // Wizard opened in iframe — take focus as soon as this page is ready.
    focusSearchField();
    setTimeout(focusSearchField, 50);
    @endif

    // Keep the top scrollbar and the table's own horizontal scroll in sync, both directions.
    (function () {
        var scroller = document.getElementById('stock-entry-scroll');
        var topBar = document.getElementById('stock-entry-top-scroll');
        var topInner = document.getElementById('stock-entry-top-scroll-inner');
        if (!scroller || !topBar || !topInner) {
            return;
        }

        var syncing = false;

        function syncTopWidth() {
            var table = scroller.querySelector('table');
            if (!table) {
                return;
            }
            topInner.style.width = table.scrollWidth + 'px';
            topBar.hidden = table.scrollWidth <= scroller.clientWidth;
            // Keep the two bars aligned after a re-render or a resize.
            topBar.scrollLeft = scroller.scrollLeft;
        }

        function mirror(source, target) {
            if (syncing) {
                return;
            }
            syncing = true;
            target.scrollLeft = source.scrollLeft;
            syncing = false;
        }

        scroller.addEventListener('scroll', function () {
            mirror(scroller, topBar);
        });
        topBar.addEventListener('scroll', function () {
            mirror(topBar, scroller);
        });
        window.addEventListener('resize', syncTopWidth);
        window.addEventListener('load', syncTopWidth);
        document.addEventListener('stock-entry-updated', syncTopWidth);
        syncTopWidth();
        setTimeout(syncTopWidth, 250);
    })();

    syncClear();
})();
</script>
@endpush
