<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AttendanceMarkingController extends Controller
{
    public function index(Request $request): View
    {
        $date = $request->input('date') ?: now()->toDateString();

        $employees = Employee::query()
            ->where('active', true)
            ->orderBy('name')
            ->get();

        $marks = EmployeeAttendance::query()
            ->whereDate('attendance_date', $date)
            ->get()
            ->keyBy('employee_id');

        return view('pharmacy.employees.attendance-marking', [
            'date' => $date,
            'employees' => $employees,
            'marks' => $marks,
            'statuses' => ['present', 'absent', 'half_day', 'leave'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'rows' => ['nullable', 'array'],
            'rows.*.employee_id' => ['required', 'integer', 'exists:employees,id'],
            'rows.*.status' => ['required', 'in:present,absent,half_day,leave'],
            'rows.*.check_in' => ['nullable', 'date_format:H:i'],
            'rows.*.check_out' => ['nullable', 'date_format:H:i'],
            'rows.*.notes' => ['nullable', 'string', 'max:500'],
        ]);

        $date = Carbon::parse($data['date'])->toDateString();

        foreach ($data['rows'] ?? [] as $row) {
            EmployeeAttendance::query()->updateOrCreate(
                [
                    'employee_id' => (int) $row['employee_id'],
                    'attendance_date' => $date,
                ],
                [
                    'status' => $row['status'],
                    'check_in' => $row['check_in'] ?: null,
                    'check_out' => $row['check_out'] ?: null,
                    'notes' => $row['notes'] ?? null,
                ]
            );
        }

        return redirect()
            ->route('attendance-marking.index', ['date' => $date])
            ->with('status', 'Attendance saved for '.$date.'.');
    }
}
