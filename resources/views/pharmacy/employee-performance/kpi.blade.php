@extends('layouts.pharmacy')

@section('title', 'Employee Performance KPIs')

@section('content')
<div class="list-page payment-book">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">KPI Dashboard</h1>
            <p class="list-page-subtitle">Today’s posted invoices · {{ \Illuminate\Support\Carbon::parse($reportDate)->format('d M Y') }}</p>
        </div>
        <div class="list-page-header-actions" style="display:flex;gap:0.5rem;align-items:center;">
            <a class="btn-primary" href="{{ route('employee-performance.index') }}">Employee Performance</a>
            <a class="btn-ghost" href="{{ route('pharmacy.home') }}"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</a>
        </div>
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
</div>
@endsection
