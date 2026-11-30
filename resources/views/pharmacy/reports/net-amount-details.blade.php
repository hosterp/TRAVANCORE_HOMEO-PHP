@extends('layouts.pharmacy')

@section('title', $title)

@section('content')
@php
    $isSupplierBucket = $bucket === 'you_gave';
@endphp
<div class="list-page report-page net-amount-details-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $title }}</h1>
            <p class="list-page-subtitle">
                Report Date: {{ \Illuminate\Support\Carbon::parse($reportDate)->format('d/m/Y') }}
                · ₹ {{ number_format((float) $amount, 2) }}
                · {{ $invoices->total() }} record{{ $invoices->total() === 1 ? '' : 's' }}
            </p>
        </div>
        <div class="list-page-header-actions" style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap;">
            @include('pharmacy.partials.tree-export-actions', [
                'exportKey' => $bucket === 'you_gave' ? 'net-amount-you-gave' : 'net-amount-you-got',
                'showPdf' => false,
                'showPrint' => true,
            ])
            <a class="btn-ghost" href="{{ $summaryUrl }}"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</a>
            <a class="btn-ghost" href="{{ route('pharmacy.home') }}">Home</a>
        </div>
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Number</th>
                    <th>{{ $isSupplierBucket ? 'Supplier' : 'Customer' }}</th>
                    <th>Invoice Date</th>
                    @unless ($isSupplierBucket)
                        <th>Mode</th>
                    @endunless
                    <th class="num">Total</th>
                    <th class="num">Balance</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($invoices as $inv)
                    @if ($isSupplierBucket)
                        @php
                            $state = strtolower((string) ($inv->state ?? 'draft'));
                            $openRoute = $state === 'draft'
                                ? route('supplier-invoices.edit', $inv)
                                : route('supplier-invoices.show', $inv);
                        @endphp
                        <tr class="ci-clickable-row" data-href="{{ $openRoute }}" tabindex="0" role="link">
                            <td class="cell-strong">{{ $inv->displayNumber() }}</td>
                            <td>{{ $inv->supplier?->name ?? '—' }}</td>
                            <td>{{ optional($inv->invoice_date)->format('d M Y') }}</td>
                            <td class="num">₹ {{ number_format((float) ($inv->total ?? 0), 2) }}</td>
                            <td class="num">₹ {{ number_format((float) ($inv->balance ?? $inv->total ?? 0), 2) }}</td>
                            <td><span class="badge badge-{{ str_replace('_', '-', $state) }}">{{ $state }}</span></td>
                        </tr>
                    @else
                        @php
                            $state = strtolower((string) ($inv->state ?? 'draft'));
                            $payment = strtolower((string) ($inv->payment_state ?? ''));
                            $status = $payment === 'paid' ? 'paid' : $state;
                            $editRoute = \Illuminate\Support\Facades\Route::has('customer-invoices.edit')
                                ? route('customer-invoices.edit', $inv)
                                : route('customer-invoices.show', $inv);
                        @endphp
                        <tr class="ci-clickable-row" data-href="{{ $editRoute }}" tabindex="0" role="link">
                            <td class="cell-strong">{{ $inv->displayNumber() }}</td>
                            <td>{{ $inv->customer?->name ?? 'Walk-in' }}</td>
                            <td>{{ optional($inv->invoice_date)->format('d M Y') }}</td>
                            <td>{{ ucfirst((string) ($inv->payment_mode ?? '—')) }}</td>
                            <td class="num">₹ {{ number_format((float) ($inv->total ?? 0), 2) }}</td>
                            <td class="num">₹ {{ number_format((float) $inv->outstandingBalance(), 2) }}</td>
                            <td><span class="badge badge-{{ str_replace('_', '-', $status) }}">{{ $status }}</span></td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="{{ $isSupplierBucket ? 6 : 7 }}" class="empty-row">
                            No {{ $isSupplierBucket ? 'supplier' : 'customer' }} invoices for this bucket on the report date.
                        </td>
                    </tr>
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

@push('scripts')
<script>
(function () {
    document.querySelectorAll('.ci-clickable-row[data-href]').forEach(function (row) {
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
