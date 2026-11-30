@extends('layouts.pharmacy')

@section('title', 'Employee Performance')

@section('content')
<div class="list-page employee-performance-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Employee Performance</h1>
            <p class="list-page-subtitle">{{ $workers->count() }} employee{{ $workers->count() === 1 ? '' : 's' }}</p>
        </div>
        <div class="list-page-header-actions" style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap;">
            @include('pharmacy.partials.tree-export-actions', ['exportKey' => 'employee-performance'])
            <a class="btn-primary" href="{{ route('employee-performance.kpi') }}">KPI Dashboard</a>
            <a class="btn-ghost" href="{{ route('pharmacy.home') }}"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</a>
        </div>
    </div>

    <form method="get" class="odoo-search invoice-history-search" role="search">
        <i class="fa fa-search" aria-hidden="true"></i>
        <input type="search" name="q" value="{{ $searchTerm }}" placeholder="Search employee..." autocomplete="off">
        @if ($searchTerm !== '')
            <a class="btn-ghost" href="{{ route('employee-performance.index') }}">Clear</a>
        @endif
    </form>

    <div class="odoo-list-legend invoice-status-reference">
        <span class="odoo-legend-label">Color &amp; Status Reference:</span>
        <span class="odoo-legend-item"><span class="dot dot-blue"></span> Walk-in / Cash</span>
        <span class="odoo-legend-item"><span class="dot dot-red"></span> Credit unpaid</span>
        <span class="odoo-legend-item"><span class="dot dot-green"></span> Credit paid</span>
        <span class="odoo-legend-item"><span class="dot dot-purple"></span> Draft</span>
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table employee-performance-workers">
                <thead>
                <tr>
                    <th>Employee</th>
                    <th class="col-actions">Action</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($workers as $worker)
                    <tr>
                        <td class="cell-strong">{{ $worker->name ?: $worker->email }}</td>
                        <td class="col-actions">
                            <a class="btn-ghost btn-sm js-view-bills" href="{{ route('employee-performance.bills', $worker) }}">
                                <i class="fa fa-list" aria-hidden="true"></i> View Bills
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="empty-row">No employees found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
