@extends('layouts.pharmacy')

@section('title', 'Expense Book')

@section('content')
@php
    $from = $books->firstItem() ?? 0;
    $to = $books->lastItem() ?? 0;
    $totalCount = $books->total();
@endphp
<div class="odoo-list-page payment-tree-page">
    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif

    <div class="odoo-control-panel odoo-list-cp">
        <div class="odoo-cp-left">
            <a class="odoo-btn-new" href="{{ route('expense-books.create') }}">New</a>
            <span class="odoo-list-title">Expense Book</span>
        </div>
        <form method="get" class="odoo-search" role="search">
            @if ($status !== '')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="search" name="q" value="{{ $q }}" placeholder="Search..." autocomplete="off">
        </form>
        <div class="odoo-cp-right">
            <span class="odoo-pager-count">{{ $from }}-{{ $to }} / {{ $totalCount }}</span>
            <div class="odoo-pager">
                @if ($books->onFirstPage())
                    <span class="odoo-pager-btn is-disabled">‹</span>
                @else
                    <a class="odoo-pager-btn" href="{{ $books->previousPageUrl() }}">‹</a>
                @endif
                @if ($books->hasMorePages())
                    <a class="odoo-pager-btn" href="{{ $books->nextPageUrl() }}">›</a>
                @else
                    <span class="odoo-pager-btn is-disabled">›</span>
                @endif
            </div>
        </div>
    </div>

    <div class="odoo-list-legend">
        <span class="odoo-legend-label">Color &amp; Status Reference:</span>
        <span class="odoo-legend-item"><span class="dot dot-blue"></span> Draft</span>
        <span class="odoo-legend-item"><span class="dot dot-red"></span> Unbalanced</span>
        <span class="odoo-legend-item"><span class="dot dot-green"></span> Balanced</span>
        <span class="odoo-legend-item"><span class="dot" style="background:#94a3b8"></span> Empty</span>
    </div>

    <div class="odoo-list-sheet">
        <div class="table-scroll">
            <table class="odoo-list-table payment-tree-table">
                <thead>
                <tr>
                    <th class="col-check"><input type="checkbox" disabled title="Select"></th>
                    <th>Date</th>
                    <th>Reference</th>
                    <th>Period</th>
                    <th class="num">Total</th>
                    <th class="num">Credited</th>
                    <th class="num">Balance</th>
                    <th>Status</th>
                    <th>Created By</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($books as $book)
                    @php
                        $state = strtolower((string) $book->status);
                        $rowClass = match ($state) {
                            'balanced' => 'row-paid',
                            'unbalanced' => 'row-cancelled',
                            'draft' => 'row-draft',
                            default => '',
                        };
                        $openRoute = route('expense-books.edit', $book);
                    @endphp
                    <tr class="ci-clickable-row {{ $rowClass }}" data-href="{{ $openRoute }}" tabindex="0" role="link">
                        <td class="col-check" onclick="event.stopPropagation()"><input type="checkbox" disabled></td>
                        <td>{{ optional($book->expense_date)->format('d/m/Y') ?: '—' }}</td>
                        <td class="cell-strong">{{ $book->displayNumber() }}</td>
                        <td>{{ $book->period ?: '—' }}</td>
                        <td class="num">₹ {{ number_format((float) $book->total, 2) }}</td>
                        <td class="num">₹ {{ number_format((float) $book->credited, 2) }}</td>
                        <td class="num">₹ {{ number_format((float) $book->balance, 2) }}</td>
                        <td>
                            <span class="badge badge-{{ $state === 'balanced' ? 'paid' : ($state === 'unbalanced' ? 'cancelled' : 'draft') }}">
                                {{ ucfirst($state) }}
                            </span>
                        </td>
                        <td>{{ $book->createdByUser?->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="empty-row">No expense books yet. Click New to create one.</td>
                    </tr>
                @endforelse
                </tbody>
                @if ($books->count() > 0)
                    <tfoot>
                    <tr>
                        <td colspan="4" class="cell-strong">Total</td>
                        <td class="num cell-strong">₹ {{ number_format($sumTotal, 2) }}</td>
                        <td class="num cell-strong">₹ {{ number_format($sumCredited, 2) }}</td>
                        <td class="num cell-strong">₹ {{ number_format($sumBalance, 2) }}</td>
                        <td colspan="2"></td>
                    </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        <div class="list-pagination">{{ $books->links() }}</div>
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
