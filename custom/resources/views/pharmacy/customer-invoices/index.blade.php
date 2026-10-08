@extends('layouts.pharmacy')

@section('title', $title)

@section('content')
<div class="list-page invoice-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $title }}</h1>
            <p class="list-page-subtitle">{{ $invoices->total() }} record{{ $invoices->total() === 1 ? '' : 's' }}</p>
        </div>
        <a class="btn-primary btn-new" href="{{ route($createRoute) }}">
            <i class="fa fa-plus"></i> New Invoice
        </a>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Number</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th class="num">Total</th>
                    <th class="num">Tax</th>
                    <th class="num">Balance</th>
                    <th>State</th>
                    <th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($invoices as $inv)
                    <tr>
                        <td>
                            <span class="cell-strong">{{ $inv->invoice_number ?? '#'.$inv->id }}</span>
                        </td>
                        <td>{{ $inv->customer?->name ?? 'Walk-in' }}</td>
                        <td>{{ optional($inv->invoice_date)->format('d M Y') }}</td>
                        <td class="num">₹ {{ number_format($inv->total, 2) }}</td>
                        <td class="num">₹ {{ number_format($inv->tax_total ?? 0, 2) }}</td>
                        <td class="num">₹ {{ number_format($inv->balance, 2) }}</td>
                        <td>
                            <span class="badge badge-{{ str_replace(' ', '-', strtolower($inv->state ?? 'draft')) }}">
                                {{ $inv->state }}
                            </span>
                        </td>
                        <td class="actions-col">
                            <a class="btn-ghost" href="{{ route($showRoute, $inv) }}">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty-row">No invoices yet. Create your first bill to get started.</td>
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
