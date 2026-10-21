@extends('layouts.pharmacy')

@section('title', 'Invoice History')

@php
    $f = $filters ?? [];
@endphp

@push('styles')
<style>
    .ih-page {
        max-width: none;
        width: 100%;
        margin: 0;
        padding: 0.75rem 1rem 1.5rem;
        box-sizing: border-box;
    }
    .ih-titlebar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 0.65rem;
    }
    .ih-titlebar h1 {
        margin: 0;
        font-size: 1.25rem;
        font-weight: 700;
        color: #212529;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }
    .ih-titlebar h1 .fa {
        color: #6c757d;
        font-size: 0.95rem;
    }
    .ih-pager {
        color: #64748b;
        font-size: 0.9rem;
        font-weight: 600;
    }
    .ih-filters {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr)) auto;
        gap: 0.65rem 0.85rem;
        align-items: end;
        background: #e8eef5;
        border: 1px solid #cfd8e3;
        border-radius: 2px;
        padding: 0.75rem 0.9rem;
        margin-bottom: 0.75rem;
    }
    .ih-field label {
        display: block;
        font-size: 0.78rem;
        font-weight: 700;
        color: #334155;
        margin-bottom: 0.25rem;
    }
    .ih-field input,
    .ih-field select {
        width: 100%;
        height: 34px;
        border: 1px solid #ced4da;
        border-radius: 2px;
        padding: 0 0.5rem;
        font: inherit;
        background: #fff;
        box-sizing: border-box;
    }
    .ih-refresh {
        height: 34px;
        padding: 0 1.1rem;
        background: #00a0d1;
        border: 1px solid #008db8;
        color: #fff;
        font-weight: 700;
        font: inherit;
        border-radius: 2px;
        cursor: pointer;
        white-space: nowrap;
    }
    .ih-refresh:hover {
        background: #008db8;
    }
    .ih-panel {
        background: #fff;
        border: 1px solid #d0d5d9;
        border-radius: 2px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        overflow: hidden;
    }
    .ih-table-meta {
        display: flex;
        justify-content: flex-end;
        padding: 0.4rem 0.75rem;
        font-size: 0.85rem;
        color: #64748b;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .ih-table-wrap {
        overflow-x: auto;
    }
    .ih-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 1100px;
    }
    .ih-table thead th {
        background: #00a0d1;
        color: #fff;
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: none;
        letter-spacing: 0;
        padding: 0.55rem 0.65rem;
        text-align: left;
        white-space: nowrap;
        border-right: 1px solid rgba(255, 255, 255, 0.2);
    }
    .ih-table thead th:last-child {
        border-right: 0;
    }
    .ih-table tbody td {
        padding: 0.45rem 0.65rem;
        border-bottom: 1px solid #e9ecef;
        font-size: 0.9rem;
        color: #212529;
        vertical-align: middle;
    }
    .ih-table tbody tr {
        cursor: pointer;
    }
    .ih-table tbody tr:hover td {
        background: #f0f9fc;
    }
    .ih-table .num {
        text-align: right;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
    .ih-table .balance {
        color: #dc3545;
        font-weight: 700;
    }
    .ih-table .check {
        text-align: center;
        width: 4.5rem;
    }
    .ih-table .check input {
        pointer-events: none;
        width: 1rem;
        height: 1rem;
    }
    .ih-status {
        display: inline-block;
        padding: 0.15rem 0.55rem;
        border-radius: 999px;
        background: #00a0d1;
        color: #fff;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: capitalize;
        white-space: nowrap;
    }
    .ih-status.is-paid { background: #28a745; }
    .ih-status.is-cancelled { background: #6c757d; }
    .ih-status.is-posted { background: #17a2b8; }
    .ih-status.is-holding,
    .ih-status.is-open { background: #28a745; }
    .ih-status.is-moved { background: #6f42c1; }
    .ih-empty {
        text-align: center;
        color: #94a3b8;
        padding: 2rem 1rem !important;
    }
    .ih-pagination {
        padding: 0.65rem 0.85rem;
        border-top: 1px solid #e9ecef;
        background: #fff;
    }
    @media (max-width: 960px) {
        .ih-filters {
            grid-template-columns: 1fr 1fr;
        }
    }
    @media (max-width: 640px) {
        .ih-filters {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<div class="ih-page">
    <div class="ih-titlebar">
        <h1><i class="fa fa-cog" aria-hidden="true"></i> Invoice History</h1>
        <div class="ih-pager">
            {{ $invoices->firstItem() ?? 0 }}-{{ $invoices->lastItem() ?? 0 }} / {{ $invoices->total() }}
        </div>
    </div>

    <form method="get" action="{{ route('invoice-history.list') }}" class="ih-filters">
        <div class="ih-field">
            <label for="ih-customer">Customer</label>
            <select id="ih-customer" name="pharmacy_customer_id">
                <option value=""></option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected((string) ($f['pharmacy_customer_id'] ?? '') === (string) $customer->id)>{{ $customer->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="ih-field">
            <label for="ih-fy">Financial Year</label>
            <select id="ih-fy" name="fiscal_year_id">
                <option value=""></option>
                @foreach ($fiscalYears as $fy)
                    <option value="{{ $fy->id }}" @selected((string) ($f['fiscal_year_id'] ?? '') === (string) $fy->id)>{{ $fy->name ?: $fy->code }}</option>
                @endforeach
            </select>
        </div>
        <div class="ih-field">
            <label for="ih-date-from">Date From</label>
            <input id="ih-date-from" type="date" name="date_from" value="{{ $f['date_from'] ?? '' }}">
        </div>
        <div class="ih-field">
            <label for="ih-date-to">Date To</label>
            <input id="ih-date-to" type="date" name="date_to" value="{{ $f['date_to'] ?? '' }}">
        </div>
        <button type="submit" class="ih-refresh">Refresh</button>
    </form>

    <div class="ih-panel">
        <div class="ih-table-meta">
            {{ $invoices->firstItem() ?? 0 }}-{{ $invoices->lastItem() ?? 0 }} / {{ number_format($invoices->total()) }}
        </div>
        <div class="ih-table-wrap">
            <table class="ih-table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th class="check">Invoice Paid?</th>
                        <th>Invoice Date</th>
                        <th class="check">Holding</th>
                        <th class="check">Packing</th>
                        <th class="check">Quotation</th>
                        <th>Responsible Person</th>
                        <th>Number</th>
                        <th class="num">Balance</th>
                        <th class="num">Subtotal</th>
                        <th class="num">Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($invoices as $inv)
                    @php
                        $isPaid = strtolower((string) ($inv->payment_state ?? '')) === 'paid';
                        $status = strtolower((string) ($inv->state ?? 'draft'));
                        if ($inv->is_holding_invoice && $status === 'holding') {
                            $status = ! empty($inv->holding_is_open) ? 'open' : 'moved';
                        }
                        if ($isPaid) {
                            $status = 'paid';
                        }
                        $editRoute = $inv->is_holding_invoice
                            ? 'holding-invoices.edit'
                            : ($inv->is_packing_invoice
                                ? 'packing-slips.edit'
                                : ($inv->is_quotation_invoice
                                    ? 'quotations.edit'
                                    : 'customer-invoices.edit'));
                        $href = route($editRoute, $inv);
                    @endphp
                    <tr class="ih-row" data-href="{{ $href }}" tabindex="0" role="link">
                        <td>{{ $inv->customer?->name ?? '—' }}</td>
                        <td class="check"><input type="checkbox" @checked($isPaid) tabindex="-1"></td>
                        <td>{{ optional($inv->invoice_date)->format('d/m/Y') }}</td>
                        <td class="check"><input type="checkbox" @checked((bool) $inv->is_holding_invoice) tabindex="-1"></td>
                        <td class="check"><input type="checkbox" @checked((bool) $inv->is_packing_invoice) tabindex="-1"></td>
                        <td class="check"><input type="checkbox" @checked((bool) $inv->is_quotation_invoice) tabindex="-1"></td>
                        <td>{{ $inv->responsiblePerson?->name ?? '' }}</td>
                        <td>{{ $inv->displayNumber() }}</td>
                        <td class="num balance">{{ number_format((float) $inv->outstandingBalance(), 2) }}</td>
                        <td class="num">{{ number_format((float) ($inv->subtotal ?? 0), 2) }}</td>
                        <td class="num">{{ number_format((float) ($inv->total ?? 0), 2) }}</td>
                        <td><span class="ih-status is-{{ str_replace('_', '-', $status) }}">{{ ucfirst($status) }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="ih-empty">No invoices found for these filters.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($invoices->hasPages())
            <div class="ih-pagination">{{ $invoices->links() }}</div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    document.querySelectorAll('.ih-row[data-href]').forEach(function (row) {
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
