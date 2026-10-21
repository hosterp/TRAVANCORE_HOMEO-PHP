<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class MonthlyAttendanceReportController extends Controller
{
    public function index(Request $request): View
    {
        $year = (int) ($request->input('year') ?: now()->year);
        $month = (int) ($request->input('month') ?: now()->month);
        $month = max(1, min(12, $month));

        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();
        $daysInMonth = $end->day;

        $employees = Employee::query()
            ->where('active', true)
            ->orderBy('name')
            ->get();

        $rows = EmployeeAttendance::query()
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->groupBy('employee_id');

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
                'days' => $byDay,
                'present' => $present,
                'absent' => $absent,
                'half_day' => $half,
                'leave' => $leave,
                'marked' => count($byDay),
                'days_in_month' => $daysInMonth,
            ];
        });

        return view('pharmacy.employees.monthly-report', [
            'year' => $year,
            'month' => $month,
            'daysInMonth' => $daysInMonth,
            'monthLabel' => $start->format('F Y'),
            'report' => $report,
        ]);
    }
}
