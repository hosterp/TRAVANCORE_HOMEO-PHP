@extends('layouts.pharmacy')

@section('title', 'Cash/Credit Timer Logs')

@section('content')
<div class="list-page invoice-list-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Cash/Credit Timer Logs</h1>
            <p class="list-page-subtitle">{{ $logs->total() }} record{{ $logs->total() === 1 ? '' : 's' }}</p>
        </div>
    </div>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                <tr>
                    <th>Invoice No</th>
                    <th>Invoice Ref</th>
                    <th>Customer</th>
                    <th>Worked By</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Duration</th>
                    <th>Status</th>
                    <th class="actions-col"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($logs as $log)
                    <tr
                        class="ci-clickable-row"
                        data-href="{{ route('invoices.timer-logs.show', $log) }}"
                        tabindex="0"
                        role="link"
                        aria-label="Open timer log {{ $log->displayNumber() }}"
                    >
                        <td><span class="cell-strong">{{ $log->displayNumber() }}</span></td>
                        <td class="timer-log-accent">{{ $log->invoice_ref ?: '—' }}</td>
                        <td>{{ $log->customer_name ?: ($log->customerInvoice?->customer?->name ?? '—') }}</td>
                        <td class="timer-log-accent">{{ $log->worked_by_name ?: '—' }}</td>
                        <td class="timer-log-accent">{{ optional($log->started_at)->format('d/m/Y h:i:s A') ?: '—' }}</td>
                        <td class="timer-log-accent">{{ optional($log->ended_at)->format('d/m/Y h:i:s A') ?: '—' }}</td>
                        <td class="timer-log-accent">{{ $log->formattedWorkDuration() }}</td>
                        <td>
                            <span class="badge badge-{{ str_replace(' ', '-', strtolower($log->status ?? 'done')) }}">
                                {{ ucfirst($log->status ?? 'done') }}
                            </span>
                        </td>
                        <td class="actions-col">
                            <a class="btn-ghost" href="{{ route('invoices.timer-logs.show', $log) }}">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="empty-row">No cash/credit timer logs yet.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="list-pagination">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
@endsection

@push('styles')
<style>
    .timer-log-accent { color: #dc2626; font-weight: 600; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    document.querySelectorAll('.ci-clickable-row[data-href]').forEach(function (row) {
        row.addEventListener('click', function (e) {
            if (e.target.closest('a, button')) {
                return;
            }
            window.location = row.getAttribute('data-href');
        });
        row.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                window.location = row.getAttribute('data-href');
            }
        });
    });
})();
</script>
@endpush
