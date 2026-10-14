@extends('layouts.pharmacy')

@section('title', 'New Stock Transfer')

@section('content')
@php
    $fromRack = $racks->firstWhere('id', (int) $fromRackId);
@endphp
<div class="list-page stock-page stock-transfer-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">New Stock Transfer</h1>
            <p class="list-page-subtitle">Full transfer moves all available qty; partial uses a lower Transfer Qty</p>
        </div>
        <div class="header-actions cci-actions">
            <a class="btn-primary" href="{{ route('stock.transfers.create') }}">New</a>
            <a class="btn-ghost" href="{{ route('stock.transfers.index') }}">Back</a>
            <span class="cci-status-pill is-active">Draft</span>
            <span class="cci-status-pill">Transferred</span>
        </div>
    </div>

    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    <form method="get" class="toolbar stock-transfer-rack-bar" action="{{ route('stock.transfers.create') }}">
        <label>From Rack
            <select name="from_rack_id" class="odoo-input" onchange="this.form.submit()" required>
                <option value="">Select</option>
                @foreach ($racks as $r)
                    <option value="{{ $r->id }}" @selected((string) $fromRackId === (string) $r->id)>{{ $r->name }}</option>
                @endforeach
            </select>
        </label>
    </form>

    @if ($fromRackId)
        <form method="post" action="{{ route('stock.transfers.store') }}" id="stock-transfer-form">
            @csrf
            <input type="hidden" name="from_rack_id" value="{{ $fromRackId }}">

            <div class="toolbar stock-transfer-header-fields">
                <label>From Rack
                    <input class="odoo-input" type="text" value="{{ $fromRack?->name }}" readonly>
                </label>
                <label>To Rack
                    <select name="to_rack_id" class="odoo-input" required>
                        <option value="">Select</option>
                        @foreach ($racks as $r)
                            @if ((int) $r->id !== (int) $fromRackId)
                                <option value="{{ $r->id }}" @selected((string) old('to_rack_id') === (string) $r->id)>{{ $r->name }}</option>
                            @endif
                        @endforeach
                    </select>
                </label>
                <label>Date
                    <input class="odoo-input" type="date" name="date" value="{{ old('date', now()->toDateString()) }}">
                </label>
                <label>Note
                    <input class="odoo-input" type="text" name="note" value="{{ old('note') }}" placeholder="Optional note">
                </label>
            </div>

            <div class="list-panel">
                <div class="stock-transfer-line-toolbar">
                    <strong>Source Details</strong>
                    <div class="stock-transfer-line-actions">
                        <button type="button" class="btn-ghost btn-sm" id="st-select-all">Select All</button>
                        <button type="button" class="btn-ghost btn-sm" id="st-unselect-all">Unselect All</button>
                        <button type="button" class="btn-secondary btn-sm" id="st-fill-full">Full Qty</button>
                        <button type="button" class="btn-secondary btn-sm" id="st-clear-qty">Clear Qty</button>
                    </div>
                </div>

                <div class="table-scroll">
                    <table class="pro-table invoice-lines-table stock-transfer-table" id="stock-transfer-table">
                        <thead>
                        <tr>
                            <th class="col-check">Select</th>
                            <th class="num">Item Qty</th>
                            <th class="num">Qty</th>
                            <th class="num">System Stock</th>
                            <th>Medicine</th>
                            <th>Potency</th>
                            <th>Packing</th>
                            <th>Company</th>
                            <th>Manf Date</th>
                            <th>Expiry Date</th>
                            <th>Batch</th>
                            <th>From Rack</th>
                            <th class="num">Transfer Qty</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($sourceStocks as $i => $s)
                            @php
                                $available = (float) $s->availableQty();
                                $oldLine = old('lines.'.$i, []);
                                $checked = array_key_exists('is_select', $oldLine)
                                    ? (bool) ($oldLine['is_select'] ?? false)
                                    : true;
                                $transferQty = old('lines.'.$i.'.transfer_qty', $available);
                            @endphp
                            <tr class="stock-transfer-row" data-available="{{ $available }}">
                                <td class="col-check">
                                    <input
                                        type="checkbox"
                                        class="js-st-select"
                                        name="lines[{{ $i }}][is_select]"
                                        value="1"
                                        @checked($checked)
                                    >
                                    <input type="hidden" name="lines[{{ $i }}][entry_stock_id]" value="{{ $s->id }}">
                                </td>
                                <td class="num">{{ number_format((float) $s->item_qty, 2) }}</td>
                                <td class="num">{{ number_format((float) $s->stock, 2) }}</td>
                                <td class="num">{{ number_format($available, 2) }}</td>
                                <td class="cell-strong">{{ $s->medicine?->name ?? '—' }}</td>
                                <td>{{ $s->potency?->name ?? '—' }}</td>
                                <td>{{ $s->packing?->name ?? '—' }}</td>
                                <td>{{ $s->company?->name ?? '—' }}</td>
                                <td>{{ $s->mfd_date ?: '—' }}</td>
                                <td>{{ optional($s->exp_date)->format('d/m/Y') ?: '—' }}</td>
                                <td>{{ $s->batch ?: '—' }}</td>
                                <td>{{ $s->rack?->name ?? ($fromRack?->name ?? '—') }}</td>
                                <td class="num">
                                    <input
                                        type="number"
                                        class="js-st-qty odoo-input"
                                        name="lines[{{ $i }}][transfer_qty]"
                                        value="{{ $transferQty }}"
                                        min="0"
                                        max="{{ $available }}"
                                        step="0.01"
                                        data-full-qty="{{ $available }}"
                                    >
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" class="empty-row">No available stock in this rack.</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($sourceStocks->isNotEmpty())
                    <div class="form-actions stock-transfer-actions">
                        <button class="btn-secondary" type="submit" name="action" value="draft">Save Draft</button>
                        <button class="btn-primary" type="submit" name="action" value="transfer">Transfer</button>
                    </div>
                @endif
            </div>
        </form>
    @endif
