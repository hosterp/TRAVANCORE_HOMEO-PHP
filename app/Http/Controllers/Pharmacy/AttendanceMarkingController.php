<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceMarkingController extends Controller
{
    public function index(Request $request): View
    {
        $date = $this->resolveDate($request->input('date'));
        $reference = 'Attendance Marking - '.$this->displayDate($date);

        $lines = EmployeeAttendance::query()
            ->with('employee')
            ->whereDate('attendance_date', $date)
            ->orderBy('id')
            ->get();

        $employees = Employee::query()
            ->where('active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'job_position', 'job_title']);

        $counts = [
            'present' => $lines->where('status', EmployeeAttendance::STATUS_PRESENT)->count(),
            'half_day' => $lines->where('status', EmployeeAttendance::STATUS_HALF_DAY)->count(),
            'absent' => $lines->where('status', EmployeeAttendance::STATUS_ABSENT)->count(),
        ];

        $sheetState = $lines->isNotEmpty() && $lines->every(fn (EmployeeAttendance $line) => $line->isApproved())
            ? EmployeeAttendance::STATE_APPROVED
            : EmployeeAttendance::STATE_PENDING;

        return view('pharmacy.employees.attendance-marking', [
            'date' => $date,
            'displayDate' => $this->displayDate($date),
            'reference' => $reference,
            'lines' => $lines,
            'employees' => $employees,
            'counts' => $counts,
            'sheetState' => $sheetState,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'rows' => ['nullable', 'array'],
            'rows.*.id' => ['nullable', 'integer', 'exists:employee_attendances,id'],
            'rows.*.employee_id' => ['required', 'integer', 'exists:employees,id'],
            'rows.*.designation' => ['nullable', 'string', 'max:120'],
            'rows.*.status' => ['nullable', 'in:present,half_day,absent,'],
            'rows.*.notes' => ['nullable', 'string', 'max:500'],
            'rows.*._delete' => ['nullable', 'boolean'],
        ]);

        $date = Carbon::parse($data['date'])->toDateString();

        DB::transaction(function () use ($data, $date): void {
            $keptEmployeeIds = [];

            foreach ($data['rows'] ?? [] as $row) {
                if (filter_var($row['_delete'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                    if (! empty($row['id'])) {
                        EmployeeAttendance::query()
                            ->whereKey((int) $row['id'])
                            ->whereDate('attendance_date', $date)
                            ->delete();
                    }

                    continue;
                }

                $employeeId = (int) $row['employee_id'];
                if (in_array($employeeId, $keptEmployeeIds, true)) {
                    continue;
                }
                $keptEmployeeIds[] = $employeeId;

                $employee = Employee::query()->find($employeeId);
                $status = $row['status'] ?? null;
                if ($status === '' || $status === null) {
                    $status = null;
                }

                $existing = EmployeeAttendance::query()
                    ->where('employee_id', $employeeId)
                    ->whereDate('attendance_date', $date)
                    ->first();

                EmployeeAttendance::query()->updateOrCreate(
                    [
                        'employee_id' => $employeeId,
                        'attendance_date' => $date,
                    ],
                    [
                        'designation' => $row['designation']
                            ?: ($employee?->jobPositionDisplay() ?: null),
                        'status' => $status,
                        'notes' => $row['notes'] ?? null,
                        'state' => $existing?->state ?? EmployeeAttendance::STATE_PENDING,
                    ]
                );
            }
        });

        return redirect()
            ->route('attendance-marking.index', ['date' => $date])
            ->with('status', 'Attendance saved for '.$this->displayDate($date).'.');
    }

    public function loadEmployees(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
        ]);
        $date = Carbon::parse($data['date'])->toDateString();

        $employees = Employee::query()
            ->where('active', true)
            ->orderBy('name')
            ->get();

        DB::transaction(function () use ($employees, $date): void {
            foreach ($employees as $employee) {
                EmployeeAttendance::query()->firstOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'attendance_date' => $date,
                    ],
                    [
                        'designation' => $employee->jobPositionDisplay() ?: null,
                        'status' => null,
                        'state' => EmployeeAttendance::STATE_PENDING,
                    ]
                );
            }
        });

        return redirect()
            ->route('attendance-marking.index', ['date' => $date])
            ->with('status', 'Employees loaded for '.$this->displayDate($date).'.');
    }

    public function approveAll(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
        ]);
        $date = Carbon::parse($data['date'])->toDateString();

        $updated = EmployeeAttendance::query()
            ->whereDate('attendance_date', $date)
            ->where('state', EmployeeAttendance::STATE_PENDING)
            ->update(['state' => EmployeeAttendance::STATE_APPROVED]);

        return redirect()
            ->route('attendance-marking.index', ['date' => $date])
            ->with('status', $updated.' line(s) approved.');
    }

    public function approveLine(EmployeeAttendance $attendance): RedirectResponse
    {
        $attendance->update(['state' => EmployeeAttendance::STATE_APPROVED]);

        return redirect()
            ->route('attendance-marking.index', [
                'date' => $attendance->attendance_date->toDateString(),
            ])
            ->with('status', 'Line approved for '.$attendance->employee?->name.'.');
    }

    public function destroyLine(EmployeeAttendance $attendance): RedirectResponse
    {
        $date = $attendance->attendance_date->toDateString();
        $attendance->delete();

        return redirect()
            ->route('attendance-marking.index', ['date' => $date])
            ->with('status', 'Line removed.');
    }

    private function resolveDate(?string $date): string
    {
        try {
            return $date ? Carbon::parse($date)->toDateString() : now()->toDateString();
        } catch (\Throwable) {
            return now()->toDateString();
        }
    }

    private function displayDate(string $date): string
    {
        return Carbon::parse($date)->format('d/m/Y');
    }
}
