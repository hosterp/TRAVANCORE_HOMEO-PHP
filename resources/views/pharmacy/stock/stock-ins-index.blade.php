@extends('layouts.pharmacy')

@section('title', 'Stock In')

@section('content')
<div class="list-page stock-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Stock In</h1>
            <p class="list-page-subtitle">Receive medicines into stock by location</p>
        </div>
        <a class="btn-new" href="{{ route('stock.stock-ins.create') }}"><i class="fa fa-plus"></i> New</a>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Reference</th>
                    <th>Date</th>
                    <th>Location</th>
                    <th>State</th>
                    <th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($items as $item)
                    @php
                        $state = strtolower((string) $item->state);
                        $openRoute = $item->isDraft()
                            ? route('stock.stock-ins.edit', $item)
                            : route('stock.stock-ins.show', $item);
                    @endphp
                    <tr class="ci-clickable-row" data-href="{{ $openRoute }}" tabindex="0" role="link">
                        <td class="cell-strong">{{ $item->name }}</td>
                        <td>{{ optional($item->date)->format('d/m/Y') ?: '—' }}</td>
                        <td>{{ $item->location?->name ?? '—' }}</td>
                        <td>
                            <span class="badge badge-{{ $state === 'stocked_in' ? 'paid' : 'draft' }}">
                                {{ $state === 'stocked_in' ? 'Stocked In' : 'Draft' }}
                            </span>
                        </td>
                        <td class="actions-col">
                            <a class="btn-ghost" href="{{ $openRoute }}">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty-row">No stock in documents yet.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="list-pagination">{{ $items->links() }}</div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('tr.ci-clickable-row[data-href]').forEach(function (row) {
    row.addEventListener('click', function (e) {
        if (e.target.closest('a,button,input,select,label')) {
            return;
        }
        window.location = row.getAttribute('data-href');
    });
});
</script>
@endpush
