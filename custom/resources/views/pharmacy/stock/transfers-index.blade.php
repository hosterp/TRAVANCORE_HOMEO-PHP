@extends('layouts.pharmacy')

@section('title', 'Stock Transfers')

@section('content')
@php $rows = $items ?? $transfers ?? collect(); @endphp
<div class="list-page stock-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Stock Transfers</h1>
            <p class="list-page-subtitle">Move batches between racks</p>
        </div>
        <a class="btn-new" href="{{ route('stock.transfers.create') }}"><i class="fa fa-plus"></i> New Transfer</a>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Ref</th><th>Date</th><th>From</th><th>To</th><th>State</th><th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($rows as $t)
                    <tr>
                        <td class="cell-strong">{{ $t->name }}</td>
                        <td>{{ optional($t->date)->format('d M Y') }}</td>
                        <td>{{ $t->fromRack?->name }}</td>
                        <td>{{ $t->toRack?->name }}</td>
                        <td><span class="badge badge-{{ strtolower($t->state) }}">{{ $t->state }}</span></td>
                        <td class="actions-col">
                            @if(\Illuminate\Support\Facades\Route::has('stock.transfers.show'))
                                <a class="btn-ghost" href="{{ route('stock.transfers.show', $t) }}">Open</a>
                            @endif
                            @if($t->state === 'draft')
                                <form style="display:inline" method="post" action="{{ route('stock.transfers.confirm', $t) }}">
                                    @csrf
                                    <button class="btn-primary btn-sm" type="submit">Confirm</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">No transfers yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($rows, 'links') && $rows->hasPages())
            <div class="list-pagination">{{ $rows->links() }}</div>
        @endif
    </div>
</div>
@endsection
