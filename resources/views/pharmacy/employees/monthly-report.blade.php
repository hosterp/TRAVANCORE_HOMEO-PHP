@extends('layouts.pharmacy')

@section('title', 'Monthly Attendance Report — '.$monthLabel)

@push('styles')
<style>
    .mar-result { padding: 0.75rem 1rem 1.5rem; }
    .mar-result-cp {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        flex-wrap: wrap;
        margin-bottom: 0.85rem;
    }
    .mar-result-title { font-size: 1.15rem; font-weight: 700; color: #212529; }
    .mar-result-meta { color: #64748b; font-size: 0.9rem; }
    .mar-result-actions { margin-left: auto; display: flex; gap: 0.5rem; flex-wrap: wrap; }
    .mar-result-panel {
        background: #fff;
        border: 1px solid #d0d5d9;
        border-radius: 2px;
        overflow: hidden;
    }
    .mar-result-table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
    .mar-result-table th, .mar-result-table td {
        border: 1px solid #ced4da;
        padding: 0.35rem 0.3rem;
        text-align: center;
    }
    .mar-result-table th {
        font-size: 0.72rem;
        font-weight: 700;
        color: #495057;
        background: #f8f9fa;
        white-space: nowrap;
    }
    .mar-result-table .col-name,
    .mar-result-table .col-desig { text-align: left; }
    .mar-legend { padding: 0.65rem 1rem; color: #64748b; font-size: 0.85rem; border-top: 1px solid #e9ecef; }
</style>
@endpush

@section('content')
@php
    $query = array_filter([
        'month' => $month,
        'year' => $year,
        'employee_id' => $filters['employee_id'] ?? null,
        'approved_only' => ($filters['approved_only'] ?? false) ? '1' : '0',
    ], fn ($v) => $v !== null && $v !== '');
    $hasMarkings = collect($report)->contains(fn ($row) => ($row['marked'] ?? 0) > 0);
@endphp
<div class="mar-result">
    <div class="mar-result-cp">
        <span class="mar-result-title">Monthly Attendance Report</span>
        <span class="mar-result-meta">
            {{ $monthLabel }}
            @if ($selectedEmployee) · {{ $selectedEmployee->name }} @endif
            @if ($approvedOnly) · Approved only @endif
        </span>
        <div class="mar-result-actions">
            <a class="btn-ghost" href="{{ route('monthly-attendance-report.index', $query) }}">Back</a>
            <a class="btn-primary" href="{{ route('monthly-attendance-report.print', $query) }}" target="_blank">Print</a>
        </div>
    </div>

    <div class="mar-result-panel">
        <div class="table-scroll">
            <table class="mar-result-table">
                <thead>
                    <tr>
                        <th class="col-name">Employee</th>
                        <th class="col-desig">Designation</th>
                        @for ($d = 1; $d <= $daysInMonth; $d++)
                            <th>{{ $d }}</th>
                        @endfor
                        <th>FP</th>
                        <th>HP</th>
                        <th>AB</th>
                        <th>Days</th>
                    </tr>
                </thead>
                <tbody>
                @if (! $hasMarkings)
                    <tr>
                        <td colspan="{{ 6 + $daysInMonth }}" style="text-align:center;color:#64748b;padding:1.25rem;">
                            No attendance markings found for this month.
                        </td>
                    </tr>
                @else
                    @foreach ($report as $row)
                        <tr>
                            <td class="col-name"><strong>{{ $row['employee']->name }}</strong></td>
                            <td class="col-desig">{{ $row['designation'] ?: '—' }}</td>
                            @for ($d = 1; $d <= $daysInMonth; $d++)
                                @php
                                    $code = match ($row['days'][$d] ?? null) {
                                        'present' => 'P',
                                        'half_day' => 'H',
                                        'absent' => 'A',
                                        default => '',
                                    };
                                @endphp
                                <td>{{ $code }}</td>
                            @endfor
                            <td>{{ $row['present'] }}</td>
                            <td>{{ $row['half_day'] }}</td>
                            <td>{{ $row['absent'] }}</td>
                            <td>{{ $row['present'] + $row['half_day'] + $row['absent'] }}</td>
                        </tr>
                    @endforeach
                @endif
                </tbody>
            </table>
        </div>
        <div class="mar-legend">P = Full Present | H = Half Present | A = Absent</div>
    </div>
</div>
@endsection
