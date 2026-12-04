@extends('layouts.pharmacy')

@section('title', ($editing ?? false) ? 'Edit '.$transfer->name : (($transferMode ?? request('mode')) === 'rack' ? 'Rack Stock Transfer' : 'Medicine Location Transfer'))

@section('content')
@php
    $editing = (bool) ($editing ?? false);
    $fromOfficeKey = $fromOfficeKey ?? ($transfer->from_office_key ?? 'main');
    $toOfficeKey = $toOfficeKey ?? ($transfer->to_office_key ?? '');
    $offices = $offices ?? collect();
    $transferTargets = $transferTargets ?? collect();
    $targetRacks = $targetRacks ?? collect();
    $transferMode = $transferMode ?? ($fromOfficeKey !== $toOfficeKey ? 'office' : 'rack');
    $fromRack = $racks->firstWhere('id', (int) $fromRackId);
    $selectedLineIds = $editing
        ? $transfer->lines->pluck('entry_stock_id')->map(fn ($id) => (int) $id)->all()
        : [];
    $qtyByStockId = $editing
        ? $transfer->lines->mapWithKeys(fn ($line) => [(int) $line->entry_stock_id => (float) $line->transfer_qty])->all()
        : [];
    $state = $editing ? $transfer->normalizedState() : 'draft';
    $crossOffice = $transferMode === 'office' && $toOfficeKey !== '' && $fromOfficeKey !== $toOfficeKey;
