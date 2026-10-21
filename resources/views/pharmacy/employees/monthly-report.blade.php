@extends('layouts.pharmacy')

@section('title', 'Monthly Attendance Report')

@section('content')
<div class="list-page" style="max-width:none;width:100%;">
    <div class="list-page-header">
        <div>
            <h1 class="list-page-title">Monthly Attendance Report</h1>
            <p class="list-page-subtitle">{{ $monthLabel }}</p>
        </div>
    </div>

    <form method="get" class="list-panel form-panel" style="margin-bottom:0.85rem;display:flex;gap:0.75rem;align-items:end;flex-wrap:wrap;">
        <div class="form-row" style="margin:0;min-width:140px;">
            <label for="rep-month">Month</label>
            <select id="rep-month" name="month">
                @for ($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" @selected($month === $m)>{{ \Illuminate\Support\Carbon::create(null, $m, 1)->format('F') }}</option>
                @endfor
            </select>
        </div>
        <div class="form-row" style="margin:0;min-width:120px;">
            <label for="rep-year">Year</label>
            <input id="rep-year" type="number" name="year" value="{{ $year }}" min="2000" max="2100">
        </div>
        <button type="submit" class="btn-primary">Refresh</button>
    </form>

    <div class="list-panel">
        <div class="table-scroll">
            <table class="pro-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Department</th>
                        <th class="num">Present</th>
                        <th class="num">Absent</th>
                        <th class="num">Half Day</th>
                        <th class="num">Leave</th>
                        <th class="num">Marked / Days</th>
                        @for ($d = 1; $d <= min(15, $daysInMonth); $d++)
                            <th class="num">{{ $d }}</th>
                        @endfor
                    </tr>
                </thead>
                <tbody>
                @forelse ($report as $row)
                    <tr>
                        <td><strong>{{ $row['employee']->name }}</strong></td>
                        <td>{{ $row['employee']->department ?: '—' }}</td>
                        <td class="num">{{ $row['present'] }}</td>
                        <td class="num">{{ $row['absent'] }}</td>
                        <td class="num">{{ $row['half_day'] }}</td>
                        <td class="num">{{ $row['leave'] }}</td>
                        <td class="num">{{ $row['marked'] }} / {{ $row['days_in_month'] }}</td>
                        @for ($d = 1; $d <= min(15, $daysInMonth); $d++)
                            @php
                                $code = match ($row['days'][$d] ?? null) {
                                    'present' => 'P',
                                    'absent' => 'A',
                                    'half_day' => 'H',
                                    'leave' => 'L',
                                    default => '',
                                };
                            @endphp
                            <td class="num">{{ $code }}</td>
                        @endfor
                    </tr>
                @empty
                    <tr><td colspan="{{ 7 + min(15, $daysInMonth) }}" class="empty-row">No active employees.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div style="padding:0.65rem 1rem;color:#64748b;font-size:0.85rem;border-top:1px solid #e9ecef;">
            Legend: P = Present, A = Absent, H = Half Day, L = Leave (days 1–15 shown; totals cover full month)
        </div>
    </div>
</div>
@endsection
