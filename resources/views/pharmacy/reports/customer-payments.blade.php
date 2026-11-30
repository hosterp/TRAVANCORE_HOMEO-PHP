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
                <button
                    class="btn-primary"
                    type="submit"
                    formaction="{{ route('reports.customer-payments.print') }}"
                    name="html"
                    value="1"
                >View</button>
                <button
                    class="btn-secondary"
                    type="submit"
                    formaction="{{ route('reports.customer-payments.print') }}"
                    formtarget="_blank"
                >
                    <i class="fa fa-print"></i> Print
                </button>
                <a class="btn-cancel-pay" href="{{ route('partner-payments.index') }}">Cancel</a>
            </div>
        </div>

        @php
            $reportRows = $printRows ?? [];
            $reportTotals = $printTotals ?? [
                'credit' => 0,
                'cash' => 0,
                'advance' => 0,
                'upi' => 0,
                'cheque' => 0,
                'card' => 0,
                'total_bill_amount' => 0,
                'paid_amount' => $paymentTotal,
            ];
            $fmtAmt = fn ($value) => number_format((float) $value, 1, '.', '');
        @endphp

        <div class="odoo-list-sheet cashbook-table-sheet customer-payment-report-sheet">
            <div class="table-scroll">
                <table class="odoo-list-table cashbook-table cpr-complete-table">
                    <thead>
                    <tr>
                        <th class="center">SL No</th>
                        <th>Date</th>
                        <th>Receipt No</th>
                        <th>User</th>
                        <th>Customer Name</th>
                        <th>Responsible Person</th>
                        <th>Bill Number</th>
                        <th class="num">Credit</th>
                        <th class="num">Cash</th>
                        <th class="num">Advance</th>
                        <th class="num">UPI</th>
                        <th class="num">Cheque</th>
                        <th class="num">Card</th>
                        <th class="num">Total Bill Amount</th>
                        <th class="num">Paid Amount</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($reportRows as $index => $row)
                        <tr>
                            <td class="center">{{ $index + 1 }}</td>
                            <td>{{ $row['date'] }}</td>
                            <td class="cell-strong">{{ $row['receipt_no'] }}</td>
                            <td>{{ $row['user'] }}</td>
                            <td>{{ $row['customer_name'] }}</td>
                            <td>{{ $row['responsible'] }}</td>
                            <td>{{ $row['bill_number'] }}</td>
                            <td class="num">{{ $fmtAmt($row['credit']) }}</td>
                            <td class="num">{{ $fmtAmt($row['cash']) }}</td>
                            <td class="num">{{ $fmtAmt($row['advance']) }}</td>
                            <td class="num">{{ $fmtAmt($row['upi']) }}</td>
                            <td class="num">{{ $fmtAmt($row['cheque']) }}</td>
                            <td class="num">{{ $fmtAmt($row['card']) }}</td>
                            <td class="num">{{ $fmtAmt($row['total_bill_amount']) }}</td>
                            <td class="num">{{ $fmtAmt($row['paid_amount']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="15" class="empty-row">No customer payments for the selected filters.</td>
                        </tr>
                    @endforelse
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="7" class="cpr-total-label">Total</td>
                        <td class="num">{{ $fmtAmt($reportTotals['credit']) }}</td>
                        <td class="num">{{ $fmtAmt($reportTotals['cash']) }}</td>
                        <td class="num">{{ $fmtAmt($reportTotals['advance']) }}</td>
                        <td class="num">{{ $fmtAmt($reportTotals['upi']) }}</td>
                        <td class="num">{{ $fmtAmt($reportTotals['cheque']) }}</td>
                        <td class="num">{{ $fmtAmt($reportTotals['card']) }}</td>
                        <td class="num">{{ $fmtAmt($reportTotals['total_bill_amount']) }}</td>
                        <td class="num">{{ $fmtAmt($reportTotals['paid_amount']) }}</td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="cashbook-total-row">
            <div class="cashbook-total-box">
                <span>Total Paid :</span>
                <strong>₹ {{ number_format((float) $reportTotals['paid_amount'], 2) }}</strong>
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

.customer-payment-report-sheet .cpr-complete-table {
    min-width: 1200px;
}

.customer-payment-report-sheet .cpr-complete-table th,
.customer-payment-report-sheet .cpr-complete-table td {
    white-space: nowrap;
    font-size: 0.78rem;
}

.customer-payment-report-sheet .cpr-complete-table th {
    white-space: normal;
    line-height: 1.2;
}

.customer-payment-report-sheet .cpr-total-label {
    text-align: right;
    font-weight: 700;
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
