@extends('layouts.pharmacy')

@section('title', 'Customer Payment Report')

@section('content')
@php
    $fmtDate = function ($value) {
        if (! $value) {
            return '';
        }
        try {
            return \Illuminate\Support\Carbon::parse($value)->format('d/m/Y');
        } catch (\Throwable) {
            return (string) $value;
        }
    };
    $customerLabel = function ($customer) {
        return trim($customer->name.($customer->place ? ', '.$customer->place : ''));
    };
    $selectedCustomerLabel = function ($customers, $id) use ($customerLabel) {
        if (! $id) {
            return '';
        }
        foreach ($customers as $customer) {
            if ((int) $customer->id === (int) $id) {
                return $customerLabel($customer);
            }
        }

        return '';
    };
    $selectedUserName = function ($users, $id) {
        if (! $id) {
            return '';
        }
        foreach ($users as $user) {
            if ((int) $user->id === (int) $id) {
                return (string) $user->name;
            }
        }

        return '';
    };
    $fromValue = $from ?? $dateFrom ?? now()->startOfMonth()->toDateString();
    $toValue = $to ?? $dateTo ?? now()->toDateString();
    $fromDisplay = $fmtDate($fromValue);
    $toDisplay = $fmtDate($toValue);
    $selectedCustomerId = $customerId ?? '';
    $selectedUserId = $userId ?? '';
    $receiptValue = $receiptNumber ?? '';
    $paymentTotal = (float) ($total ?? collect($rows ?? [])->sum('received_amount'));
@endphp
<div class="odoo-list-page payment-tree-page cashbook-page customer-payment-report-page">
    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    <div class="odoo-control-panel odoo-list-cp">
        <div class="odoo-cp-left">
            <a class="odoo-btn-new" href="{{ route('reports.customer-payments') }}">New</a>
            <nav class="odoo-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('partner-payments.index') }}">Payments</a>
                <span class="odoo-bc-sep">/</span>
                <span class="odoo-bc-current">Customer Payment Report</span>
            </nav>
        </div>
    </div>

    <form method="get" action="{{ route('reports.customer-payments') }}" id="customer-payment-report-form" class="cashbook-shell">
        <div class="cashbook-filters customer-payment-report-filters">
            <label class="cashbook-field" for="cpr_from">
                <span>Date From</span>
                <input id="cpr_from" class="odoo-input rpt-date-input" type="text" name="from" value="{{ $fromDisplay }}" placeholder="DD/MM/YYYY" autocomplete="off" required>
            </label>
            <label class="cashbook-field" for="cpr_to">
                <span>Date To</span>
                <input id="cpr_to" class="odoo-input rpt-date-input" type="text" name="to" value="{{ $toDisplay }}" placeholder="DD/MM/YYYY" autocomplete="off" required>
            </label>
            <label class="cashbook-field cashbook-field-wide" for="cpr_customer">
                <span>Customer Name</span>
                <input type="hidden" name="pharmacy_customer_id" id="cpr-customer-id" value="{{ $selectedCustomerId }}">
                <input
                    id="cpr_customer"
                    class="odoo-input"
                    type="text"
                    list="cpr-customer-options"
                    value="{{ $selectedCustomerLabel($customers, $selectedCustomerId) }}"
                    placeholder="Type to filter…"
                    autocomplete="off"
                    data-rpt-master="cpr-customer-id"
                    data-rpt-list="cpr-customer-options"
                >
                <datalist id="cpr-customer-options">
                    @foreach ($customers as $customer)
                        <option value="{{ $customerLabel($customer) }}" data-id="{{ $customer->id }}"></option>
                    @endforeach
                </datalist>
            </label>
            <label class="cashbook-field" for="cpr_receipt">
                <span>Receipt Number</span>
                <input
                    id="cpr_receipt"
                    class="odoo-input"
                    type="text"
                    name="receipt_number"
                    value="{{ $receiptValue }}"
                    placeholder="E.G. PAY/0250"
                    autocomplete="off"
                >
            </label>
            <label class="cashbook-field" for="cpr_user">
                <span>User</span>
                <input type="hidden" name="user_id" id="cpr-user-id" value="{{ $selectedUserId }}">
                <input
                    id="cpr_user"
                    class="odoo-input"
                    type="text"
                    list="cpr-user-options"
                    value="{{ $selectedUserName($users, $selectedUserId) }}"
                    placeholder="Type to filter…"
                    autocomplete="off"
                    data-rpt-master="cpr-user-id"
                    data-rpt-list="cpr-user-options"
                >
                <datalist id="cpr-user-options">
                    @foreach ($users as $user)
                        <option value="{{ $user->name }}" data-id="{{ $user->id }}"></option>
                    @endforeach
                </datalist>
            </label>
            <div class="cashbook-actions">
                <button class="btn-primary" type="submit" name="view" value="1">View</button>
                <button class="btn-secondary" type="submit" name="print" value="1" formtarget="_blank">
                    <i class="fa fa-print"></i> Print
                </button>
                <a class="btn-cancel-pay" href="{{ route('partner-payments.index') }}">Cancel</a>
            </div>
        </div>

        <div class="odoo-list-sheet cashbook-table-sheet">
            <div class="table-scroll">
                <table class="odoo-list-table cashbook-table">
                    <thead>
                    <tr>
                        <th>Receipt No</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Payment Mode</th>
                        <th>User</th>
                        <th>Status</th>
                        <th class="num">Amount</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($rows as $row)
                        @php
                            $partner = trim(($row->customer?->name ?? '—').($row->customer?->place ? ', '.$row->customer->place : ''));
                            $openRoute = $row->isDraft()
                                ? route('partner-payments.edit', $row)
                                : route('partner-payments.show', $row);
                        @endphp
                        <tr>
                            <td class="cell-strong">
                                <a class="odoo-row-link" href="{{ $openRoute }}">{{ $row->name }}</a>
                            </td>
                            <td>{{ $row->date?->format('d/m/Y') }}</td>
                            <td>{{ $partner }}</td>
                            <td>{{ ucfirst((string) $row->payment_mode) }}</td>
                            <td>{{ $row->validated_by ?: '—' }}</td>
                            <td>{{ ucfirst((string) $row->state) }}</td>
                            <td class="num">₹ {{ number_format((float) $row->received_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty-row">No customer payments for the selected filters.</td>
                        </tr>
                    @endforelse
                    </tbody>
                    @if ($rows->isNotEmpty())
                        <tfoot>
                        <tr>
                            <td colspan="6"></td>
                            <td class="num cashbook-subtotal">₹ {{ number_format($paymentTotal, 2) }}</td>
                        </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        <div class="cashbook-total-row">
            <div class="cashbook-total-box">
                <span>Total :</span>
                <strong>₹ {{ number_format($paymentTotal, 2) }}</strong>
            </div>
        </div>
    </form>
</div>
@include('pharmacy.reports.partials.report-datalist-sync')
@endsection

@push('styles')
<style>
.customer-payment-report-filters {
    grid-template-columns: repeat(3, minmax(11rem, 1fr)) auto;
}

.customer-payment-report-filters .cashbook-field-wide {
    grid-column: span 2;
}

@media (max-width: 1100px) {
    .customer-payment-report-filters {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .customer-payment-report-filters .cashbook-field-wide {
        grid-column: 1 / -1;
    }
}

@media (max-width: 700px) {
    .customer-payment-report-filters {
        grid-template-columns: 1fr;
    }
}

@media print {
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
