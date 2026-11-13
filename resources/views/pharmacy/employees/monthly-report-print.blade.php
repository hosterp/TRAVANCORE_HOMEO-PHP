<!DOCTYPE html>
<html lang="en">
<head>
    @include('pharmacy.partials.print-odoo-font')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Monthly Attendance Report — {{ $monthLabel }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 1.5rem 1.25rem 2rem;
            background: #fff;
            color: #111;
            font-family: Arial, "Liberation Sans", "Nimbus Sans", "DejaVu Sans", Helvetica, sans-serif;
            font-weight: 400;
            font-size: 12px;
        }
        .mar-print {
            max-width: 100%;
            margin: 0 auto;
        }
        .mar-print-title {
            margin: 0 0 0.35rem;
            text-align: center;
            font-size: 1.55rem;
            font-weight: 700;
            color: #111;
        }
        .mar-print-sub {
            margin: 0 0 1.1rem;
            text-align: center;
            font-size: 0.95rem;
            color: #333;
        }
        .mar-print-legend {
            margin: 0 0 0.55rem;
            font-size: 0.82rem;
            color: #222;
        }
        .mar-print-toolbar {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
            margin-bottom: 0.75rem;
        }
        .mar-print-toolbar a,
        .mar-print-toolbar button {
            appearance: none;
            border: 1px solid #ced4da;
            background: #f8f9fa;
            color: #212529;
            padding: 0.35rem 0.75rem;
            border-radius: 2px;
            font: inherit;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .mar-print-toolbar .is-primary {
            background: #2185d0;
            border-color: #1678c2;
            color: #fff;
        }
        .mar-print-table-wrap {
            width: 100%;
            overflow-x: auto;
        }
        .mar-print-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 11px;
        }
        .mar-print-table th,
        .mar-print-table td {
            border: 1px solid #111;
            padding: 0.28rem 0.2rem;
            vertical-align: middle;
        }
        .mar-print-table th {
            background: #fff;
            font-weight: 700;
            text-align: center;
            white-space: nowrap;
        }
        .mar-print-table th.col-name,
        .mar-print-table td.col-name {
            text-align: left;
            width: 140px;
            padding-left: 0.4rem;
        }
        .mar-print-table th.col-desig,
        .mar-print-table td.col-desig {
            text-align: left;
            width: 120px;
            padding-left: 0.35rem;
        }
        .mar-print-table .day {
            width: 22px;
            text-align: center;
            font-weight: 600;
        }
        .mar-print-table .sum {
            width: 36px;
            text-align: center;
            font-weight: 700;
        }
        .mar-print-empty {
            text-align: center;
            padding: 1.75rem 0.75rem !important;
            font-size: 0.92rem;
            color: #333;
        }
        @media print {
            body { padding: 0.4rem; }
            .mar-print-toolbar { display: none !important; }
            .mar-print-table { font-size: 9px; }
            .mar-print-table .day { width: 16px; }
            .mar-print-title { font-size: 1.25rem; }
        }
        @page {
            size: landscape;
            margin: 0.6cm;
        }
    </style>
</head>
<body>
@php
    $hasMarkings = collect($report)->contains(fn ($row) => ($row['marked'] ?? 0) > 0);
    $colspan = 2 + $daysInMonth + 4;
    $subtitleParts = [$monthLabel];
    if (! empty($selectedEmployee)) {
        $subtitleParts[] = $selectedEmployee->name;
    }
    if (! empty($approvedOnly)) {
        $subtitleParts[] = 'Approved only';
    }
@endphp
<div class="mar-print">
    <div class="mar-print-toolbar">
        <a href="{{ route('monthly-attendance-report.index', array_filter([
            'month' => $month,
            'year' => $year,
            'employee_id' => $filters['employee_id'] ?? null,
            'approved_only' => ($filters['approved_only'] ?? false) ? '1' : '0',
        ], fn ($v) => $v !== null && $v !== '')) }}">Back</a>
        <button type="button" class="is-primary" onclick="window.print()">Print</button>
    </div>

    <h1 class="mar-print-title">Monthly Attendance Report</h1>
    <p class="mar-print-sub">{{ implode(' | ', $subtitleParts) }}</p>
    <p class="mar-print-legend">P = Full Present | H = Half Present | A = Absent</p>

    <div class="mar-print-table-wrap">
        <table class="mar-print-table">
            <thead>
                <tr>
                    <th class="col-name">Employee</th>
                    <th class="col-desig">Designation</th>
                    @for ($d = 1; $d <= $daysInMonth; $d++)
                        <th class="day">{{ $d }}</th>
                    @endfor
                    <th class="sum">FP</th>
                    <th class="sum">HP</th>
                    <th class="sum">AB</th>
                    <th class="sum">Days</th>
                </tr>
            </thead>
            <tbody>
            @if (! $hasMarkings)
                <tr>
                    <td class="mar-print-empty" colspan="{{ $colspan }}">No attendance markings found for this month.</td>
                </tr>
            @else
                @foreach ($report as $row)
                    <tr>
                        <td class="col-name">{{ $row['employee']->name }}</td>
                        <td class="col-desig">{{ $row['designation'] ?: '' }}</td>
                        @for ($d = 1; $d <= $daysInMonth; $d++)
                            @php
                                $code = match ($row['days'][$d] ?? null) {
                                    'present' => 'P',
                                    'half_day' => 'H',
                                    'absent' => 'A',
                                    default => '',
                                };
                            @endphp
                            <td class="day">{{ $code }}</td>
                        @endfor
                        <td class="sum">{{ $row['present'] }}</td>
                        <td class="sum">{{ $row['half_day'] }}</td>
                        <td class="sum">{{ $row['absent'] }}</td>
                        <td class="sum">{{ $row['present'] + $row['half_day'] + $row['absent'] }}</td>
                    </tr>
                @endforeach
            @endif
            </tbody>
        </table>
    </div>
</div>
<script>
window.addEventListener('load', function () {
    if (new URLSearchParams(window.location.search).get('autoprint') === '1') {
        window.print();
    }
});
</script>
</body>
</html>
