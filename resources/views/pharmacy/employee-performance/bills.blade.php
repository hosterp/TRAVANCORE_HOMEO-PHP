@extends('layouts.pharmacy')

@section('title', $heading.' — Employee Performance')

@section('content')
<div class="list-page employee-performance-bills-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title employee-performance-heading">{{ $heading }}</h1>
            <p class="list-page-subtitle">{{ $invoices->total() }} bill{{ $invoices->total() === 1 ? '' : 's' }}</p>
        </div>
        <a class="btn-ghost" href="{{ route('employee-performance.index') }}"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</a>
    </div>

    <form method="get" class="employee-performance-date-toolbar" action="{{ route('employee-performance.bills', $worker) }}">
        <div class="employee-performance-date-fields">
            <label class="employee-performance-date-field">
                <span>Date From</span>
                <input type="date" name="date_from" value="{{ $dateFrom }}" required>
            </label>
            <label class="employee-performance-date-field">
                <span>Date To</span>
                <input type="date" name="date_to" value="{{ $dateTo }}" required>
            </label>
        </div>
        <button type="submit" class="btn-primary employee-performance-search-btn">Search</button>
    </form>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table employee-performance-bills-table">
                <thead>
                <tr>
                    <th>Invoice Date</th>
                    <th>Invoice Number</th>
                    <th>Customer</th>
                    <th>Work Hours</th>
                    <th>Status</th>
                    <th class="col-actions">Action</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($invoices as $row)
                    @php
                        /** @var \App\Models\CustomerInvoice $invoice */
                        $invoice = $row['invoice'];
                    @endphp
                    <tr class="{{ $row['is_credit'] ? 'is-credit-row' : '' }}">
                        <td>{{ optional($invoice->invoice_date)->format('d/m/Y') }}</td>
                        <td class="cell-strong">{{ $invoice->displayNumber() }}</td>
                        <td>{{ $invoice->customer?->name ?: 'Walk-in Customer' }}</td>
                        <td>{{ $row['work_hours'] }}</td>
                        <td>
                            <span class="badge badge-{{ $row['status'] }}">{{ $row['status_label'] }}</span>
                        </td>
                        <td class="col-actions">
                            <a class="btn-ghost btn-sm" href="{{ $row['view_url'] }}">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">No bills found for this date range.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($invoices->hasPages())
            <div class="list-pagination">{{ $invoices->links() }}</div>
        @endif
    </div>
</div>
@endsection