@endphp
<div class="list-page stock-page stock-transfer-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $editing ? $transfer->name : ($transferMode === 'rack' ? 'Rack Stock Transfer' : 'Medicine Location Transfer') }}</h1>
            <p class="list-page-subtitle">{{ $transferMode === 'rack' ? 'Move stock between racks in the same office' : 'Move stock from one office database to another' }} · Draft → Ready → Done</p>
        </div>
        <div class="header-actions cci-actions">
            <a class="btn-primary" href="{{ route('stock.transfers.create', ['mode' => $transferMode]) }}">New</a>
            <a class="btn-ghost" href="{{ route('stock.transfers.index') }}">Back</a>
            @if ($editing)
                <a class="btn-ghost" href="{{ route('stock.transfers.show', $transfer) }}">Open</a>
            @endif
            <span class="cci-status-pill {{ $state === 'draft' ? 'is-active' : '' }}">Draft</span>
            <span class="cci-status-pill {{ $state === 'ready' ? 'is-active' : '' }}">Ready</span>
            <span class="cci-status-pill">Done</span>
            <span class="cci-status-pill">Cancelled</span>
        </div>
    </div>

    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    @unless ($editing)
        <form method="get" class="toolbar stock-transfer-rack-bar" action="{{ route('stock.transfers.create') }}">
            <input type="hidden" name="mode" value="{{ $transferMode }}">
            <label>From Location
                <select name="from_office_key" class="odoo-input" onchange="this.form.submit()" required>
                    @foreach ($offices as $office)
                        <option value="{{ $office['key'] }}" @selected((string) $fromOfficeKey === (string) $office['key'])>{{ $office['name'] }}</option>
                    @endforeach
                </select>
            </label>
            <label>To Location
                @if ($transferMode === 'office')
                    <select name="to_office_key" class="odoo-input" onchange="this.form.submit()" required @disabled($transferTargets->isEmpty())>
                        @forelse ($transferTargets as $office)
                            <option value="{{ $office['key'] }}" @selected((string) $toOfficeKey === (string) $office['key'])>{{ $office['name'] }} — target database</option>
                        @empty
                            <option value="" selected disabled>No other office is configured</option>
                        @endforelse
                    </select>
                @else
                    <input class="odoo-input" type="text" value="Same office (rack transfer)" readonly>
                @endif
            </label>
            <label>From Rack
                <select name="from_rack_id" class="odoo-input" onchange="this.form.submit()" @disabled($transferMode === 'office' && ! $crossOffice) @if ($transferMode === 'rack') required @endif>
                    <option value="">{{ $transferMode === 'office' ? 'All racks' : 'Select' }}</option>
                    @foreach ($racks as $r)
                        <option value="{{ $r->id }}" @selected((string) $fromRackId === (string) $r->id)>{{ $r->name }}</option>
                    @endforeach
                </select>
            </label>
        </form>
        @if ($transferMode === 'office' && $transferTargets->isEmpty())
            <div class="flash flash-error" role="status">
                Configure another office database before transferring stock between offices. Use Rack Stock Transfer for same-office rack moves.
            </div>
        @endif
    @endunless

    @if (($transferMode === 'office' && $crossOffice) || ($transferMode === 'rack' && $fromRackId))
        <form method="post" action="{{ $editing ? route('stock.transfers.update', $transfer) : route('stock.transfers.store') }}" id="stock-transfer-form">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <input type="hidden" name="transfer_mode" value="{{ $transferMode }}">
            <input type="hidden" name="from_rack_id" value="{{ $fromRackId }}">
            <input type="hidden" name="from_office_key" value="{{ $fromOfficeKey }}">
            <input type="hidden" name="to_office_key" value="{{ $toOfficeKey }}">

            <div class="toolbar stock-transfer-header-fields">
                <label>From Location
                    <input class="odoo-input" type="text" value="{{ $offices->firstWhere('key', $fromOfficeKey)['name'] ?? strtoupper($fromOfficeKey) }}" readonly>
                </label>
                <label>To Location
                    <input class="odoo-input" type="text" value="{{ $crossOffice ? (($transferTargets->firstWhere('key', $toOfficeKey)['name'] ?? strtoupper($toOfficeKey)).' (target database)') : 'Same office' }}" readonly>
                </label>
                <label>From Rack
                    <input class="odoo-input" type="text" value="{{ $fromRack?->name ?? 'All racks' }}" readonly>
                </label>
                @if ($crossOffice)
                    <label>To Rack (target DB)
                        <select name="to_rack_id" class="odoo-input" id="to-office-rack-select">
                            <option value="">Select target database rack…</option>
                            @foreach ($targetRacks as $r)
                                <option
                                    value="{{ $r->id }}"
                                    data-name="{{ $r->name }}"
                                    @selected((string) old('to_office_rack_name', $transfer->to_office_rack_name) === (string) $r->name)
                                >{{ $r->name }}</option>
                            @endforeach
                        </select>
                        <input type="hidden" name="to_office_rack_name" id="to-office-rack-name" value="{{ old('to_office_rack_name', $transfer->to_office_rack_name) }}">
                    </label>
                @else
                    <label>To Rack
                        <select name="to_rack_id" class="odoo-input" required>
                            <option value="">Select</option>
                            @foreach ($racks as $r)
                                @if ((int) $r->id !== (int) $fromRackId)
                                    <option value="{{ $r->id }}" @selected((string) old('to_rack_id', $transfer->to_rack_id) === (string) $r->id)>{{ $r->name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </label>
                @endif
                <label>Date
                    <input class="odoo-input" type="date" name="date" value="{{ old('date', optional($transfer->date)->toDateString() ?? now()->toDateString()) }}">
                </label>
                <label>Remarks
                    <input class="odoo-input" type="text" name="note" value="{{ old('note', $transfer->note) }}" placeholder="Optional remarks">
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
                                $defaultChecked = $editing ? in_array((int) $s->id, $selectedLineIds, true) : true;
                                $checked = array_key_exists('is_select', $oldLine)
                                    ? (bool) ($oldLine['is_select'] ?? false)
                                    : $defaultChecked;
                                $defaultQty = $qtyByStockId[(int) $s->id] ?? $available;
                                $transferQty = old('lines.'.$i.'.transfer_qty', $defaultQty);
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
                                <td colspan="13" class="empty-row">
                                    {{ $fromRackId ? 'No available stock in this rack.' : 'No available stock in this office.' }}
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($sourceStocks->isNotEmpty())
                    <div class="form-actions stock-transfer-actions">
                        <button class="btn-secondary" type="submit" name="action" value="draft">Save Draft</button>
                        <button class="btn-secondary" type="submit" name="action" value="ready">Mark as Ready</button>
                        <button class="btn-primary" type="submit" name="action" value="transfer">Validate</button>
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

    var toOfficeRack = document.getElementById('to-office-rack-select');
    var toOfficeRackName = document.getElementById('to-office-rack-name');
    if (toOfficeRack && toOfficeRackName) {
        toOfficeRack.addEventListener('change', function () {
            var opt = toOfficeRack.options[toOfficeRack.selectedIndex];
            toOfficeRackName.value = opt && opt.dataset.name ? opt.dataset.name : '';
        });
        if (toOfficeRack.value) {
            toOfficeRack.dispatchEvent(new Event('change'));
        }
    }
})();
</script>
@endpush
