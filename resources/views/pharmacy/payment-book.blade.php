@extends('layouts.pharmacy')

@section('title', 'Payment Book')

@section('content')
@php
    $rows = collect($data['invoices'] ?? []);
    $totalAmount = (float) ($data['total_amount'] ?? 0);
    $totalBalance = (float) ($data['total_balance'] ?? 0);
@endphp
<div class="list-page payment-book">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Payment Book</h1>
            <p class="list-page-subtitle">{{ $rows->count() }} invoices · Balance ₹ {{ number_format($totalBalance, 2) }}</p>
        </div>
        <div class="list-page-header-actions" style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap;">
            @include('pharmacy.partials.tree-export-actions', ['exportKey' => 'payment-book'])
            <a class="btn-ghost" href="{{ route('pharmacy.home') }}"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</a>
        </div>
    </div>

    <form method="post" action="{{ route('payment-book.search') }}" class="toolbar">
        @csrf
        <label>From <input type="date" name="date_from" value="{{ $filters['date_from'] }}"></label>
        <label>To <input type="date" name="date_to" value="{{ $filters['date_to'] }}"></label>
        <input type="hidden" name="customer_type" id="payment-book-customer-type" value="all">
        @php
            $selectedCustomerName = '';
            foreach ($customers as $c) {
                if ((string) ($filters['pharmacy_customer_id'] ?? '') === (string) $c->id) {
                    $selectedCustomerName = $c->name;
                    break;
                }
            }
        @endphp
        <label>Customer
            {{-- Search only: no quick create/rename — filtering must never write data. --}}
            <div
                class="invoice-master-combobox"
                data-options-url="{{ route('masters.customers.options') }}"
            >
                <select
                    name="pharmacy_customer_id"
                    id="payment-book-customer"
                    class="invoice-master-select-sr"
                    tabindex="-1"
                    aria-hidden="true"
                >
                    <option value="">All</option>
                    @foreach ($customers as $c)
                        <option
                            value="{{ $c->id }}"
                            data-credit="{{ $c->is_credit_customer ? '1' : '0' }}"
                            @selected((string) ($filters['pharmacy_customer_id'] ?? '') === (string) $c->id)
                        >{{ $c->name }}</option>
                    @endforeach
                </select>
                <input
                    type="text"
                    id="payment-book-customer-search"
                    class="js-master-combobox-search"
                    value="{{ $selectedCustomerName }}"
                    autocomplete="off"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-expanded="false"
                >
                <ul class="invoice-master-suggestions" role="listbox" hidden></ul>
            </div>
        </label>
        <label>Mode
            <select name="payment_mode">
                <option value="">All</option>
                @foreach (['cash','credit','upi','card','cheque'] as $mode)
                    <option value="{{ $mode }}" @selected($filters['payment_mode'] === $mode)>{{ ucfirst($mode) }}</option>
                @endforeach
            </select>
        </label>
        <label>Status
            <select name="status">
                <option value="">All</option>
                @php
                    $statusOptions = [
                        'draft' => 'Draft',
                        'paid' => 'Paid',
                        'not_paid' => 'Not Paid',
                        'partial' => 'Partially Paid',
                        'cancelled' => 'Cancelled',
                    ];
                @endphp
                @foreach ($statusOptions as $val => $label)
                    <option value="{{ $val }}" @selected(($filters['status'] ?? '') === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Search <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Invoice / customer"></label>
        <button type="submit" class="btn-primary"><i class="fa fa-search"></i> Search</button>
    </form>

    <div class="invoice-summary-cards">
        <div class="summary-card">
            <span class="summary-label">Invoices</span>
            <strong>{{ $data['total_count'] ?? $rows->count() }}</strong>
        </div>
        <div class="summary-card">
            <span class="summary-label">Total Amount</span>
            <strong>₹ {{ number_format($totalAmount, 2) }}</strong>
        </div>
        <div class="summary-card highlight">
            <span class="summary-label">Outstanding</span>
            <strong>₹ {{ number_format($totalBalance, 2) }}</strong>
        </div>
        <div class="summary-card">
            <span class="summary-label">Period</span>
            <strong style="font-size:0.95rem">{{ $filters['date_from'] }} → {{ $filters['date_to'] }}</strong>
        </div>
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Invoice</th><th>Customer</th><th>Date</th><th>Mode</th>
                    <th class="num">Total</th><th class="num">Balance</th><th>Status</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="cell-strong">{{ $row['invoice_number'] ?? '—' }}</td>
                        <td>{{ $row['customer_name'] ?? '' }}</td>
                        <td>{{ isset($row['invoice_date']) ? \Illuminate\Support\Carbon::parse($row['invoice_date'])->format('d M Y') : '' }}</td>
                        <td>{{ ucfirst($row['payment_mode'] ?? '') }}</td>
                        <td class="num">₹ {{ number_format((float) ($row['total'] ?? 0), 2) }}</td>
                        <td class="num">₹ {{ number_format((float) ($row['balance'] ?? 0), 2) }}</td>
                        <td><span class="badge badge-{{ strtolower($row['payment_state'] ?? $row['state'] ?? 'draft') }}">{{ $row['payment_state'] ?? $row['state'] ?? '' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-row">No invoices for this filter.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="{{ asset('js/pharmacy/invoice-master-combobox.js') }}?v={{ @filemtime(public_path('js/pharmacy/invoice-master-combobox.js')) ?: time() }}"></script>
<script>
(function () {
    if (window.PharmacyInvoiceMasterCombobox) {
        window.PharmacyInvoiceMasterCombobox.bindAll(document);
        window.PharmacyInvoiceMasterCombobox.refreshAllOptions(false);
    }
})();
</script>
@endsection
