@extends('layouts.pharmacy')

@section('title', 'Audit Log')

@push('styles')
<style>
    .audit-page { max-width: none !important; width: 100% !important; }
    .audit-filters {
        display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: flex-end;
        background: #fff; border: 1px solid #e2e8f0; border-radius: 12px;
        padding: 0.9rem 1rem; margin-bottom: 1rem;
    }
    .audit-filters label { display: flex; flex-direction: column; gap: 0.25rem; font-size: 0.78rem; font-weight: 600; color: #475569; }
    .audit-filters input, .audit-filters select {
        padding: 0.4rem 0.55rem; border: 1px solid #cbd5e1; border-radius: 8px;
        font-size: 0.85rem; background: #fff; min-width: 130px;
    }
    .audit-filters .audit-actions { display: flex; gap: 0.5rem; }
    .audit-btn {
        padding: 0.45rem 0.9rem; border-radius: 8px; border: 1px solid #0f766e;
        background: #0f766e; color: #fff; font-weight: 600; font-size: 0.82rem; cursor: pointer; text-decoration: none;
    }
    .audit-btn-ghost { background: #fff; color: #0f766e; }
    .audit-table-wrap { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: auto; }
    .audit-table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
    .audit-table th, .audit-table td { padding: 0.5rem 0.65rem; border-bottom: 1px solid #eef2f7; text-align: left; vertical-align: top; }
    .audit-table th { background: #f8fafc; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.03em; color: #64748b; position: sticky; top: 0; z-index: 1; }
    .audit-row { cursor: pointer; }
    .audit-row:hover { background: #f0fdfa; }
    .audit-detail-row td { background: #f8fafc; }
    .audit-detail { display: grid; gap: 0.85rem; }
    .audit-detail h4 { margin: 0 0 0.35rem; font-size: 0.78rem; text-transform: uppercase; color: #64748b; }
    .audit-meta { display: flex; flex-wrap: wrap; gap: 0.4rem 1.1rem; font-size: 0.78rem; color: #475569; }
    .audit-change { border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; padding: 0.6rem 0.7rem; }
    .audit-change-title { font-size: 0.8rem; font-weight: 700; color: #0f172a; margin-bottom: 0.4rem; }
    .audit-values { width: 100%; border-collapse: collapse; font-size: 0.78rem; }
    .audit-values th, .audit-values td { padding: 0.25rem 0.35rem; border-bottom: 1px solid #eef2f7; text-align: left; vertical-align: top; }
    .audit-values th { color: #64748b; font-weight: 600; width: 22%; }
    .audit-badge { display: inline-block; padding: 0.1rem 0.4rem; border-radius: 999px; font-size: 0.7rem; font-weight: 700; background: #e2e8f0; color: #334155; }
    .audit-badge-success { background: #dcfce7; color: #166534; }
    .audit-badge-failed { background: #fee2e2; color: #991b1b; }
    .audit-badge-pending { background: #fef3c7; color: #92400e; }
    .audit-badge-legacy { background: #f1f5f9; color: #64748b; font-weight: 600; }
    .audit-badge-api { background: #e0e7ff; color: #3730a3; font-weight: 600; }
    .audit-empty { padding: 1.5rem; text-align: center; color: #64748b; }
    .audit-muted { color: #64748b; font-size: 0.78rem; }
</style>
@endpush

@section('content')
@php
    $enhanced = ! empty($auditEnabled);
    $empty = $enhanced ? '-' : '—';
    $fmt = function (string $field, $value) use ($enhanced, $resolver) {
        if ($enhanced && $resolver) {
            return $resolver->formatFieldValue($field, $value);
        }
        return \App\Models\Audit::formatValue($value);
    };
@endphp
<div class="audit-page">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.75rem;margin-bottom:0.9rem;">
        <div>
            <h1 style="margin:0;font-size:1.35rem;font-weight:800;color:#0f172a;">Audit Log</h1>
            <p style="margin:0.2rem 0 0;font-size:0.82rem;color:#64748b;">Read-only history. One row per user action. Times show in Asia/Kolkata (IST).</p>
        </div>
    </div>

    <form method="get" action="{{ route('audit-logs.index') }}" class="audit-filters" id="audit-filter-form">
        <label>From
            <input type="date" name="from" value="{{ $filters['from'] }}">
        </label>
        <label>To
            <input type="date" name="to" value="{{ $filters['to'] }}">
        </label>
        <label>User
            <select name="user_id">
                <option value="">All users</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected((string) $filters['user_id'] === (string) $u->id)>{{ $u->name }} ({{ $u->email }})</option>
                @endforeach
            </select>
        </label>
        <label>Module
            <select name="module">
                <option value="">All modules</option>
                @foreach($modules as $value => $label)
                    <option value="{{ $value }}" @selected($filters['module'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Action
            <select name="action">
                <option value="">All actions</option>
                @foreach($actions as $value => $label)
                    <option value="{{ $value }}" @selected($filters['action'] === (string) $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Result
            <select name="result">
                <option value="">All results</option>
                <option value="success" @selected($filters['result'] === 'success')>Success</option>
                <option value="failed" @selected($filters['result'] === 'failed')>Failed</option>
                <option value="pending" @selected($filters['result'] === 'pending')>Pending</option>
            </select>
        </label>
        <label>Invoice number
            <input type="text" name="invoice_number" value="{{ $filters['invoice_number'] }}" placeholder="e.g. R0001">
        </label>
        <div class="audit-actions">
            <button type="submit" class="audit-btn">Filter</button>
            <a href="{{ route('audit-logs.index') }}" class="audit-btn audit-btn-ghost">Today</a>
        </div>
    </form>

    <div class="audit-table-wrap">
        <table class="audit-table">
            <thead>
                <tr>
                    <th>Date / Time (IST)</th>
                    <th>User</th>
                    <th>Module</th>
                    <th>Action</th>
                    <th>Invoice No</th>
                    <th>Result</th>
                    <th>Page</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $row)
                    <tr class="audit-row" data-audit-target="audit-detail-{{ $row->detail_key }}" tabindex="0" role="button" aria-expanded="false">
                        <td>{{ $row->created_at_ist ? $row->created_at_ist->format($enhanced ? 'd-m-Y H:i:s' : 'd/m/Y H:i:s') : $empty }}</td>
                        <td>
                            {{ $enhanced ? ($row->display_user_label ?? 'System') : ($row->user_name ?: ($row->user_email ?: $empty)) }}
                            @if($row->source === 'api')<span class="audit-badge audit-badge-api">API</span>@endif
                        </td>
                        <td>{{ $row->display_module_label }}</td>
                        <td>
                            {{ $row->display_action_label }}
                            @if($enhanced && ! empty($row->input_type))<span class="audit-badge audit-badge-legacy">{{ $row->input_type }}@if(! empty($row->shortcut_key)) · {{ $row->shortcut_key }}@endif</span>@endif
                            @if(! $row->is_action)<span class="audit-badge audit-badge-legacy">Legacy</span>@endif
                        </td>
                        <td>{{ $row->invoice_number ?: $empty }}</td>
                        <td>
                            @if($row->is_action)
                                <span class="audit-badge audit-badge-{{ $row->result === 'success' ? 'success' : ($row->result === 'failed' ? 'failed' : 'pending') }}">{{ $row->display_result_label }}</span>
                            @else
                                {{ $empty }}
                            @endif
                        </td>
                        <td title="{{ $row->page ?: '' }}">{{ $row->page ? \Illuminate\Support\Str::limit($row->page, 40) : $empty }}</td>
                        <td>{{ $row->ip_address ?: $empty }}</td>
                    </tr>
                    <tr class="audit-detail-row" id="audit-detail-{{ $row->detail_key }}" hidden>
                        <td colspan="8">
                            <div class="audit-detail">
                                <div class="audit-meta">
                                    <span><strong>Event:</strong> {{ $row->action_key }}</span>
                                    @if($row->is_action)
                                        <span><strong>Page:</strong> {{ $row->page ?: $empty }}</span>
                                        <span><strong>Button:</strong> {{ $row->button ?: $empty }}</span>
                                        @if($enhanced)
                                            <span><strong>Input:</strong> {{ $row->input_type ?: $empty }}</span>
                                            <span><strong>Key:</strong> {{ $row->shortcut_key ?: $empty }}</span>
                                        @endif
                                        <span><strong>Result:</strong> {{ $row->display_result_label }}</span>
                                        @if($row->error_message)<span><strong>Error:</strong> {{ $row->error_message }}</span>@endif
                                        <span><strong>Route:</strong> {{ $row->route_name ?: $empty }}</span>
                                        <span><strong>Method:</strong> {{ $row->method ?: $empty }}</span>
                                    @endif
                                    @if($enhanced && $row->is_action && (in_array($row->action_key, ['back', 'discard'], true) || ! empty($row->stock_restored)))
                                        <span><strong>Stock restored:</strong> {{ ! empty($row->stock_restored) ? 'Yes' : 'No' }}</span>
                                    @endif
                                    <span><strong>Record:</strong>
                                        @if($enhanced)
                                            {{ $row->display_record_label ?: $empty }}
                                        @elseif($row->auditable_type)
                                            {{ class_basename($row->auditable_type) }} #{{ $row->auditable_id ?? $empty }}
                                        @else
                                            {{ $empty }}
                                        @endif
                                    </span>
                                    <span><strong>User:</strong> {{ $enhanced ? ($row->display_user_label ?? 'System') : ($row->user_name ?: $empty) }} {{ $row->user_email ? '('.$row->user_email.')' : '' }}</span>
                                    <span><strong>IP:</strong> {{ $row->ip_address ?: $empty }}</span>
                                    <span><strong>URL:</strong> {{ $row->url ?: $empty }}</span>
                                    <span><strong>Browser:</strong> {{ $row->user_agent ?: $empty }}</span>
                                </div>

                                @if($enhanced && ! empty($row->status_changes))
                                    <div class="audit-change">
                                        <div class="audit-change-title">Status changes</div>
                                        <div class="audit-muted">
                                            @foreach($row->status_changes as $change)
                                                {{ $change['label'] }}: {{ $change['old'] }} &rarr; {{ $change['new'] }} &mdash; {{ $change['user'] }}@if(! $loop->last)<br>@endif
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if($row->is_action)
                                    @forelse($row->children as $child)
                                        @php
                                            $old = is_array($child->old_values) ? $child->old_values : (is_string($child->old_values) ? (json_decode($child->old_values, true) ?: []) : []);
                                            $new = is_array($child->new_values) ? $child->new_values : (is_string($child->new_values) ? (json_decode($child->new_values, true) ?: []) : []);
                                            $fields = array_values(array_unique(array_merge(array_keys($old), array_keys($new))));
                                        @endphp
                                        <div class="audit-change">
                                            <div class="audit-change-title">
                                                @if($enhanced)
                                                    {{ $child->display_child_label ?? $child->action_label }}
                                                @else
                                                    {{ $row->action_key === 'discard' ? 'Discarded record' : $child->action_label }}
                                                @endif
                                                — {{ $child->module_label }}
                                                @if($child->invoice_number) — {{ $child->invoice_number }} @endif
                                                @if($child->auditable_type)
                                                    — @if($enhanced){{ $child->display_record_label ?? $empty }}@else{{ class_basename($child->auditable_type) }} #{{ $child->auditable_id }}@endif
                                                @endif
                                            </div>
                                            @if($fields !== [])
                                                <table class="audit-values">
                                                    <thead>
                                                        <tr>
                                                            <th>Field</th>
                                                            <th>Old value</th>
                                                            <th>New value</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($fields as $field)
                                                            <tr>
                                                                <td>{{ \App\Models\Audit::fieldLabel((string) $field) }}</td>
                                                                <td>{{ $fmt((string) $field, $old[$field] ?? null) }}</td>
                                                                <td>{{ $fmt((string) $field, $new[$field] ?? null) }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            @else
                                                <div class="audit-muted">No field values stored.</div>
                                            @endif
                                        </div>
                                    @empty
                                        <div class="audit-muted">No model or stock changes were recorded for this action.</div>
                                    @endforelse
                                @else
                                    @php
                                        $old = $row->old_values_array;
                                        $new = $row->new_values_array;
                                        $fields = array_values(array_unique(array_merge(array_keys($old), array_keys($new))));
                                    @endphp
                                    @if($fields !== [])
                                        <div class="audit-change">
                                            <div class="audit-change-title">Legacy record change</div>
                                            <table class="audit-values">
                                                <thead>
                                                    <tr>
                                                        <th>Field</th>
                                                        <th>Old value</th>
                                                        <th>New value</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($fields as $field)
                                                        <tr>
                                                            <td>{{ \App\Models\Audit::fieldLabel((string) $field) }}</td>
                                                            <td>{{ $fmt((string) $field, $old[$field] ?? null) }}</td>
                                                            <td>{{ $fmt((string) $field, $new[$field] ?? null) }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <div class="audit-muted">No old or new values stored.</div>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="audit-empty">No audit entries for these filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:0.9rem;">
        {{ $logs->links() }}
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    function toggle(row) {
        var id = row.getAttribute('data-audit-target');
        var detail = id ? document.getElementById(id) : null;
        if (!detail) {
            return;
        }
        var open = !detail.hidden;
        detail.hidden = open;
        row.setAttribute('aria-expanded', open ? 'false' : 'true');
    }
    document.querySelectorAll('tr.audit-row').forEach(function (row) {
        row.addEventListener('click', function () { toggle(row); });
        row.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                toggle(row);
            }
        });
    });
})();
</script>
@endpush
