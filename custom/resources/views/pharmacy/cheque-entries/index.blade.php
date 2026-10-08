@extends('layouts.pharmacy')

@section('title', 'Cheque Entry')

@section('content')
<div class="list-page payment-book">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Cheque Entry</h1>
            <p class="list-page-subtitle">PDC post &amp; clearance workflow</p>
        </div>
        <a class="btn-new" href="{{ route('cheque-entries.create') }}"><i class="fa fa-plus"></i> New Cheque</a>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    <form method="get" class="toolbar">
        <label>State
            <select name="state">
                <option value="">All</option>
                @foreach (['draft','posted','paid','cleared','bounced','cancelled'] as $st)
                    <option value="{{ $st }}" @selected(($filters['state'] ?? '') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </label>
        <input type="hidden" name="filter" value="{{ $filters['filter'] ?? '' }}">
        <button type="submit" class="btn-primary">Filter</button>
    </form>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Cheque No</th><th>Customer</th><th class="num">Amount</th>
                    <th>Cheque Date</th><th>Deposit</th><th>State</th><th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($cheques as $c)
                    <tr>
                        <td class="cell-strong">{{ $c->cheque_no }}</td>
                        <td>{{ $c->customer?->name }}</td>
                        <td class="num">₹ {{ number_format($c->cheque_amount, 2) }}</td>
                        <td>{{ optional($c->cheque_date)->format('d M Y') }}</td>
                        <td>{{ optional($c->deposit_date)->format('d M Y') }}</td>
                        <td><span class="badge badge-{{ strtolower($c->state) }}">{{ $c->state }}</span></td>
                        <td class="actions-col"><a class="btn-ghost" href="{{ route('cheque-entries.show', $c) }}">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-row">No cheques found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($cheques, 'hasPages') && $cheques->hasPages())
            <div class="list-pagination">{{ $cheques->links() }}</div>
        @endif
    </div>
</div>
@endsection
