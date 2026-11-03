@extends('layouts.pharmacy')

@section('title', $reference)

@push('styles')
<style>
    .att-page { padding: 0.75rem 1rem 1.5rem; }
    .att-cp {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        flex-wrap: wrap;
        margin-bottom: 0.85rem;
    }
    .att-btn-new {
        background: #2185d0;
        color: #fff !important;
        border: 1px solid #1678c2;
        border-radius: 2px;
        padding: 0.4rem 0.95rem;
        font-weight: 700;
        text-decoration: none;
    }
    .att-btn-secondary {
        background: #f8f9fa;
        color: #212529;
        border: 1px solid #ced4da;
        border-radius: 2px;
        padding: 0.4rem 0.85rem;
        font-weight: 650;
        cursor: pointer;
        font: inherit;
    }
    .att-btn-approve {
        background: #2185d0;
        color: #fff;
        border: 1px solid #1678c2;
        border-radius: 2px;
        padding: 0.4rem 0.85rem;
        font-weight: 700;
        cursor: pointer;
        font: inherit;
    }
    .att-btn-approve-sm {
        background: #2185d0;
        color: #fff;
        border: 1px solid #1678c2;
        border-radius: 2px;
        padding: 0.25rem 0.55rem;
        font-size: 0.8rem;
        font-weight: 700;
        cursor: pointer;
        font: inherit;
    }
    .att-title {
        font-size: 1.15rem;
        font-weight: 700;
        color: #212529;
    }
    .att-statusbar {
        margin-left: auto;
        display: inline-flex;
        align-items: stretch;
        border: 1px solid #ced4da;
        border-radius: 2px;
        overflow: hidden;
        font-size: 0.82rem;
        font-weight: 700;
        text-transform: uppercase;
    }
    .att-statusbar span {
        padding: 0.45rem 0.85rem;
        color: #868e96;
        background: #f1f3f5;
    }
    .att-statusbar span.is-active {
        background: #714b67;
        color: #fff;
    }
    .att-sheet {
        background: #fff;
        border: 1px solid #d0d5d9;
        border-radius: 2px;
        padding: 1rem 1.1rem 1.25rem;
        box-shadow: 0 1px 2px rgba(0,0,0,.04);
    }
    .att-header-fields {
        display: grid;
        grid-template-columns: 280px minmax(0, 1fr);
        gap: 0.85rem 1.5rem;
        max-width: 720px;
        margin-bottom: 1rem;
    }
    .att-field {
        display: grid;
        grid-template-columns: 90px minmax(0, 1fr);
        align-items: center;
        gap: 0.5rem;
    }
    .att-field label {
        font-size: 0.82rem;
        font-weight: 650;
        color: #495057;
    }
    .att-field input[type="date"] {
        height: 34px;
        border: 1px solid #ced4da;
        border-radius: 2px;
        padding: 0 0.5rem;
        font: inherit;
    }
    .att-reference {
        color: #c92a2a;
        font-weight: 700;
        font-size: 0.95rem;
    }
    .att-cards {
        display: grid;
        grid-template-columns: repeat(3, minmax(140px, 200px));
        gap: 0.85rem;
        margin-bottom: 1.1rem;
    }
    .att-card {
        border: 1px solid #dee2e6;
        border-radius: 3px;
        background: #fff;
        padding: 0.85rem 1rem 0.7rem;
        text-align: center;
        box-shadow: 0 1px 2px rgba(15,23,42,.04);
    }
    .att-card .label {
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.04em;
        margin-bottom: 0.25rem;
    }
    .att-card .value {
        font-size: 2rem;
        font-weight: 800;
        line-height: 1.1;
    }
    .att-card.is-present { border-top: 3px solid #2f9e44; }
    .att-card.is-present .label, .att-card.is-present .value { color: #2f9e44; }
    .att-card.is-half { border-top: 3px solid #f08c00; }
    .att-card.is-half .label, .att-card.is-half .value { color: #f08c00; }
    .att-card.is-absent { border-top: 3px solid #e03131; }
    .att-card.is-absent .label, .att-card.is-absent .value { color: #e03131; }
    .att-table-wrap { overflow-x: auto; }
    .att-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.9rem;
    }
    .att-table th {
        text-align: left;
        font-size: 0.78rem;
        font-weight: 700;
        color: #495057;
        border-bottom: 1px solid #dee2e6;
        padding: 0.45rem 0.4rem;
        white-space: nowrap;
    }
    .att-table td {
        border-bottom: 1px solid #f1f3f5;
        padding: 0.4rem;
        vertical-align: middle;
    }
    .att-table input[type="text"],
    .att-table select {
        width: 100%;
        min-width: 120px;
        height: 32px;
        border: 1px solid #ced4da;
        border-radius: 2px;
        padding: 0 0.45rem;
        font: inherit;
        background: #fff;
    }
    .att-table .col-check { text-align: center; width: 88px; }
    .att-table .col-state { width: 100px; }
    .att-table .col-actions { width: 120px; white-space: nowrap; }
    .att-badge {
        display: inline-block;
        padding: 0.15rem 0.5rem;
        border-radius: 2px;
        font-size: 0.75rem;
        font-weight: 750;
        background: #fff4e6;
        color: #e8590c;
        border: 1px solid #ffc078;
    }
    .att-badge.is-approved {
        background: #ebfbee;
        color: #2b8a3e;
        border-color: #8ce99a;
    }
    .att-add-line {
        margin-top: 0.65rem;
        background: none;
        border: none;
        color: #2185d0;
        font: inherit;
        font-weight: 700;
        cursor: pointer;
        padding: 0;
    }
    .att-footer {
        margin-top: 1rem;
        display: flex;
        gap: 0.65rem;
        flex-wrap: wrap;
    }
    .att-trash {
        background: none;
        border: none;
        color: #868e96;
        cursor: pointer;
        padding: 0.25rem 0.4rem;
        font-size: 0.95rem;
    }
    .att-trash:hover { color: #e03131; }
    @media (max-width: 800px) {
        .att-header-fields { grid-template-columns: 1fr; }
        .att-cards { grid-template-columns: 1fr; }
        .att-statusbar { margin-left: 0; width: 100%; }
    }
</style>
@endpush

@section('content')
<div class="att-page">
    @if (session('status'))
        <div class="flash flash-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="att-cp">
        <a class="att-btn-new" href="{{ route('attendance-marking.index', ['date' => now()->toDateString()]) }}">New</a>
        <span class="att-title">{{ $reference }}</span>

        <form method="post" action="{{ route('attendance-marking.load-employees') }}" style="display:inline">
            @csrf
            <input type="hidden" name="date" value="{{ $date }}">
            <button type="submit" class="att-btn-secondary">Load Employees</button>
        </form>
        <button type="submit" class="att-btn-approve" form="attendance-form" name="_action" value="approve_all" id="att-approve-all">Approve All</button>

        <div class="att-statusbar" aria-label="Status">
            <span class="{{ $sheetState === 'pending' ? 'is-active' : '' }}">Pending</span>
            <span class="{{ $sheetState === 'approved' ? 'is-active' : '' }}">Approved</span>
        </div>
    </div>

    <form method="post" action="{{ route('attendance-marking.store') }}" id="attendance-form">
        @csrf
        <input type="hidden" name="_action" id="att-action" value="save">
        <input type="hidden" name="_approve_id" id="att-approve-id" value="">
        <div class="att-sheet">
            <div class="att-header-fields">
                <div class="att-field">
                    <label for="att-date">Date</label>
                    <input id="att-date" type="date" name="date" value="{{ $date }}" onchange="window.location='{{ route('attendance-marking.index') }}?date='+this.value">
                </div>
                <div class="att-field">
                    <label>Reference</label>
                    <div class="att-reference">{{ $reference }}</div>
                </div>
            </div>

            <div class="att-cards">
                <div class="att-card is-present">
                    <div class="label">PRESENT</div>
                    <div class="value" id="count-present">{{ $counts['present'] }}</div>
                </div>
                <div class="att-card is-half">
                    <div class="label">HALF DAY</div>
                    <div class="value" id="count-half">{{ $counts['half_day'] }}</div>
                </div>
                <div class="att-card is-absent">
                    <div class="label">ABSENT</div>
                    <div class="value" id="count-absent">{{ $counts['absent'] }}</div>
                </div>
            </div>

            <div class="att-table-wrap">
                <table class="att-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Designation</th>
                            <th class="col-check">Full Present</th>
                            <th class="col-check">Half Present</th>
                            <th class="col-check">Absent</th>
                            <th>Remarks</th>
                            <th class="col-state">State</th>
                            <th class="col-actions"></th>
                        </tr>
                    </thead>
                    <tbody id="att-lines">
                    @forelse ($lines as $i => $line)
                        <tr data-row>
                            <td>
                                <input type="hidden" name="rows[{{ $i }}][id]" value="{{ $line->id }}">
                                <input type="hidden" name="rows[{{ $i }}][_delete]" value="0" class="js-delete-flag">
                                <input type="hidden" name="rows[{{ $i }}][status]" value="{{ $line->status }}" class="js-status">
                                <select name="rows[{{ $i }}][employee_id]" required>
                                    @foreach ($employees as $employee)
                                        <option value="{{ $employee->id }}" @selected($line->employee_id === $employee->id)>{{ $employee->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="text" name="rows[{{ $i }}][designation]" value="{{ $line->designation ?: ($line->employee?->jobPositionDisplay() ?? '') }}" placeholder="">
                            </td>
                            <td class="col-check">
                                <input type="checkbox" class="js-mark" data-status="present" @checked($line->status === 'present')>
                            </td>
                            <td class="col-check">
                                <input type="checkbox" class="js-mark" data-status="half_day" @checked($line->status === 'half_day')>
                            </td>
                            <td class="col-check">
                                <input type="checkbox" class="js-mark" data-status="absent" @checked($line->status === 'absent')>
                            </td>
                            <td>
                                <input type="text" name="rows[{{ $i }}][notes]" value="{{ $line->notes }}" placeholder="">
                            </td>
                            <td class="col-state">
                                <span class="att-badge {{ $line->isApproved() ? 'is-approved' : '' }}">
                                    {{ $line->isApproved() ? 'Approved' : 'Pending' }}
                                </span>
                            </td>
                            <td class="col-actions">
                                @if ($line->isPending())
                                    <button type="submit" class="att-btn-approve-sm js-approve-line" name="_action" value="approve_line" data-approve-id="{{ $line->id }}">Approve</button>
                                @endif
                                <button type="button" class="att-trash js-remove-line" title="Delete"><i class="fa fa-trash"></i></button>
                            </td>
                        </tr>
                    @empty
                        <tr id="att-empty-row">
                            <td colspan="8" style="text-align:center;color:#94a3b8;padding:1.25rem;">
                                No employees loaded. Click <strong>Load Employees</strong> or <strong>Add a line</strong>.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <button type="button" class="att-add-line" id="add-att-line">Add a line</button>

            <div class="att-footer">
                <button type="submit" class="btn-primary" name="_action" value="save">Save</button>
                <a class="btn-ghost" href="{{ route('attendance-marking.index', ['date' => $date]) }}">Discard</a>
            </div>
        </div>
    </form>
</div>

<template id="att-line-template">
    <tr data-row>
        <td>
            <input type="hidden" name="rows[__INDEX__][_delete]" value="0" class="js-delete-flag">
            <input type="hidden" name="rows[__INDEX__][status]" value="" class="js-status">
            <select name="rows[__INDEX__][employee_id]" required>
                <option value="">—</option>
                @foreach ($employees as $employee)
                    <option value="{{ $employee->id }}" data-designation="{{ $employee->jobPositionDisplay() }}">{{ $employee->name }}</option>
                @endforeach
            </select>
        </td>
        <td>
            <input type="text" name="rows[__INDEX__][designation]" value="" placeholder="">
        </td>
        <td class="col-check"><input type="checkbox" class="js-mark" data-status="present"></td>
        <td class="col-check"><input type="checkbox" class="js-mark" data-status="half_day"></td>
        <td class="col-check"><input type="checkbox" class="js-mark" data-status="absent"></td>
        <td><input type="text" name="rows[__INDEX__][notes]" value="" placeholder=""></td>
        <td class="col-state"><span class="att-badge">Pending</span></td>
        <td class="col-actions">
            <button type="button" class="att-trash js-remove-line" title="Delete"><i class="fa fa-trash"></i></button>
        </td>
    </tr>
</template>
@endsection

@push('scripts')
<script>
(function () {
    var tbody = document.getElementById('att-lines');
    var tpl = document.getElementById('att-line-template');
    var form = document.getElementById('attendance-form');
    var actionInput = document.getElementById('att-action');
    var approveIdInput = document.getElementById('att-approve-id');
    var nextIndex = {{ $lines->count() }};

    function setAction(action, approveId) {
        if (actionInput) {
            actionInput.value = action || 'save';
        }
        if (approveIdInput) {
            approveIdInput.value = approveId || '';
        }
    }

    document.getElementById('att-approve-all')?.addEventListener('click', function () {
        setAction('approve_all', '');
    });

    form?.addEventListener('click', function (e) {
        var approveBtn = e.target.closest('.js-approve-line');
        if (approveBtn) {
            setAction('approve_line', approveBtn.getAttribute('data-approve-id') || '');
            return;
        }
        if (e.target.closest('[name="_action"][value="approve_all"]')) {
            setAction('approve_all', '');
            return;
        }
        if (e.target.closest('[name="_action"][value="save"]')) {
            setAction('save', '');
        }
    });

    form?.addEventListener('submit', function () {
        // Ensure checkbox marks are mirrored into hidden status fields before POST.
        tbody.querySelectorAll('tr[data-row]').forEach(function (row) {
            if (row.style.display === 'none') {
                return;
            }
            var statusInput = row.querySelector('.js-status');
            if (!statusInput) {
                return;
            }
            var checked = row.querySelector('.js-mark:checked');
            statusInput.value = checked ? (checked.getAttribute('data-status') || '') : (statusInput.value || '');
        });
    });

    function refreshCounts() {
        var present = 0, half = 0, absent = 0;
        tbody.querySelectorAll('tr[data-row]').forEach(function (row) {
            if (row.style.display === 'none') return;
            var status = (row.querySelector('.js-status') || {}).value;
            if (status === 'present') present++;
            if (status === 'half_day') half++;
            if (status === 'absent') absent++;
        });
        document.getElementById('count-present').textContent = present;
        document.getElementById('count-half').textContent = half;
        document.getElementById('count-absent').textContent = absent;
    }

    function bindRow(row) {
        row.querySelectorAll('.js-mark').forEach(function (box) {
            box.addEventListener('change', function () {
                var statusInput = row.querySelector('.js-status');
                if (box.checked) {
                    row.querySelectorAll('.js-mark').forEach(function (other) {
                        if (other !== box) other.checked = false;
                    });
                    statusInput.value = box.getAttribute('data-status');
                } else {
                    statusInput.value = '';
                }
                refreshCounts();
            });
        });

        var empSelect = row.querySelector('select[name*="[employee_id]"]');
        if (empSelect) {
            empSelect.addEventListener('change', function () {
                var opt = empSelect.options[empSelect.selectedIndex];
                var des = row.querySelector('input[name*="[designation]"]');
                if (des && opt && opt.dataset.designation && !des.value) {
                    des.value = opt.dataset.designation;
                }
            });
        }
    }

    tbody.querySelectorAll('tr[data-row]').forEach(bindRow);

    document.getElementById('add-att-line')?.addEventListener('click', function () {
        var empty = document.getElementById('att-empty-row');
        if (empty) empty.remove();
        var html = tpl.innerHTML.replaceAll('__INDEX__', String(nextIndex++));
        var wrap = document.createElement('tbody');
        wrap.innerHTML = html.trim();
        var row = wrap.firstElementChild;
        tbody.appendChild(row);
        bindRow(row);
    });

    tbody.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-remove-line');
        if (!btn) return;
        var row = btn.closest('tr[data-row]');
        if (!row) return;
        var idInput = row.querySelector('input[name*="[id]"]');
        var flag = row.querySelector('.js-delete-flag');
        if (idInput && idInput.value) {
            if (flag) flag.value = '1';
            row.style.display = 'none';
        } else {
            row.remove();
        }
        refreshCounts();
    });
})();
</script>
@endpush
