@extends('layouts.pharmacy')

@section('title', 'Employee Performance KPIs')

@section('content')
<div class="list-page payment-book employee-performance-kpi-page">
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

    <h2 class="kpi-section-title">Performance graph</h2>
    <div class="list-panel employee-performance-graph-panel" id="employee-performance-graph">
        <div class="employee-performance-graph-wrap">
            <canvas
                id="employee-performance-chart"
                role="img"
                aria-label="Employee performance graph by total amount and invoice count"
                height="120"
            ></canvas>
            @if (empty($chart['labels']))
                <p class="employee-performance-graph-empty">No employee activity today to chart.</p>
            @endif
        </div>
        <script type="application/json" id="employee-performance-chart-data">@json($chart)</script>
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

@push('styles')
<style>
.employee-performance-graph-panel {
    padding: 1rem 1.1rem 0.85rem;
    margin-bottom: 0.35rem;
}
.employee-performance-graph-wrap {
    position: relative;
    min-height: 280px;
}
.employee-performance-graph-wrap canvas {
    width: 100% !important;
    max-height: 360px;
}
.employee-performance-graph-empty {
    margin: 0;
    padding: 2.5rem 1rem;
    text-align: center;
    color: #64748b;
    font-weight: 600;
}
</style>
@endpush

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
(function () {
    var dataEl = document.getElementById('employee-performance-chart-data');
    var canvas = document.getElementById('employee-performance-chart');
    if (!dataEl || !canvas || typeof Chart === 'undefined') {
        return;
    }

    var payload;
    try {
        payload = JSON.parse(dataEl.textContent || '{}');
    } catch (e) {
        return;
    }

    var labels = payload.labels || [];
    if (!labels.length) {
        return;
    }

    new Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Total Amount (₹)',
                    data: payload.amounts || [],
                    backgroundColor: 'rgba(26, 138, 52, 0.75)',
                    borderColor: '#1a8a34',
                    borderWidth: 1,
                    borderRadius: 6,
                    yAxisID: 'y',
                    order: 2
                },
                {
                    label: 'Invoices',
                    data: payload.invoiceCounts || [],
                    type: 'line',
                    borderColor: '#0ea5e9',
                    backgroundColor: 'rgba(14, 165, 233, 0.15)',
                    borderWidth: 2,
                    pointRadius: 4,
                    pointBackgroundColor: '#0ea5e9',
                    tension: 0.25,
                    yAxisID: 'y1',
                    order: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    position: 'top',
                    labels: { boxWidth: 12, font: { weight: '600' } }
                },
                tooltip: {
                    callbacks: {
                        label: function (ctx) {
                            var label = ctx.dataset.label || '';
                            var value = ctx.parsed.y;
                            if (ctx.dataset.yAxisID === 'y') {
                                return label + ': ₹ ' + Number(value).toLocaleString('en-IN', {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2
                                });
                            }
                            return label + ': ' + value;
                        }
                    }
                }
            },
            scales: {
                x: {
                    ticks: { maxRotation: 40, minRotation: 0, autoSkip: true },
                    grid: { display: false }
                },
                y: {
                    type: 'linear',
                    position: 'left',
                    beginAtZero: true,
                    title: { display: true, text: 'Amount (₹)', font: { weight: '600' } },
                    ticks: {
                        callback: function (value) {
                            return '₹ ' + Number(value).toLocaleString('en-IN');
                        }
                    }
                },
                y1: {
                    type: 'linear',
                    position: 'right',
                    beginAtZero: true,
                    grid: { drawOnChartArea: false },
                    title: { display: true, text: 'Invoices', font: { weight: '600' } },
                    ticks: { precision: 0 }
                }
            }
        }
    });
})();
</script>
@endpush
