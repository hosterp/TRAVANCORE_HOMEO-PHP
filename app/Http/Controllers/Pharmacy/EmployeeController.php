<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));
        $department = trim((string) $request->input('department', ''));

        $departments = Employee::query()
            ->whereNotNull('department')
            ->where('department', '!=', '')
            ->selectRaw('department, count(*) as total')
            ->groupBy('department')
            ->orderBy('department')
            ->get();

        $employees = Employee::query()
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.$q.'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('work_email', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('work_mobile', 'like', $like)
                        ->orWhere('work_phone', 'like', $like);
                });
            })
            ->when($department !== '', fn ($query) => $query->where('department', $department))
            ->where('active', true)
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();

        return view('pharmacy.employees.index', [
            'employees' => $employees,
            'departments' => $departments,
            'q' => $q,
            'department' => $department,
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.employees.form', $this->formData(new Employee([
            'active' => true,
            'department' => 'Administration',
            'employee_type' => 'Employee',
            'company_name' => 'ATHURASRAMAM HOMOEO MEDICALS',
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $employee = DB::transaction(function () use ($request) {
            $employee = Employee::query()->create($this->validatedAttributes($request));
            $this->syncExperiences($employee, $request->input('experiences', []));
            $this->syncSkills($employee, $request->input('skills', []));

            return $employee;
        });

        return redirect()
            ->route('employees.edit', $employee)
            ->with('status', 'Employee '.$employee->name.' created.');
    }

    public function edit(Employee $employee): View
    {
        $employee->load(['experiences', 'skills', 'manager', 'coach']);

        return view('pharmacy.employees.form', $this->formData($employee));
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        DB::transaction(function () use ($request, $employee): void {
            $employee->update($this->validatedAttributes($request, $employee));
            $this->syncExperiences($employee, $request->input('experiences', []));
            $this->syncSkills($employee, $request->input('skills', []));
        });

        return redirect()
            ->route('employees.edit', $employee)
            ->with('status', 'Employee updated.');
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->delete();

        return redirect()
            ->route('employees.index')
            ->with('status', 'Employee deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Employee $employee): array
    {
        $managers = Employee::query()
            ->when($employee->exists, fn ($q) => $q->where('id', '!=', $employee->id))
            ->orderBy('name')
            ->get(['id', 'name']);

        $experiences = old('experiences');
        if ($experiences === null) {
            $experiences = $employee->relationLoaded('experiences') || $employee->exists
                ? $employee->experiences()->get()->map(fn ($row) => [
                    'date_start' => optional($row->date_start)->format('Y-m-d'),
                    'date_end' => optional($row->date_end)->format('Y-m-d'),
                    'description' => $row->description,
                ])->all()
                : [];
        }

        $skills = old('skills');
        if ($skills === null) {
            $skills = $employee->relationLoaded('skills') || $employee->exists
                ? $employee->skills()->get()->map(fn ($row) => [
                    'name' => $row->name,
                    'level' => $row->level,
                ])->all()
                : [];
        }

        return [
            'employee' => $employee,
            'managers' => $managers,
            'experiences' => $experiences,
            'skills' => $skills,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedAttributes(Request $request, ?Employee $employee = null): array
    {
        $managerRule = Rule::exists('employees', 'id');
        if ($employee?->exists) {
            $managerRule = $managerRule->whereNot('id', $employee->id);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'work_mobile' => ['nullable', 'string', 'max:40'],
            'work_phone' => ['nullable', 'string', 'max:40'],
            'work_email' => ['nullable', 'email', 'max:255'],
            'department' => ['nullable', 'string', 'max:120'],
            'job_position' => ['nullable', 'string', 'max:120'],
            'tags' => ['nullable', 'string', 'max:255'],
            'manager_id' => ['nullable', 'integer', $managerRule],
            'coach_id' => ['nullable', 'integer', $managerRule],
            'work_address' => ['nullable', 'string', 'max:255'],
            'work_location' => ['nullable', 'string', 'max:120'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'timezone' => ['nullable', 'string', 'max:80'],
            'private_street' => ['nullable', 'string', 'max:255'],
            'private_city' => ['nullable', 'string', 'max:120'],
            'private_state' => ['nullable', 'string', 'max:120'],
            'private_zip' => ['nullable', 'string', 'max:40'],
            'private_country' => ['nullable', 'string', 'max:120'],
            'private_email' => ['nullable', 'email', 'max:255'],
            'private_phone' => ['nullable', 'string', 'max:40'],
            'emergency_contact' => ['nullable', 'string', 'max:120'],
            'emergency_phone' => ['nullable', 'string', 'max:40'],
            'gender' => ['nullable', 'string', 'max:20'],
            'birthday' => ['nullable', 'date'],
            'marital_status' => ['nullable', 'string', 'max:40'],
            'children' => ['nullable', 'integer', 'min:0', 'max:20'],
            'nationality' => ['nullable', 'string', 'max:80'],
            'identification_id' => ['nullable', 'string', 'max:80'],
            'passport_id' => ['nullable', 'string', 'max:80'],
            'employee_type' => ['nullable', 'string', 'max:40'],
            'badge_id' => ['nullable', 'string', 'max:80'],
            'pin_code' => ['nullable', 'string', 'max:20'],
            'hr_notes' => ['nullable', 'string'],
            'active' => ['nullable', 'boolean'],
            'color' => ['nullable', 'string', 'max:16'],
            'experiences' => ['nullable', 'array'],
            'experiences.*.date_start' => ['nullable', 'date'],
            'experiences.*.date_end' => ['nullable', 'date'],
            'experiences.*.description' => ['nullable', 'string', 'max:255'],
            'skills' => ['nullable', 'array'],
            'skills.*.name' => ['nullable', 'string', 'max:120'],
            'skills.*.level' => ['nullable', 'string', 'max:80'],
        ]);

        $data['active'] = $request->boolean('active', true);
        $data['email'] = $data['work_email'] ?? null;
        $data['phone'] = $data['work_mobile'] ?? null;
        $data['job_title'] = $data['job_position'] ?? null;
        $data['manager_id'] = $data['manager_id'] ?? null;
        $data['coach_id'] = $data['coach_id'] ?? null;

        unset($data['experiences'], $data['skills']);

        return $data;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function syncExperiences(Employee $employee, array $rows): void
    {
        $employee->experiences()->delete();

        $sort = 0;
        foreach ($rows as $row) {
            $description = trim((string) ($row['description'] ?? ''));
            if ($description === '') {
                continue;
            }

            $employee->experiences()->create([
                'date_start' => $row['date_start'] ?? null,
                'date_end' => $row['date_end'] ?? null,
                'description' => $description,
                'sort_order' => $sort++,
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function syncSkills(Employee $employee, array $rows): void
    {
        $employee->skills()->delete();

        $sort = 0;
        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $employee->skills()->create([
                'name' => $name,
                'level' => trim((string) ($row['level'] ?? '')) ?: null,
                'sort_order' => $sort++,
            ]);
        }
    }
}
