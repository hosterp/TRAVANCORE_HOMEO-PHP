@extends('layouts.pharmacy')

@section('title', 'Transfer '.$transfer->name)

@section('content')
@php
    $state = strtolower((string) ($transfer->state ?? 'draft'));
    $isDraft = $state === 'draft';
    $isDone = in_array($state, ['done', 'transferred'], true);
@endphp
<div class="list-page stock-page stock-transfer-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $transfer->name }}</h1>
            <p class="list-page-subtitle">
                {{ $transfer->fromRack?->name ?? '—' }} → {{ $transfer->toRack?->name ?? '—' }}
                @if ($transfer->date) · {{ $transfer->date->format('d/m/Y') }} @endif
            </p>
        </div>
        <div class="header-actions cci-actions">
            <a class="btn-primary" href="{{ route('stock.transfers.create') }}">New</a>
            <a class="btn-ghost" href="{{ route('stock.transfers.index') }}">Back</a>
            @if ($isDraft)
                <form method="post" action="{{ route('stock.transfers.confirm', $transfer) }}" class="inline-action">
                    @csrf
                    <button class="btn-primary" type="submit">Transfer</button>
                </form>
            @endif
            <span class="cci-status-pill {{ $isDraft ? 'is-active' : '' }}">Draft</span>
            <span class="cci-status-pill {{ $isDone ? 'is-active' : '' }}">Transferred</span>
        </div>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="list-panel">
        <div class="stock-transfer-line-toolbar">
            <strong>Source Details</strong>
        </div>
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Medicine</th>
                    <th>Batch</th>
                    <th class="num">System Stock</th>
                    <th class="num">Transfer Qty</th>
                    <th>Mode</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($transfer->lines as $line)
                    @php
                        $systemQty = (float) $line->quantity;
                        $moveQty = (float) $line->transfer_qty;
                        $mode = abs($systemQty - $moveQty) < 0.00001 ? 'Full' : 'Partial';
                    @endphp
                    <tr>
                        <td class="cell-strong">{{ $line->entryStock?->medicine?->name ?? '—' }}</td>
                        <td>{{ $line->entryStock?->batch ?? '—' }}</td>
                        <td class="num">{{ number_format($systemQty, 2) }}</td>
                        <td class="num">{{ number_format($moveQty, 2) }}</td>
                        <td>{{ $mode }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-row">No lines.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.stock-transfer-line-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.75rem 1rem 0.35rem;
}
.inline-action { display: inline; }
</style>
@endpush
