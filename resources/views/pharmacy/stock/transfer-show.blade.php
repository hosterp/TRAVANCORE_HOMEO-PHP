@extends('layouts.pharmacy')

@section('title', 'Transfer '.$transfer->name)

@section('content')
@php
    $state = $transfer->normalizedState();
    $isDraft = $state === 'draft';
    $isReady = $state === 'ready';
    $isDone = $transfer->isDone();
    $isCancelled = $transfer->isCancelled();
@endphp
<div class="list-page stock-page stock-transfer-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $transfer->name }}</h1>
            <p class="list-page-subtitle">
                {{ strtoupper((string) ($transfer->from_office_key ?: 'main')) }}
                {{ $transfer->fromRack?->name ?? '—' }}
                →
                {{ strtoupper((string) ($transfer->to_office_key ?: $transfer->from_office_key ?: 'main')) }}
                {{ $transfer->isCrossOffice() ? ($transfer->to_office_rack_name ?: 'target DB') : ($transfer->toRack?->name ?? '—') }}
                @if ($transfer->date) · {{ $transfer->date->format('d/m/Y') }} @endif
                @if ($transfer->note) · {{ $transfer->note }} @endif
            </p>
        </div>
        <div class="header-actions cci-actions">
            <a class="btn-primary" href="{{ route('stock.transfers.create', ['mode' => $transfer->isCrossOffice() ? 'office' : 'rack']) }}">New</a>
            <a class="btn-ghost" href="{{ route('stock.transfers.index') }}">Back</a>
            @if ($transfer->isEditable())
                <a class="btn-ghost" href="{{ route('stock.transfers.edit', $transfer) }}">Edit</a>
                @if ($isDraft)
                    <form method="post" action="{{ route('stock.transfers.mark-ready', $transfer) }}" class="inline-action">
                        @csrf
                        <button class="btn-secondary" type="submit">Mark as Ready</button>
                    </form>
                @endif
                <form method="post" action="{{ route('stock.transfers.confirm', $transfer) }}" class="inline-action">
                    @csrf
                    <button class="btn-primary" type="submit">Validate</button>
                </form>
                <form method="post" action="{{ route('stock.transfers.cancel', $transfer) }}" class="inline-action" onsubmit="return confirm('Cancel this transfer?');">
                    @csrf
                    <button class="btn-danger" type="submit">Cancel</button>
                </form>
            @endif
            <span class="cci-status-pill {{ $isDraft ? 'is-active' : '' }}">Draft</span>
            <span class="cci-status-pill {{ $isReady ? 'is-active' : '' }}">Ready</span>
            <span class="cci-status-pill {{ $isDone ? 'is-active' : '' }}">Done</span>
            <span class="cci-status-pill {{ $isCancelled ? 'is-active' : '' }}">Cancelled</span>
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
            <strong>Operations</strong>
            <span class="stock-transfer-state-label">{{ $transfer->statusLabel() }}</span>
        </div>
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Medicine</th>
                    <th>Potency</th>
                    <th>Packing</th>
                    <th>Company</th>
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
                        $stock = $line->entryStock;
                    @endphp
                    <tr>
                        <td class="cell-strong">{{ $stock?->medicine?->name ?? '—' }}</td>
                        <td>{{ $stock?->potency?->name ?? '—' }}</td>
                        <td>{{ $stock?->packing?->name ?? '—' }}</td>
                        <td>{{ $stock?->company?->name ?? '—' }}</td>
                        <td>{{ $stock?->batch ?? '—' }}</td>
                        <td class="num">{{ number_format($systemQty, 2) }}</td>
                        <td class="num">{{ number_format($moveQty, 2) }}</td>
                        <td>{{ $mode }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-row">No lines.</td></tr>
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
.stock-transfer-state-label {
    font-size: 0.78rem;
    font-weight: 800;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #64748b;
}
.inline-action { display: inline; }
</style>
@endpush
