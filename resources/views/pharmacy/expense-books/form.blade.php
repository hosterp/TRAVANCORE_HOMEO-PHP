@extends('layouts.pharmacy')

@section('title', $book->displayNumber().' — Expense Book')

@section('content')
@php
    $status = strtolower((string) old('status', $book->status ?? 'draft'));
    $lines = old('lines');
    if (! is_array($lines)) {
        $lines = $book->lines->map(fn ($line) => [
            'pharmacy_expense_type_id' => $line->pharmacy_expense_type_id,
            'narration' => $line->narration,
            'debit' => $line->debit,
            'credit' => $line->credit,
            'status' => $line->status,
        ])->values()->all();
    }
    if ($lines === []) {
        $lines = [[
            'pharmacy_expense_type_id' => '',
            'narration' => '',
            'debit' => '',
            'credit' => '',
            'status' => '',
        ]];
    }
@endphp
<div class="list-page expense-book-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">{{ $book->exists ? $book->displayNumber() : 'New Expense Book' }}</h1>
            <p class="list-page-subtitle">
                {{ optional($book->expense_date)->format('Y-m-d') ?: now()->toDateString() }}
            </p>
        </div>
        <div class="header-actions cci-actions">
            <a class="btn-primary" href="{{ route('expense-books.create') }}">New</a>
            <a class="btn-ghost" href="{{ route('expense-books.index') }}">Back</a>
            @if (($nav['total'] ?? 0) > 0)
                <span class="odoo-pager-count">{{ $nav['position'] ?? 1 }}/{{ $nav['total'] }}</span>
                @if ($nav['prev'] ?? null)
                    <a class="btn-ghost" href="{{ route('expense-books.edit', $nav['prev']) }}">‹</a>
                @endif
                @if ($nav['next'] ?? null)
                    <a class="btn-ghost" href="{{ route('expense-books.edit', $nav['next']) }}">›</a>
                @endif
            @endif
        </div>
    </div>

    @if (session('status') || session('success'))
        <div class="flash flash-success">{{ session('status') ?? session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash flash-error">
            <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="post" action="{{ route('expense-books.update', $book) }}" id="expense-book-form">
        @csrf
        @method('PUT')

        <div class="list-panel form-panel">
            <div class="cci-topbar" style="margin-bottom:1rem;">
                <div class="cci-status">
                    <button type="button" class="cci-status-pill {{ $status === 'balanced' ? 'is-active' : '' }}" data-status="balanced">Balanced</button>
                    <button type="button" class="cci-status-pill {{ $status === 'unbalanced' ? 'is-active' : '' }}" data-status="unbalanced">Unbalanced</button>
                    <button type="button" class="cci-status-pill {{ $status === 'draft' ? 'is-active' : '' }}" data-status="draft">Draft</button>
                </div>
                <input type="hidden" name="status" id="expense-status" value="{{ $status }}">
                <div class="cci-title-block"></div>
                <div class="cci-actions">
                    <button class="btn-primary" type="submit">Save</button>
                </div>
            </div>

            <div class="form-grid" style="margin-bottom:1rem;">
                <label>
                    <span>Date</span>
                    <input type="date" name="expense_date" value="{{ old('expense_date', optional($book->expense_date)->format('Y-m-d') ?: now()->toDateString()) }}" required>
                </label>
                <label>
                    <span>Period</span>
                    <input type="text" name="period" value="{{ old('period', $book->period) }}" placeholder="e.g. 2025-08" maxlength="100">
                </label>
            </div>

            <div class="table-scroll">
                <table class="pro-table" id="expense-lines-table">
                    <thead>
                    <tr>
                        <th>Expense Type</th>
                        <th>Narration</th>
                        <th class="num">Debit</th>
                        <th class="num">Credit</th>
                        <th class="num">Balance</th>
                        <th>Status</th>
                        <th class="actions-col"></th>
                    </tr>
                    </thead>
                    <tbody id="expense-lines-body">
                    @foreach ($lines as $i => $line)
                        <tr class="expense-line-row">
                            <td>
                                <select name="lines[{{ $i }}][pharmacy_expense_type_id]" class="js-line-type">
                                    <option value="">—</option>
                                    @foreach ($expenseTypes as $type)
                                        <option value="{{ $type->id }}" @selected((string) ($line['pharmacy_expense_type_id'] ?? '') === (string) $type->id)>
                                            {{ $type->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td><input type="text" name="lines[{{ $i }}][narration]" class="js-line-narration" value="{{ $line['narration'] ?? '' }}"></td>
                            <td class="num"><input type="number" step="0.01" min="0" name="lines[{{ $i }}][debit]" class="js-line-debit" value="{{ $line['debit'] ?? '' }}"></td>
                            <td class="num"><input type="number" step="0.01" min="0" name="lines[{{ $i }}][credit]" class="js-line-credit" value="{{ $line['credit'] ?? '' }}"></td>
                            <td class="num"><input type="number" step="0.01" class="js-line-balance" value="" readonly tabindex="-1"></td>
                            <td><input type="text" name="lines[{{ $i }}][status]" class="js-line-status" value="{{ $line['status'] ?? '' }}"></td>
                            <td class="actions-col">
                                <button type="button" class="btn-ghost btn-sm js-remove-line" title="Remove line">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <button type="button" class="btn-ghost" id="btn-add-expense-line" style="margin-top:0.5rem;">Add a line</button>

            <div class="cci-summary" style="margin-top:1rem;max-width:280px;margin-left:auto;">
                <table class="pro-table">
                    <tr>
                        <td class="cci-summary-label">Total</td>
                        <td class="num"><input type="number" step="0.01" id="summary-total" value="0.00" readonly></td>
                    </tr>
                    <tr>
                        <td class="cci-summary-label">Credited</td>
                        <td class="num"><input type="number" step="0.01" id="summary-credited" value="0.00" readonly></td>
                    </tr>
                    <tr>
                        <td class="cci-summary-label">Balance</td>
                        <td class="num"><input type="number" step="0.01" id="summary-balance" value="0.00" readonly></td>
                    </tr>
                </table>
            </div>
        </div>
    </form>
</div>

<template id="expense-line-template">
    <tr class="expense-line-row">
        <td>
            <select name="lines[__INDEX__][pharmacy_expense_type_id]" class="js-line-type">
                <option value="">—</option>
                @foreach ($expenseTypes as $type)
                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                @endforeach
            </select>
        </td>
        <td><input type="text" name="lines[__INDEX__][narration]" class="js-line-narration" value=""></td>
        <td class="num"><input type="number" step="0.01" min="0" name="lines[__INDEX__][debit]" class="js-line-debit" value=""></td>
        <td class="num"><input type="number" step="0.01" min="0" name="lines[__INDEX__][credit]" class="js-line-credit" value=""></td>
        <td class="num"><input type="number" step="0.01" class="js-line-balance" value="" readonly tabindex="-1"></td>
        <td><input type="text" name="lines[__INDEX__][status]" class="js-line-status" value=""></td>
        <td class="actions-col">
            <button type="button" class="btn-ghost btn-sm js-remove-line" title="Remove line">
                <i class="fa fa-trash"></i>
            </button>
        </td>
    </tr>
</template>
@endsection

@push('scripts')
<script>
(function () {
    var tbody = document.getElementById('expense-lines-body');
    var template = document.getElementById('expense-line-template');
    var statusInput = document.getElementById('expense-status');
    var lineIndex = tbody ? tbody.querySelectorAll('.expense-line-row').length : 0;

    function money(n) {
        var v = parseFloat(n);
        return isNaN(v) ? 0 : Math.round(v * 100) / 100;
    }

    function recalc() {
        var total = 0;
        var credited = 0;
        if (!tbody) {
            return;
        }
        tbody.querySelectorAll('.expense-line-row').forEach(function (row) {
            var debit = money(row.querySelector('.js-line-debit') && row.querySelector('.js-line-debit').value);
            var credit = money(row.querySelector('.js-line-credit') && row.querySelector('.js-line-credit').value);
            var bal = row.querySelector('.js-line-balance');
            if (bal) {
                bal.value = (debit - credit).toFixed(2);
            }
            total += debit;
            credited += credit;
        });
        var t = document.getElementById('summary-total');
        var c = document.getElementById('summary-credited');
        var b = document.getElementById('summary-balance');
        if (t) t.value = total.toFixed(2);
        if (c) c.value = credited.toFixed(2);
        if (b) b.value = (total - credited).toFixed(2);
    }

    function reindex() {
        if (!tbody) {
            return;
        }
        tbody.querySelectorAll('.expense-line-row').forEach(function (row, i) {
            row.querySelectorAll('input,select').forEach(function (el) {
                if (!el.name) {
                    return;
                }
                el.name = el.name.replace(/lines\[\d+]/, 'lines[' + i + ']');
            });
        });
        lineIndex = tbody.querySelectorAll('.expense-line-row').length;
    }

    function bindRow(row) {
        row.querySelectorAll('.js-line-debit, .js-line-credit').forEach(function (el) {
            el.addEventListener('input', recalc);
        });
        var removeBtn = row.querySelector('.js-remove-line');
        if (removeBtn) {
            removeBtn.addEventListener('click', function () {
                if (tbody.querySelectorAll('.expense-line-row').length <= 1) {
                    row.querySelectorAll('input,select').forEach(function (el) {
                        if (el.tagName === 'SELECT') {
                            el.selectedIndex = 0;
                        } else if (!el.readOnly) {
                            el.value = '';
                        }
                    });
                    recalc();
                    return;
                }
                row.remove();
                reindex();
                recalc();
            });
        }
    }

    if (tbody) {
        tbody.querySelectorAll('.expense-line-row').forEach(bindRow);
    }

    var addBtn = document.getElementById('btn-add-expense-line');
    if (addBtn && template && tbody) {
        addBtn.addEventListener('click', function () {
            var html = template.innerHTML.replace(/__INDEX__/g, String(lineIndex++));
            var wrap = document.createElement('tbody');
            wrap.innerHTML = html.trim();
            var row = wrap.firstElementChild;
            tbody.appendChild(row);
            bindRow(row);
            reindex();
            recalc();
        });
    }

    document.querySelectorAll('.cci-status-pill[data-status]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var next = btn.getAttribute('data-status');
            if (statusInput) {
                statusInput.value = next;
            }
            document.querySelectorAll('.cci-status-pill[data-status]').forEach(function (pill) {
                pill.classList.toggle('is-active', pill.getAttribute('data-status') === next);
            });
        });
    });

    recalc();
})();
</script>
@endpush
