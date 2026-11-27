@extends('layouts.pharmacy')

@section('title', 'Rack Stock Transfers')

@section('content')
@php $rows = $items ?? $transfers ?? collect(); @endphp
<div class="list-page stock-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Rack Stock Transfers</h1>
            <p class="list-page-subtitle">Move stock between racks in the same office · Draft → Ready → Done</p>
        </div>
        <a class="btn-new" href="{{ route('stock.transfers.create', ['mode' => 'rack']) }}"><i class="fa fa-plus"></i> New Rack Transfer</a>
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
                    <tr class="ci-clickable-row" data-href="{{ route('stock.transfers.show', $t) }}" style="cursor:pointer;">
                        <td class="cell-strong">{{ $t->name }}</td>
                        <td>{{ optional($t->date)->format('d M Y') }}</td>
                        <td>{{ $t->fromRack?->name }}</td>
                        <td>{{ $t->toRack?->name }}</td>
                        <td><span class="badge badge-{{ $t->normalizedState() }}">{{ $t->statusLabel() }}</span></td>
                        <td class="actions-col" onclick="event.stopPropagation()">
                            <a class="btn-ghost" href="{{ route('stock.transfers.show', $t) }}">Open</a>
                            @if ($t->isEditable())
                                <a class="btn-ghost" href="{{ route('stock.transfers.edit', $t) }}">Edit</a>
                                <form style="display:inline" method="post" action="{{ route('stock.transfers.confirm', $t) }}">
                                    @csrf
                                    <button class="btn-primary btn-sm" type="submit">Validate</button>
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

@push('scripts')
<script>
document.querySelectorAll('.ci-clickable-row[data-href]').forEach(function (row) {
    row.addEventListener('click', function () {
        window.location.href = row.getAttribute('data-href');
    });
});
</script>
@endpush
