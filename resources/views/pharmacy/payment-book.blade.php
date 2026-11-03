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
        <a class="btn-ghost" href="{{ route('pharmacy.home') }}"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</a>
    </div>

    <form method="post" action="{{ route('payment-book.search') }}" class="toolbar">
        @csrf
        <label>From <input type="date" name="date_from" value="{{ $filters['date_from'] }}"></label>
        <label>To <input type="date" name="date_to" value="{{ $filters['date_to'] }}"></label>
        <label>Type
            <select name="customer_type" id="payment-book-customer-type">
                @foreach (['all' => 'All', 'normal' => 'Normal', 'credit' => 'Credit'] as $val => $label)
                    <option value="{{ $val }}" @selected($filters['customer_type'] === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Customer
            <select name="pharmacy_customer_id" id="payment-book-customer">
                <option value="">All</option>
                @foreach ($customers as $c)
                    @php
                        $isSelectedCustomer = $filters['pharmacy_customer_id'] == $c->id;
                        $matchesType = match ($filters['customer_type']) {
                            'credit' => (bool) $c->is_credit_customer,
                            'normal' => ! $c->is_credit_customer,
                            default => true,
                        };
                    @endphp
                    <option
                        value="{{ $c->id }}"
                        data-credit="{{ $c->is_credit_customer ? '1' : '0' }}"
                        @selected($isSelectedCustomer)
                        @if (! $matchesType && ! $isSelectedCustomer) hidden disabled @endif
                    >{{ $c->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Mode
            <select name="payment_mode">
                <option value="">All</option>
                @foreach (['cash','credit','upi','card','cheque'] as $mode)
                    <option value="{{ $mode }}" @selected($filters['payment_mode'] === $mode)>{{ ucfirst($mode) }}</option>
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
@endsection

@push('scripts')
<script>
(function () {
    var typeSelect = document.getElementById('payment-book-customer-type');
    var customerSelect = document.getElementById('payment-book-customer');
    if (!typeSelect || !customerSelect) {
        return;
    }

    function syncCustomerOptions() {
        var type = typeSelect.value;
        Array.prototype.forEach.call(customerSelect.options, function (option) {
            if (!option.value) {
                return;
            }
            var isCredit = option.getAttribute('data-credit') === '1';
            var matches = type === 'all' || (type === 'credit' ? isCredit : !isCredit);
            option.hidden = !matches;
            option.disabled = !matches;
        });
        var selected = customerSelect.options[customerSelect.selectedIndex];
        if (selected && selected.value && selected.disabled) {
            customerSelect.value = '';
        }
    }

    typeSelect.addEventListener('change', syncCustomerOptions);
    syncCustomerOptions();
})();
</script>
@endpush
