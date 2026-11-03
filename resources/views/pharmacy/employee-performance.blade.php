@extends('layouts.pharmacy')

@section('title', 'Employee Performance')

@section('content')
<div class="list-page payment-book">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Employee Performance</h1>
            <p class="list-page-subtitle">Today’s posted invoices · {{ \Illuminate\Support\Carbon::parse($reportDate)->format('d M Y') }}</p>
        </div>
        <a class="btn-ghost" href="{{ route('pharmacy.home') }}"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</a>
    </div>

    <div class="kpi-grid" id="employee-performance-kpis">
        <div class="kpi-card">
            <span class="kpi-label">Invoice Count</span>
            <strong class="kpi-value" data-kpi="invoice_count">{{ number_format((int) $kpi['invoice_count']) }}</strong>
        </div>
        <div class="kpi-card kpi-highlight">
            <span class="kpi-label">Total Amount</span>
            <strong class="kpi-value" data-kpi="total_amount">₹ {{ number_format((float) $kpi['total_amount'], 2) }}</strong>
        </div>
        <div class="kpi-card">
            <span class="kpi-label">Worker Count</span>
            <strong class="kpi-value" data-kpi="worker_count">{{ number_format((int) $kpi['worker_count']) }}</strong>
        </div>
    </div>

    <h2 class="kpi-section-title">Per-employee breakdown</h2>
    <div class="list-panel" id="employee-performance-breakdown">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Employee</th>
                    <th class="num">Invoices</th>
                    <th class="num">Total Amount</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($employees as $employee)
                    <tr>
                        <td class="cell-strong">{{ $employee['name'] }}</td>
                        <td class="num">{{ number_format((int) $employee['invoice_count']) }}</td>
                        <td class="num">₹ {{ number_format((float) $employee['total_amount'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="empty-row">No employee activity today.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <h2 class="kpi-section-title">Today’s invoices</h2>
    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Customer</th>
                    <th>Employee</th>
                    <th class="num">Total</th>
                    <th>Mode</th>
                    <th>Payment State</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($invoices as $inv)
                    <tr>
                        <td class="cell-strong">{{ $inv->invoice_number }}</td>
                        <td>{{ $inv->customer?->name }}</td>
                        <td>{{ $inv->responsiblePerson?->name ?? 'Unassigned' }}</td>
                        <td class="num">₹ {{ number_format($inv->total, 2) }}</td>
                        <td>{{ ucfirst($inv->payment_mode) }}</td>
                        <td><span class="badge badge-{{ strtolower(str_replace(' ', '-', $inv->payment_state ?? 'draft')) }}">{{ $inv->payment_state }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">No posted invoices today.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($invoices, 'links') && $invoices->hasPages())
            <div class="list-pagination">{{ $invoices->links() }}</div>
        @endif
    </div>
</div>
@endsection
