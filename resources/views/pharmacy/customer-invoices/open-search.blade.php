@extends('layouts.pharmacy')

@section('title', 'Open Search')

@push('styles')
<style>
    .cci-open-search-page .cci-open-search-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 0.75rem 1rem;
        margin-bottom: 1rem;
        padding: 0.85rem 1rem;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #f8fafc;
    }
    .cci-open-search-page .cci-open-search-field {
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
        min-width: 11rem;
        flex: 1 1 11rem;
    }
    .cci-open-search-page .cci-open-search-field label {
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #334155;
    }
    .cci-open-search-page .cci-open-search-field select,
    .cci-open-search-page .cci-open-search-field input {
        height: 36px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 0 0.55rem;
        background: #fff;
        color: #0f172a;
        font: inherit;
        box-sizing: border-box;
    }
    .cci-open-search-page .cci-open-search-actions {
        display: flex;
        align-items: flex-end;
        margin-left: auto;
    }
</style>
@endpush

@section('content')
<div class="list-page cci-open-search-page">
    <div class="list-page-header">
        <div>
            <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;margin-bottom:0.35rem">
                <a class="btn-ghost btn-sm" href="{{ $backUrl }}">Back</a>
                <p class="list-page-subtitle" style="margin:0">Customer Invoices</p>
            </div>
            <h1 class="list-page-title">Open Search</h1>
        </div>
    </div>

    <form method="get" action="{{ route('customer-invoices.open-search') }}" class="cci-open-search-toolbar">
        @if (! empty($filters['from']))
            <input type="hidden" name="from" value="{{ $filters['from'] }}">
        @endif

        <div class="cci-open-search-field">
            <label for="open-search-customer">Customer</label>
            <select id="open-search-customer" name="pharmacy_customer_id">
                <option value="">—</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected((string) ($filters['pharmacy_customer_id'] ?? '') === (string) $customer->id)>
                        {{ $customer->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="cci-open-search-field">
            <label for="open-search-date-from">Date From</label>
            <input id="open-search-date-from" type="date" name="date_from" value="{{ $filters['date_from'] }}">
        </div>

        <div class="cci-open-search-field">
            <label for="open-search-date-to">Date To</label>
            <input id="open-search-date-to" type="date" name="date_to" value="{{ $filters['date_to'] }}">
        </div>

        <div class="cci-open-search-actions">
            {{-- Hidden keeps search=1 even if a submitter is disabled mid-submit. --}}
            <input type="hidden" name="search" value="1">
            <button class="btn-primary" type="submit">Get Invoice Details</button>
        </div>
    </form>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Invoice Number</th>
                    <th>Customer</th>
                    <th>Invoice Date</th>
                    <th class="num">Balance</th>
                    <th class="num">Total</th>
                    <th>Open</th>
                    <th>Add All Lines</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($invoices as $invoice)
                    <tr>
                        <td class="cell-strong">{{ $invoice->displayNumber() }}</td>
                        <td>{{ $invoice->customer?->name ?: 'Walk-in' }}</td>
                        <td>{{ optional($invoice->invoice_date)->format('d/m/Y') ?: '—' }}</td>
                        <td class="num">{{ number_format((float) $invoice->outstandingBalance(), 2) }}</td>
                        <td class="num">{{ number_format((float) ($invoice->total ?? 0), 2) }}</td>
                        <td>
                            <a class="btn-ghost btn-sm" href="{{ route('customer-invoices.edit', $invoice) }}">Open Invoice</a>
                        </td>
                        <td>
                            @if (! empty($filters['from']) && (int) $filters['from'] !== (int) $invoice->id)
                                <form
                                    method="post"
                                    action="{{ route('customer-invoices.add-lines-from', ['customer_invoice' => $filters['from'], 'source' => $invoice->id]) }}"
                                    onsubmit="return confirm('Replace current draft lines with lines from {{ $invoice->displayNumber() }}?')"
                                >
                                    @csrf
                                    <button type="submit" class="btn-primary btn-sm">Add All Invoice Line</button>
                                </form>
                            @elseif (! empty($filters['from']))
                                <span class="text-muted">—</span>
                            @else
                                <a class="btn-ghost btn-sm" href="{{ route('customer-invoices.edit', $invoice) }}">Open Invoice</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty-row">
                            @if ($runSearch)
                                No invoices found for this filter.
                            @else
                                Choose filters and click Get Invoice Details.
                            @endif
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
