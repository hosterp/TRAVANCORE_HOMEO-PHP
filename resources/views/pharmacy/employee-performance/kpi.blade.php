@extends('layouts.pharmacy')

@section('title', 'Employee Performance Graph')

@section('content')
<div class="list-page payment-book employee-performance-kpi-page">
    <div class="list-page-header">
        <div>
            <p class="employee-performance-breadcrumb">
                <a href="{{ route('employee-performance.index') }}">Employee Performance</a>
                <span aria-hidden="true">/</span>
                <span>Employee Performance KPIs</span>
            </p>
            <h1 class="list-page-title">Employee Performance Graph</h1>
            <p class="list-page-subtitle">All invoices dated today · {{ \Illuminate\Support\Carbon::parse($reportDate)->format('d M Y') }}</p>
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
        <div class="ep-graph-toolbar" role="toolbar" aria-label="Graph controls">
            <label class="ep-graph-measure">
                <span>Measures</span>
                <select id="ep-graph-measure" aria-label="Graph measure">
                    <option value="work_minutes" selected>Work Minutes</option>
                    <option value="total_amount">Total Amount</option>
                    <option value="invoice_count">Invoice Count</option>
                </select>
            </label>

            <div class="ep-graph-type-group" role="group" aria-label="Chart type">
                <button type="button" class="ep-graph-type is-active" data-type="bar" title="Bar chart" aria-pressed="true">
                    <i class="fa fa-bar-chart" aria-hidden="true"></i><span class="sr-only">Bar</span>
                </button>
                <button type="button" class="ep-graph-type" data-type="line" title="Line chart" aria-pressed="false">
                    <i class="fa fa-line-chart" aria-hidden="true"></i><span class="sr-only">Line</span>
                </button>
                <button type="button" class="ep-graph-type" data-type="pie" title="Pie chart" aria-pressed="false">
                    <i class="fa fa-pie-chart" aria-hidden="true"></i><span class="sr-only">Pie</span>
                </button>
            </div>

            <div class="ep-graph-sort-group" role="group" aria-label="Sort">
                <button type="button" class="ep-graph-sort" data-sort="asc" title="Sort ascending" aria-pressed="false">
                    <i class="fa fa-sort-amount-asc" aria-hidden="true"></i><span class="sr-only">Ascending</span>
                </button>
                <button type="button" class="ep-graph-sort is-active" data-sort="desc" title="Sort descending" aria-pressed="true">
                    <i class="fa fa-sort-amount-desc" aria-hidden="true"></i><span class="sr-only">Descending</span>
                </button>
            </div>
        </div>

        <div class="employee-performance-graph-wrap">
            <canvas
                id="employee-performance-chart"
                role="img"
                aria-label="Employee performance graph"
                height="140"
            ></canvas>
            @if (empty($chart['labels']))
                <p class="employee-performance-graph-empty">No employees to chart.</p>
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
.employee-performance-breadcrumb {
    margin: 0 0 0.35rem;
    font-size: 0.82rem;
    color: #64748b;
    font-weight: 600;
}
.employee-performance-breadcrumb a {
    color: #1a8a34;
    text-decoration: none;
}
.employee-performance-breadcrumb a:hover { text-decoration: underline; }
.employee-performance-breadcrumb span[aria-hidden="true"] { margin: 0 0.35rem; color: #94a3b8; }
.employee-performance-graph-panel {
    padding: 0.85rem 1.1rem 0.85rem;
    margin-bottom: 0.35rem;
}
.ep-graph-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.65rem 0.85rem;
    margin-bottom: 0.75rem;
}
.ep-graph-measure {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    font-size: 0.8rem;
    font-weight: 700;
    color: #334155;
}
.ep-graph-measure select {
    min-height: 34px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 0.25rem 0.55rem;
    background: #fff;
    font-weight: 600;
    color: #0f172a;
}
.ep-graph-type-group,
.ep-graph-sort-group {
    display: inline-flex;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    overflow: hidden;
    background: #fff;
}
.ep-graph-type,
.ep-graph-sort {
    min-width: 38px;
    min-height: 34px;
    border: 0;
    border-right: 1px solid #e2e8f0;
    background: #fff;
    color: #475569;
    cursor: pointer;
}
.ep-graph-type:last-child,
.ep-graph-sort:last-child { border-right: 0; }
.ep-graph-type:hover,
.ep-graph-sort:hover { background: #f8fafc; }
.ep-graph-type.is-active,
.ep-graph-sort.is-active {
    background: #e8f5e9;
    color: #1a8a34;
}
.employee-performance-graph-wrap {
    position: relative;
    min-height: 320px;
}
.employee-performance-graph-wrap canvas {
    width: 100% !important;
    max-height: 420px;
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
    var measureEl = document.getElementById('ep-graph-measure');
    if (!dataEl || !canvas || !measureEl || typeof Chart === 'undefined') {
        return;
    }

    var payload;
    try {
        payload = JSON.parse(dataEl.textContent || '{}');
    } catch (e) {
        return;
    }

    var rows = (payload.rows || []).slice();
    if (!rows.length) {
        return;
    }

    var state = {
        type: payload.defaultType || 'bar',
        measure: payload.defaultMeasure || 'work_minutes',
        sort: 'desc',
        chart: null
    };

    var measureMeta = {
        work_minutes: {
            label: 'Work Minutes',
            key: 'work_minutes',
            format: function (v) {
                return Number(v).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }
        },
        total_amount: {
            label: 'Total Amount',
            key: 'total_amount',
            format: function (v) {
                return '₹ ' + Number(v).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }
        },
        invoice_count: {
            label: 'Invoice Count',
            key: 'invoice_count',
            format: function (v) {
                return String(Math.round(Number(v)));
            }
        }
    };

    var palette = [
        '#1a8a34', '#0ea5e9', '#f59e0b', '#8b5cf6', '#ef4444',
        '#14b8a6', '#6366f1', '#84cc16', '#ec4899', '#64748b'
    ];

    function sortedRows() {
        var meta = measureMeta[state.measure] || measureMeta.work_minutes;
        var copy = rows.slice();
        copy.sort(function (a, b) {
            var av = Number(a[meta.key] || 0);
            var bv = Number(b[meta.key] || 0);
            if (av === bv) {
                return String(a.label).localeCompare(String(b.label));
            }
            return state.sort === 'asc' ? av - bv : bv - av;
        });
        return copy;
    }

    function buildConfig() {
        var meta = measureMeta[state.measure] || measureMeta.work_minutes;
        var ordered = sortedRows();
        var labels = ordered.map(function (r) { return r.label; });
        var values = ordered.map(function (r) { return Number(r[meta.key] || 0); });
        var isPie = state.type === 'pie';

        var dataset = {
            label: meta.label,
            data: values,
            backgroundColor: isPie
                ? labels.map(function (_, i) { return palette[i % palette.length]; })
                : 'rgba(26, 138, 52, 0.78)',
            borderColor: isPie ? '#fff' : '#1a8a34',
            borderWidth: isPie ? 2 : 1,
            borderRadius: isPie ? 0 : 4,
            tension: 0.25,
            fill: state.type === 'line',
            pointRadius: state.type === 'line' ? 4 : 0,
            pointBackgroundColor: '#1a8a34'
        };

        return {
            type: state.type,
            data: { labels: labels, datasets: [dataset] },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: isPie,
                        position: 'right',
                        labels: { boxWidth: 12, font: { weight: '600' } }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                var value = isPie ? ctx.parsed : ctx.parsed.y;
                                return meta.label + ': ' + meta.format(value);
                            }
                        }
                    }
                },
                scales: isPie ? {} : {
                    x: {
                        title: { display: true, text: 'Employee', font: { weight: '600' } },
                        ticks: { maxRotation: 45, minRotation: 0, autoSkip: true },
                        grid: { display: false }
                    },
                    y: {
                        beginAtZero: true,
                        title: { display: true, text: meta.label, font: { weight: '600' } },
                        ticks: {
                            callback: function (value) {
                                return meta.format(value);
                            }
                        }
                    }
                }
            }
        };
    }

    function render() {
        if (state.chart) {
            state.chart.destroy();
        }
        state.chart = new Chart(canvas.getContext('2d'), buildConfig());
    }

    function setActive(groupSelector, attr, value) {
        document.querySelectorAll(groupSelector).forEach(function (btn) {
            var on = btn.getAttribute(attr) === value;
            btn.classList.toggle('is-active', on);
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
    }

    measureEl.addEventListener('change', function () {
        state.measure = measureEl.value;
        render();
    });

    document.querySelectorAll('.ep-graph-type').forEach(function (btn) {
        btn.addEventListener('click', function () {
            state.type = btn.getAttribute('data-type') || 'bar';
            setActive('.ep-graph-type', 'data-type', state.type);
            render();
        });
    });

    document.querySelectorAll('.ep-graph-sort').forEach(function (btn) {
        btn.addEventListener('click', function () {
            state.sort = btn.getAttribute('data-sort') || 'desc';
            setActive('.ep-graph-sort', 'data-sort', state.sort);
            render();
        });
    });

    render();
})();
</script>
@endpush
