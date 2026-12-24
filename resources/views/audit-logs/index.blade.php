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
    .audit-detail { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    .audit-detail h4 { margin: 0 0 0.35rem; font-size: 0.78rem; text-transform: uppercase; color: #64748b; }
    .audit-detail pre { margin: 0; padding: 0.6rem; background: #0f172a; color: #e2e8f0; border-radius: 8px; font-size: 0.78rem; overflow: auto; max-height: 320px; white-space: pre-wrap; word-break: break-word; }
    .audit-empty { padding: 1.5rem; text-align: center; color: #64748b; }
    @media (max-width: 760px) { .audit-detail { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
<div class="audit-page">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.75rem;margin-bottom:0.9rem;">
        <div>
            <h1 style="margin:0;font-size:1.35rem;font-weight:800;color:#0f172a;">Audit Log</h1>
            <p style="margin:0.2rem 0 0;font-size:0.82rem;color:#64748b;">Read-only history. Times show in Asia/Kolkata (IST).</p>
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
                @foreach($actions as $action)
                    <option value="{{ $action }}" @selected($filters['action'] === $action)>{{ ucwords(str_replace('_', ' ', $action)) }}</option>
                @endforeach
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
                    <th>Record</th>
                    <th>Invoice No</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse($audits as $audit)
                    <tr class="audit-row" data-audit-target="audit-detail-{{ $audit->id }}" tabindex="0" role="button" aria-expanded="false">
                        <td>{{ $audit->created_at?->copy()->timezone($kolkata)->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $audit->user_name ?: ($audit->user_email ?: '—') }}</td>
                        <td>{{ $audit->module_label }}</td>
                        <td>{{ $audit->action_label }}</td>
                        <td>#{{ $audit->auditable_id ?? '—' }}</td>
                        <td>{{ $audit->invoice_number ?: '—' }}</td>
                        <td>{{ $audit->ip_address ?: '—' }}</td>
                    </tr>
                    <tr class="audit-detail-row" id="audit-detail-{{ $audit->id }}" hidden>
                        <td colspan="7">
                            <div class="audit-detail">
                                <div>
                                    <h4>Old values</h4>
                                    <pre>{{ json_encode($audit->old_values ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                </div>
                                <div>
                                    <h4>New values</h4>
                                    <pre>{{ json_encode($audit->new_values ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                </div>
                            </div>
                            <div style="margin-top:0.5rem;font-size:0.76rem;color:#475569;display:flex;flex-wrap:wrap;gap:1rem;">
                                <span><strong>Event:</strong> {{ $audit->event }}</span>
                                <span><strong>Record type:</strong> {{ $audit->auditable_type ? class_basename($audit->auditable_type) : '—' }}</span>
                                <span><strong>User:</strong> {{ $audit->user_name ?: '—' }} {{ $audit->user_email ? '('.$audit->user_email.')' : '' }}</span>
                                <span><strong>URL:</strong> {{ $audit->url ?: '—' }}</span>
                                <span><strong>Browser:</strong> {{ $audit->user_agent ?: '—' }}</span>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="audit-empty">No audit entries for these filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:0.9rem;">
        {{ $audits->links() }}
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
