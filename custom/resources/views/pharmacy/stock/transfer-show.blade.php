@extends('layouts.pharmacy')

@section('title', 'Transfer '.$transfer->name)

@section('content')
<div class="list-page stock-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $transfer->name }}</h1>
            <p class="list-page-subtitle">
                {{ $transfer->fromRack?->name }} → {{ $transfer->toRack?->name }}
            </p>
        </div>
        <div class="header-actions">
            <span class="badge badge-{{ strtolower($transfer->state) }} badge-lg">{{ $transfer->state }}</span>
            <a class="btn-ghost" href="{{ route('stock.transfers.index') }}">Back</a>
            @if ($transfer->state === 'draft')
                <form method="post" action="{{ route('stock.transfers.confirm', $transfer) }}" style="display:inline">
                    @csrf
                    <button class="btn-primary" type="submit">Confirm Transfer</button>
                </form>
            @endif
        </div>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Medicine</th><th>Batch</th>
                    <th class="num">Qty</th><th class="num">Transfer Qty</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($transfer->lines as $line)
                    <tr>
                        <td class="cell-strong">{{ $line->entryStock?->medicine?->name }}</td>
                        <td>{{ $line->entryStock?->batch }}</td>
                        <td class="num">{{ number_format($line->quantity, 2) }}</td>
                        <td class="num">{{ number_format($line->transfer_qty, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-row">No lines.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
