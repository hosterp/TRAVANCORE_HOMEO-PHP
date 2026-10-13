@extends('layouts.pharmacy')

@section('title', 'Cash Book')

@section('content')
@php
    $fromValue = $from ?? $dateFrom ?? now()->toDateString();
    $toValue = $to ?? $dateTo ?? now()->toDateString();
    $selectedMode = $paymentMode ?? 'cash';
    $selectedUserId = $userId ?? '';
    $creditedTotal = (float) ($total ?? collect($rows ?? [])->sum('total'));
@endphp
<div class="odoo-form-page cashbook-page">
    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    <div class="odoo-control-panel">
        <div class="odoo-cp-left">
            <a class="odoo-btn-new" href="{{ route('reports.cashbook') }}">New</a>
            <nav class="odoo-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('reports.cashbook') }}">Cashbook</a>
                <span class="odoo-bc-sep">/</span>
                <span class="odoo-bc-current">Cash Book</span>
            </nav>
        </div>
    </div>

    <form method="get" action="{{ route('reports.cashbook') }}" class="odoo-form-sheet-wrap" id="cashbook-filter-form">
        <div class="odoo-form-sheet cashbook-sheet">
            <div class="cashbook-filters">
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="cashbook_from">Date From</label>
                    <input id="cashbook_from" class="odoo-input" type="date" name="from" value="{{ $fromValue }}" required>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="cashbook_to">Date To</label>
                    <input id="cashbook_to" class="odoo-input" type="date" name="to" value="{{ $toValue }}" required>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="cashbook_mode">Payment Mode</label>
                    <select id="cashbook_mode" class="odoo-input" name="payment_mode">
                        <option value="">All</option>
                        @foreach (['cash' => 'Cash', 'upi' => 'UPI', 'card' => 'Card', 'cheque' => 'Cheque'] as $value => $label)
                            <option value="{{ $value }}" @selected((string) $selectedMode === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="odoo-form-group odoo-inline-field">
                    <label class="odoo-field-label" for="cashbook_user">User</label>
                    <select id="cashbook_user" class="odoo-input" name="user_id">
                        <option value="">—</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected((string) $selectedUserId === (string) $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="cashbook-actions">
                    <button class="btn-primary" type="submit" name="print" value="1" formaction="{{ route('reports.cashbook') }}" formtarget="_blank">
                        <i class="fa fa-print"></i> Print
                    </button>
                    <button class="btn-secondary" type="submit" name="view" value="collection">View Collection</button>
                </div>
            </div>

            <div class="odoo-list-sheet cashbook-table-sheet">
                <div class="table-scroll">
                    <table class="odoo-list-table cashbook-table">
                        <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Partner</th>
                            <th>Payment Mode</th>
                            <th>User</th>
                            <th class="num">Credited</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($rows as $row)
                            @php
                                $partner = trim(($row->customer?->name ?? 'Walk in Customer').($row->customer?->place ? ', '.$row->customer->place : ''));
                                $userName = $row->billedByUser?->name
                                    ?? $row->verifiedByUser?->name
                                    ?? '—';
                            @endphp
                            <tr>
                                <td class="cell-strong">
                                    <a class="odoo-row-link" href="{{ route('customer-invoices.show', $row) }}">{{ $row->invoice_number }}</a>
                                </td>
                                <td>{{ $partner }}</td>
                                <td>{{ ucfirst((string) $row->payment_mode) }}</td>
                                <td>{{ $userName }}</td>
                                <td class="num">₹ {{ number_format((float) $row->total, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="empty-row">No collections for the selected filters.</td>
                            </tr>
                        @endforelse
                        </tbody>
                        @if ($rows->isNotEmpty())
                            <tfoot>
                            <tr>
                                <td colspan="4"></td>
                                <td class="num cashbook-subtotal">₹ {{ number_format($creditedTotal, 2) }}</td>
                            </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>

            <div class="cashbook-total-box">
                <span>Total :</span>
                <strong>₹ {{ number_format($creditedTotal, 2) }}</strong>
            </div>
        </div>
    </form>
</div>
@endsection

@push('styles')
<style>
@media print {
    .pharmacy-topnav,
    .logout-form,
    .odoo-control-panel,
    .cashbook-actions,
    .cashbook-filters .odoo-input,
    .cashbook-filters select { /* keep labels visible */
    }
    .pharmacy-topnav,
    .logout-form,
    .odoo-control-panel,
    .cashbook-actions { display: none !important; }
    .cashbook-filters { break-inside: avoid; }
}
</style>
@endpush

@if (! empty($print))
    @push('scripts')
    <script>window.addEventListener('load', function () { window.print(); });</script>
    @endpush
@endif
