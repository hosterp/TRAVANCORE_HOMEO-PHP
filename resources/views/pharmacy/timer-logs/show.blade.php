@extends('layouts.pharmacy')

@section('title', 'Cash/Credit Timer Logs / '.$log->displayNumber())

@push('styles')
<style>
    .timer-log-page .timer-log-breadcrumb {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 0.85rem;
        flex-wrap: wrap;
    }
    .timer-log-page .timer-log-crumb {
        color: #64748b;
        font-size: 0.92rem;
    }
    .timer-log-page .timer-log-crumb a {
        color: #64748b;
        text-decoration: none;
    }
    .timer-log-page .timer-log-crumb a:hover { color: #0f172a; }
    .timer-log-page .timer-log-crumb strong { color: #0f172a; }
    .timer-log-page .timer-log-pager {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        color: #475569;
        font-size: 0.9rem;
    }
    .timer-log-page .timer-log-pager a,
    .timer-log-page .timer-log-pager span.disabled {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 1.7rem;
        height: 1.7rem;
        border-radius: 4px;
        border: 1px solid #cbd5e1;
        background: #fff;
        color: #334155;
        text-decoration: none;
    }
    .timer-log-page .timer-log-pager span.disabled {
        opacity: 0.45;
        cursor: default;
    }
    .timer-log-page .timer-log-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.35rem 2.5rem;
        margin-bottom: 1.25rem;
    }
    @media (max-width: 900px) {
        .timer-log-page .timer-log-grid { grid-template-columns: 1fr; }
    }
    .timer-log-page .timer-log-field {
        display: grid;
        grid-template-columns: 11.5rem 1fr;
        gap: 0.65rem;
        align-items: baseline;
        padding: 0.22rem 0;
        font-size: 0.92rem;
    }
    .timer-log-page .timer-log-label {
        color: #475569;
        font-weight: 600;
    }
    .timer-log-page .timer-log-value {
        color: #0f172a;
        word-break: break-word;
    }
    .timer-log-page .timer-log-value.is-accent {
        color: #dc2626;
        font-weight: 700;
    }
    .timer-log-page .timer-log-tabs {
        display: flex;
        gap: 0;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 0;
    }
    .timer-log-page .timer-log-tab {
        display: inline-block;
        padding: 0.65rem 1rem;
        color: #64748b;
        text-decoration: none;
        border-bottom: 2px solid transparent;
        font-weight: 600;
        font-size: 0.9rem;
    }
    .timer-log-page .timer-log-tab.is-active {
        color: #0f172a;
        border-bottom-color: #714b67;
    }
    .timer-log-page .timer-log-tab-panel {
        border: 1px solid #e2e8f0;
        border-top: 0;
        border-radius: 0 0 8px 8px;
        overflow: hidden;
    }
    .timer-log-page .timer-log-table thead th {
        background: #cfe2f3 !important;
        color: #1e293b !important;
        font-weight: 700 !important;
    }
    .timer-log-page .timer-log-accent {
        color: #dc2626;
        font-weight: 600;
    }
</style>
@endpush

@section('content')
@php
    $fmt = fn ($dt) => $dt ? $dt->format('d/m/Y h:i:s A') : '—';
    $tab = in_array($activeTab, ['user-timings', 'bill-sessions', 'breaks'], true) ? $activeTab : 'user-timings';
@endphp
<div class="list-page invoice-page timer-log-page">
    <div class="timer-log-breadcrumb">
        <div class="timer-log-crumb">
            <a href="{{ route('invoices.timer-logs.index') }}">Cash/Credit Timer Logs</a>
            /
            <strong>{{ $log->displayNumber() }}</strong>
        </div>
        <div class="timer-log-pager">
            @if ($prev)
                <a href="{{ route('invoices.timer-logs.show', $prev) }}" title="Previous" aria-label="Previous">&lsaquo;</a>
            @else
                <span class="disabled" aria-disabled="true">&lsaquo;</span>
            @endif
            <span>{{ $position }} / {{ $total }}</span>
            @if ($next)
                <a href="{{ route('invoices.timer-logs.show', $next) }}" title="Next" aria-label="Next">&rsaquo;</a>
            @else
                <span class="disabled" aria-disabled="true">&rsaquo;</span>
            @endif
        </div>
    </div>

    <div class="list-panel form-panel">
        <div class="timer-log-grid">
            <div>
                <div class="timer-log-field">
                    <div class="timer-log-label">Invoice No</div>
                    <div class="timer-log-value">{{ $log->displayNumber() }}</div>
                </div>
                <div class="timer-log-field">
                    <div class="timer-log-label">Invoice Ref</div>
                    <div class="timer-log-value is-accent">{{ $log->invoice_ref ?: '—' }}</div>
                </div>
                <div class="timer-log-field">
                    <div class="timer-log-label">Invoice</div>
                    <div class="timer-log-value">{{ $log->invoiceLabel() }}</div>
                </div>
                <div class="timer-log-field">
                    <div class="timer-log-label">All Users on Bill</div>
                    <div class="timer-log-value is-accent">{{ $log->all_users_on_bill ?: '—' }}</div>
                </div>
                <div class="timer-log-field">
                    <div class="timer-log-label">Worked By (This Session)</div>
                    <div class="timer-log-value is-accent">{{ $log->worked_by_name ?: '—' }}</div>
                </div>
                <div class="timer-log-field">
                    <div class="timer-log-label">Started By</div>
                    <div class="timer-log-value is-accent">{{ $log->started_by_name ?: '—' }}</div>
                </div>
                <div class="timer-log-field">
                    <div class="timer-log-label">Completed By</div>
                    <div class="timer-log-value is-accent">{{ $log->completed_by_name ?: '—' }}</div>
                </div>
                <div class="timer-log-field">
                    <div class="timer-log-label">Billing Stage</div>
                    <div class="timer-log-value">{{ $log->billing_stage ?: '—' }}</div>
                </div>
            </div>
            <div>
                <div class="timer-log-field">
                    <div class="timer-log-label">Start Time</div>
                    <div class="timer-log-value is-accent">{{ $fmt($log->started_at) }}</div>
                </div>
                <div class="timer-log-field">
                    <div class="timer-log-label">End Time</div>
                    <div class="timer-log-value is-accent">{{ $fmt($log->ended_at) }}</div>
                </div>
                <div class="timer-log-field">
                    <div class="timer-log-label">Breaks</div>
                    <div class="timer-log-value">{{ (int) $log->breaks_count }}</div>
                </div>
                <div class="timer-log-field">
                    <div class="timer-log-label">Total Break Time</div>
                    <div class="timer-log-value is-accent">{{ $log->formattedBreakTime() }}</div>
                </div>
                <div class="timer-log-field">
                    <div class="timer-log-label">Session Work Duration</div>
                    <div class="timer-log-value is-accent">{{ $log->formattedWorkDuration() }}</div>
                </div>
                <div class="timer-log-field">
                    <div class="timer-log-label">Status</div>
                    <div class="timer-log-value">{{ ucfirst($log->status ?: 'done') }}</div>
                </div>
            </div>
        </div>

        <div class="timer-log-tabs" role="tablist">
            <a
                class="timer-log-tab {{ $tab === 'user-timings' ? 'is-active' : '' }}"
                href="{{ route('invoices.timer-logs.show', ['timer_log' => $log, 'tab' => 'user-timings']) }}"
            >User Timings</a>
            <a
                class="timer-log-tab {{ $tab === 'bill-sessions' ? 'is-active' : '' }}"
                href="{{ route('invoices.timer-logs.show', ['timer_log' => $log, 'tab' => 'bill-sessions']) }}"
            >All Bill Sessions</a>
            <a
                class="timer-log-tab {{ $tab === 'breaks' ? 'is-active' : '' }}"
                href="{{ route('invoices.timer-logs.show', ['timer_log' => $log, 'tab' => 'breaks']) }}"
            >Breaks</a>
        </div>

        <div class="timer-log-tab-panel">
            <div class="table-scroll">
                @if ($tab === 'bill-sessions')
                    <table class="pro-table timer-log-table">
                        <thead>
                        <tr>
                            <th>Invoice No</th>
                            <th>Worked By</th>
                            <th>Start</th>
                            <th>End</th>
                            <th>Break Time</th>
                            <th>Work Duration</th>
                            <th>Status</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($billSessions as $session)
                            <tr>
                                <td>
                                    <a href="{{ route('invoices.timer-logs.show', $session) }}">{{ $session->displayNumber() }}</a>
                                </td>
                                <td class="timer-log-accent">{{ $session->worked_by_name ?: '—' }}</td>
                                <td class="timer-log-accent">{{ $fmt($session->started_at) }}</td>
                                <td class="timer-log-accent">{{ $fmt($session->ended_at) }}</td>
                                <td class="timer-log-accent">{{ $session->formattedBreakTime() }}</td>
                                <td class="timer-log-accent">{{ $session->formattedWorkDuration() }}</td>
                                <td>{{ ucfirst($session->status ?: 'done') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty-row">No bill sessions.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                @elseif ($tab === 'breaks')
                    <table class="pro-table timer-log-table">
                        <thead>
                        <tr>
                            <th>User</th>
                            <th>Start</th>
                            <th>End</th>
                            <th>Duration</th>
                            <th>Note</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($log->breaks as $break)
                            <tr>
                                <td>{{ $break->user_name ?: '—' }}</td>
                                <td class="timer-log-accent">{{ $fmt($break->started_at) }}</td>
                                <td class="timer-log-accent">{{ $fmt($break->ended_at) }}</td>
                                <td class="timer-log-accent">{{ $break->formattedDuration() }}</td>
                                <td>{{ $break->note ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty-row">No breaks recorded.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                @else
                    <table class="pro-table timer-log-table">
                        <thead>
                        <tr>
                            <th>Invoice No</th>
                            <th>User</th>
                            <th>Role</th>
                            <th>Start</th>
                            <th>End</th>
                            <th>Break Time</th>
                            <th>Work Duration</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($log->userTimings as $timing)
                            <tr>
                                <td>{{ $timing->invoice_no ?: $log->displayNumber() }}</td>
                                <td>{{ $timing->user_name ?: '—' }}</td>
                                <td>{{ $timing->role ?: '—' }}</td>
                                <td>{{ $fmt($timing->started_at) }}</td>
                                <td>{{ $fmt($timing->ended_at) }}</td>
                                <td>{{ $timing->formattedBreakTime() }}</td>
                                <td>{{ $timing->formattedWorkDuration() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty-row">No user timings.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