</div>
@endsection

@push('styles')
<style>
.stock-transfer-page .stock-transfer-rack-bar,
.stock-transfer-page .stock-transfer-header-fields {
    display: flex;
    flex-wrap: wrap;
    gap: 0.85rem 1rem;
    align-items: end;
    margin-bottom: 0.85rem;
}
.stock-transfer-page label {
    display: flex;
    flex-direction: column;
    gap: 0.3rem;
    font-size: 0.72rem;
    font-weight: 800;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #64748b;
}
.stock-transfer-page .odoo-input,
.stock-transfer-page select.odoo-input {
    min-width: 11rem;
    min-height: 2.35rem;
}
.stock-transfer-line-toolbar {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 0.75rem;
    align-items: center;
    padding: 0.75rem 1rem 0.35rem;
}
.stock-transfer-line-actions {
    display: inline-flex;
    flex-wrap: wrap;
    gap: 0.45rem;
}
.stock-transfer-table .js-st-qty {
    width: 7.5rem;
    min-width: 7.5rem;
}
.stock-transfer-actions {
    display: flex;
    gap: 0.65rem;
    justify-content: flex-end;
    padding: 1rem;
}
</style>
@endpush

@push('scripts')
<script>
(function () {
    var form = document.getElementById('stock-transfer-form');
    if (!form) {
        return;
    }

    function rows() {
        return Array.prototype.slice.call(form.querySelectorAll('.stock-transfer-row'));
    }

    function setSelected(on) {
        rows().forEach(function (row) {
            var box = row.querySelector('.js-st-select');
            if (box) {
                box.checked = !!on;
            }
        });
    }

    function fillFullQty() {
        rows().forEach(function (row) {
            var box = row.querySelector('.js-st-select');
            var qty = row.querySelector('.js-st-qty');
            if (!box || !qty || !box.checked) {
                return;
            }
            qty.value = qty.getAttribute('data-full-qty') || row.getAttribute('data-available') || qty.value;
        });
    }

    function clearQty() {
        rows().forEach(function (row) {
            var box = row.querySelector('.js-st-select');
            var qty = row.querySelector('.js-st-qty');
            if (!box || !qty || !box.checked) {
                return;
            }
            qty.value = '';
        });
    }

    var selectAll = document.getElementById('st-select-all');
    var unselectAll = document.getElementById('st-unselect-all');
    var fillFull = document.getElementById('st-fill-full');
    var clearBtn = document.getElementById('st-clear-qty');

    if (selectAll) {
        selectAll.addEventListener('click', function () { setSelected(true); });
    }
    if (unselectAll) {
        unselectAll.addEventListener('click', function () { setSelected(false); });
    }
    if (fillFull) {
        fillFull.addEventListener('click', fillFullQty);
    }
    if (clearBtn) {
        clearBtn.addEventListener('click', clearQty);
    }
})();
</script>
@endpush
