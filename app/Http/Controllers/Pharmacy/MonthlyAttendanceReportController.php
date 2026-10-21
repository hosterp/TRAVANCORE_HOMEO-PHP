<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class MonthlyAttendanceReportController extends Controller
{
    /**
     * Step 1 — Odoo wizard: Monthly Attendance Report.
     */
    public function index(Request $request): View
    {
        return view('pharmacy.employees.monthly-report-wizard', [
            'filters' => $this->filtersFromRequest($request),
            'employees' => Employee::query()
                ->where('active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'months' => $this->monthOptions(),
        ]);
    }

    /**
     * Step 2 — View report list from wizard.
     */
    public function view(Request $request): View|RedirectResponse
    {
        $filters = $this->validatedFilters($request);

        return view('pharmacy.employees.monthly-report', $this->reportData($filters) + [
            'printMode' => false,
        ]);
    }

    /**
     * Print-friendly Odoo-style report document.
     */
    public function print(Request $request): View|RedirectResponse
    {
        $filters = $this->validatedFilters($request);

        return view('pharmacy.employees.monthly-report-print', $this->reportData($filters));
    }

    /**
     * @return array{month: int, year: int, employee_id: ?int, approved_only: bool}
     */
    private function filtersFromRequest(Request $request): array
    {
        $month = (int) ($request->input('month') ?: now()->month);
        $year = (int) ($request->input('year') ?: now()->year);
        $employeeId = $request->input('employee_id');

        return [
            'month' => max(1, min(12, $month)),
            'year' => max(2000, min(2100, $year)),
            'employee_id' => $employeeId !== null && $employeeId !== '' ? (int) $employeeId : null,
            'approved_only' => $request->boolean('approved_only', true),
        ];
    }

    /**
     * @return array{month: int, year: int, employee_id: ?int, approved_only: bool}
     */
    private function validatedFilters(Request $request): array
    {
        $data = $request->validate([
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'approved_only' => ['nullable', 'boolean'],
        ]);

        return [
            'month' => (int) $data['month'],
            'year' => (int) $data['year'],
            'employee_id' => ! empty($data['employee_id']) ? (int) $data['employee_id'] : null,
            'approved_only' => $request->boolean('approved_only'),
        ];
    }

    /**
     * @param  array{month: int, year: int, employee_id: ?int, approved_only: bool}  $filters
     * @return array<string, mixed>
     */
    private function reportData(array $filters): array
    {
        $year = $filters['year'];
        $month = $filters['month'];
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();
        $daysInMonth = $end->day;

        $employeesQuery = Employee::query()
            ->where('active', true)
            ->orderBy('name');

        if ($filters['employee_id']) {
            $employeesQuery->whereKey($filters['employee_id']);
        }

        $employees = $employeesQuery->get();

        $attendanceQuery = EmployeeAttendance::query()
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()]);

        if ($filters['approved_only']) {
            $attendanceQuery->where('state', EmployeeAttendance::STATE_APPROVED);
        }

        if ($filters['employee_id']) {
            $attendanceQuery->where('employee_id', $filters['employee_id']);
        }

        $rows = $attendanceQuery->get()->groupBy('employee_id');

        $report = $employees->map(function (Employee $employee) use ($rows, $daysInMonth) {
            $marks = $rows->get($employee->id, collect());
            $byDay = [];
            foreach ($marks as $mark) {
                $day = (int) $mark->attendance_date->format('j');
                $byDay[$day] = $mark->status;
            }

            $present = collect($byDay)->filter(fn ($s) => $s === 'present')->count();
            $absent = collect($byDay)->filter(fn ($s) => $s === 'absent')->count();
            $half = collect($byDay)->filter(fn ($s) => $s === 'half_day')->count();
            $leave = collect($byDay)->filter(fn ($s) => $s === 'leave')->count();

            return [
                'employee' => $employee,
                'designation' => $employee->jobPositionDisplay(),
                'days' => $byDay,
                'present' => $present,
                'absent' => $absent,
                'half_day' => $half,
                'leave' => $leave,
                'marked' => collect($byDay)->filter()->count(),
                'days_in_month' => $daysInMonth,
            ];
        });

        return [
            'filters' => $filters,
            'year' => $year,
            'month' => $month,
            'daysInMonth' => $daysInMonth,
            'monthLabel' => $start->format('F Y'),
            'report' => $report,
            'approvedOnly' => $filters['approved_only'],
            'selectedEmployee' => $filters['employee_id']
                ? $employees->firstWhere('id', $filters['employee_id'])
                : null,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function monthOptions(): array
    {
        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[$m] = Carbon::create(null, $m, 1)->format('F');
        }

        return $months;
    }
}
