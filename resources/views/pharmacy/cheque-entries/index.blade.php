@extends('layouts.pharmacy')

@section('title', 'PDC Details')

@section('content')
@php
    $from = $cheques->firstItem() ?? 0;
    $to = $cheques->lastItem() ?? 0;
    $total = $cheques->total();
@endphp
<div class="odoo-list-page payment-tree-page pdc-tree-page">
    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="odoo-control-panel odoo-list-cp">
        <div class="odoo-cp-left">
            @if (($filters['filter'] ?? '') === 'today_clearance')
                <a class="btn-ghost" href="{{ route('pharmacy.home') }}"><i class="fa fa-arrow-left" aria-hidden="true"></i> Back</a>
            @endif
            @include('pharmacy.partials.tree-export-actions', ['exportKey' => 'cheque-clearance'])
            <a class="odoo-btn-new" href="{{ route('cheque-entries.create') }}">New</a>
            <span class="odoo-list-title">PDC Details</span>
        </div>
        <form method="get" class="odoo-search" role="search">
            @if (! empty($filters['state']))
                <input type="hidden" name="state" value="{{ $filters['state'] }}">
            @endif
            @if (! empty($filters['filter']))
                <input type="hidden" name="filter" value="{{ $filters['filter'] }}">
            @endif
            <i class="fa fa-search" aria-hidden="true"></i>
            <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="Search..." autocomplete="off">
        </form>
        <div class="odoo-cp-right">
            <span class="odoo-pager-count">{{ $from }}-{{ $to }} / {{ $total }}</span>
            <div class="odoo-pager">
                @if ($cheques->onFirstPage())
                    <span class="odoo-pager-btn is-disabled">‹</span>
                @else
                    <a class="odoo-pager-btn" href="{{ $cheques->previousPageUrl() }}">‹</a>
                @endif
                @if ($cheques->hasMorePages())
                    <a class="odoo-pager-btn" href="{{ $cheques->nextPageUrl() }}">›</a>
                @else
                    <span class="odoo-pager-btn is-disabled">›</span>
                @endif
            </div>
        </div>
    </div>

    <div class="odoo-list-legend">
        <span class="odoo-legend-label">Color &amp; Status Reference:</span>
        <span class="odoo-legend-item"><span class="dot dot-blue"></span> Draft</span>
        <span class="odoo-legend-item"><span class="dot dot-orange"></span> Posted / Credit</span>
        <span class="odoo-legend-item"><span class="dot dot-green"></span> Paid</span>
        <span class="odoo-legend-item"><span class="dot dot-red"></span> Bounced / Cancelled</span>
    </div>

    <div class="odoo-list-sheet">
        <div class="table-scroll">
            <table class="odoo-list-table payment-tree-table pdc-tree-table">
                <thead>
                <tr>
                    <th class="col-check"><input type="checkbox" id="pdc-check-all" title="Select all"></th>
                    <th>Serial Number</th>
                    <th>Date</th>
                    <th class="is-sorted">Cheque Number</th>
                    <th>Cheque Date</th>
                    <th>Clearance Date</th>
                    <th class="num">Total Amount</th>
                    <th class="num">Balance</th>
                    <th>Bank</th>
                    <th>Branch</th>
                    <th>State</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($cheques as $c)
                    @php
                        $state = strtolower((string) ($c->state ?? 'draft'));
                        $displayState = $state === 'cleared' ? 'paid' : $state;
                        $serial = $c->name ?: ('CHQ/'.str_pad((string) $c->id, 4, '0', STR_PAD_LEFT));
                        $totalAmount = (float) $c->cheque_amount;
                        $balanceAmount = in_array($displayState, ['paid', 'cancelled', 'bounced'], true)
                            ? $totalAmount
                            : $totalAmount;
                        $rowClass = match ($displayState) {
                            'draft' => 'row-draft',
                            'posted' => 'row-credit',
                            'paid' => 'row-paid',
                            'bounced', 'cancelled' => 'row-cancelled',
                            default => '',
                        };
                        $stateLabel = match ($displayState) {
                            'draft' => 'Draft',
                            'posted' => 'Posted',
                            'paid' => 'Paid',
                            'bounced' => 'Bounced',
                            'cancelled' => 'Cancelled',
                            default => ucfirst($displayState),
                        };
                        $openRoute = $state === 'draft'
                            ? route('cheque-entries.edit', $c)
                            : route('cheque-entries.show', $c);
                    @endphp
                    <tr
                        class="{{ $rowClass }} pay-clickable-row"
                        data-href="{{ $openRoute }}"
                        tabindex="0"
                        role="link"
                        aria-label="Open cheque {{ $serial }}"
                    >
                        <td class="col-check"><input type="checkbox" class="pdc-row-check" value="{{ $c->id }}"></td>
                        <td class="cell-strong">
                            <a class="odoo-row-link" href="{{ $openRoute }}">{{ $serial }}</a>
                        </td>
                        <td>{{ optional($c->created_at)->format('d/m/Y') ?? '—' }}</td>
                        <td>{{ $c->cheque_no ?: '—' }}</td>
                        <td>{{ optional($c->cheque_date)->format('d/m/Y') ?: '—' }}</td>
                        <td>{{ optional($c->deposit_date)->format('d/m/Y') ?: '—' }}</td>
                        <td class="num">{{ number_format($totalAmount, 2) }}</td>
                        <td class="num">{{ number_format($balanceAmount, 2) }}</td>
                        <td>{{ $c->bankDetail?->bank_name ?: '—' }}</td>
                        <td>{{ $c->branch ?: '—' }}</td>
                        <td>
                            <span class="pdc-state-pill pdc-state-{{ $displayState }}">{{ $stateLabel }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="empty-row">No cheques found. Click New to create one.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var all = document.getElementById('pdc-check-all');
    if (all) {
        all.addEventListener('change', function () {
            document.querySelectorAll('.pdc-row-check').forEach(function (el) { el.checked = all.checked; });
        });
    }

    document.querySelectorAll('tr.pay-clickable-row[data-href]').forEach(function (row) {
        row.addEventListener('click', function (e) {
            if (e.target.closest('a, button, input, label, select, textarea, form')) {
                return;
            }
            var href = row.getAttribute('data-href');
            if (href) {
                window.location.href = href;
            }
        });
        row.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') {
                return;
            }
            if (e.target !== row) {
                return;
            }
            e.preventDefault();
            var href = row.getAttribute('data-href');
            if (href) {
                window.location.href = href;
            }
        });
    });
})();
</script>
@endpush
