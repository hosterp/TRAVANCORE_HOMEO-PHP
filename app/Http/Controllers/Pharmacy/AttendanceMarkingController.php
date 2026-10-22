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
        $data = $this->validatedRows($request);
        $date = Carbon::parse($data['date'])->toDateString();
        $action = (string) $request->input('_action', 'save');
        $approveId = (int) $request->input('_approve_id', 0);

        $approvedCount = 0;

        DB::transaction(function () use ($data, $date, $action, $approveId, &$approvedCount): void {
            $this->syncRows($data['rows'] ?? [], $date);

            if ($action === 'approve_all') {
                $approvedCount = EmployeeAttendance::query()
                    ->whereDate('attendance_date', $date)
                    ->where('state', EmployeeAttendance::STATE_PENDING)
                    ->update(['state' => EmployeeAttendance::STATE_APPROVED]);
            }

            if ($action === 'approve_line' && $approveId > 0) {
                $approvedCount = EmployeeAttendance::query()
                    ->whereKey($approveId)
                    ->whereDate('attendance_date', $date)
                    ->where('state', EmployeeAttendance::STATE_PENDING)
                    ->update(['state' => EmployeeAttendance::STATE_APPROVED]);
            }
        });

        $message = match ($action) {
            'approve_all' => $approvedCount > 0
                ? $approvedCount.' line(s) approved. Attendance marks saved.'
                : 'Attendance marks saved. All lines were already approved.',
            'approve_line' => $approvedCount > 0
                ? 'Line approved and attendance marks saved.'
                : 'Attendance marks saved. Line was already approved.',
            default => 'Attendance saved for '.$this->displayDate($date).'.',
        };

        return redirect()
            ->route('attendance-marking.index', ['date' => $date])
            ->with('status', $message);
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
        // Backward-compatible route: if rows are posted, save marks first.
        if ($request->has('rows')) {
            $request->merge(['_action' => 'approve_all']);

            return $this->store($request);
        }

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
            ->with('status', $updated > 0
                ? $updated.' line(s) approved.'
                : 'No pending lines to approve. Mark attendance and Save first, or use Approve All on the form.');
    }

    public function approveLine(Request $request, EmployeeAttendance $attendance): RedirectResponse
    {
        if ($request->has('rows')) {
            $request->merge([
                '_action' => 'approve_line',
                '_approve_id' => $attendance->id,
                'date' => $attendance->attendance_date->toDateString(),
            ]);

            return $this->store($request);
        }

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

    /**
     * @return array<string, mixed>
     */
    private function validatedRows(Request $request): array
    {
        return $request->validate([
            'date' => ['required', 'date'],
            'rows' => ['nullable', 'array'],
            'rows.*.id' => ['nullable', 'integer', 'exists:employee_attendances,id'],
            'rows.*.employee_id' => ['required', 'integer', 'exists:employees,id'],
            'rows.*.designation' => ['nullable', 'string', 'max:120'],
            'rows.*.status' => ['nullable', 'in:present,half_day,absent,'],
            'rows.*.notes' => ['nullable', 'string', 'max:500'],
            'rows.*._delete' => ['nullable', 'boolean'],
            '_action' => ['nullable', 'in:save,approve_all,approve_line'],
            '_approve_id' => ['nullable', 'integer'],
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function syncRows(array $rows, string $date): void
    {
        $keptEmployeeIds = [];

        foreach ($rows as $row) {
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
            if ($status === '') {
                $status = null;
            }

            $existing = EmployeeAttendance::query()
                ->where('employee_id', $employeeId)
                ->whereDate('attendance_date', $date)
                ->first();

            // Keep existing mark when the posted status is empty (e.g. approve without re-checking).
            if ($status === null && $existing?->status) {
                $status = $existing->status;
            }

            EmployeeAttendance::query()->updateOrCreate(
                [
                    'employee_id' => $employeeId,
                    'attendance_date' => $date,
                ],
                [
                    'designation' => $row['designation']
                        ?: ($employee?->jobPositionDisplay() ?: null),
                    'status' => $status,
                    'notes' => array_key_exists('notes', $row) ? ($row['notes'] ?: null) : $existing?->notes,
                    'state' => $existing?->state ?? EmployeeAttendance::STATE_PENDING,
                ]
            );
        }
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
