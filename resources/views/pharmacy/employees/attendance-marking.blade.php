@extends('layouts.pharmacy')

@section('title', 'Attendance Marking')

@section('content')
<div class="list-page">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Attendance Marking</h1>
            <p class="list-page-subtitle">Mark daily attendance for active employees</p>
        </div>
    </div>

    @if (session('status'))
        <div class="flash flash-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash flash-error"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="get" class="list-panel form-panel" style="margin-bottom:0.85rem;display:flex;gap:0.75rem;align-items:end;flex-wrap:wrap;">
        <div class="form-row" style="margin:0;min-width:200px;">
            <label for="att-date">Date</label>
            <input id="att-date" type="date" name="date" value="{{ $date }}">
        </div>
        <button type="submit" class="btn-primary">Load</button>
    </form>

    <form method="post" action="{{ route('attendance-marking.store') }}">
        @csrf
        <input type="hidden" name="date" value="{{ $date }}">
        <div class="list-panel">
            <div class="table-scroll">
                <table class="pro-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($employees as $i => $employee)
                        @php $mark = $marks->get($employee->id); @endphp
                        <tr>
                            <td>
                                <input type="hidden" name="rows[{{ $i }}][employee_id]" value="{{ $employee->id }}">
                                <strong>{{ $employee->name }}</strong>
                            </td>
                            <td>{{ $employee->department ?: '—' }}</td>
                            <td>
                                <select name="rows[{{ $i }}][status]">
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status }}" @selected(old("rows.$i.status", $mark?->status ?? 'present') === $status)>{{ str_replace('_', ' ', ucfirst($status)) }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="time" name="rows[{{ $i }}][check_in]" value="{{ old("rows.$i.check_in", $mark?->check_in ? substr((string) $mark->check_in, 0, 5) : '09:00') }}">
                            </td>
                            <td>
                                <input type="time" name="rows[{{ $i }}][check_out]" value="{{ old("rows.$i.check_out", $mark?->check_out ? substr((string) $mark->check_out, 0, 5) : '18:00') }}">
                            </td>
                            <td>
                                <input type="text" name="rows[{{ $i }}][notes]" value="{{ old("rows.$i.notes", $mark?->notes) }}" placeholder="Optional">
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-row">No active employees. Add employees first.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($employees->isNotEmpty())
                <div style="padding:0.85rem 1rem;border-top:1px solid #e9ecef;">
                    <button type="submit" class="btn-primary">Save Attendance</button>
                </div>
            @endif
        </div>
    </form>
</div>
@endsection
